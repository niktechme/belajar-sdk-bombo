<?php
/**
 * Daftar data siswa.
 *
 * @var string $pageTitle
 * @var array  $siswa
 * @var array  $kelas
 * @var int    $kelasDipilih
 * @var string $statusAkun
 * @var array  $jumlahPerKelas
 */
$kelasDipilih   = $kelasDipilih ?? 0;
$statusAkun     = $statusAkun ?? '';
$jumlahPerKelas = $jumlahPerKelas ?? ['total' => 0];
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Data Siswa
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= route_to('admin.siswa.create') ?>" class="btn btn-primary btn-sm">
    <i class="fas fa-plus mr-1"></i> Tambah Siswa
</a>
<a href="<?= route_to('admin.siswa.import') ?>" class="btn btn-success btn-sm">
    <i class="fas fa-file-excel mr-1"></i> Impor Excel
</a>
<a href="<?= route_to('admin.siswa.ekspor') ?>" class="btn btn-info btn-sm">
    <i class="fas fa-download mr-1"></i> Ekspor Excel
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">Daftar Siswa</h3>
        <div class="card-tools">
            <form method="get" action="<?= route_to('admin.siswa') ?>" class="form-inline">
                <select name="kelas" class="form-control form-control-sm" onchange="this.form.submit()">
                    <option value="0" <?= $kelasDipilih === 0 ? 'selected' : '' ?>>Semua Kelas (<?= esc($jumlahPerKelas['total'] ?? 0) ?>)</option>
                    <?php foreach ($kelas as $itemKelas) : ?>
                        <option value="<?= esc($itemKelas['id']) ?>" <?= (int) $itemKelas['id'] === $kelasDipilih ? 'selected' : '' ?>>
                            Kelas <?= esc($itemKelas['nama']) ?> (<?= esc($jumlahPerKelas[(int) $itemKelas['id']] ?? 0) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <select name="akun" class="form-control form-control-sm ml-2" onchange="this.form.submit()">
                    <option value="">Status Akun: Semua</option>
                    <option value="punya" <?= $statusAkun === 'punya' ? 'selected' : '' ?>>Sudah punya akun</option>
                    <option value="belum" <?= $statusAkun === 'belum' ? 'selected' : '' ?>>Belum punya akun</option>
                </select>
            </form>
            <span class="badge badge-info"><?= esc(count($siswa)) ?> siswa</span>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="tableSiswa" class="table table-bordered table-striped" style="width:100%">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Foto</th>
                        <th>NISN</th>
                        <th>NIS</th>
                        <th>Nama Lengkap</th>
                        <th>Kelas</th>
                        <th>L/P</th>
                        <th>Akun</th>
                        <th class="text-center" style="width: 210px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($siswa as $no => $item) : ?>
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
                            <td><?= esc($item['nisn']) ?></td>
                            <td><?= esc($item['nis']) ?></td>
                            <td><?= esc($item['nama_lengkap']) ?></td>
                            <td><span class="badge badge-primary">Kelas <?= esc($item['kelas_nama']) ?></span></td>
                            <td><?= esc($item['jenis_kelamin']) ?></td>
                            <td>
                                <?php if ($item['username'] !== null) : ?>
                                    <span class="badge badge-secondary"><?= esc($item['username']) ?></span>
                                <?php else : ?>
                                    <span class="badge badge-warning">Belum ada</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <a href="<?= route_to('admin.siswa.edit', $item['id']) ?>" class="btn btn-warning btn-sm" title="Ubah">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php if (! empty($item['user_id'])) : ?>
                                    <form action="<?= route_to('admin.siswa.resetPassword', $item['id']) ?>" method="post"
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
                                <form action="<?= route_to('admin.siswa.delete', $item['id']) ?>" method="post"
                                      class="d-inline" data-aksi="hapus" data-konfirmasi="Siswa <?= esc($item['nama_lengkap']) ?>">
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
        eBelajar.dataTable('#tableSiswa', {
            columnDefs: [{ targets: 0, orderable: false, searchable: false }]
        });
    });
</script>
<?= $this->endSection() ?>
