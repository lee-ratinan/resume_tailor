<?php use App\Libraries\MasterSections; ?>
<?= $this->extend('layout') ?>
<?= $this->section('title') ?>Master data - Resume Tailor<?= $this->endSection() ?>
<?= $this->section('content') ?>
<header class="page-head">
    <h1>Master data</h1>
    <p class="lede">The facts your resumes are cut from. The more you record here, the better each one fits.</p>
    <?= view('tape', ['progress' => $progress], ['saveData' => false]) ?>
</header>
<div class="split">
    <nav class="toc" aria-label="Sections">
        <a href="#personal">Personal details</a>
        <?php foreach (MasterSections::SECTIONS as $key => $def): ?>
            <a href="#<?= $key ?>"><?= $def['label'] ?> <span><?= count($entries[$key]) ?: '' ?></span></a>
        <?php endforeach ?>
    </nav>
    <div>
        <section class="block" id="personal">
            <header><h2>Personal details</h2><a class="btn plain" href="<?= base_url('master/personal') ?>"><?= $personal ? 'Edit' : 'Add' ?> personal details</a></header>
            <?php if (! $personal): ?><p class="quiet">Add your name, contact details, location, salary expectation and work preferences.</p>
            <?php else: ?>
                <dl class="facts">
                    <?php foreach (MasterSections::PERSONAL as $name => $f): ?>
                        <?php if (($personal[$name] ?? null) === null || str_starts_with($name, 'salary_')) continue ?>
                        <div<?= $f['type'] === 'textarea' ? ' class="wide"' : '' ?>><dt><?= $f['label'] ?></dt><dd><?= nl2br(esc($personal[$name])) ?></dd></div>
                    <?php endforeach ?>
                    <?php if ($personal['salary_min'] || $personal['salary_max']): ?>
                        <div><dt>Salary expectation</dt><dd><?= esc(trim($personal['salary_currency'] . ' ' . implode(' to ', array_map(static fn ($n) => number_format((float) $n), array_filter([$personal['salary_min'], $personal['salary_max']]))))) ?><?= $personal['salary_period'] ? ' per ' . esc(strtolower($personal['salary_period'])) : '' ?></dd></div>
                    <?php endif ?>
                </dl>
            <?php endif ?>
        </section>
        <?php foreach (MasterSections::SECTIONS as $key => $def): ?>
            <section class="block" id="<?= $key ?>">
                <header><h2><?= $def['label'] ?></h2><a class="btn plain" href="<?= base_url("master/{$key}/new") ?>">Add <?= $def['one'] ?></a></header>
                <?php if (! $entries[$key]): ?><p class="quiet"><?= $def['empty'] ?></p>
                <?php elseif (in_array($key, ['skills', 'languages'], true)): ?>
                    <ul class="chips">
                        <?php foreach ($entries[$key] as $row): ?>
                            <li><a href="<?= base_url("master/{$key}/{$row['id']}") ?>"><?= esc($row[$def['title']]) ?><?php if ($row[$def['sub']]): ?> <span><?= esc($row[$def['sub']]) ?></span><?php endif ?></a></li>
                        <?php endforeach ?>
                    </ul>
                <?php else: ?>
                    <ul class="entries">
                        <?php foreach ($entries[$key] as $row): $points = array_filter(explode("\n", (string) ($row['achievements'] ?? ''))); ?>
                            <li>
                                <div>
                                    <h3><a href="<?= base_url("master/{$key}/{$row['id']}") ?>"><?= esc($row[$def['title']]) ?></a></h3>
                                    <?php if ($row[$def['sub']]): ?><p><?= esc($row[$def['sub']]) ?></p><?php endif ?>
                                    <?php if ($key === 'experience' && ! $points): ?><p class="warn">Nothing recorded about what you did here yet</p>
                                    <?php elseif ($points): ?><p class="quiet"><?= count($points) ?> <?= count($points) === 1 ? 'point' : 'points' ?> recorded</p><?php endif ?>
                                </div>
                                <time><?= date_range($row, $key === 'certifications' ? 'no expiry' : 'Present') ?></time>
                            </li>
                        <?php endforeach ?>
                    </ul>
                <?php endif ?>
            </section>
        <?php endforeach ?>
    </div>
</div>
<?= $this->endSection() ?>
