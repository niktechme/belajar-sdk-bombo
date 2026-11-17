<?php
/**
 * Daftar tahun ajaran.
 *
 * @var string $pageTitle
 * @var array  $tahunAjaran
 */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Data Tahun Ajaran
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= route_to('admin.tahun_ajaran.create') ?>" class="btn btn-primary btn-sm">
    <i class="fas fa-plus mr-1"></i> Tambah Tahun Ajaran
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">Daftar Tahun Ajaran</h3>
        <div class="card-tools">
            <span class="badge badge-info">Hanya satu tahun ajaran yang aktif</span>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="tableTahunAjaran" class="table table-bordered table-striped" style="width:100%">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tahun Ajaran</th>
                        <th>Semester</th>
                        <th>Status</th>
                        <th class="text-center" style="width: 160px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tahunAjaran as $no => $item) : ?>
                        <tr>
                            <td><?= $no + 1 ?></td>
                            <td><?= esc($item['tahun']) ?></td>
                            <td><?= esc($item['semester']) === '1' ? 'Ganjil' : 'Genap' ?></td>
                            <td>
                                <?php if ((int) $item['is_active'] === 1) : ?>
                                    <span class="badge badge-success">Aktif</span>
                                <?php else : ?>
                                    <span class="badge badge-secondary">Tidak Aktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <a href="<?= route_to('admin.tahun_ajaran.edit', $item['id']) ?>" class="btn btn-warning btn-sm" title="Ubah">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="<?= route_to('admin.tahun_ajaran.delete', $item['id']) ?>" method="post"
                                      class="d-inline" data-aksi="hapus" data-konfirmasi="Tahun Ajaran <?= esc($item['tahun']) ?> semester <?= esc($item['semester']) ?>">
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
        eBelajar.dataTable('#tableTahunAjaran', {
            columnDefs: [{ targets: 0, orderable: false, searchable: false }]
        });
    });
</script>
<?= $this->endSection() ?>
