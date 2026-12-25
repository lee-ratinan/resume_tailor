<?= $this->extend('layout') ?>
<?= $this->section('title') ?>Profile - Resume Tailor<?= $this->endSection() ?>
<?= $this->section('head') ?>
<link rel="stylesheet" href="<?= base_url('vendor/cropperjs/cropper.min.css') ?>">
<script src="<?= base_url('vendor/cropperjs/cropper.min.js') ?>" defer></script>
<script src="<?= base_url('js/picture.js') ?>?v=<?= filemtime(FCPATH . 'js/picture.js') ?>" defer></script>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="narrow">
    <h1>Profile</h1>
    <section class="panel picture">
        <?= view('avatar', ['size' => 144], ['saveData' => false]) ?>
        <div>
            <h2>Profile picture</h2>
            <p class="hint">Shown in this portal only, not on your resumes.</p>
            <div class="actions">
                <label class="btn" for="picture-file"><?= $user['avatar'] ? 'Change picture' : 'Upload picture' ?></label>
                <input class="offscreen" type="file" id="picture-file" accept="image/*">
                <?php if ($user['avatar']): ?>
                    <form method="post" action="<?= base_url('profile/picture/delete') ?>"><?= csrf_field() ?><button class="link danger">Remove</button></form>
                <?php endif ?>
            </div>
            <p class="error" id="picture-error" role="alert"></p>
        </div>
    </section>

    <form method="post" action="<?= base_url('profile') ?>" class="panel">
        <?= csrf_field() ?>
        <h2>Account</h2>
        <div class="field"><label for="display_name">Name</label>
            <input id="display_name" name="display_name" value="<?= esc(old('display_name', $user['display_name'], false), 'attr') ?>" maxlength="100" autocomplete="name" required></div>
        <p class="hint">You log in as <strong><?= esc($user['username']) ?></strong>.</p>
        <button class="btn">Save name</button>
    </form>

    <form method="post" action="<?= base_url('profile/password') ?>" class="panel">
        <?= csrf_field() ?>
        <h2>Password</h2>
        <input type="text" name="username" value="<?= esc($user['username'], 'attr') ?>" autocomplete="username" hidden>
        <div class="field"><label for="current_password">Current password</label>
            <input id="current_password" name="current_password" type="password" autocomplete="current-password" required></div>
        <div class="field"><label for="password">New password</label>
            <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required></div>
        <div class="field"><label for="password2">Repeat new password</label>
            <input id="password2" name="password2" type="password" autocomplete="new-password" required></div>
        <button class="btn">Change password</button>
    </form>
</div>

<dialog id="crop-dialog" aria-labelledby="crop-title" data-action="<?= base_url('profile/picture') ?>" data-csrf-name="<?= csrf_token() ?>" data-csrf="<?= csrf_hash() ?>">
    <h2 id="crop-title">Crop your picture</h2>
    <div class="crop-area"><img id="crop-image" alt="Picture to crop"></div>
    <p class="hint">Drag to move, scroll or pinch to zoom.</p>
    <p class="error" id="crop-error" role="alert"></p>
    <div class="actions">
        <button type="button" class="btn" id="crop-save">Save picture</button>
        <button type="button" class="btn plain" id="crop-rotate">Rotate</button>
        <button type="button" class="btn plain" id="crop-cancel">Cancel</button>
    </div>
</dialog>
<?= $this->endSection() ?>
