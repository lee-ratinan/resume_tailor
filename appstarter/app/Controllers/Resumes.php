<?php

namespace App\Controllers;

use App\Models\JobModel;
use App\Models\ResumeModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Resumes extends BaseController
{
    public function show(int $id)
    {
        $resume = $this->resume($id);

        return view('resumes/show', [
            'resume' => $resume,
            'r'      => json_decode($resume['content'], true),
            'job'    => (new JobModel())->findFor($this->userId(), (int) $resume['job_id']),
        ]);
    }

    public function delete(int $id)
    {
        $resume = $this->resume($id);
        (new ResumeModel())->delete($id);

        return redirect()->to("/jobs/{$resume['job_id']}")->with('message', 'Resume deleted.');
    }

    private function resume(int $id): array
    {
        return (new ResumeModel())->findFor($this->userId(), $id) ?? throw PageNotFoundException::forPageNotFound();
    }
}
