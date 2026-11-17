<?php
/**
 * Daftar KKTP beserta nilai ketuntasan.
 *
 * @var string $pageTitle
 * @var array  $kktp
 * @var array  $mapel
 * @var array  $kelas
 * @var int    $filterMapel
 * @var int    $filterKelas
 */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
KKTP dan Nilai Ketuntasan
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= route_to('admin.kktp.create') ?>" class="btn btn-primary btn-sm">
    <i class="fas fa-plus mr-1"></i> Tambah KKTP
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">Daftar KKTP</h3>
        <div class="card-tools">
            <form method="get" action="<?= route_to('admin.kktp') ?>" class="form-inline">
                <select name="mapel_id" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                    <option value="">Semua Mata Pelajaran</option>
                    <?php foreach ($mapel as $item) : ?>
                        <option value="<?= esc($item['id']) ?>" <?= (int) $filterMapel === (int) $item['id'] ? 'selected' : '' ?>>
                            <?= esc($item['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <select name="kelas_id" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                    <option value="">Semua Kelas</option>
                    <?php foreach ($kelas as $item) : ?>
                        <option value="<?= esc($item['id']) ?>" <?= (int) $filterKelas === (int) $item['id'] ? 'selected' : '' ?>>
                            Kelas <?= esc($item['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <noscript><button type="submit" class="btn btn-sm btn-secondary">Terapkan</button></noscript>
            </form>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="tableKktp" class="table table-bordered table-striped" style="width:100%">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode</th>
                        <th>Mata Pelajaran</th>
                        <th>Kelas</th>
                        <th>Tahun Ajaran</th>
                        <th>Deskripsi KKTP</th>
                        <th>Skor Maks</th>
                        <th>Bobot</th>
                        <th>KKM</th>
                        <th class="text-center" style="width: 160px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($kktp as $no => $item) : ?>
                        <tr>
                            <td><?= $no + 1 ?></td>
                            <td><span class="badge badge-secondary"><?= esc($item['kode']) ?></span></td>
                            <td><?= esc($item['mapel_nama']) ?></td>
                            <td>Kelas <?= esc($item['kelas_nama']) ?></td>
                            <td><?= esc($item['tahun']) ?> sem <?= esc($item['semester']) ?></td>
                            <td><small><?= esc($item['deskripsi']) ?></small></td>
                            <td><?= esc($item['skor_maks']) ?></td>
                            <td><?= esc($item['bobot']) ?></td>
                            <td><span class="badge badge-info"><?= esc($item['nilai_kkm']) ?></span></td>
                            <td class="text-center">
                                <a href="<?= route_to('admin.kktp.edit', $item['id']) ?>" class="btn btn-warning btn-sm" title="Ubah">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="<?= route_to('admin.kktp.delete', $item['id']) ?>" method="post"
                                      class="d-inline" data-aksi="hapus" data-konfirmasi="KKTP <?= esc($item['kode']) ?>">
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
        eBelajar.dataTable('#tableKktp', {
            columnDefs: [{ targets: 0, orderable: false, searchable: false }]
        });
    });
</script>
<?= $this->endSection() ?>
