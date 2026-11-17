<?php
/**
 * Halaman pemberitahuan saat hasil kuis belum boleh ditampilkan.
 *
 * @var string $pageTitle
 * @var array  $kuis
 * @var string $alasan
 */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Hasil Belum Ditampilkan
<?= $this->endSection() ?>

<?= $this->section('subtitle') ?>
<div class="small text-muted"><?= esc($kuis['judul']) ?></div>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= route_to('siswa.kuis') ?>" class="btn btn-secondary btn-sm">
    <i class="fas fa-arrow-left mr-1"></i> Daftar Kuis
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-6">
        <div class="card card-outline card-warning">
            <div class="card-body text-center py-5">
                <i class="fas fa-lock empty-state-icon text-warning"></i>
                <h2 class="h5 font-weight-bold mt-3 mb-2">Hasil Belum Dapat Ditampilkan</h2>
                <p class="text-muted mb-4"><?= esc($alasan) ?></p>
                <a href="<?= route_to('siswa.kuis') ?>" class="btn btn-primary">
                    <i class="fas fa-list mr-1"></i> Kembali ke Daftar Kuis
                </a>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
