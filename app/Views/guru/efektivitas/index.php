<?php
/**
 * Laporan efektivitas belajar untuk guru.
 *
 * @var string $pageTitle
 * @var array  $laporan
 * @var array  $daftarPasangan
 * @var array  $opsiMapel
 * @var array  $opsiKelas
 * @var array  $filter
 * @var string $urlFilter
 * @var string $urlExcel
 * @var string $urlPdf
 * @var string $judulLaporan
 */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
<?= esc($pageTitle) ?>
<?= $this->endSection() ?>

<?= $this->section('subtitle') ?>
<div class="small text-muted">Rekap nilai pre-test dan post-test, N-Gain, serta ketuntasan pada kuis yang Anda buat.</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?= view('components/efektivitas/laporan', [
    'laporan'        => $laporan,
    'daftarPasangan' => $daftarPasangan,
    'opsiMapel'      => $opsiMapel,
    'opsiKelas'      => $opsiKelas,
    'filter'         => $filter,
    'urlFilter'      => $urlFilter,
    'urlExcel'       => $urlExcel,
    'urlPdf'         => $urlPdf,
    'judulLaporan'   => $judulLaporan,
]) ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?php if ($laporan['pasangan'] !== null) : ?>
<script>
    $(function () {
        if ($('#tableEfektivitas').length) {
            eBelajar.dataTable('#tableEfektivitas', {
                order: [[2, 'asc']],
                columnDefs: [{ targets: 0, orderable: false, searchable: false }]
            });
        }

        var ringkasan = <?= json_encode($laporan['ringkasan'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

        new Chart(document.getElementById('grafikNilaiEfektivitas'), {
            type: 'bar',
            data: {
                labels: ['Rata-rata Pre-Test', 'Rata-rata Post-Test'],
                datasets: [{
                    label: 'Nilai',
                    data: [ringkasan.rataPre, ringkasan.rataPost],
                    backgroundColor: ['#6c757d', '#007bff'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true, max: 100 } },
                plugins: { legend: { display: false } }
            }
        });

        new Chart(document.getElementById('grafikKategoriEfektivitas'), {
            type: 'doughnut',
            data: {
                labels: Object.keys(ringkasan.distribusi),
                datasets: [{
                    data: Object.values(ringkasan.distribusi),
                    backgroundColor: ['#28a745', '#ffc107', '#dc3545']
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
    });
</script>
<?php endif; ?>
<?= $this->endSection() ?>
