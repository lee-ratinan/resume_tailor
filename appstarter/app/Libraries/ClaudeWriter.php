<?php

namespace App\Libraries;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIException;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\PermissionDeniedException;
use Anthropic\Core\Exceptions\RateLimitException;
use Anthropic\Lib\Streaming\MessageAccumulator;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\GuzzleException;

/** Anthropic's Messages API, through the official SDK. */
class ClaudeWriter implements AiWriter
{
    public function write(string $model, string $system, array $parts, array $schema): array
    {
        $client = new Client(apiKey: (string) env('ANTHROPIC_API_KEY'), requestOptions: [
            // read_timeout ends a stalled stream; pings arrive at least every 30 seconds.
            'streamingTransporter' => new HttpClient(['stream' => true, 'connect_timeout' => 10, 'timeout' => 120, 'read_timeout' => 120]),
        ]);

        try {
            $stream = $client->beta->messages->createStream(
                model: $model,
                maxTokens: 32000,
                system: $system,
                messages: [['role' => 'user', 'content' => implode("\n\n", $parts)]],
                outputConfig: ['effort' => 'medium', 'format' => ['type' => 'json_schema', 'schema' => $schema]],
                // If a safety filter wrongly declines, another Claude model answers instead.
                fallbacks: 'default',
                betas: ['server-side-fallback-2026-07-01'],
            );
            $acc = MessageAccumulator::forBetaMessages();
            foreach ($stream as $event) {
                $acc->accumulate($event);
            }
        } catch (AuthenticationException|PermissionDeniedException $e) {
            throw $this->failed('The Anthropic API key was not accepted. Check ANTHROPIC_API_KEY in appstarter/.env.', $e);
        } catch (RateLimitException $e) {
            throw $this->failed('The AI service is limiting requests right now. Try again in a minute.', $e);
        } catch (APIConnectionException|GuzzleException $e) {
            throw $this->failed('The AI service could not be reached. Check the connection and try again.', $e);
        } catch (APIException $e) {
            $credit = str_contains($e->getMessage(), 'credit balance');

            throw $this->failed($credit ? 'The Anthropic account has no credit left. Add some under Billing in the Claude Console.' : 'The AI service returned an error. Try again in a moment.', $e);
        }
        if (! $acc->isComplete()) {
            throw new TailorException('The connection to the AI service was cut off. Try again.');
        }
        $message = $acc->message();
        if ($message->stopReason !== 'end_turn') {
            log_message('error', 'Tailoring stopped early: {reason}', ['reason' => (string) $message->stopReason]);

            throw new TailorException($message->stopReason === 'refusal'
                ? 'The AI declined this request. Check the job description for unusual text.'
                : 'The AI did not finish the resume. Try again.');
        }
        $text = '';
        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $text = $block->text;
            }
        }

        return [
            'text'  => $text,
            'model' => $message->model, // differs from the request when a fallback answered
            'usage' => [
                'input'  => $message->usage->inputTokens + (int) $message->usage->cacheReadInputTokens,
                'cached' => (int) $message->usage->cacheReadInputTokens,
                'output' => $message->usage->outputTokens,
            ],
        ];
    }

    private function failed(string $message, \Throwable $e): TailorException
    {
        log_message('error', 'Tailoring failed: {class} {message}', ['class' => $e::class, 'message' => $e->getMessage()]);

        return new TailorException($message, 0, $e);
    }
}
