<?= $this->extend('layout') ?>
<?= $this->section('title') ?>Log in - Resume Tailor<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="door">
    <h1>Resume Tailor</h1>
    <p class="lede">Record your career once. Fit it to every job.</p>
    <form method="post" action="<?= base_url('login') ?>" class="panel">
        <?= csrf_field() ?>
        <div class="field"><label for="username">Username</label>
            <input id="username" name="username" value="<?= esc(old('username', '', false), 'attr') ?>" autocomplete="username" autocapitalize="none" required autofocus></div>
        <div class="field"><label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required></div>
        <button class="btn">Log in</button>
    </form>
    <p>New here? <a href="<?= base_url('register') ?>">Create an account</a></p>
</div>
<?= $this->endSection() ?>
