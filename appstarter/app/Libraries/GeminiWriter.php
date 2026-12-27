<?php

namespace App\Libraries;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Google's Interactions API. https://ai.google.dev/gemini-api/docs/interactions
 *
 * Context caching is implicit here (this API has no explicit caches): Google
 * reuses the start of a prompt when it is identical to a recent one and the
 * prompt has at least 4,096 tokens. So the parts that repeat go first (settings,
 * instructions, master data) and the job goes last. Keep that order, and keep
 * anything that varies, such as a date, out of the first parts.
 */
class GeminiWriter implements AiWriter
{
    private const URL = 'https://generativelanguage.googleapis.com/v1beta/interactions';
    private const TRIES = 3;

    public function __construct(private readonly HttpClient $http = new HttpClient(), private readonly int $retryDelay = 2)
    {
    }

    public function write(string $model, string $system, array $parts, array $schema): array
    {
        $body = [
            'model'              => $model,
            'system_instruction' => $system,
            // A changed thinking level would empty the cache, so it is the same for every request.
            'generation_config'  => ['thinking_level' => 'medium', 'max_output_tokens' => 32000],
            'input'              => array_map(static fn ($text) => ['type' => 'text', 'text' => $text], $parts),
            'response_format'    => ['type' => 'text', 'mime_type' => 'application/json', 'schema' => $schema],
            // Do not keep the interaction on Google's servers. Caching works without it.
            'store'              => false,
        ];
        $data = $this->send($body);

        $status = $data['status'] ?? '';
        if ($status !== 'completed') {
            log_message('error', 'Gemini stopped with status {status}: {errors}', ['status' => $status, 'errors' => json_encode($data['errors'] ?? [])]);

            throw new TailorException('Gemini did not finish the resume. Try again, or pick another model.');
        }
        $text = '';
        foreach ($data['steps'] ?? [] as $step) {
            if (($step['type'] ?? '') === 'model_output') {
                $text = implode('', array_column(array_filter($step['content'] ?? [], static fn ($c) => ($c['type'] ?? '') === 'text'), 'text'));
            }
        }
        $usage = $data['usage'] ?? [];

        return [
            'text'  => $text,
            'model' => $model,
            'usage' => [
                'input'  => (int) ($usage['total_input_tokens'] ?? 0),
                'cached' => (int) ($usage['total_cached_tokens'] ?? 0),
                'output' => (int) ($usage['total_output_tokens'] ?? 0) + (int) ($usage['total_thought_tokens'] ?? 0),
            ],
        ];
    }

    private function send(array $body): array
    {
        for ($try = 1; ; $try++) {
            try {
                $response = $this->http->post(self::URL, [
                    'headers'         => ['x-goog-api-key' => (string) env('GEMINI_API_KEY'), 'Api-Revision' => '2026-05-20'],
                    'json'            => $body,
                    'http_errors'     => false,
                    'connect_timeout' => 10,
                    'timeout'         => 240,
                ]);
            } catch (GuzzleException $e) {
                log_message('error', 'Gemini could not be reached: {class}', ['class' => $e::class]);

                throw new TailorException('Google AI did not answer. Try again, or pick another model.', 0, $e);
            }
            $http = $response->getStatusCode();
            $data = json_decode((string) $response->getBody(), true);
            if ($http === 200 && is_array($data)) {
                return $data;
            }
            // Busy or broken on Google's side: often fine a moment later.
            if (in_array($http, [500, 503], true) && $try < self::TRIES) {
                sleep($this->retryDelay * $try);

                continue;
            }

            throw $this->failure($http, $data);
        }
    }

    private function failure(int $http, mixed $data): TailorException
    {
        // Some errors arrive wrapped in a list, and `code` is a word or a number.
        $error = $data['error'] ?? $data[0]['error'] ?? [];
        $code = (string) ($error['code'] ?? '');
        $message = (string) ($error['message'] ?? '');
        log_message('error', 'Gemini error {http} {code}: {message}', ['http' => $http, 'code' => $code, 'message' => $message]);

        return new TailorException(match (true) {
            in_array($http, [401, 403], true) || str_contains($message, 'API key') => 'The Google AI key was not accepted. Check GEMINI_API_KEY in appstarter/.env.',
            $http === 429 => 'The Google AI limit for this model is used up. Wait a minute and try again, or pick another model. Daily limits reset at midnight Pacific time.',
            $http === 402 => 'The Google AI account has no credit left.',
            $http === 404 => 'Google no longer offers this model. Pick another one.',
            in_array($code, ['safety', 'recitation', 'language', 'prohibited_content', 'spii', 'blocklist', 'content_blocked'], true) => 'Google AI declined this request. Check the job description for unusual text, or pick another model.',
            $http >= 500 => 'Google AI is overloaded right now. Try again in a moment, or pick another model.',
            default => 'Google AI returned an error. Try again, or pick another model.',
        });
    }
}
