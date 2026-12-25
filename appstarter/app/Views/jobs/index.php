<?= $this->extend('layout') ?>
<?= $this->section('title') ?>Tailor a resume - Resume Tailor<?= $this->endSection() ?>
<?= $this->section('content') ?>
<header class="page-head row">
    <div><h1>Tailor a resume</h1><p class="lede">Each job keeps its posting and the resumes made for it.</p></div>
    <a class="btn" href="<?= base_url('jobs/new') ?>">Add a job</a>
</header>
<?php if (! $jobs): ?>
    <p class="quiet">No jobs yet. Add the first posting you want to apply for.</p>
<?php else: ?>
    <ul class="entries panel">
        <?php foreach ($jobs as $j): ?>
            <li>
                <div>
                    <h3><a href="<?= base_url('jobs/' . $j['id']) ?>"><?= esc($j['title']) ?></a></h3>
                    <p><?= esc($j['company']) ?><?php if ($j['job_ref']): ?> <span class="quiet">(ID <?= esc($j['job_ref']) ?>)</span><?php endif ?></p>
                </div>
                <div class="right">
                    <?php if ($j['latest_resume']): ?><a href="<?= base_url('resumes/' . $j['latest_resume']) ?>">Open latest resume</a><?php else: ?><span class="quiet">Not tailored yet</span><?php endif ?>
                    <time class="quiet">Added <?= date('j M Y', strtotime($j['created_at'])) ?></time>
                </div>
            </li>
        <?php endforeach ?>
    </ul>
<?php endif ?>
<?= $this->endSection() ?>
