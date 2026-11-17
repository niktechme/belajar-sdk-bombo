<?php
/**
 * Daftar akun pengguna pada suatu kelas.
 *
 * @var string $pageTitle
 * @var array  $kelas
 * @var array  $akun
 */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
<?= esc($pageTitle) ?>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= route_to('admin.akun.daftarAkun', $kelas['id']) ?>?format=pdf" class="btn btn-danger btn-sm">
    <i class="fas fa-file-pdf mr-1"></i> Unduh PDF
</a>
<a href="<?= route_to('admin.akun.daftarAkun', $kelas['id']) ?>?format=excel" class="btn btn-success btn-sm">
    <i class="fas fa-file-excel mr-1"></i> Unduh Excel
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">Kelas <?= esc($kelas['nama']) ?></h3>
        <div class="card-tools">
            <span class="badge badge-info"><?= esc(count($akun)) ?> akun</span>
        </div>
    </div>
    <div class="card-body">
        <?php if ($akun === []) : ?>
            <?= view('components/empty_state', [
                'message' => 'Belum ada akun pengguna pada kelas ini.',
                'icon'    => 'fas fa-user-friends',
            ]) ?>
        <?php else : ?>
            <div class="table-responsive">
                <table id="tableAkunKelas" class="table table-bordered table-striped" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>NISN</th>
                            <th>NIS</th>
                            <th>Nama Pengguna</th>
                            <th>Nama Lengkap</th>
                            <th>Status</th>
                            <th>Terakhir Masuk</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($akun as $no => $item) : ?>
                            <tr>
                                <td><?= $no + 1 ?></td>
                                <td><?= esc($item['nisn']) ?></td>
                                <td><?= esc($item['nis']) ?></td>
                                <td><code><?= esc($item['username']) ?></code></td>
                                <td><?= esc($item['nama_lengkap']) ?></td>
                                <td>
                                    <?php if ((int) $item['is_active'] === 1) : ?>
                                        <span class="badge badge-success">Aktif</span>
                                    <?php else : ?>
                                        <span class="badge badge-danger">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td><small><?= esc($item['last_login_at']) ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <a href="<?= route_to('admin.akun.daftarKelas') ?>" class="btn btn-secondary mt-3">
            <i class="fas fa-arrow-left mr-1"></i> Kembali
        </a>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    $(function () {
        eBelajar.dataTable('#tableAkunKelas', {
            columnDefs: [{ targets: 0, orderable: false, searchable: false }]
        });
    });
</script>
<?= $this->endSection() ?>
