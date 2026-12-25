<?php

namespace App\Libraries;

/**
 * The shape of the master data, in one place: the forms, the validation, the
 * tables and what the tailor is given are all driven by these definitions.
 *
 * Field types: text, textarea, email, url, month (YYYY-MM), number, select.
 * A new field also needs a migration that adds its column when it is missing
 * (new installs already get it, because CreateSchema reads these definitions).
 */
class MasterSections
{
    public const PERSONAL = [
        'full_name'          => ['label' => 'Full name', 'type' => 'text', 'required' => true, 'auto' => 'name'],
        'headline'           => ['label' => 'Professional headline', 'type' => 'text', 'hint' => 'For example: Backend developer, payments'],
        'email'              => ['label' => 'Email', 'type' => 'email', 'group' => 'Contact', 'auto' => 'email'],
        'phone'              => ['label' => 'Phone', 'type' => 'text', 'max' => 50, 'auto' => 'tel'],
        'location'           => ['label' => 'Location', 'type' => 'text', 'hint' => 'City and country'],
        'website'            => ['label' => 'Website', 'type' => 'url', 'max' => 500],
        'linkedin'           => ['label' => 'LinkedIn', 'type' => 'url', 'max' => 500],
        'github'             => ['label' => 'GitHub or portfolio', 'type' => 'url', 'max' => 500],
        'summary'            => ['label' => 'About you', 'type' => 'textarea', 'group' => 'Background', 'hint' => 'Your career in a few factual sentences. The tailor rewrites this for each job.'],
        'work_authorization' => ['label' => 'Work authorization', 'type' => 'text', 'group' => 'Job preferences', 'hint' => 'Citizenship, permit or visa needs'],
        'work_mode'          => ['label' => 'Preferred work mode', 'type' => 'select', 'options' => ['On-site', 'Hybrid', 'Remote', 'Any'], 'max' => 20],
        'relocation'         => ['label' => 'Willing to relocate', 'type' => 'select', 'options' => ['Yes', 'No', 'Depends on the offer'], 'max' => 30],
        'notice_period'      => ['label' => 'Notice period', 'type' => 'text', 'max' => 100],
        'salary_min'         => ['label' => 'Salary expectation, from', 'type' => 'number'],
        'salary_max'         => ['label' => 'Salary expectation, to', 'type' => 'number'],
        'salary_currency'    => ['label' => 'Currency', 'type' => 'text', 'max' => 3, 'hint' => 'Three letters, such as SGD'],
        'salary_period'      => ['label' => 'Paid per', 'type' => 'select', 'options' => ['Month', 'Year', 'Hour'], 'max' => 10],
    ];

    /** Kept out of the request to the AI. The app prints these on the resume itself. */
    public const CONTACT = ['full_name', 'email', 'phone', 'website', 'linkedin', 'github'];

