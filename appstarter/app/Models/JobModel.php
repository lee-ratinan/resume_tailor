<?php

namespace App\Models;

use CodeIgniter\Model;

class JobModel extends Model
{
    protected $table = 'jobs';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['user_id', 'title', 'company', 'job_ref', 'url', 'description', 'notes'];

    public function findFor(int $userId, int $id): ?array
    {
        return $this->where(['user_id' => $userId, 'id' => $id])->first();
    }

    /** Newest first, with how many resumes each job has and the latest one's id. */
    public function listFor(int $userId): array
    {
        return $this->select('jobs.id, jobs.title, jobs.company, jobs.job_ref, jobs.created_at, COUNT(resumes.id) AS resume_count, MAX(resumes.id) AS latest_resume')
            ->join('resumes', 'resumes.job_id = jobs.id', 'left')
            ->where('jobs.user_id', $userId)
            ->groupBy('jobs.id, jobs.title, jobs.company, jobs.job_ref, jobs.created_at')
            ->orderBy('jobs.id', 'DESC')->findAll();
    }
}
