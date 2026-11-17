<?php
/**
 * Daftar mata pelajaran.
 *
 * @var string $pageTitle
 * @var array  $mapel
 */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Data Mata Pelajaran
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= route_to('admin.mata_pelajaran.create') ?>" class="btn btn-primary btn-sm">
    <i class="fas fa-plus mr-1"></i> Tambah Mata Pelajaran
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">Daftar Mata Pelajaran</h3>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="tableMapel" class="table table-bordered table-striped" style="width:100%">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode</th>
                        <th>Nama Mata Pelajaran</th>
                        <th>Deskripsi</th>
                        <th>Guru Pengampu</th>
                        <th>Jumlah Materi</th>
                        <th class="text-center" style="width: 160px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($mapel as $no => $item) : ?>
                        <tr>
                            <td><?= $no + 1 ?></td>
                            <td><span class="badge badge-secondary"><?= esc($item['kode']) ?></span></td>
                            <td><?= esc($item['nama']) ?></td>
                            <td><small><?= esc($item['deskripsi']) ?></small></td>
                            <td>
                                <?php if (($item['pengampu_nama'] ?? []) === []) : ?>
                                    <span class="badge badge-warning">Belum ada</span>
                                <?php else : ?>
                                    <?php foreach ($item['pengampu_nama'] as $namaPengampu) : ?>
                                        <span class="badge badge-light border mb-1"><?= esc($namaPengampu) ?></span>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </td>
                            <td><?= esc($item['jumlah_materi']) ?></td>
                            <td class="text-center">
                                <a href="<?= route_to('admin.mata_pelajaran.edit', $item['id']) ?>" class="btn btn-warning btn-sm" title="Ubah">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="<?= route_to('admin.mata_pelajaran.delete', $item['id']) ?>" method="post"
                                      class="d-inline" data-aksi="hapus" data-konfirmasi="Mata Pelajaran <?= esc($item['nama']) ?>">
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
        eBelajar.dataTable('#tableMapel', {
            columnDefs: [{ targets: 0, orderable: false, searchable: false }]
        });
    });
</script>
<?= $this->endSection() ?>
