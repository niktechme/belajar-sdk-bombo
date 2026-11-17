<?php
/**
 * Daftar kelas.
 *
 * @var string $pageTitle
 * @var array  $kelas
 */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Data Kelas
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= route_to('admin.kelas.create') ?>" class="btn btn-primary btn-sm">
    <i class="fas fa-plus mr-1"></i> Tambah Kelas
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">Daftar Kelas</h3>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="tableKelas" class="table table-bordered table-striped" style="width:100%">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kelas</th>
                        <th>Tingkat</th>
                        <th>Jumlah Siswa</th>
                        <th class="text-center" style="width: 160px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($kelas as $no => $item) : ?>
                        <tr>
                            <td><?= $no + 1 ?></td>
                            <td><?= esc($item['nama']) ?></td>
                            <td><?= esc($item['tingkat']) ?></td>
                            <td><?= esc($item['jumlah_siswa']) ?></td>
                            <td class="text-center">
                                <a href="<?= route_to('admin.kelas.edit', $item['id']) ?>" class="btn btn-warning btn-sm" title="Ubah">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="<?= route_to('admin.kelas.delete', $item['id']) ?>" method="post"
                                      class="d-inline" data-aksi="hapus" data-konfirmasi="Kelas <?= esc($item['nama']) ?>">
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
        eBelajar.dataTable('#tableKelas', {
            columnDefs: [{ targets: 0, orderable: false, searchable: false }]
        });
    });
</script>
<?= $this->endSection() ?>
