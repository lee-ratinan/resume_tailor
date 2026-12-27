<?php

namespace App\Models;

use CodeIgniter\Model;

class ResumeModel extends Model
{
    protected $table = 'resumes';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['user_id', 'job_id', 'content', 'model', 'requested_model'];

    public function findFor(int $userId, int $id): ?array
    {
        return $this->where(['user_id' => $userId, 'id' => $id])->first();
    }
}
