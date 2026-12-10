<?php
/**
 * Hasil pengisian angket milik penilai.
 *
 * @var string $pageTitle
 * @var array  $hasil
 * @var string $dasarRoute
 */
$dasarRoute    = $dasarRoute ?? 'penilai.angket';
$kategori      = $hasil['kategori'];
$interpretasi  = (is_array($hasil['interpretasi'] ?? null)) ? $hasil['interpretasi'] : [];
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
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Hasil Angket Kelayakan
<?= $this->endSection() ?>

<?= $this->section('subtitle') ?>
<div class="small text-muted">
    <?= esc($hasil['angket']['kode']) ?> &mdash; <?= esc($hasil['angket']['judul']) ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= route_to($dasarRoute) ?>" class="btn btn-secondary btn-sm">
    <i class="fas fa-arrow-left mr-1"></i> Kembali
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row">
    <div class="col-12 col-lg-4 col-md-6">
        <div class="info-box">
            <span class="info-box-icon bg-primary"><i class="fas fa-user"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Responden</span>
                <span class="info-box-number" style="font-size: 1.1rem;"><?= esc($hasil['nama_tampil']) ?></span>
                <span class="info-box-text"><?= esc($hasil['responden']['tanggal_mengisi'] ?? '-') ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-4 col-md-6">
        <div class="info-box">
            <span class="info-box-icon bg-secondary"><i class="fas fa-star"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Skor Aktual / Ideal</span>
                <span class="info-box-number">
                    <?= esc(number_format((float) $hasil['total_aktual'], 0, ',', '.')) ?> /
                    <?= esc(number_format((float) $hasil['total_ideal'], 0, ',', '.')) ?>
                </span>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-4 col-md-6">
        <div class="info-box">
            <span class="info-box-icon bg-<?= esc($warnaKategori($kategori)) ?>"><i class="fas fa-award"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Persentase Kelayakan</span>
                <span class="info-box-number"><?= esc(number_format((float) $hasil['persentase'], 2, ',', '.')) ?>%</span>
                <span class="info-box-text"><?= esc($kategori['nama'] ?? 'Belum dinilai') ?></span>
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

<?php foreach ($hasil['aspek'] as $nomorAspek => $barisAspek) : ?>
    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title"><?= $nomorAspek + 1 ?>. <?= esc($barisAspek['aspek']['nama_aspek']) ?></h3>
            <div class="card-tools">
                <span class="badge badge-<?= esc($warnaKategori($barisAspek['kategori'])) ?>">
                    <?= esc($barisAspek['kategori']['nama'] ?? '-') ?>
                </span>
            </div>
        </div>
        <div class="card-body">
            <div class="d-flex justify-content-between small">
                <span><?= esc(number_format((float) $barisAspek['total_aktual'], 0, ',', '.')) ?> / <?= esc(number_format((float) $barisAspek['total_ideal'], 0, ',', '.')) ?></span>
                <strong><?= esc(number_format((float) $barisAspek['persentase'], 2, ',', '.')) ?>%</strong>
            </div>
            <div class="progress progress-sm mb-3">
                <div class="progress-bar <?= esc($warnaBar($barisAspek['persentase'])) ?>" role="progressbar"
                     style="width: <?= esc(min(100, max(0, $barisAspek['persentase']))) ?>%"
                     aria-valuenow="<?= esc($barisAspek['persentase']) ?>" aria-valuemin="0" aria-valuemax="100"></div>
            </div>

            <?php if (! empty($barisAspek['aspek']['deskripsi'])) : ?>
                <p class="text-muted small"><?= esc($barisAspek['aspek']['deskripsi']) ?></p>
            <?php endif; ?>

            <div class="table-responsive">
                <table class="table table-bordered table-sm mb-0">
                    <thead>
                        <tr>
                            <th style="width: 45px;">No</th>
                            <th>Pernyataan</th>
                            <th class="text-center" style="width: 100px;">Skor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($barisAspek['butir'] as $nomorButir => $butir) : ?>
                            <tr>
                                <td><?= $nomorButir + 1 ?></td>
                                <td><?= esc($butir['item']['pertanyaan']) ?></td>
                                <td class="text-center">
                                    <span class="badge badge-primary"><?= esc($butir['skor'] ?? '-') ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<div class="card card-outline card-secondary">
    <div class="card-header">
        <h3 class="card-title">Saran dan Masukan</h3>
    </div>
    <div class="card-body">
        <p class="mb-0"><?= nl2br(esc($hasil['responden']['saran'] ?: 'Tidak ada saran.')) ?></p>
    </div>
</div>
<?= $this->endSection() ?>
