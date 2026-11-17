<?php
/**
 * Daftar materi milik guru.
 *
 * @var string $pageTitle
 * @var array  $materi
 * @var array  $pengampu
 * @var array  $filter
 */
$mapelList = [];
$kelasList = [];

foreach ($pengampu as $item) {
    $mapelList[$item['mapel_id']] = $item['mapel_nama'];
    $kelasList[$item['kelas_id']] = $item['kelas_nama'];
}
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Materi Pembelajaran
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= route_to('guru.materi.create') ?>" class="btn btn-primary btn-sm">
    <i class="fas fa-plus mr-1"></i> Tambah Materi
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php if ($pengampu === []) : ?>
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle mr-1"></i>
        Anda belum ditunjuk sebagai pengampu mata pelajaran. Silakan hubungi administrator
        sebelum membuat materi.
    </div>
<?php else : ?>
    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title">Daftar Materi</h3>
            <div class="card-tools">
                <form method="get" action="<?= route_to('guru.materi') ?>" class="form-inline">
                    <select name="mapel_id" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                        <option value="">Semua Mata Pelajaran</option>
                        <?php foreach ($mapelList as $id => $nama) : ?>
                            <option value="<?= esc($id) ?>" <?= (int) $filter['mapel_id'] === (int) $id ? 'selected' : '' ?>>
                                <?= esc($nama) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select name="kelas_id" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                        <option value="">Semua Kelas</option>
                        <?php foreach ($kelasList as $id => $nama) : ?>
                            <option value="<?= esc($id) ?>" <?= (int) $filter['kelas_id'] === (int) $id ? 'selected' : '' ?>>
                                <?= esc($nama) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select name="status" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        <option value="terbit" <?= $filter['status'] === 'terbit' ? 'selected' : '' ?>>Terbit</option>
                        <option value="draft" <?= $filter['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
                    </select>
                    <noscript><button type="submit" class="btn btn-sm btn-secondary">Terapkan</button></noscript>
                </form>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="tableMateriGuru" class="table table-bordered table-striped" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Judul</th>
                            <th>Mata Pelajaran</th>
                            <th>Kelas</th>
                            <th>Urutan</th>
                            <th>Durasi</th>
                            <th>Status</th>
                            <th class="text-center" style="width: 180px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($materi as $no => $item) : ?>
                            <tr>
                                <td><?= $no + 1 ?></td>
                                <td>
                                    <strong><?= esc($item['judul']) ?></strong>
                                    <?php if (! empty($item['tautan_video'])) : ?>
                                        <i class="fab fa-youtube text-danger ml-1" title="Ada video"></i>
                                    <?php endif; ?>
                                    <?php if (! empty($item['gambar'])) : ?>
                                        <i class="fas fa-image text-success ml-1" title="Ada gambar sampul"></i>
                                    <?php endif; ?>
                                </td>
                                <td><?= esc($item['mapel_nama']) ?></td>
                                <td>Kelas <?= esc($item['kelas_nama']) ?></td>
                                <td><?= esc($item['urutan']) ?></td>
                                <td><?= esc($item['durasi_menit']) ?> menit</td>
                                <td>
                                    <?php if ($item['status'] === 'terbit') : ?>
                                        <span class="badge badge-success">Terbit</span>
                                    <?php else : ?>
                                        <span class="badge badge-secondary">Draft</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <a href="<?= route_to('guru.materi.edit', $item['id']) ?>" class="btn btn-warning btn-sm" title="Ubah">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form action="<?= route_to('guru.materi.ubahStatus', $item['id']) ?>" method="post"
                                          class="d-inline" data-konfirmasi="Ubah status materi &quot;<?= esc($item['judul']) ?>&quot;"
                                          data-konfirmasi-judul="Ubah status materi?"
                                          data-konfirmasi-teks="Status materi <strong><?= esc($item['judul']) ?></strong> akan diubah menjadi <?= $item['status'] === 'terbit' ? 'Draft' : 'Terbit' ?>. Lanjutkan?"
                                          data-konfirmasi-tombol="Ya, Ubah Status"
                                          data-konfirmasi-ikon="question"
                                          data-konfirmasi-warna="#17a2b8">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-info btn-sm" title="Terbitkan atau ubah ke draft">
                                            <i class="fas fa-<?= $item['status'] === 'terbit' ? 'eye-slash' : 'eye' ?>"></i>
                                        </button>
                                    </form>
                                    <form action="<?= route_to('guru.materi.delete', $item['id']) ?>" method="post"
                                          class="d-inline" data-aksi="hapus" data-konfirmasi="Materi &quot;<?= esc($item['judul']) ?>&quot;">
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
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    $(function () {
        eBelajar.dataTable('#tableMateriGuru', {
            columnDefs: [{ targets: 0, orderable: false, searchable: false }]
        });
    });
</script>
<?= $this->endSection() ?>
