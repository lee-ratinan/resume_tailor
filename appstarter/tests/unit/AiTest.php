<?php

use App\Libraries\AiModels;
use App\Libraries\AiWriter;
use App\Libraries\GeminiWriter;
use App\Libraries\ResumeTailor;
use App\Libraries\TailorException;
use CodeIgniter\Test\CIUnitTestCase;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;

/** @internal */
final class AiTest extends CIUnitTestCase
{
    private const DRAFT = '{"headline":"Coder","summary":"S","experience":[{"id":1,"bullets":["Built X"]}],"projects":[],"skill_ids":[],"certification_ids":[],"fit":{"matches":[],"gaps":[],"practical":[]}}';

    private array $sent = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->keys('g-key', '');
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->keys(null, null);
    }

    private function keys(?string $google, ?string $anthropic): void
    {
        foreach (['GEMINI_API_KEY' => $google, 'ANTHROPIC_API_KEY' => $anthropic] as $name => $value) {
            unset($_ENV[$name], $_SERVER[$name]);
            $value === null ? putenv($name) : $_ENV[$name] = $value;
        }
    }

    private function gemini(Response ...$responses): GeminiWriter
    {
        $this->sent = [];
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->sent));

        return new GeminiWriter(new Client(['handler' => $stack]), 0);
    }

    private static function ok(string $text = '{}', string $status = 'completed'): Response
    {
        return new Response(200, [], json_encode([
            'status' => $status,
            'steps'  => [['type' => 'thought', 'signature' => 'abc'], ['type' => 'model_output', 'content' => [['type' => 'text', 'text' => $text]]]],
            'usage'  => ['total_input_tokens' => 6000, 'total_cached_tokens' => 4000, 'total_output_tokens' => 700, 'total_thought_tokens' => 300],
        ]));
    }

    public function testGeminiRequestAndAnswer(): void
    {
        $answer = $this->gemini(self::ok('{"a":1}'))->write('gemini-helium', 'SYS', ['master', 'job'], ['type' => 'object']);

        $this->assertSame('{"a":1}', $answer['text']);
        $this->assertSame(['input' => 6000, 'cached' => 4000, 'output' => 1000], $answer['usage']);
        $request = $this->sent[0]['request'];
        $this->assertSame('https://generativelanguage.googleapis.com/v1beta/interactions', (string) $request->getUri());
        $this->assertSame('g-key', $request->getHeaderLine('x-goog-api-key'));
        $body = json_decode((string) $request->getBody(), true);
        $this->assertFalse($body['store']);
        $this->assertSame('gemini-helium', $body['model']);
        $this->assertSame([['type' => 'text', 'text' => 'master'], ['type' => 'text', 'text' => 'job']], $body['input']);
        $this->assertSame('application/json', $body['response_format']['mime_type']);
    }

    /** The cache only works when everything before the job is byte for byte the same. */
    public function testOnlyTheLastPartChangesBetweenJobs(): void
    {
        $entries = ['experience' => [['id' => 1, 'job_title' => 'Dev', 'achievements' => 'X', 'updated_at' => 'now']]];
        $prompt = static fn (string $title) => (new ResumeTailor())->prompt(['summary' => 'Me', 'updated_at' => $title], $entries, ['title' => $title, 'company' => 'C', 'description' => 'D', 'notes' => $title]);
        [$a, $b] = [$prompt('One'), $prompt('Two')];

        $this->assertCount(2, $a);
        $this->assertSame($a[0], $b[0]);
        $this->assertNotSame($a[1], $b[1]);
    }

    public function testRetriesWhenGoogleIsBusy(): void
    {
        $answer = $this->gemini(new Response(503), self::ok('{"a":1}'))->write('gemini-helium', '', ['x'], []);
        $this->assertSame('{"a":1}', $answer['text']);
        $this->assertCount(2, $this->sent);
    }

    #[DataProvider('failures')]
    public function testFailuresAreExplained(array $responses, string $expected): void
    {
        $this->expectException(TailorException::class);
        $this->expectExceptionMessage($expected);
        $this->gemini(...$responses)->write('gemini-helium', '', ['x'], []);
    }

    public static function failures(): array
    {
        return [
            // captured from the live service: a list, with a numeric code
            'bad key, live format' => [[new Response(400, [], '[{"error":{"code":400,"message":"API key not valid. Please pass a valid API key.","status":"INVALID_ARGUMENT"}}]')], 'GEMINI_API_KEY'],
            'bad key, documented'  => [[new Response(401, [], '{"error":{"code":"authentication","message":"x"}}')], 'GEMINI_API_KEY'],
            'limit'                => [[new Response(429, [], '{"error":{"code":"quota_exceeded","message":"x"}}')], 'pick another model'],
            'blocked'              => [[new Response(400, [], '{"error":{"code":"spii","message":"x"}}')], 'declined'],
            'still busy'           => [[new Response(503), new Response(503), new Response(503)], 'overloaded'],
            'not JSON'             => [[new Response(200, [], '<html>')], 'returned an error'],
            'cut short'            => [[self::ok('{"a":', 'incomplete')], 'did not finish'],
        ];
    }

    public function testTailorChecksTheModelAndTheAnswer(): void
    {
        $answers = [self::DRAFT, str_replace('"id":1', '"id":"one"', self::DRAFT), 'not json'];
        $writer = $this->createMock(AiWriter::class);
        $writer->method('write')->willReturnCallback(static function (string $model) use (&$answers) {
            return ['text' => array_shift($answers), 'model' => $model, 'usage' => ['input' => 1, 'cached' => 0, 'output' => 1]];
        });
        $tailor = new class ($writer) extends ResumeTailor {
            public function __construct(private AiWriter $w)
            {
            }

            protected function writer(string $class): AiWriter
            {
                return $this->w;
            }
        };
        $entries = ['experience' => [['id' => '1', 'job_title' => 'Dev', 'achievements' => 'X']], 'education' => [], 'skills' => [], 'languages' => [], 'projects' => [], 'certifications' => []];
        $run = static fn (string $model) => $tailor->tailor(['full_name' => 'Ann'], $entries, ['title' => 'T', 'company' => 'C', 'description' => 'D', 'notes' => null], $model);

        $this->assertSame('gemini-4-hydrogen', $run('gemini-4-hydrogen')['model']);
        foreach (['gemini-helium' => 'unreadable', 'gemini-3.8-flash' => 'unreadable', 'claude-opus-5-6' => 'ANTHROPIC_API_KEY', 'gpt' => 'Pick an AI model'] as $model => $message) {
            try {
                $run($model);
                $this->fail("{$model} was accepted");
            } catch (TailorException $e) {
                $this->assertStringContainsString($message, $e->getMessage());
            }
        }
    }

    public function testPreselectsTheLastModelThatStillWorks(): void
    {
        $this->assertSame('gemini-3.8-flash', AiModels::preselect('gemini-3.8-flash'));
        $this->assertSame('gemini-4-hydrogen', AiModels::preselect('claude-opus-5-6'));
        $this->keys('', 'a-key');
        $this->assertSame('claude-opus-5-6', AiModels::preselect(null));
        $this->keys('', '');
        $this->assertNull(AiModels::preselect(null));
    }
}
