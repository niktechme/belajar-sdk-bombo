<?php
/**
 * Daftar data pengampu guru.
 *
 * @var string $pageTitle
 * @var array  $pengampu
 */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Data Pengampu Guru
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= route_to('admin.pengampu.create') ?>" class="btn btn-primary btn-sm">
    <i class="fas fa-plus mr-1"></i> Tambah Pengampu
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">Daftar Pengampu Guru</h3>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="tablePengampu" class="table table-bordered table-striped" style="width:100%">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Guru</th>
                        <th>NIP</th>
                        <th>Mata Pelajaran</th>
                        <th>Kelas</th>
                        <th>Tahun Ajaran</th>
                        <th class="text-center" style="width: 160px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pengampu as $no => $item) : ?>
                        <tr>
                            <td><?= $no + 1 ?></td>
                            <td><?= esc($item['guru_nama']) ?></td>
                            <td><?= esc($item['nip']) ?></td>
                            <td><?= esc($item['mapel_nama']) ?></td>
                            <td>Kelas <?= esc($item['kelas_nama']) ?></td>
                            <td><?= esc($item['tahun']) ?> semester <?= esc($item['semester']) ?></td>
                            <td class="text-center">
                                <a href="<?= route_to('admin.pengampu.edit', $item['id']) ?>" class="btn btn-warning btn-sm" title="Ubah">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="<?= route_to('admin.pengampu.delete', $item['id']) ?>" method="post"
                                      class="d-inline" data-aksi="hapus" data-konfirmasi="Pengampu <?= esc($item['guru_nama']) ?> - <?= esc($item['mapel_nama']) ?> kelas <?= esc($item['kelas_nama']) ?>">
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
        eBelajar.dataTable('#tablePengampu', {
            columnDefs: [{ targets: 0, orderable: false, searchable: false }]
        });
    });
</script>
<?= $this->endSection() ?>
