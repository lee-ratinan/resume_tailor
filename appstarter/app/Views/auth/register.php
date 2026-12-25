<?= $this->extend('layout') ?>
<?= $this->section('title') ?>Create an account - Resume Tailor<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="door">
    <h1>Create an account</h1>
    <p class="lede">No email needed. You can start right away.</p>
    <form method="post" action="<?= base_url('register') ?>" class="panel">
        <?= csrf_field() ?>
        <div class="field"><label for="display_name">Name</label>
            <input id="display_name" name="display_name" value="<?= esc(old('display_name', '', false), 'attr') ?>" maxlength="100" autocomplete="name" required autofocus></div>
        <div class="field"><label for="username">Username</label>
            <input id="username" name="username" value="<?= esc(old('username', '', false), 'attr') ?>" minlength="3" maxlength="50" pattern="[A-Za-z0-9_\-]+" autocomplete="username" autocapitalize="none" aria-describedby="username-hint" required>
            <p class="hint" id="username-hint">Letters, numbers, - and _</p></div>
        <div class="field"><label for="password">Password</label>
            <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" aria-describedby="password-hint" required>
            <p class="hint" id="password-hint">At least 8 characters. There is no reset by email, so keep it safe.</p></div>
        <div class="field"><label for="password2">Repeat password</label>
            <input id="password2" name="password2" type="password" autocomplete="new-password" required></div>
        <button class="btn">Create account</button>
    </form>
    <p>Have an account? <a href="<?= base_url('login') ?>">Log in</a></p>
</div>
<?= $this->endSection() ?>
