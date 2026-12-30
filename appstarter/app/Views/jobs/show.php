<?php use App\Libraries\AiModels; ?>
<?= $this->extend('layout') ?>
<?= $this->section('title') ?><?= esc($job['title']) ?>, <?= esc($job['company']) ?> - Resume Tailor<?= $this->endSection() ?>
<?= $this->section('content') ?>
<p><a href="<?= base_url('jobs') ?>">Back to all jobs</a></p>
<header class="page-head">
    <h1><?= esc($job['title']) ?></h1>
    <p class="lede"><?= esc($job['company']) ?><?php if ($job['job_ref']): ?>, job ID <?= esc($job['job_ref']) ?><?php endif ?></p>
    <p class="actions"><?php if ($job['url']): ?><a href="<?= esc($job['url'], 'attr') ?>" target="_blank" rel="noopener noreferrer">Open the posting</a><?php endif ?>
        <a href="<?= base_url("jobs/{$job['id']}/edit") ?>">Edit job</a></p>
</header>
<section class="panel suit tailor">
    <?php if ($missing): ?>
        <h2>First, your master data</h2>
        <p>Tailoring still needs:</p>
        <ul><?php foreach ($missing as $link => $what): ?><li><a href="<?= base_url('master/' . $link) ?>"><?= esc($what) ?></a></li><?php endforeach ?></ul>
    <?php elseif (! $job['description']): ?>
        <h2>The job description is missing</h2>
        <p>The posting could not be read from its link. Paste its text to continue.</p>
        <a class="btn" href="<?= base_url("jobs/{$job['id']}/edit#description") ?>">Paste the description</a>
    <?php else: ?>
        <h2><?= $resumes ? 'Tailor it again' : 'Ready to tailor' ?></h2>
        <p>Your master data and this posting are sent to the AI you pick. Your name, email, phone and links stay here.<?= $resumes ? ' Earlier versions are kept.' : '' ?></p>
        <form method="post" action="<?= base_url("jobs/{$job['id']}/tailor") ?>" id="tailor-form">
            <?= csrf_field() ?>
            <?php foreach (AiModels::PROVIDERS as $key => $p): $models = array_filter(AiModels::ALL, static fn ($m) => $m['provider'] === $key); $ready = AiModels::ready(array_key_first($models)); ?>
                <fieldset class="models"<?= $ready ? '' : ' disabled' ?>>
                    <legend><?= $p['label'] ?></legend>
                    <?php foreach ($models as $id => $m): ?>
                        <label><input type="radio" name="model" value="<?= $id ?>" required<?= $id === $chosen ? ' checked' : '' ?>> <?= $m['label'] ?></label>
                    <?php endforeach ?>
                    <p><?= $ready ? $p['privacy'] : "Not set up. Add {$p['key']} to appstarter/.env to use it." ?></p>
                </fieldset>
            <?php endforeach ?>
            <button class="btn"<?= $chosen ? '' : ' disabled' ?>>Tailor my resume</button>
            <p id="tailor-status" role="status"></p>
        </form>
        <fieldset class="models">
            <legend>Any other AI, copy and paste</legend>
            <p>Get the whole request as text and paste it into the AI chat you like. Nothing is sent from here, and the result is not saved in this portal.</p>
            <a class="btn" href="<?= base_url("jobs/{$job['id']}/prompt") ?>">Get the prompt</a>
        </fieldset>
    <?php endif ?>
</section>
<?php if ($resumes): ?>
    <section class="block">
        <h2>Resumes for this job</h2>
        <ul class="entries">
            <?php foreach ($resumes as $i => $r): ?>
                <li><h3><a href="<?= base_url('resumes/' . $r['id']) ?>">Version <?= count($resumes) - $i ?></a> <span class="quiet"><?= esc(AiModels::label($r['model'])) ?></span></h3><time><?= date('j M Y, H:i', strtotime($r['created_at'])) ?></time></li>
            <?php endforeach ?>
        </ul>
    </section>
<?php endif ?>
<?php if ($job['description']): ?>
    <details class="block"><summary>Job description used for tailoring</summary><div class="posting"><?= nl2br(esc($job['description'])) ?></div></details>
<?php endif ?>
<?= $this->endSection() ?>
