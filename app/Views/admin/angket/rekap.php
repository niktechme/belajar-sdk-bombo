<?php
/**
 * Rekap kelayakan angket (admin).
 *
 * @var string $pageTitle
 * @var array  $rekap
 * @var string $urlExcel
 * @var string $urlPdf
 */
$kategori = $rekap['kategori'];
$labelKategori = $kategori['nama'] ?? 'Belum dinilai';
$interpretasi = (is_array($rekap['interpretasi'] ?? null)) ? $rekap['interpretasi'] : [];
$fokus         = (string) ($interpretasi['fokus'] ?? '');
$teks          = (string) ($interpretasi['teks'] ?? (is_array($kategori) ? ($kategori['keterangan'] ?? '') : ''));
$namaKategori = (string) ($kategori['nama'] ?? '');
$warnaKategori = static function (?array $data): string {
    $nama = strtolower((string) ($data['nama'] ?? ''));

    if (str_contains($nama, 'sangat')) {
        return 'success';
    }

    if (str_contains($nama, 'cukup')) {
        return 'warning';
    }

    if (str_contains($nama, 'kurang') || str_contains($nama, 'tidak')) {
        return 'danger';
    }

    return 'info';
};

$warnaBar = static function (float $persentase): string {
    if ($persentase >= 81) {
        return 'bg-success';
    }

    if ($persentase >= 61) {
        return 'bg-info';
    }

    if ($persentase >= 41) {
        return 'bg-warning';
    }

    return 'bg-danger';
};

$format = static fn ($nilai, int $desimal = 2): string => number_format((float) $nilai, $desimal, ',', '.');
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Rekap Kelayakan Angket
<?= $this->endSection() ?>

<?= $this->section('subtitle') ?>
<div class="small text-muted">
    <?= esc($rekap['angket']['kode']) ?> &mdash; <?= esc($rekap['angket']['judul']) ?>
    (<?= esc($rekap['label_kelompok']) ?>)
</div>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= esc($urlExcel) ?>" class="btn btn-success btn-sm mr-1">
    <i class="fas fa-file-excel mr-1"></i> Excel
</a>
<a href="<?= esc($urlPdf) ?>" class="btn btn-danger btn-sm mr-1">
    <i class="fas fa-file-pdf mr-1"></i> PDF
</a>
<a href="<?= route_to('admin.angket') ?>" class="btn btn-secondary btn-sm">
    <i class="fas fa-arrow-left mr-1"></i> Kembali
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row">
    <div class="col-12 col-lg-3 col-md-6">
        <div class="info-box">
            <span class="info-box-icon bg-primary"><i class="fas fa-users"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Jumlah Responden</span>
                <span class="info-box-number"><?= esc($rekap['jumlah_responden']) ?></span>
                <span class="info-box-text"><?= esc($rekap['label_kelompok']) ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-3 col-md-6">
        <div class="info-box">
            <span class="info-box-icon bg-secondary"><i class="fas fa-star-half-alt"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Skor Aktual / Ideal</span>
                <span class="info-box-number"><?= esc($format($rekap['total_aktual'], 0)) ?> / <?= esc($format($rekap['total_ideal'], 0)) ?></span>
                <span class="info-box-text">Seluruh responden</span>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-3 col-md-6">
        <div class="info-box">
            <span class="info-box-icon bg-info"><i class="fas fa-percentage"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Persentase Kelayakan</span>
                <span class="info-box-number"><?= esc($format($rekap['persentase'])) ?>%</span>
                <span class="info-box-text">Rata-rata responden <?= esc($format($rekap['rata_persentase'])) ?>%</span>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-3 col-md-6">
        <div class="info-box">
            <span class="info-box-icon bg-<?= esc($warnaKategori($kategori)) ?>"><i class="fas fa-award"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Kategori</span>
                <span class="info-box-number"><?= esc($labelKategori) ?></span>
                <span class="info-box-text"><?= esc($teks ?: ($kategori['keterangan'] ?? 'Belum ada responden')) ?></span>
            </div>
        </div>
    </div>
</div>

<?php if ($kategori !== null) : ?>
    <div class="alert alert-<?= esc($warnaKategori($kategori)) ?>">
        <i class="fas fa-award mr-1"></i>
        <strong><?= esc($namaKategori) ?>.</strong> <?= esc($teks) ?>
    </div>
    <div class="alert alert-light border">
        <i class="fas fa-bullseye mr-1"></i>
        <strong>Fokus penilaian:</strong> <?= esc($fokus) ?>.
    </div>
<?php endif; ?>

<?php if ($rekap['jumlah_responden'] === 0) : ?>
    <div class="card">
        <div class="card-body">
            <?= view('components/empty_state', [
                'message' => 'Angket ini belum memiliki responden. Aktifkan angket agar penilai dapat mengisinya.',
                'icon'    => 'fas fa-clipboard-list',
            ]) ?>
        </div>
    </div>
