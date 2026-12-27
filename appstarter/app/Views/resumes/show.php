<?php
$c = $r['contact'];
$bare = static fn (string $url) => rtrim(preg_replace('#^https?://(www\.)?#', '', $url), '/');
?>
<?= $this->extend('layout') ?>
<?= $this->section('title') ?><?= esc("{$c['full_name']} - {$job['title']} - {$job['company']}") ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<p class="no-print"><a href="<?= base_url('jobs/' . $job['id']) ?>">Back to <?= esc($job['title']) ?>, <?= esc($job['company']) ?></a></p>
<div class="fitting">
    <article class="sheet">
        <header>
            <h1><?= esc($c['full_name']) ?></h1>
            <p class="headline"><?= esc($r['headline']) ?></p>
            <ul class="contact">
                <?php foreach (['location', 'phone'] as $k): if (! empty($c[$k])): ?><li><?= esc($c[$k]) ?></li><?php endif; endforeach ?>
                <?php if (! empty($c['email'])): ?><li><a href="mailto:<?= esc($c['email'], 'attr') ?>"><?= esc($c['email']) ?></a></li><?php endif ?>
                <?php foreach (['linkedin', 'github', 'website'] as $k): if (! empty($c[$k])): ?><li><a href="<?= esc($c[$k], 'attr') ?>"><?= esc($bare($c[$k])) ?></a></li><?php endif; endforeach ?>
            </ul>
        </header>
        <?php if ($r['summary']): ?><section><h2>Summary</h2><p><?= esc($r['summary']) ?></p></section><?php endif ?>
        <?php foreach (['experience' => ['Experience', 'job_title', 'company'], 'projects' => ['Projects', 'name', 'role']] as $key => [$label, $title, $sub]): if ($r[$key]): ?>
            <section><h2><?= $label ?></h2>
                <?php foreach ($r[$key] as $e): ?>
                    <div class="item">
                        <div class="item-head"><h3><?= esc($e[$title]) ?></h3><span><?= date_range($e) ?></span></div>
                        <?php $line = implode(', ', array_filter([$e[$sub], $e['location'] ?? null, isset($e['url']) ? $bare($e['url']) : null])); if ($line): ?><p class="where"><?= esc($line) ?></p><?php endif ?>
                        <?php if ($e['bullets']): ?><ul><?php foreach ($e['bullets'] as $b): ?><li><?= esc($b) ?></li><?php endforeach ?></ul><?php endif ?>
                    </div>
                <?php endforeach ?>
            </section>
        <?php endif; endforeach ?>
        <?php if ($r['skills']): ?>
            <section><h2>Skills</h2>
                <?php foreach ($r['skills'] as $group => $names): ?><p><?php if ($group !== ''): ?><strong><?= esc($group) ?>:</strong> <?php endif ?><?= esc(implode(', ', $names)) ?></p><?php endforeach ?>
            </section>
        <?php endif ?>
        <?php if ($r['education']): ?>
            <section><h2>Education</h2>
                <?php foreach ($r['education'] as $e): ?>
                    <div class="item">
                        <div class="item-head"><h3><?= esc(implode(', ', array_filter([$e['degree'], $e['field']]))) ?></h3><span><?= date_range($e) ?></span></div>
                        <p class="where"><?= esc(implode(', ', array_filter([$e['institution'], $e['location'], $e['grade']]))) ?></p>
                        <?php if ($e['details']): ?><p><?= nl2br(esc($e['details'])) ?></p><?php endif ?>
                    </div>
                <?php endforeach ?>
            </section>
        <?php endif ?>
        <?php if ($r['certifications']): ?>
            <section><h2>Certifications</h2><?php foreach ($r['certifications'] as $e): ?><p><?= esc(implode(', ', array_filter([$e['name'], $e['issuer'], month_label($e['start_date'])]))) ?></p><?php endforeach ?></section>
        <?php endif ?>
        <?php if ($r['languages']): ?>
            <section><h2>Languages</h2><p><?= esc(implode(', ', array_map(static fn ($l) => $l['name'] . ' (' . implode(', ', array_filter([strtolower($l['proficiency']), $l['certificate']])) . ')', $r['languages']))) ?></p></section>
        <?php endif ?>
    </article>
    <aside class="fit no-print">
        <button type="button" class="btn" data-print>Print or save as PDF</button>
        <p class="hint">Read it through before you send it. Employers, titles, dates and degrees come straight from your master data. The headline, summary and bullet points were worded by AI.</p>
        <?php if ($r['fit']['gaps']): ?><h2>Not shown in your master data</h2><ul><?php foreach ($r['fit']['gaps'] as $g): ?><li><?= esc($g) ?></li><?php endforeach ?></ul>
            <p class="hint">If you do have one of these, <a href="<?= base_url('master') ?>">add it to your master data</a> and tailor again.</p><?php endif ?>
        <?php if ($r['fit']['practical']): ?><h2>Check before applying</h2><ul><?php foreach ($r['fit']['practical'] as $g): ?><li><?= esc($g) ?></li><?php endforeach ?></ul><?php endif ?>
        <?php if ($r['fit']['matches']): ?><h2>Where you match</h2><dl><?php foreach ($r['fit']['matches'] as $m): ?><dt><?= esc($m['requirement']) ?></dt><dd><?= esc($m['evidence']) ?></dd><?php endforeach ?></dl><?php endif ?>
        <p class="hint">Written by <?= esc(App\Libraries\AiModels::label($r['model'])) ?>.<?php if (! empty($r['usage']['input'])): ?> Sent <?= number_format($r['usage']['input']) ?> tokens (<?= number_format($r['usage']['cached']) ?> from the cache), received <?= number_format($r['usage']['output']) ?>.<?php endif ?></p>
        <form method="post" action="<?= base_url("resumes/{$resume['id']}/delete") ?>" data-confirm="Delete this version of the resume? This cannot be undone."><?= csrf_field() ?><button class="link danger">Delete this version</button></form>
    </aside>
</div>
<?= $this->endSection() ?>
