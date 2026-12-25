<?php
$path = uri_string();
$cur = static fn (string ...$starts) => array_filter($starts, static fn ($s) => $path === $s || str_starts_with($path, $s . '/')) ? ' aria-current="page"' : '';
$asset = static fn (string $f) => base_url($f) . '?v=' . filemtime(FCPATH . $f);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $this->renderSection('title') ?></title>
    <link rel="icon" href="<?= base_url('favicon.svg') ?>" type="image/svg+xml">
    <?= $this->renderSection('head') ?>
    <link rel="stylesheet" href="<?= $asset('css/app.css') ?>">
    <script src="<?= $asset('js/app.js') ?>" defer></script>
</head>
<body>
<?php if (session('user_id')): ?>
<a class="skip" href="#main">Skip to content</a>
<header class="top">
    <a class="brand" href="<?= base_url('/') ?>">Resume Tailor</a>
    <nav aria-label="Main">
        <a href="<?= base_url('master') ?>"<?= $cur('master') ?>>Master data</a>
        <a href="<?= base_url('jobs') ?>"<?= $cur('jobs', 'resumes') ?>>Tailor a resume</a>
    </nav>
    <div class="account">
        <a class="me" href="<?= base_url('profile') ?>"<?= $cur('profile') ?>>
            <?= view('avatar', ['size' => 32], ['saveData' => false]) ?>
            <span>Profile</span>
        </a>
        <form method="post" action="<?= base_url('logout') ?>"><?= csrf_field() ?><button class="link">Log out</button></form>
    </div>
</header>
<?php endif ?>
<main id="main">
    <?php if ($m = session('message')): ?><p class="flash ok" role="status"><?= esc($m) ?></p><?php endif ?>
    <?php if ($m = session('error')): ?><p class="flash bad" role="alert"><?= esc($m) ?></p><?php endif ?>
    <?php if ($errors = session('errors')): ?>
        <div class="flash bad" role="alert"><ul><?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach ?></ul></div>
    <?php endif ?>
    <?= $this->renderSection('content') ?>
</main>
</body>
</html>
