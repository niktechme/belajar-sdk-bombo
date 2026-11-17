<?php
/**
 * Dasbor Guru.
 *
 * @var string $pageTitle
 * @var string $namaGuru
 * @var array  $statistik
 */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Dasbor Guru
<?= $this->endSection() ?>

<?= $this->section('subtitle') ?>
<div class="small text-muted">Selamat datang, <?= esc($namaGuru) ?>. Kelola materi, bank soal, dan kuis pada mapel serta kelas yang diampu.</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row">
    <div class="col-12 col-lg-3 col-md-6">
        <div class="info-box">
            <span class="info-box-icon bg-primary"><i class="fas fa-book-open"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Materi</span>
                <span class="info-box-number"><?= esc($statistik['totalMateri']) ?></span>
                <span class="info-box-text"><?= esc($statistik['materiTerbit']) ?> terbit</span>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-3 col-md-6">
        <div class="info-box">
            <span class="info-box-icon bg-success"><i class="fas fa-question-circle"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Bank Soal</span>
                <span class="info-box-number"><?= esc($statistik['totalSoal']) ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-3 col-md-6">
        <div class="info-box">
            <span class="info-box-icon bg-warning"><i class="fas fa-clipboard-check"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Kuis</span>
                <span class="info-box-number"><?= esc($statistik['totalKuis']) ?></span>
                <span class="info-box-text"><?= esc($statistik['kuisAktif']) ?> aktif</span>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-3 col-md-6">
        <div class="info-box">
            <span class="info-box-icon bg-info"><i class="fas fa-users"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Siswa Terdaftar</span>
                <span class="info-box-number"><?= esc($statistik['totalSiswa']) ?></span>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12 col-lg-6">
        <div class="card card-outline card-primary h-100">
            <div class="card-body text-center py-4">
                <i class="fas fa-book-open dashboard-icon text-primary"></i>
                <h3 class="h6 mt-2">Materi Pembelajaran</h3>
                <p class="text-muted small">
                    Kelola materi, lampiran, dan video pembelajaran pada mapel serta kelas yang diampu.
                </p>
                <a href="<?= esc(route_to('guru.materi')) ?>" class="btn btn-primary btn-sm">
                    <i class="fas fa-book-open mr-1"></i> Buka Materi
                </a>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="card card-outline card-warning h-100">
            <div class="card-body text-center py-4">
                <i class="fas fa-chart-line dashboard-icon text-warning"></i>
                <h3 class="h6 mt-2">Efektivitas Belajar</h3>
                <p class="text-muted small">
                    Rekap nilai pre-test dan post-test, N-Gain, ketuntasan, serta ekspor laporan.
                </p>
                <a href="<?= esc(route_to('guru.efektivitas')) ?>" class="btn btn-warning btn-sm">
                    <i class="fas fa-chart-bar mr-1"></i> Buka Laporan
                </a>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
