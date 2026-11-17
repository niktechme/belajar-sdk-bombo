<?php
/**
 * Dasbor Siswa.
 *
 * @var string     $pageTitle
 * @var string     $namaSiswa
 * @var array      $statistik
 * @var array|null $percobaanTerakhir
 */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Halo, <?= esc($namaSiswa) ?>!
<?= $this->endSection() ?>

<?= $this->section('subtitle') ?>
<div class="small text-muted">Ayo belajar dengan gembira di SD Katolik Bombo.</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="student-hero mb-4">
    <div class="row align-items-center">
        <div class="col-12 col-md-8">
            <h2 class="h4 font-weight-bold mb-1">Siap Belajar Hari Ini?</h2>
            <p class="mb-0">Pilih salah satu kegiatan di bawah ini untuk memulai.</p>
        </div>
        <div class="col-12 col-md-4 text-center text-md-right">
            <i class="fas fa-graduation-cap student-hero-icon"></i>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12 col-md-6 col-xl-3 mb-3">
        <a href="<?= route_to('siswa.materi') ?>" class="student-menu-card student-menu-card-blue text-decoration-none">
            <i class="fas fa-book-open"></i>
            <span class="student-menu-title">Materi Belajar</span>
            <span class="student-menu-desc"><?= esc($statistik['totalMateri']) ?> materi tersedia</span>
        </a>
    </div>
    <div class="col-12 col-md-6 col-xl-3 mb-3">
        <a href="<?= route_to('siswa.kuis') ?>?jenis=latihan" class="student-menu-card student-menu-card-green text-decoration-none">
            <i class="fas fa-pen-alt"></i>
            <span class="student-menu-title">Latihan</span>
            <span class="student-menu-desc"><?= esc($statistik['totalKuis']) ?> kuis tersedia</span>
        </a>
    </div>
    <div class="col-12 col-md-6 col-xl-3 mb-3">
        <a href="<?= route_to('siswa.kuis') ?>?jenis=pre_test" class="student-menu-card student-menu-card-orange text-decoration-none">
            <i class="fas fa-flag-checkered"></i>
            <span class="student-menu-title">Pre-Test</span>
            <span class="student-menu-desc">Uji kemampuan awal</span>
        </a>
    </div>
    <div class="col-12 col-md-6 col-xl-3 mb-3">
        <a href="<?= route_to('siswa.kuis') ?>?jenis=post_test" class="student-menu-card student-menu-card-purple text-decoration-none">
            <i class="fas fa-trophy"></i>
            <span class="student-menu-title">Post-Test</span>
            <span class="student-menu-desc">Buktikan hasil belajar</span>
        </a>
    </div>
</div>

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-star text-warning mr-1"></i> Nilai Saya</h3>
    </div>
    <div class="card-body">
        <?php if ($percobaanTerakhir === null) : ?>
            <p class="mb-0 text-muted">
                Belum ada latihan yang kamu kerjakan. Yuk, mulai dari materi belajar di atas!
            </p>
        <?php else : ?>
            <div class="d-flex flex-wrap align-items-center">
                <div class="mr-4">
                    <span class="text-muted small">Kuis terakhir</span>
                    <h4 class="mb-0"><?= esc($percobaanTerakhir['judul']) ?></h4>
                    <small class="text-muted"><?= esc($percobaanTerakhir['jenis']) ?></small>
                </div>
                <div class="student-score-box">
                    <span class="student-score"><?= esc(number_format((float) $percobaanTerakhir['nilai'], 0, ',', '.')) ?></span>
                    <span class="text-muted small">nilai</span>
                </div>
            </div>
        <?php endif; ?>
        <p class="mb-0 text-muted small mt-3">
            Sudah dikerjakan <strong><?= esc($statistik['totalDikerjakan']) ?></strong> latihan.
        </p>
    </div>
</div>
<?= $this->endSection() ?>
