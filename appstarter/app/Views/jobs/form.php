<?= $this->extend('layout') ?>
<?= $this->section('title') ?><?= $job ? 'Edit job' : 'Add a job' ?> - Resume Tailor<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $v = static fn (string $k) => (string) old($k, $job[$k] ?? '', false); ?>
<div class="narrow">
    <p><a href="<?= base_url($job ? 'jobs/' . $job['id'] : 'jobs') ?>"><?= $job ? 'Back to the job' : 'Back to all jobs' ?></a></p>
    <h1><?= $job ? 'Edit job' : 'Add a job' ?></h1>
    <form method="post" action="<?= base_url($job ? "jobs/{$job['id']}/edit" : 'jobs/new') ?>" class="panel grid" data-guard data-busy="Reading the posting…">
        <?= csrf_field() ?>
        <div class="field wide"><label for="url">Link to the posting</label>
            <input id="url" name="url" type="url" value="<?= esc($v('url'), 'attr') ?>" maxlength="2000" placeholder="https://"></div>
        <div class="field"><label for="title">Job title <span>(required)</span></label>
            <input id="title" name="title" value="<?= esc($v('title'), 'attr') ?>" maxlength="200" required></div>
        <div class="field"><label for="company">Company <span>(required)</span></label>
            <input id="company" name="company" value="<?= esc($v('company'), 'attr') ?>" maxlength="200" required></div>
        <div class="field"><label for="job_ref">Job ID</label>
            <input id="job_ref" name="job_ref" value="<?= esc($v('job_ref'), 'attr') ?>" maxlength="100"></div>
        <div class="field wide"><label for="description">Job description</label>
            <textarea id="description" name="description" rows="12" maxlength="60000" aria-describedby="description-hint"><?= esc($v('description')) ?></textarea>
            <p class="hint" id="description-hint">Leave empty to read it from the link. Some sites, such as LinkedIn, may block this, and then you can paste it here.</p></div>
        <div class="field wide"><label for="notes">Instructions for this resume</label>
            <textarea id="notes" name="notes" rows="3" maxlength="3000" aria-describedby="notes-hint"><?= esc($v('notes')) ?></textarea>
            <p class="hint" id="notes-hint">For example: lead with my teaching work, keep it to one page.</p></div>
        <div class="actions wide"><button class="btn">Save job</button></div>
    </form>
    <?php if ($job): ?>
        <form method="post" action="<?= base_url("jobs/{$job['id']}/delete") ?>" data-confirm="Delete this job and every resume made for it? This cannot be undone."><?= csrf_field() ?><button class="link danger">Delete this job and its resumes</button></form>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
