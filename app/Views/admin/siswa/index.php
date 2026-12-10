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
<div class="d-flex flex-wrap justify-content-start justify-content-sm-end">
    <a href="<?= route_to('admin.siswa.create') ?>" class="btn btn-primary btn-sm mb-1 mr-1" title="Tambah Siswa" aria-label="Tambah Siswa">
        <i class="fas fa-plus mr-1"></i><span class="d-sm-none d-lg-inline">Tambah Siswa</span>
    </a>
    <a href="<?= route_to('admin.siswa.import') ?>" class="btn btn-success btn-sm mb-1 mr-1" title="Impor Excel" aria-label="Impor Excel">
        <i class="fas fa-file-excel mr-1"></i><span class="d-sm-none d-lg-inline">Impor Excel</span>
    </a>
    <a href="<?= route_to('admin.siswa.ekspor') ?>" class="btn btn-info btn-sm mb-1 mr-1" title="Ekspor Excel" aria-label="Ekspor Excel">
        <i class="fas fa-download mr-1"></i><span class="d-sm-none d-lg-inline">Ekspor Excel</span>
    </a>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">Daftar Siswa</h3>
    </div>
    <div class="card-body">
        <?php $filterAktif = $kelasDipilih > 0 || $statusAkun !== ''; ?>
        <div class="d-flex flex-wrap align-items-center mb-3">
            <form method="get" action="<?= route_to('admin.siswa') ?>" class="form-inline">
                <label for="filterKelas" class="mr-2 mb-0">Kelas</label>
                <select id="filterKelas" name="kelas" class="form-control form-control-sm" onchange="this.form.submit()">
                    <option value="0" <?= $kelasDipilih === 0 ? 'selected' : '' ?>>Semua Kelas (<?= esc($jumlahPerKelas['total'] ?? 0) ?>)</option>
                    <?php foreach ($kelas as $itemKelas) : ?>
                        <option value="<?= esc($itemKelas['id']) ?>" <?= (int) $itemKelas['id'] === $kelasDipilih ? 'selected' : '' ?>>
                            Kelas <?= esc($itemKelas['nama']) ?> (<?= esc($jumlahPerKelas[(int) $itemKelas['id']] ?? 0) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <label for="filterAkun" class="mr-2 mb-0 ml-3">Status Akun</label>
                <select id="filterAkun" name="akun" class="form-control form-control-sm" onchange="this.form.submit()">
                    <option value="">Semua</option>
                    <option value="punya" <?= $statusAkun === 'punya' ? 'selected' : '' ?>>Sudah punya akun</option>
                    <option value="belum" <?= $statusAkun === 'belum' ? 'selected' : '' ?>>Belum punya akun</option>
                </select>
            </form>
            <span class="badge badge-info ml-3">
                <?php if ($filterAktif) : ?>
                    Menampilkan <?= esc(count($siswa)) ?> dari <?= esc($jumlahPerKelas['total'] ?? 0) ?> siswa
                <?php else : ?>
                    <?= esc($jumlahPerKelas['total'] ?? count($siswa)) ?> siswa
                <?php endif; ?>
            </span>
            <?php if ($filterAktif) : ?>
                <a href="<?= route_to('admin.siswa') ?>" class="btn btn-outline-secondary btn-sm ml-2">
                    <i class="fas fa-times mr-1"></i> Atur Ulang Filter
                </a>
            <?php endif; ?>
        </div>

        <?php if ($siswa === []) : ?>
            <?= view('components/empty_state', [
                'message' => $filterAktif ? 'Tidak ada siswa yang cocok dengan filter terpilih.' : 'Belum ada data siswa.',
                'icon'    => 'fas fa-user-graduate',
            ]) ?>
            <?php if ($filterAktif) : ?>
                <div class="text-center">
                    <a href="<?= route_to('admin.siswa') ?>" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-times mr-1"></i> Atur Ulang Filter
                    </a>
                </div>
            <?php endif; ?>
        <?php else : ?>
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
                            <td><?= ! empty($item['nisn']) ? esc($item['nisn']) : '-' ?></td>
                            <td><?= ! empty($item['nis']) ? esc($item['nis']) : '-' ?></td>
                            <td><?= esc($item['nama_lengkap']) ?></td>
                            <td><?= ! empty($item['kelas_nama']) ? '<span class="badge badge-primary">Kelas ' . esc($item['kelas_nama']) . '</span>' : '-' ?></td>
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
        <?php endif; ?>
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
