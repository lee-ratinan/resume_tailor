<?php

use App\Libraries\JobPostingReader;
use App\Libraries\ResumeTailor;
use App\Libraries\TailorException;
use App\Models\JobModel;
use App\Models\MasterModel;
use App\Models\ResumeModel;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;

/** @internal */
final class PortalTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';

    protected function setUp(): void
    {
        parent::setUp();
        config('Filters')->globals['before'] = []; // CSRF is checked in the browser
    }

    private function user(string $name): int
    {
        return (int) (new UserModel())->insert(['username' => $name, 'display_name' => ucfirst($name), 'password_hash' => password_hash('password1', PASSWORD_BCRYPT, ['cost' => 4])]);
    }

    private function as(int $id): self
    {
        return $this->withSession(['user_id' => $id, 'display_name' => 'Someone', 'avatar' => null]);
    }

    public function testRegisterThenLogIn(): void
    {
        $form = ['username' => 'New_User', 'display_name' => 'New', 'password' => 'password1', 'password2' => 'password1'];
        $this->withSession([])->post('register', $form)->assertRedirectTo('/');
        $hash = (new UserModel())->where('username', 'new_user')->first()['password_hash'];
        $this->assertTrue(password_verify('password1', $hash));

        $this->withSession([])->post('register', $form)->assertSessionHas('errors');
        $this->withSession([])->post('login', ['username' => 'new_user', 'password' => 'wrong'])->assertSessionHas('error');
        $this->withSession([])->post('login', ['username' => 'NEW_USER', 'password' => 'password1'])->assertRedirectTo('/');
    }

    public function testPagesNeedALogin(): void
    {
        foreach (['/', 'profile', 'master', 'jobs', 'resumes/1'] as $page) {
            $this->withSession([])->get($page)->assertRedirectTo('/login');
        }
        $this->as(12345)->get('profile')->assertRedirectTo('/login'); // deleted account
    }

    public function testMasterDataIsValidatedSavedAndShown(): void
    {
        $id = $this->user('ann');
        $this->as($id)->post('master/personal', ['full_name' => 'Ann', 'email' => 'nope'])->assertSessionHas('errors');
        $this->as($id)->post('master/personal', ['full_name' => 'Ann', 'salary_min' => '9000', 'salary_max' => '5000'])->assertSessionHas('errors');
        $this->as($id)->post('master/personal', ['full_name' => 'Ann <b>', 'salary_min' => '5000', 'salary_currency' => 'sgd', 'user_id' => '999'])->assertRedirectTo('/master');
        $this->as($id)->post('master/personal', ['full_name' => 'Ann <b>', 'salary_min' => '6000', 'salary_currency' => 'sgd'])->assertRedirectTo('/master');
        $this->seeNumRecords(1, 'master_personal', ['user_id' => $id, 'salary_min' => 6000, 'salary_currency' => 'SGD']);

        $job = ['job_title' => 'Dev', 'company' => 'Acme', 'start_date' => '2020-01'];
        $this->as($id)->post('master/experience/new', ['start_date' => '2020-13'] + $job)->assertSessionHas('errors');
        $this->as($id)->post('master/experience/new', ['end_date' => '2019-01'] + $job)->assertSessionHas('errors');
        $this->as($id)->post('master/experience/new', ['end_date' => '2021-01'] + $job);
        $this->as($id)->post('master/experience/new', ['job_title' => 'Lead', 'start_date' => '2021-02'] + $job);
        $this->assertSame(['Lead', 'Dev'], array_column((new MasterModel($id))->entries('experience'), 'job_title'));

        $page = $this->as($id)->get('master');
        $page->assertOK();
        $this->assertStringContainsString('Ann &lt;b&gt;', $page->getBody());
    }

    public function testUsersCannotReachEachOthersData(): void
    {
        $ann = $this->user('ann');
        $bob = $this->user('bob');
        (new MasterModel($ann))->saveEntry('skills', ['name' => 'PHP']);
        $skill = (new MasterModel($ann))->entries('skills')[0]['id'];
        $job = (new JobModel())->insert(['user_id' => $ann, 'title' => 'T', 'company' => 'C']);
        $resume = (new ResumeModel())->insert(['user_id' => $ann, 'job_id' => $job, 'content' => '{}', 'model' => 'm']);

        foreach ([['get', "master/skills/{$skill}"], ['post', "master/skills/{$skill}"], ['post', "master/skills/{$skill}/delete"],
            ['get', "jobs/{$job}"], ['get', "jobs/{$job}/edit"], ['post', "jobs/{$job}/edit"], ['post', "jobs/{$job}/delete"], ['post', "jobs/{$job}/tailor"], ['get', "jobs/{$job}/prompt"],
            ['get', "resumes/{$resume}"], ['post', "resumes/{$resume}/delete"]] as [$method, $url]) {
            try {
                $this->as($bob)->{$method}($url, $method === 'post' ? ['name' => 'Hacked', 'title' => 'Hacked', 'company' => 'x', 'description' => 'x'] : []);
                $this->fail("{$method} {$url} was allowed");
            } catch (PageNotFoundException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->seeInDatabase('master_skill', ['id' => $skill, 'name' => 'PHP']);
        $this->seeInDatabase('jobs', ['id' => $job, 'title' => 'T']);
        $this->seeInDatabase('resumes', ['id' => $resume]);
    }

    public function testJobIsKeptWhenThePostingCannotBeRead(): void
    {
        $id = $this->user('ann');
        $reader = $this->createMock(JobPostingReader::class);
        $reader->method('read')->willReturnOnConsecutiveCalls('Text from the site', $this->throwException(new TailorException('Blocked.')));
        Services::injectMock('jobPostingReader', $reader);
        $form = ['title' => 'Dev', 'company' => 'Acme', 'job_ref' => 'R-1', 'url' => 'https://example.com/job'];

        $this->as($id)->post('jobs/new', $form)->assertRedirectTo('/jobs/1');
        $this->seeInDatabase('jobs', ['id' => 1, 'description' => 'Text from the site', 'job_ref' => 'R-1']);
        $this->as($id)->post('jobs/new', $form)->assertRedirectTo('/jobs/2/edit');
        $this->as($id)->post('jobs/new', ['url' => 'javascript:alert(1)'] + $form)->assertSessionHas('errors');
        $this->as($id)->post('jobs/new', ['url' => ''] + $form)->assertSessionHas('errors');
        $this->seeNumRecords(2, 'jobs', []);
    }

    public function testTailoringStoresACopyThatLaterEditsDoNotChange(): void
    {
        $id = $this->user('ann');
        $master = new MasterModel($id);
        $job = (new JobModel())->insert(['user_id' => $id, 'title' => 'Dev', 'company' => 'Acme', 'description' => 'PHP work']);

        // nothing recorded yet: refused before any call to the AI
        $this->as($id)->post("jobs/{$job}/tailor")->assertStatus(422);

        $master->savePersonal(['full_name' => 'Ann Lee']);
        $master->saveEntry('experience', ['job_title' => 'Coder', 'company' => 'Old Name', 'start_date' => '2020-01', 'achievements' => 'Built X']);
        $tailor = $this->getMockBuilder(ResumeTailor::class)->onlyMethods(['tailor'])->getMock();
        $tailor->method('tailor')->willReturnCallback(static fn ($p, $e) => (new ResumeTailor())->assemble([
            'headline' => 'Coder', 'summary' => 'Sum', 'experience' => [['id' => 1, 'bullets' => ['Built X']]], 'projects' => [], 'skill_ids' => [], 'certification_ids' => [],
            'fit' => ['matches' => [['requirement' => 'PHP', 'evidence' => 'Built X']], 'gaps' => ['Kubernetes'], 'practical' => []],
        ], $p, $e) + ['model' => 'test']);
        Services::injectMock('resumeTailor', $tailor);
        $page = $this->as($id)->get("jobs/{$job}/prompt");
        $page->assertOK();
        $page->assertSee('Copy the prompt');
        $this->as($id)->post("jobs/{$job}/tailor", ['model' => 'gemini-helium'])->assertOK();
        $this->seeInDatabase('resumes', ['id' => 1, 'model' => 'test', 'requested_model' => 'gemini-helium']);

        $master->saveEntry('experience', ['company' => 'New Name'], 1);
        $body = $this->as($id)->get('resumes/1')->getBody();
        foreach (['Ann Lee', 'Old Name', 'Built X', 'Kubernetes'] as $text) {
            $this->assertStringContainsString($text, $body);
        }
        $this->assertStringNotContainsString('New Name', $body);

        $this->as($id)->post("jobs/{$job}/delete");
        $this->seeNumRecords(0, 'resumes', []);
    }
}
