<?php

/** Address of the signed-in user's picture. The name changes with each upload, so browsers never show an old one. */
function avatar_url(?string $file): ?string
{
    return $file ? base_url('profile/picture') . '?v=' . substr(md5($file), 0, 10) : null;
}

/** "2024-03" becomes "Mar 2024". */
function month_label(?string $ym): string
{
    return $ym ? date('M Y', strtotime($ym . '-01')) : '';
}

/** "Mar 2021 – Present". Empty when there is no date at all. */
function date_range(array $row, string $open = 'Present'): string
{
    $start = month_label($row['start_date'] ?? null);
    $end = month_label($row['end_date'] ?? null);
    if ($start === '') {
        return $end;
    }

    return $start . ' – ' . ($end ?: $open);
}

/** Which parts of the master data are filled in: [label => bool]. */
function master_progress(array $personal, array $entries): array
{
    $out = [
        'Name and contact' => ! empty($personal['full_name']) && (! empty($personal['email']) || ! empty($personal['phone'])),
        'About you'        => ! empty($personal['summary']),
        'Salary and preferences' => ! empty($personal['salary_min']) || ! empty($personal['work_mode']),
    ];
    foreach (App\Libraries\MasterSections::SECTIONS as $key => $def) {
        $out[$def['label']] = $entries[$key] !== [];
    }

    return $out;
}