<?php else : ?>
    <div class="row">
        <div class="col-12 col-lg-7">
            <div class="card card-outline card-primary">
                <div class="card-header">
                    <h3 class="card-title">Persentase per Aspek</h3>
                </div>
                <div class="card-body">
                    <canvas id="grafikAspekKelayakan" height="170"></canvas>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-5">
            <div class="card card-outline card-info h-100">
                <div class="card-header">
                    <h3 class="card-title">Rincian Aspek</h3>
                </div>
                <div class="card-body">
                    <?php foreach ($rekap['aspek'] as $item) : ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <span class="small font-weight-bold"><?= esc($item['aspek']['nama_aspek']) ?></span>
                                <span class="small"><?= esc($format($item['persentase'])) ?>%</span>
                            </div>
                            <div class="progress progress-sm">
                                <div class="progress-bar <?= esc($warnaBar($item['persentase'])) ?>" role="progressbar"
                                     style="width: <?= esc(min(100, max(0, $item['persentase']))) ?>%"
                                     aria-valuenow="<?= esc($item['persentase']) ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <div class="small text-muted">
                                <?= esc($format($item['total_aktual'], 0)) ?> / <?= esc($format($item['total_ideal'], 0)) ?>
                                &middot; <?= esc($item['kategori']['nama'] ?? 'Belum dinilai') ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="card card-outline card-success">
        <div class="card-header">
            <h3 class="card-title">Rekap Responden</h3>
            <div class="card-tools">
                <span class="badge badge-success"><?= esc($rekap['jumlah_responden']) ?> responden</span>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="tableRespondenKelayakan" class="table table-bordered table-striped" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Responden</th>
                            <th>Kelompok</th>
                            <th>Tanggal</th>
                            <th>Skor Aktual</th>
                            <th>Skor Ideal</th>
                            <th>Persentase</th>
                            <th>Kategori</th>
                            <th>Interpretasi</th>
                            <th>Saran</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rekap['baris'] as $no => $item) : ?>
                            <tr>
                                <td><?= $no + 1 ?></td>
                                <td><?= esc($item['nama_tampil']) ?></td>
                                <td><?= esc(\App\Services\KelayakanService::LABEL_KELOMPOK[$item['kelompok']] ?? $item['kelompok']) ?></td>
                                <td><?= esc($item['tanggal'] ?? '-') ?></td>
                                <td><?= esc($format($item['total_aktual'], 0)) ?></td>
                                <td><?= esc($format($item['total_ideal'], 0)) ?></td>
                                <td><strong><?= esc($format($item['persentase'])) ?>%</strong></td>
                                <td>
                                    <span class="badge badge-<?= esc($warnaKategori($item['kategori'])) ?>">
                                        <?= esc($item['kategori']['nama'] ?? '-') ?>
                                    </span>
                                </td>
                                <td><small><?= esc($item['interpretasi']['teks'] ?? $item['kategori']['keterangan'] ?? '-') ?></small></td>
                                <td><small><?= esc($item['saran'] ?: '-') ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card card-outline card-secondary collapsed-card">
        <div class="card-header">
            <h3 class="card-title">Rekap per Butir</h3>
            <div class="card-tools">
                <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-plus"></i></button>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Butir Pernyataan</th>
                            <th class="text-center">Dijawab</th>
                            <th class="text-center">Rata Skor</th>
                            <th class="text-center">Aktual</th>
                            <th class="text-center">Ideal</th>
                            <th class="text-center">Persentase</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rekap['butir'] as $no => $item) : ?>
                            <tr>
                                <td><?= $no + 1 ?></td>
                                <td><?= esc($item['item']['pertanyaan']) ?></td>
                                <td class="text-center"><?= esc($item['jumlah_jawab']) ?></td>
                                <td class="text-center"><?= esc($format($item['rata_skor'])) ?></td>
                                <td class="text-center"><?= esc($format($item['total_aktual'], 0)) ?></td>
                                <td class="text-center"><?= esc($format($item['total_ideal'], 0)) ?></td>
                                <td class="text-center"><?= esc($format($item['persentase'])) ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?php if ($rekap['jumlah_responden'] > 0) : ?>
<script>
    $(function () {
        if ($('#tableRespondenKelayakan').length) {
            eBelajar.dataTable('#tableRespondenKelayakan', {
                order: [[0, 'asc']],
                columnDefs: [{ targets: 0, orderable: false, searchable: false }]
            });
        }

        var labelAspek  = <?= json_encode(array_map(static fn ($item): string => (string) $item['aspek']['nama_aspek'], $rekap['aspek']), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        var nilaiAspek  = <?= json_encode(array_map(static fn ($item): float => (float) $item['persentase'], $rekap['aspek']), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

        new Chart(document.getElementById('grafikAspekKelayakan'), {
            type: 'bar',
            data: {
                labels: labelAspek,
                datasets: [{
                    label: 'Persentase (%)',
                    data: nilaiAspek,
                    backgroundColor: '#1e6fd9',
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
    });
</script>
<?php endif; ?>
<?= $this->endSection() ?>
