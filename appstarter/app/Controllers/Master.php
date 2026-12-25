<?php

namespace App\Controllers;

use App\Libraries\MasterSections;
use App\Models\MasterModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/** Mode 1: the facts every resume is built from. */
class Master extends BaseController
{
    public function index()
    {
        $master = $this->master();
        $personal = $master->personal();
        $entries = $master->all();

        return view('master/index', ['personal' => $personal, 'entries' => $entries, 'progress' => master_progress($personal, $entries)]);
    }

    public function personal()
    {
        return view('master/form', ['title' => 'Personal details', 'fields' => MasterSections::PERSONAL, 'row' => $this->master()->personal(), 'action' => 'master/personal', 'section' => null]);
    }

    public function savePersonal()
    {
        $data = $this->posted(array_keys(MasterSections::PERSONAL));
        $errors = $this->check($data, MasterSections::PERSONAL);
        if (! $errors && $data['salary_min'] && $data['salary_max'] && (int) $data['salary_min'] > (int) $data['salary_max']) {
            $errors['salary_max'] = 'The upper salary must not be below the lower one.';
        }
        if ($errors) {
            return $this->backWithErrors($errors);
        }
        $data['salary_currency'] = $data['salary_currency'] ? strtoupper($data['salary_currency']) : null;
        $this->master()->savePersonal($data);

        return redirect()->to('/master')->with('message', 'Personal details saved.');
    }

    public function form(string $section, ?int $id = null)
    {
        $def = $this->section($section);
        $row = $id ? $this->entry($section, $id) : [];

        return view('master/form', [
            'title'   => ($id ? 'Edit ' : 'Add ') . $def['one'],
            'fields'  => $def['fields'],
            'row'     => $row,
            'action'  => "master/{$section}/" . ($id ?? 'new'),
            'section' => $section,
        ]);
    }

    public function save(string $section, ?int $id = null)
    {
        $def = $this->section($section);
        if ($id) {
            $this->entry($section, $id);
        }
        $data = $this->posted(array_keys($def['fields']));
        $errors = $this->check($data, $def['fields']);
        if (! $errors && ! empty($data['start_date']) && ! empty($data['end_date']) && $data['end_date'] < $data['start_date']) {
            $errors['end_date'] = $def['fields']['end_date']['label'] . ' must not be before ' . strtolower($def['fields']['start_date']['label']) . '.';
        }
        if ($errors) {
            return $this->backWithErrors($errors);
        }
        $this->master()->saveEntry($section, $data, $id);
        $to = $this->request->getPost('again') ? "/master/{$section}/new" : "/master#{$section}";

        return redirect()->to($to)->with('message', $data[$def['title']] . ' saved.');
    }

    public function delete(string $section, int $id)
    {
        $def = $this->section($section);
        $row = $this->entry($section, $id);
        $this->master()->delete($section, $id);

        return redirect()->to("/master#{$section}")->with('message', $row[$def['title']] . ' deleted.');
    }

    private function master(): MasterModel
    {
        return new MasterModel($this->userId());
    }

    private function section(string $section): array
    {
        return MasterSections::SECTIONS[$section] ?? throw PageNotFoundException::forPageNotFound();
    }

    private function entry(string $section, int $id): array
    {
        return $this->master()->find($section, $id) ?? throw PageNotFoundException::forPageNotFound();
    }

    private function check(array $data, array $fields): array
    {
        return $this->validateData($data, MasterSections::rules($fields)) ? [] : $this->validator->getErrors();
    }
}
