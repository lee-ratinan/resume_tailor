<?php

namespace App\Controllers;

use App\Models\JobModel;
use App\Models\MasterModel;

class Dashboard extends BaseController
{
    public function index()
    {
        $master = new MasterModel($this->userId());

        return view('dashboard', [
            'progress' => master_progress($master->personal(), $master->all()),
            'jobs'     => (new JobModel())->listFor($this->userId()),
        ]);
    }
}
