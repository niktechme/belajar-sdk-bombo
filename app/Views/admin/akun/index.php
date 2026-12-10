<?php
/**
 * Daftar akun pengguna.
 *
 * @var string $pageTitle
 * @var array  $akun
 * @var string $filterPeran
 * @var array  $jumlahPeran
 */
$jumlahPeran = $jumlahPeran ?? ['total' => 0, 'admin' => 0, 'guru' => 0, 'siswa' => 0, 'penilai' => 0];
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Akun Pengguna
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="btn-group">
    <button type="button" class="btn btn-primary btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
        <i class="fas fa-plus mr-1"></i> Tambah Akun
    </button>
    <div class="dropdown-menu dropdown-menu-right">
        <a href="<?= route_to('admin.akun.tambahSiswa') ?>" class="dropdown-item">
            <i class="fas fa-user-graduate mr-2 text-info"></i>Akun Siswa
            <small class="d-block text-muted">Dari data master siswa</small>
        </a>
        <a href="<?= route_to('admin.akun.tambahGuru') ?>" class="dropdown-item">
            <i class="fas fa-chalkboard-teacher mr-2 text-success"></i>Akun Guru
            <small class="d-block text-muted">Dari data master guru</small>
        </a>
        <div class="dropdown-divider"></div>
        <a href="<?= route_to('admin.akun.create') ?>" class="dropdown-item">
            <i class="fas fa-user-cog mr-2 text-primary"></i>Akun Admin/Penilai
            <small class="d-block text-muted">Formulir manual</small>
        </a>
    </div>
</div>
<a href="<?= route_to('admin.akun.daftarKelas') ?>" class="btn btn-secondary btn-sm">
    <i class="fas fa-print mr-1"></i> Daftar Akun per Kelas
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">Daftar Akun Pengguna</h3>
        <div class="card-tools">
            <form method="get" action="<?= route_to('admin.akun') ?>" class="form-inline">
                <select name="peran" class="form-control form-control-sm" onchange="this.form.submit()">
                    <option value="">Semua Peran (<?= esc($jumlahPeran['total'] ?? 0) ?>)</option>
                    <option value="admin" <?= $filterPeran === 'admin' ? 'selected' : '' ?>>Administrator (<?= esc($jumlahPeran['admin'] ?? 0) ?>)</option>
                    <option value="guru" <?= $filterPeran === 'guru' ? 'selected' : '' ?>>Guru (<?= esc($jumlahPeran['guru'] ?? 0) ?>)</option>
                    <option value="siswa" <?= $filterPeran === 'siswa' ? 'selected' : '' ?>>Siswa (<?= esc($jumlahPeran['siswa'] ?? 0) ?>)</option>
                    <option value="penilai" <?= $filterPeran === 'penilai' ? 'selected' : '' ?>>Penilai (<?= esc($jumlahPeran['penilai'] ?? 0) ?>)</option>
                </select>
            </form>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="tableAkun" class="table table-bordered table-striped" style="width:100%">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Pengguna</th>
                        <th>Nama Lengkap</th>
                        <th>Peran</th>
                        <th>Kelas</th>
                        <th>Status</th>
                        <th>Ganti Sandi</th>
                        <th>Terakhir Masuk</th>
                        <th class="text-center" style="width: 180px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($akun as $no => $item) : ?>
                        <tr>
                            <td><?= $no + 1 ?></td>
                            <td><code><?= esc($item['username']) ?></code></td>
                            <td><?= esc($item['nama_lengkap']) ?></td>
                            <td>
                                <span class="badge badge-<?= esc($item['role'] === 'admin' ? 'primary' : ($item['role'] === 'siswa' ? 'info' : 'secondary')) ?>">
                                    <?= esc(role_label($item['role'])) ?>
                                </span>
                            </td>
                            <td><?= $item['kelas_nama'] !== null ? 'Kelas ' . esc($item['kelas_nama']) : '-' ?></td>
                            <td>
                                <?php if ((int) $item['is_active'] === 1) : ?>
                                    <span class="badge badge-success">Aktif</span>
                                <?php else : ?>
                                    <span class="badge badge-danger">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ((int) $item['must_change_password'] === 1) : ?>
                                    <span class="badge badge-warning">Wajib ganti</span>
                                <?php else : ?>
                                    <span class="badge badge-light">Sudah diganti</span>
                                <?php endif; ?>
                            </td>
                            <td><small><?= esc($item['last_login_at']) ?></small></td>
                            <td class="text-center">
                                <a href="<?= route_to('admin.akun.edit', $item['id']) ?>" class="btn btn-warning btn-sm" title="Ubah">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="<?= route_to('admin.akun.resetPassword', $item['id']) ?>" method="post"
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
                                <form action="<?= route_to('admin.akun.delete', $item['id']) ?>" method="post"
                                      class="d-inline" data-aksi="hapus" data-konfirmasi="Akun <?= esc($item['username']) ?>">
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
    $(function () {
        eBelajar.dataTable('#tableAkun', {
            columnDefs: [{ targets: 0, orderable: false, searchable: false }]
        });
    });
</script>
<?= $this->endSection() ?>
