<?= $this->extend('layout') ?>
<?= $this->section('title') ?>Resume Tailor<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $done = count(array_filter($progress)); $left = array_keys(array_filter($progress, static fn ($v) => ! $v)); ?>
<h1>Hello, <?= esc(session('display_name')) ?></h1>
<div class="modes">
    <section class="mode cloth">
        <h2><a href="<?= base_url('master') ?>">Master data</a></h2>
        <p>Your contact details, work, education, skills, languages and salary expectation. Every resume is cut from these facts.</p>
        <?= view('tape', ['progress' => $progress], ['saveData' => false]) ?>
        <p class="quiet"><?= $done ?> of <?= count($progress) ?> parts filled in<?= $left ? '. Next: ' . esc(lcfirst($left[0])) : '' ?></p>
        <span class="btn" aria-hidden="true"><?= $done ? 'Update master data' : 'Start master data' ?></span>
    </section>
    <section class="mode suit">
        <h2><a href="<?= base_url($jobs ? 'jobs' : 'jobs/new') ?>">Tailor a resume</a></h2>
        <p>Give the link, title, job ID and company of a posting, and get a resume fitted to it.</p>
        <?php if ($jobs): ?>
            <ul class="recent">
                <?php foreach (array_slice($jobs, 0, 3) as $j): ?>
                    <li><a href="<?= base_url('jobs/' . $j['id']) ?>"><?= esc($j['title']) ?></a> <span><?= esc($j['company']) ?></span></li>
                <?php endforeach ?>
            </ul>
        <?php endif ?>
        <span class="btn" aria-hidden="true"><?= $jobs ? 'See all jobs' : 'Add your first job' ?></span>
    </section>
</div>
<?= $this->endSection() ?>
