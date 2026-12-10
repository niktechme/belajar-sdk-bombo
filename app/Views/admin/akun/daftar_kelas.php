<?php
/**
 * Pemilihan kelas untuk daftar akun.
 *
 * @var string $pageTitle
 * @var array  $kelas
 */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
<?= esc($pageTitle) ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">Pilih Kelas</h3>
    </div>
    <div class="card-body">
        <p class="text-muted">
            Daftar akun pada setiap kelas dapat ditampilkan di layar, dicetak menjadi berkas PDF,
            atau diunduh dalam format Excel untuk keperluan administrasi sekolah. Pada halaman daftar
            akun per kelas, akun siswa juga dapat dihapus per kelas — baik akun terpilih (dengan
            centang) maupun seluruh akun pada kelas tersebut.
        </p>

        <div class="table-responsive">
            <table class="table table-bordered table-striped mb-0">
                <thead>
                    <tr>
                        <th>Kelas</th>
                        <th class="text-center" style="width: 130px;">Jumlah Akun</th>
                        <th class="text-center" style="width: 320px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($kelas as $item) : ?>
                        <tr>
                            <td>Kelas <?= esc($item['nama']) ?> <small class="text-muted"><?= esc($item['tingkat']) ?></small></td>
                            <td class="text-center"><span class="badge badge-info"><?= esc($item['jumlah_akun'] ?? 0) ?> akun</span></td>
                            <td class="text-center">
                                <a href="<?= route_to('admin.akun.daftarAkun', $item['id']) ?>" class="btn btn-primary btn-sm">
                                    <i class="fas fa-eye mr-1"></i> Tampilkan
                                </a>
                                <a href="<?= route_to('admin.akun.daftarAkun', $item['id']) ?>?format=pdf" class="btn btn-danger btn-sm">
                                    <i class="fas fa-file-pdf mr-1"></i> PDF
                                </a>
                                <a href="<?= route_to('admin.akun.daftarAkun', $item['id']) ?>?format=excel" class="btn btn-success btn-sm">
                                    <i class="fas fa-file-excel mr-1"></i> Excel
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <a href="<?= route_to('admin.akun') ?>" class="btn btn-secondary mt-3">
            <i class="fas fa-arrow-left mr-1"></i> Kembali ke Daftar Akun
        </a>
    </div>
</div>
<?= $this->endSection() ?>
