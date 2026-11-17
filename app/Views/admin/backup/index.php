<?php
/**
 * Cadangan basis data (Modul I).
 *
 * @var string $pageTitle
 * @var array  $daftar
 * @var int    $totalUkuran
 * @var string $folder
 */
$formatUkuran = static function (int $ukuran): string {
    if ($ukuran < 1024) {
        return $ukuran . ' B';
    }

    if ($ukuran < 1048576) {
        return number_format($ukuran / 1024, 1, ',', '.') . ' KB';
    }

    return number_format($ukuran / 1048576, 2, ',', '.') . ' MB';
};
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Cadangan Basis Data
<?= $this->endSection() ?>

<?= $this->section('subtitle') ?>
<div class="small text-muted">Buat, unduh, dan hapus berkas cadangan basis data aplikasi.</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="alert alert-info">
    <h5 class="mb-1"><i class="fas fa-info-circle mr-1"></i> Pemulihan dilakukan secara manual</h5>
    <p class="mb-0 small">
        Berkas cadangan disimpan di <code>writable/backups</code> (di luar folder publik) dan dapat diunduh
        melalui halaman ini. Untuk memulihkan data, impor berkas <code>.sql</code> tersebut melalui phpMyAdmin
        atau perintah <code>mysql</code> pada server. Pemulihan tidak disediakan di antarmuka agar data aktif
        tidak terhapus tanpa sengaja.
    </p>
</div>

<div class="row">
    <div class="col-lg-4 col-md-6">
        <div class="info-box">
            <span class="info-box-icon bg-primary"><i class="fas fa-database"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Jumlah Cadangan</span>
                <span class="info-box-number"><?= count($daftar) ?></span>
            </div>
        </div>
    </div>
    <div class="col-lg-4 col-md-6">
        <div class="info-box">
            <span class="info-box-icon bg-success"><i class="fas fa-hdd"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Total Ukuran</span>
                <span class="info-box-number"><?= esc($formatUkuran((int) $totalUkuran)) ?></span>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="info-box">
            <span class="info-box-icon bg-secondary"><i class="fas fa-folder-open"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Folder Penyimpanan</span>
                <span class="info-box-number" style="font-size: .9rem;">writable/backups</span>
            </div>
        </div>
    </div>
</div>

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">Riwayat Cadangan</h3>
        <div class="card-tools">
            <form action="<?= route_to('admin.backup.buat') ?>" method="post" class="d-inline" data-aksi="simpan">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus mr-1"></i> Buat Cadangan Sekarang
                </button>
            </form>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped mb-0">
                <thead>
                    <tr>
                        <th style="width: 60px;">No</th>
                        <th>Nama Berkas</th>
                        <th>Ukuran</th>
                        <th>Dibuat</th>
                        <th>Dibuat Oleh</th>
                        <th>Status Berkas</th>
                        <th class="text-center" style="width: 150px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($daftar === []) : ?>
                        <tr><td colspan="7" class="text-center text-muted">Belum ada cadangan basis data.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($daftar as $no => $item) : ?>
                        <tr>
                            <td><?= $no + 1 ?></td>
                            <td><code><?= esc($item['nama_file']) ?></code></td>
                            <td><?= esc($formatUkuran((int) $item['ukuran'])) ?></td>
                            <td>
                                <?= esc($item['created_at'] !== null ? date('d/m/Y H:i', strtotime((string) $item['created_at'])) : '-') ?>
                            </td>
                            <td><?= esc($item['pembuat_nama']) ?></td>
                            <td>
                                <?php if (! empty($item['ada_berkas'])) : ?>
                                    <span class="badge badge-success">Tersedia</span>
                                <?php else : ?>
                                    <span class="badge badge-danger">Berkas hilang</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if (! empty($item['ada_berkas'])) : ?>
                                    <a href="<?= route_to('admin.backup.unduh', $item['id']) ?>" class="btn btn-info btn-sm" title="Unduh">
                                        <i class="fas fa-download"></i>
                                    </a>
                                <?php endif; ?>
                                <form action="<?= route_to('admin.backup.hapus', $item['id']) ?>" method="post"
                                      class="d-inline" data-aksi="hapus" data-konfirmasi="cadangan <?= esc($item['nama_file']) ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-danger btn-sm" title="Hapus">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
