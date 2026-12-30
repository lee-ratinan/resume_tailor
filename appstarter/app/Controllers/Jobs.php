<?php

namespace App\Controllers;

use App\Libraries\AiModels;
use App\Libraries\ResumeTailor;
use App\Libraries\TailorException;
use App\Models\JobModel;
use App\Models\MasterModel;
use App\Models\ResumeModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/** Mode 2: job postings, and tailoring a resume to one. */
class Jobs extends BaseController
{
    private const FIELDS = ['title', 'company', 'job_ref', 'url', 'description', 'notes'];

    public function index()
    {
        return view('jobs/index', ['jobs' => (new JobModel())->listFor($this->userId())]);
    }

    public function form(?int $id = null)
    {
        return view('jobs/form', ['job' => $id ? $this->job($id) : []]);
    }

    public function save(?int $id = null)
    {
        if ($id) {
            $this->job($id);
        }
        $data = $this->posted(self::FIELDS);
        $ok = $this->validateData($data, [
            'title'       => ['label' => 'Job title', 'rules' => 'required|max_length[200]'],
            'company'     => ['label' => 'Company', 'rules' => 'required|max_length[200]'],
            'job_ref'     => ['label' => 'Job ID', 'rules' => 'permit_empty|max_length[100]'],
            'url'         => ['label' => 'Link', 'rules' => 'permit_empty|valid_url_strict[http,https]|max_length[2000]', 'errors' => ['valid_url_strict' => 'The link must start with http:// or https://.']],
            'description' => ['label' => 'Job description', 'rules' => 'permit_empty|max_length[60000]'],
            'notes'       => ['label' => 'Instructions', 'rules' => 'permit_empty|max_length[3000]'],
        ]);
        if (! $ok) {
            return $this->backWithErrors($this->validator->getErrors());
        }
        if (! $data['url'] && ! $data['description']) {
            return $this->backWithErrors(['url' => 'Add the link to the posting, or paste its description.']);
        }

        $problem = null;
        if (! $data['description']) {
            try {
                $data['description'] = service('jobPostingReader')->read($data['url']);
            } catch (TailorException $e) {
                $problem = $e->getMessage();
            }
        }
        $model = new JobModel();
        if ($id) {
            $model->update($id, $data);
        } else {
            $id = $model->insert($data + ['user_id' => $this->userId()]);
        }

        return $problem
            ? redirect()->to("/jobs/{$id}/edit")->with('error', "The job is saved, but its description is missing. {$problem}")
            : redirect()->to("/jobs/{$id}")->with('message', 'Job saved.');
    }

    public function show(int $id)
    {
        $job = $this->job($id);

        $last = (new ResumeModel())->select('requested_model')->where('user_id', $this->userId())->orderBy('id', 'DESC')->first();

        return view('jobs/show', [
            'chosen'  => AiModels::preselect($last['requested_model'] ?? null),
            'job'     => $job,
            'resumes' => (new ResumeModel())->select('id, created_at, model')->where(['job_id' => $id, 'user_id' => $this->userId()])->orderBy('id', 'DESC')->findAll(),
            'missing' => ResumeTailor::missing((new MasterModel($this->userId()))->personal(), (new MasterModel($this->userId()))->all()),
        ]);
    }

    public function delete(int $id)
    {
        $job = $this->job($id);
        (new JobModel())->delete($id);

        return redirect()->to('/jobs')->with('message', "{$job['title']} at {$job['company']} deleted.");
    }

    /** The prompt as text, for an AI that is not connected to this portal. */
    public function prompt(int $id)
    {
        $job = $this->job($id);
        $master = new MasterModel($this->userId());
        try {
            $prompt = (new ResumeTailor())->chatPrompt($master->personal(), $master->all(), $job);
        } catch (TailorException $e) {
            return redirect()->to("/jobs/{$id}")->with('error', $e->getMessage());
        }

        return view('jobs/prompt', ['job' => $job, 'prompt' => $prompt]);
    }

    public function tailor(int $id)
    {
        $job = $this->job($id);
        $userId = $this->userId();
        $model = (string) $this->posted(['model'])['model'];
        $master = new MasterModel($userId);

        // The request can take a minute or two. Release the session so other tabs
        // keep working, and finish even if this tab is closed: the call is billed.
        session()->close();
        ignore_user_abort(true);
        set_time_limit(600);

        try {
            $content = service('resumeTailor')->tailor($master->personal(), $master->all(), $job, $model);
        } catch (TailorException $e) {
            return $this->response->setStatusCode(422)->setJSON(['error' => $e->getMessage()]);
        }
        db_connect()->reconnect(); // the connection may have gone idle during the call
        $resumeId = (new ResumeModel())->insert([
            'user_id' => $userId,
            'job_id'  => $id,
            'content' => json_encode($content, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'model'   => $content['model'],
            'requested_model' => $model,
        ]);

        return $this->response->setJSON(['url' => base_url("resumes/{$resumeId}")]);
    }

    private function job(int $id): array
    {
        return (new JobModel())->findFor($this->userId(), $id) ?? throw PageNotFoundException::forPageNotFound();
    }
}
