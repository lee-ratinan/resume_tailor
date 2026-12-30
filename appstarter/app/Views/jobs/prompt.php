<?= $this->extend('layout') ?>
<?= $this->section('title') ?>Prompt for <?= esc($job['title']) ?> - Resume Tailor<?= $this->endSection() ?>
<?= $this->section('content') ?>
<p><a href="<?= base_url("jobs/{$job['id']}") ?>">Back to the job</a></p>
<header class="page-head">
    <h1>Your prompt</h1>
    <p class="lede"><?= esc($job['title']) ?>, <?= esc($job['company']) ?></p>
</header>
<section class="panel">
    <p>Copy this text and paste it into a new chat with any AI. It answers with a finished resume and a fit report.</p>
    <p>The text contains your master data, including salary and other preferences. Your name, email, phone and links are left out: the resume has placeholders for them. Check the facts before you send it, because this portal cannot check another AI's answer.</p>
    <p class="actions"><button class="btn" type="button" data-copy="prompt">Copy the prompt</button> <span id="copy-status" role="status"></span></p>
    <div class="field">
        <label for="prompt">Prompt</label>
        <textarea id="prompt" rows="20" readonly spellcheck="false">
<?= esc($prompt) ?></textarea>
    </div>
</section>
<?= $this->endSection() ?>
