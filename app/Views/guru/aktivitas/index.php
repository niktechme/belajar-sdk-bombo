<?php
/**
 * Laporan aktivitas belajar untuk guru.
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
<div class="small text-muted">Data aktivitas belajar siswa pada kelas yang Anda ampu.</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?= view('components/aktivitas/laporan', [
    'aktivitas'  => $aktivitas,
    'ringkasan'  => $ringkasan,
    'kelas'      => $kelas,
    'siswa'      => $siswa,
    'materi'     => $materi,
    'filter'     => $filter,
    'urlFilter'  => route_to('guru.aktivitas'),
    'urlEkspor'  => route_to('guru.aktivitas.ekspor'),
    'judul'      => 'Aktivitas Belajar Siswa',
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
