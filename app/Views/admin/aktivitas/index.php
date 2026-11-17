<?php
/**
 * Laporan aktivitas belajar untuk administrator.
 *
 * @var string $pageTitle
 * @var array  $aktivitas
 * @var array  $ringkasan
 * @var array  $kelas
 * @var array  $siswa
 * @var array  $materi
 * @var array  $filter
 */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
<?= esc($pageTitle) ?>
<?= $this->endSection() ?>

<?= $this->section('subtitle') ?>
<div class="small text-muted">Data aktivitas belajar seluruh siswa pada semua kelas.</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?= view('components/aktivitas/laporan', [
    'aktivitas'  => $aktivitas,
    'ringkasan'  => $ringkasan,
    'kelas'      => $kelas,
    'siswa'      => $siswa,
    'materi'     => $materi,
    'filter'     => $filter,
    'urlFilter'  => route_to('admin.aktivitas'),
    'urlEkspor'  => route_to('admin.aktivitas.ekspor'),
    'judul'      => 'Aktivitas Belajar Siswa (Seluruh Kelas)',
]) ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    $(function () {
        eBelajar.dataTable('#tableAktivitas', {
            order: [[1, 'desc']],
            columnDefs: [{ targets: 0, orderable: false, searchable: false }]
        });
    });
</script>
<?= $this->endSection() ?>
