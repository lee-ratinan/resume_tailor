<?php

namespace App\Controllers;

use CodeIgniter\Controller;

abstract class BaseController extends Controller
{
    protected $helpers = ['form', 'url', 'resume'];

    protected function userId(): int
    {
        return (int) session('user_id');
    }

    /** Trimmed POST values for the given fields. Empty becomes null. */
    protected function posted(array $names): array
    {
        $out = [];
        foreach ($names as $name) {
            $v = $this->request->getPost($name);
            $v = is_string($v) ? trim(str_replace("\r\n", "\n", $v)) : '';
            $out[$name] = $v === '' ? null : $v;
        }

        return $out;
    }

    protected function backWithErrors(array $errors)
    {
        return redirect()->back()->withInput()->with('errors', $errors);
    }
}