    public const SECTIONS = [
        'experience' => [
            'table' => 'master_experience', 'label' => 'Work experience', 'one' => 'job', 'title' => 'job_title', 'sub' => 'company',
            'empty' => 'Add each job you have held, with what you did and what came of it.',
            'fields' => [
                'job_title'    => ['label' => 'Job title', 'type' => 'text', 'required' => true],
                'company'      => ['label' => 'Company', 'type' => 'text', 'required' => true],
                'location'     => ['label' => 'Location', 'type' => 'text'],
                'start_date'   => ['label' => 'Started', 'type' => 'month', 'required' => true, 'max' => 7],
                'end_date'     => ['label' => 'Ended', 'type' => 'month', 'max' => 7, 'hint' => 'Leave empty if you still work here'],
                'achievements' => ['label' => 'What you did', 'type' => 'textarea', 'rows' => 10, 'hint' => 'One point per line. Include everything, with real numbers where you have them. The tailor picks what fits each job and cannot use what is not here.'],
            ],
        ],
        'education' => [
            'table' => 'master_education', 'label' => 'Education', 'one' => 'education entry', 'title' => 'degree', 'sub' => 'institution',
            'empty' => 'Add your degrees, diplomas and courses.',
            'fields' => [
                'degree'      => ['label' => 'Degree or qualification', 'type' => 'text', 'required' => true],
                'institution' => ['label' => 'School or university', 'type' => 'text', 'required' => true],
                'field'       => ['label' => 'Field of study', 'type' => 'text'],
                'location'    => ['label' => 'Location', 'type' => 'text'],
                'start_date'  => ['label' => 'Started', 'type' => 'month', 'max' => 7],
                'end_date'    => ['label' => 'Finished', 'type' => 'month', 'max' => 7, 'hint' => 'Leave empty if you are still studying'],
                'grade'       => ['label' => 'Grade or honours', 'type' => 'text', 'max' => 100],
                'details'     => ['label' => 'Details', 'type' => 'textarea', 'hint' => 'Thesis, relevant modules, awards'],
            ],
        ],
        'skills' => [
            'table' => 'master_skill', 'label' => 'Skills', 'one' => 'skill', 'title' => 'name', 'sub' => 'level',
            'empty' => 'Add tools, methods and abilities you could talk about in an interview.',
            'fields' => [
                'name'     => ['label' => 'Skill', 'type' => 'text', 'required' => true, 'max' => 100],
                'category' => ['label' => 'Group', 'type' => 'text', 'max' => 100, 'hint' => 'Skills in the same group are printed together, such as Programming or Design tools'],
                'level'    => ['label' => 'Level', 'type' => 'select', 'options' => ['Beginner', 'Intermediate', 'Advanced', 'Expert'], 'max' => 20],
                'years'    => ['label' => 'Years of use', 'type' => 'number'],
            ],
        ],
        'languages' => [
            'table' => 'master_language', 'label' => 'Languages', 'one' => 'language', 'title' => 'name', 'sub' => 'proficiency',
            'empty' => 'Add the languages you speak.',
            'fields' => [
                'name'        => ['label' => 'Language', 'type' => 'text', 'required' => true, 'max' => 100],
                'proficiency' => ['label' => 'Proficiency', 'type' => 'select', 'required' => true, 'options' => ['Native', 'Fluent', 'Professional', 'Conversational', 'Basic'], 'max' => 20],
                'certificate' => ['label' => 'Test result', 'type' => 'text', 'max' => 100, 'hint' => 'For example: JLPT N2, IELTS 8.0'],
            ],
        ],
        'projects' => [
            'table' => 'master_project', 'label' => 'Projects', 'one' => 'project', 'title' => 'name', 'sub' => 'role',
            'empty' => 'Add side projects, open source or volunteer work worth showing.',
            'fields' => [
                'name'         => ['label' => 'Project', 'type' => 'text', 'required' => true],
                'role'         => ['label' => 'Your role', 'type' => 'text'],
                'url'          => ['label' => 'Link', 'type' => 'url', 'max' => 500],
                'start_date'   => ['label' => 'Started', 'type' => 'month', 'max' => 7],
                'end_date'     => ['label' => 'Finished', 'type' => 'month', 'max' => 7],
                'achievements' => ['label' => 'What you did', 'type' => 'textarea', 'rows' => 6, 'hint' => 'One point per line'],
            ],
        ],
        'certifications' => [
            'table' => 'master_certification', 'label' => 'Certifications', 'one' => 'certification', 'title' => 'name', 'sub' => 'issuer',
            'empty' => 'Add professional certificates and licences.',
            'fields' => [
                'name'       => ['label' => 'Certification', 'type' => 'text', 'required' => true],
                'issuer'     => ['label' => 'Issued by', 'type' => 'text'],
                'start_date' => ['label' => 'Issued', 'type' => 'month', 'max' => 7],
                'end_date'   => ['label' => 'Expires', 'type' => 'month', 'max' => 7],
                'url'        => ['label' => 'Link', 'type' => 'url', 'max' => 500],
            ],
        ],
    ];

    /** Validation rules for a set of fields. */
    public static function rules(array $fields): array
    {
        $rules = [];
        foreach ($fields as $name => $f) {
            $r = [! empty($f['required']) ? 'required' : 'permit_empty'];
            $r[] = match ($f['type']) {
                'email'    => 'valid_email',
                'url'      => 'valid_url_strict[http,https]',
                'month'    => 'regex_match[/^(19|20)\d\d-(0[1-9]|1[0-2])$/]',
                'number'   => 'is_natural|less_than_equal_to[4000000000]',
                'select'   => 'in_list[' . implode(',', $f['options']) . ']',
                default    => 'string',
            };
            $r[] = 'max_length[' . ($f['type'] === 'textarea' ? 15000 : ($f['max'] ?? 200)) . ']';
            $rules[$name] = [
                'label'  => $f['label'],
                'rules'  => implode('|', $r),
                'errors' => $f['type'] === 'month' ? ['regex_match' => '{field} must be a year and month, such as 2024-03.'] : [],
            ];
        }

        return $rules;
    }
}
