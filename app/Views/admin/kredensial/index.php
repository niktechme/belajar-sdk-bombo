<?php
/**
 * Kredensial akun yang ditampilkan satu kali.
 *
 * @var string $pageTitle
 * @var string $judul
 * @var list<array<string, string>> $daftar
 */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
<?= esc($pageTitle) ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="alert alert-warning">
    <h5 class="mb-1"><i class="fas fa-exclamation-triangle mr-1"></i> Catat kredensial berikut sekarang</h5>
    <p class="mb-0">
        Kata sandi hanya ditampilkan satu kali dan tidak tersimpan di basis data.
        Setelah halaman ini ditutup, kredensial tidak dapat ditampilkan lagi.
        Cetak kartu login agar mudah dibagikan kepada pengguna.
    </p>
</div>

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title"><?= esc($judul) ?></h3>
        <div class="card-tools">
            <span class="badge badge-info"><?= esc(count($daftar)) ?> akun</span>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped mb-0">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama</th>
                        <th>Nama Pengguna</th>
                        <th>Kata Sandi Awal</th>
                        <th>Peran</th>
                        <th>Kelas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar as $no => $akun) : ?>
                        <tr>
                            <td><?= $no + 1 ?></td>
                            <td><?= esc($akun['nama'] !== '' ? $akun['nama'] : '-') ?></td>
                            <td><code><?= esc($akun['username']) ?></code></td>
                            <td><code><?= esc($akun['password']) ?></code></td>
                            <td><?= esc($akun['peran'] !== '' ? ucfirst($akun['peran']) : '-') ?></td>
                            <td><?= esc($akun['kelas'] !== '' ? $akun['kelas'] : '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <hr>

        <div class="d-flex flex-column flex-sm-row">
            <form action="<?= route_to('admin.kredensial.pdf') ?>" method="post" target="_blank" class="mb-2 mb-sm-0 mr-sm-2">
                <?= csrf_field() ?>
                <input type="hidden" name="judul" value="<?= esc($judul, 'attr') ?>">
                <input type="hidden" name="daftar" value="<?= esc(json_encode($daftar, JSON_UNESCAPED_UNICODE), 'attr') ?>">
                <button type="submit" class="btn btn-danger">
                    <i class="fas fa-file-pdf mr-1"></i> Unduh Kartu Login (PDF)
                </button>
            </form>

            <a href="<?= route_to('admin.akun') ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left mr-1"></i> Kembali ke Akun Pengguna
            </a>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
