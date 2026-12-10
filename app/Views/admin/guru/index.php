<?php

/**
 * Daftar data guru.
 *
 * @var string $pageTitle
 * @var array  $guru
 * @var string $statusAkun
 * @var array  $jumlahAkun
 */
$statusAkun = $statusAkun ?? '';
$jumlahAkun = $jumlahAkun ?? ['total' => 0, 'punya' => 0, 'belum' => 0];
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Data Guru
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= route_to('admin.guru.create') ?>" class="btn btn-primary btn-sm">
    <i class="fas fa-plus mr-1"></i> Tambah Guru
</a>
<a href="<?= route_to('admin.guru.import') ?>" class="btn btn-success btn-sm">
    <i class="fas fa-file-excel mr-1"></i> Impor Excel
</a>
<a href="<?= route_to('admin.guru.ekspor') ?>" class="btn btn-info btn-sm">
    <i class="fas fa-download mr-1"></i> Ekspor Excel
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">Daftar Guru</h3>
        <div class="card-tools">
            <form method="get" action="<?= route_to('admin.guru') ?>" class="form-inline">
                <select name="akun" class="form-control form-control-sm" onchange="this.form.submit()">
                    <option value="">Status Akun: Semua (<?= esc($jumlahAkun['total'] ?? 0) ?>)</option>
                    <option value="punya" <?= $statusAkun === 'punya' ? 'selected' : '' ?>>Sudah punya akun (<?= esc($jumlahAkun['punya'] ?? 0) ?>)</option>
                    <option value="belum" <?= $statusAkun === 'belum' ? 'selected' : '' ?>>Belum punya akun (<?= esc($jumlahAkun['belum'] ?? 0) ?>)</option>
                </select>
            </form>
            <span class="badge badge-info"><?= esc(count($guru)) ?> guru</span>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="tableGuru" class="table table-bordered table-striped" style="width:100%">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Foto</th>
                        <th>NIP</th>
                        <th>Nama Lengkap</th>
                        <th>Jabatan</th>
                        <th>L/P</th>
                        <th>Tempat, Tanggal Lahir</th>
                        <th>Akun</th>
                        <th class="text-center" style="width: 210px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($guru as $no => $item) : ?>
                        <tr>
                            <td><?= $no + 1 ?></td>
                            <td class="text-center">
                                <?php if (! empty($item['foto'])) : ?>
                                    <img src="<?= base_url($item['foto']) ?>" alt="Foto <?= esc($item['nama_lengkap']) ?>"
                                        class="img-thumbnail rounded-circle" style="width:45px;height:45px;object-fit:cover;">
                                <?php else : ?>
                                    <span class="badge badge-secondary">Tanpa Foto</span>
                                <?php endif; ?>
                            </td>
                            <td><?= esc($item['nip']) ?></td>
                            <td><?= esc($item['nama_lengkap']) ?></td>
                            <td>
                                <?php $jabatan = $item['jabatan'] ?? ''; ?>
                                <?php if ($jabatan === 'Kepala Sekolah') : ?>
                                    <span class="badge badge-primary"><?= esc($jabatan) ?></span>
                                <?php else : ?>
                                    <?= esc($jabatan !== '' ? $jabatan : '-') ?>
                                <?php endif; ?>
                            </td>
                            <td><?= esc($item['jenis_kelamin']) ?></td>
                            <td>
                                <?= esc($item['tempat_lahir']) ?><br>
                                <small class="text-muted"><?= esc($item['tanggal_lahir']) ?></small>
                            </td>
                            <td>
                                <?php if ($item['username'] !== null) : ?>
                                    <span class="badge badge-secondary"><?= esc($item['username']) ?></span>
                                <?php else : ?>
                                    <span class="badge badge-warning">Belum ada</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <a href="<?= route_to('admin.guru.edit', $item['id']) ?>" class="btn btn-warning btn-sm" title="Ubah">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php if (! empty($item['user_id'])) : ?>
                                    <form action="<?= route_to('admin.guru.resetPassword', $item['id']) ?>" method="post"
                                        class="d-inline" data-konfirmasi="Atur ulang kata sandi akun <?= esc($item['username']) ?>"
                                        data-konfirmasi-judul="Atur ulang kata sandi?"
                                        data-konfirmasi-teks="Kata sandi akun <strong><?= esc($item['username']) ?></strong> akan diganti dengan kata sandi baru. Pengguna wajib menggantinya saat login berikutnya. Lanjutkan?"
                                        data-konfirmasi-tombol="Ya, Atur Ulang"
                                        data-konfirmasi-ikon="question"
                                        data-konfirmasi-warna="#f39c12">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-info btn-sm" title="Atur ulang kata sandi">
                                            <i class="fas fa-key"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <form action="<?= route_to('admin.guru.delete', $item['id']) ?>" method="post"
                                    class="d-inline" data-aksi="hapus" data-konfirmasi="Guru <?= esc($item['nama_lengkap']) ?>">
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

<?= $this->section('scripts') ?>
<script>
    $(function() {
        eBelajar.dataTable('#tableGuru', {
            columnDefs: [{
                targets: 0,
                orderable: false,
                searchable: false
            }]
        });
    });
</script>
<?= $this->endSection() ?>