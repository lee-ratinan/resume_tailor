<?php $done = count(array_filter($progress)); $all = count($progress); ?>
<div class="tape" role="img" aria-label="<?= $done ?> of <?= $all ?> parts filled in" style="--all: <?= $all ?>; --done: <?= $done ?>">
    <span class="tape-fill"></span>
</div>
