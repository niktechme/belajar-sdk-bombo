<?php
/**
 * Daftar angket penilai dan riwayat pengisian.
 *
 * @var string $pageTitle
 * @var array  $daftar
 * @var array  $riwayat
 * @var string $dasarRoute
 */
$dasarRoute = $dasarRoute ?? 'penilai.angket';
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
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Angket Kelayakan
<?= $this->endSection() ?>

<?= $this->section('subtitle') ?>
<div class="small text-muted">Isi angket validasi sesuai kelompok responden Anda, lalu lihat hasil penilaian Anda.</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">Angket Aktif</h3>
        <div class="card-tools">
            <span class="badge badge-primary"><?= esc(count($daftar)) ?> angket</span>
        </div>
    </div>
    <div class="card-body">
        <?php if ($daftar === []) : ?>
            <?= view('components/empty_state', [
                'message' => 'Belum ada angket aktif untuk kelompok ahli materi atau ahli media.',
                'icon'    => 'fas fa-clipboard-list',
            ]) ?>
        <?php else : ?>
            <div class="row">
                <?php foreach ($daftar as $item) : ?>
                    <div class="col-12 col-lg-6">
                        <div class="card card-body border h-100">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <span class="badge badge-secondary"><?= esc($item['kode']) ?></span>
                                    <span class="badge badge-light">
                                        <?= esc(\App\Services\KelayakanService::LABEL_KELOMPOK[$item['kelompok_responden']] ?? $item['kelompok_responden']) ?>
                                    </span>
                                </div>
                                <?php if ($item['sudah_diisi']) : ?>
                                    <span class="badge badge-success">Sudah diisi</span>
                                <?php else : ?>
                                    <span class="badge badge-warning">Belum diisi</span>
                                <?php endif; ?>
                            </div>
                            <h3 class="h6 mt-2 mb-1"><?= esc($item['judul']) ?></h3>
                            <p class="text-muted small mb-3"><?= esc($item['deskripsi'] ?: 'Tanpa deskripsi.') ?></p>

                            <?php if ($item['sudah_diisi']) : ?>
                                <div class="mt-auto">
                                    <div class="small text-muted mb-2">
                                        Persentase kelayakan: <strong><?= esc(number_format((float) $item['persentase'], 2, ',', '.')) ?>%</strong>
                                    </div>
                                    <a href="<?= route_to($dasarRoute . '.hasil', $item['id']) ?>" class="btn btn-info btn-sm">
                                        <i class="fas fa-eye mr-1"></i> Lihat Hasil
                                    </a>
                                </div>
                            <?php else : ?>
                                <div class="mt-auto">
                                    <a href="<?= route_to($dasarRoute . '.isi', $item['id']) ?>" class="btn btn-primary btn-sm">
                                        <i class="fas fa-pen mr-1"></i> Isi Angket
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card card-outline card-info">
    <div class="card-header">
        <h3 class="card-title">Riwayat Pengisian</h3>
    </div>
    <div class="card-body">
        <?php if ($riwayat === []) : ?>
            <p class="text-muted mb-0">Anda belum pernah mengisi angket.</p>
        <?php else : ?>
            <div class="table-responsive">
                <table class="table table-bordered table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Angket</th>
                            <th>Kelompok</th>
                            <th>Tanggal</th>
                            <th>Persentase</th>
                            <th>Kategori</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($riwayat as $item) : ?>
                            <tr>
                                <td><span class="badge badge-secondary"><?= esc($item['kode']) ?></span></td>
                                <td><?= esc($item['judul']) ?></td>
                                <td><?= esc($item['label_kelompok']) ?></td>
                                <td><?= esc($item['tanggal_mengisi'] ?? '-') ?></td>
                                <td><strong><?= esc(number_format((float) $item['persentase'], 2, ',', '.')) ?>%</strong></td>
                                <td>
                                    <span class="badge badge-<?= esc($warnaKategori($item['kategori'])) ?>">
                                        <?= esc($item['kategori']['nama'] ?? '-') ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <a href="<?= route_to($dasarRoute . '.hasil', $item['angket_id']) ?>" class="btn btn-info btn-sm">
                                        <i class="fas fa-eye"></i> Hasil
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
