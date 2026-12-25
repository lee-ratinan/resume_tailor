<?= $this->extend('layout') ?>
<?= $this->section('title') ?><?= esc($title) ?> - Resume Tailor<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $errors = session('errors') ?? []; $new = $section && ! $row; ?>
<div class="narrow">
    <p><a href="<?= base_url('master') . ($section ? '#' . $section : '') ?>">Back to master data</a></p>
    <h1><?= esc($title) ?></h1>
    <form method="post" action="<?= base_url($action) ?>" class="panel grid" data-guard>
        <?= csrf_field() ?>
        <?php foreach ($fields as $name => $f):
            $value = (string) old($name, $row[$name] ?? '', false);
            $attrs = 'id="' . $name . '" name="' . $name . '"'
                . (! empty($f['required']) ? ' required' : '')
                . (isset($f['auto']) ? ' autocomplete="' . $f['auto'] . '"' : '')
                . (isset($errors[$name]) ? ' aria-invalid="true"' : '')
                . (isset($f['hint']) ? ' aria-describedby="' . $name . '-hint"' : '');
        ?>
            <?php if (isset($f['group'])): ?><h2><?= $f['group'] ?></h2><?php endif ?>
            <div class="field<?= $f['type'] === 'textarea' || isset($f['hint']) && strlen($f['hint']) > 60 ? ' wide' : '' ?>">
                <label for="<?= $name ?>"><?= $f['label'] ?><?php if (! empty($f['required'])): ?> <span>(required)</span><?php endif ?></label>
                <?php if ($f['type'] === 'textarea'): ?>
                    <textarea <?= $attrs ?> rows="<?= $f['rows'] ?? 5 ?>" maxlength="15000"><?= esc($value) ?></textarea>
                <?php elseif ($f['type'] === 'select'): ?>
                    <select <?= $attrs ?>>
                        <option value="">Choose</option>
                        <?php foreach ($f['options'] as $o): ?><option<?= $o === $value ? ' selected' : '' ?>><?= $o ?></option><?php endforeach ?>
                    </select>
                <?php elseif ($f['type'] === 'month'): ?>
                    <input <?= $attrs ?> type="month" value="<?= esc($value, 'attr') ?>" placeholder="YYYY-MM" pattern="[0-9]{4}-[0-9]{2}">
                <?php elseif ($f['type'] === 'number'): ?>
                    <input <?= $attrs ?> type="number" min="0" step="1" value="<?= esc($value, 'attr') ?>">
                <?php else: ?>
                    <input <?= $attrs ?> type="<?= $f['type'] ?>" value="<?= esc($value, 'attr') ?>" maxlength="<?= $f['max'] ?? 200 ?>"<?= $f['type'] === 'url' ? ' placeholder="https://"' : '' ?>>
                <?php endif ?>
                <?php if (isset($f['hint'])): ?><p class="hint" id="<?= $name ?>-hint"><?= $f['hint'] ?></p><?php endif ?>
            </div>
        <?php endforeach ?>
        <div class="actions wide">
            <button class="btn">Save</button>
            <?php if ($new): ?><button class="btn plain" name="again" value="1">Save and add another</button><?php endif ?>
        </div>
    </form>
    <?php if ($section && $row): ?>
        <form method="post" action="<?= base_url($action . '/delete') ?>" data-confirm="Delete this entry from your master data? This cannot be undone."><?= csrf_field() ?><button class="link danger">Delete this entry</button></form>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
