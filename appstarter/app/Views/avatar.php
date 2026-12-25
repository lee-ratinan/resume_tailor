<?php $url = avatar_url(session('avatar')); ?>
<?php if ($url): ?><img class="avatar" src="<?= esc($url, 'attr') ?>" alt="" width="<?= $size ?>" height="<?= $size ?>">
<?php else: ?><span class="avatar" style="--size: <?= $size ?>px" aria-hidden="true"><?= esc(mb_strtoupper(mb_substr((string) session('display_name'), 0, 1))) ?></span><?php endif ?>
