<?php

use App\Libraries\JobPostingReader;
use App\Libraries\ResumeTailor;
use CodeIgniter\Test\CIUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/** @internal */
final class LibrariesTest extends CIUnitTestCase
{
    private const EMPTY = ['experience' => [], 'education' => [], 'skills' => [], 'languages' => [], 'projects' => [], 'certifications' => []];

    private const DRAFT = ['headline' => 'H', 'summary' => 'S', 'experience' => [], 'projects' => [], 'skill_ids' => [], 'certification_ids' => [], 'fit' => ['matches' => [], 'gaps' => [], 'practical' => []]];

    public function testFactsComeFromTheDatabaseNotTheDraft(): void
    {
        $entries = ['experience' => [
            ['id' => '7', 'job_title' => 'Developer', 'company' => 'Acme', 'achievements' => 'Built X'],
            ['id' => '3', 'job_title' => 'Intern', 'company' => 'Beta', 'achievements' => 'Helped'],
        ], 'skills' => [
            ['id' => '1', 'name' => 'PHP', 'category' => 'Programming'],
            ['id' => '2', 'name' => 'Figma', 'category' => null],
        ]] + self::EMPTY;
        $draft = ['experience' => [
            ['id' => 3, 'bullets' => ['Helped the team', ' ']],
            ['id' => 7, 'bullets' => ['Built X'], 'job_title' => 'CTO'],
            ['id' => 999, 'bullets' => ['Invented job']],
        ], 'skill_ids' => [2, 1, 1, 50]] + self::DRAFT;

        $r = (new ResumeTailor())->assemble($draft, ['full_name' => 'Ann', 'salary_min' => 5000], $entries);

        $this->assertSame(['Developer', 'Intern'], array_column($r['experience'], 'job_title'));
        $this->assertSame(['Helped the team'], $r['experience'][1]['bullets']);
        $this->assertSame(['' => ['Figma'], 'Programming' => ['PHP']], $r['skills']);
        $this->assertArrayNotHasKey('salary_min', $r['contact']);
    }

    public function testContactDetailsAreNotSentToTheAi(): void
    {
        $personal = ['id' => 1, 'user_id' => 9, 'full_name' => 'Ann Private', 'email' => 'ann@example.com', 'phone' => '+65 5550', 'website' => 'https://ann.example', 'linkedin' => null, 'github' => null, 'location' => 'Singapore', 'salary_min' => 5000];
        $prompt = implode("\n", (new ResumeTailor())->prompt($personal, self::EMPTY, ['title' => 'Dev', 'company' => 'Acme', 'description' => 'Do things', 'notes' => 'Be brief']));

        foreach (['Ann Private', 'ann@example.com', '5550', 'ann.example'] as $secret) {
            $this->assertStringNotContainsString($secret, $prompt);
        }
        foreach (['Singapore', '5000', 'Do things', 'Be brief'] as $needed) {
            $this->assertStringContainsString($needed, $prompt);
        }
    }

    public function testChatPromptIsCompleteAndLeavesOutContactDetails(): void
    {
        $personal = ['full_name' => 'Ann Private', 'email' => 'ann@example.com', 'phone' => '+65 5550', 'location' => 'Singapore'];
        $entries = ['experience' => [['id' => 1, 'job_title' => 'Dev', 'employer' => 'Globex']]] + self::EMPTY;
        $job = ['title' => 'Lead', 'company' => 'Acme', 'description' => 'Do things', 'notes' => 'Be brief'];
        $prompt = (new ResumeTailor())->chatPrompt($personal, $entries, $job);

        foreach (['Ann Private', 'ann@example.com', '5550'] as $secret) {
            $this->assertStringNotContainsString($secret, $prompt);
        }
        foreach (['only source of facts', 'Singapore', 'Globex', 'Do things', 'Be brief', '[Full name]', 'Fit report'] as $needed) {
            $this->assertStringContainsString($needed, $prompt);
        }
        preg_match_all('/^# (.+)$/m', $prompt, $headings);
        $this->assertSame(['Role', 'Context', 'Task', 'Format', 'Constraints'], $headings[1]);
        $this->expectException(App\Libraries\TailorException::class);
        (new ResumeTailor())->chatPrompt($personal, $entries, ['description' => ''] + $job);
    }

    #[DataProvider('addresses')]
    public function testOnlyPublicAddressesAreAllowed(string $ip, bool $ok): void
    {
        $this->assertSame($ok, JobPostingReader::isPublicIp($ip));
    }

    public static function addresses(): array
    {
        return array_map(static fn ($a) => $a, [
            'public' => ['8.8.8.8', true], 'loopback' => ['127.0.0.1', false], 'zero' => ['0.0.0.0', false],
            'docker' => ['172.18.0.2', false], 'lan' => ['192.168.1.1', false], 'ten' => ['10.0.0.1', false],
            'metadata' => ['169.254.169.254', false], 'cgnat' => ['100.64.0.1', false],
        ]);
    }

    public function testReadsStructuredPosting(): void
    {
        $json = json_encode(['@graph' => [['@type' => 'WebSite'], ['@type' => 'JobPosting', 'description' => '&lt;p&gt;Café lead&lt;/p&gt;&lt;ul&gt;&lt;li&gt;PHP&lt;/li&gt;&lt;li&gt;SQL&lt;/li&gt;&lt;/ul&gt;']]]);
        $text = (new JobPostingReader())->extract("<html><body>Menu<script type=\"application/ld+json\">{$json}</script></body></html>");
        $this->assertStringContainsString('Café lead', $text);
        $this->assertStringContainsString("- PHP\n- SQL", preg_replace("/\n+/", "\n", $text));
        $this->assertStringNotContainsString('Menu', $text);
    }

    public function testReadsPlainPageWithoutMenusAndScripts(): void
    {
        $text = (new JobPostingReader())->extract('<html><head><title>T</title></head><body><nav>Menu</nav><h1>Rôle</h1><p>Do   work</p><script>bad()</script></body></html>');
        $this->assertSame("Rôle\nDo work", preg_replace("/\n+/", "\n", $text));
    }
}
