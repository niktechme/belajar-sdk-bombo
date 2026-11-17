<?php
/**
 * Daftar instrumen angket kelayakan (admin).
 *
 * @var string $pageTitle
 * @var array  $angket
 */
$labelStatus = [
    'draft'   => ['Draf', 'secondary'],
    'aktif'   => ['Aktif', 'success'],
    'selesai' => ['Selesai', 'info'],
];
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Angket Kelayakan
<?= $this->endSection() ?>

<?= $this->section('subtitle') ?>
<div class="small text-muted">Kelola instrumen angket, butir pernyataan, dan rekap kelayakan aplikasi.</div>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= route_to('admin.angket.create') ?>" class="btn btn-primary btn-sm">
    <i class="fas fa-plus mr-1"></i> Tambah Angket
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">Daftar Instrumen Angket</h3>
        <div class="card-tools">
            <span class="badge badge-primary"><?= esc(count($angket)) ?> angket</span>
        </div>
    </div>
    <div class="card-body">
        <?php if ($angket === []) : ?>
            <?= view('components/empty_state', [
                'message' => 'Belum ada instrumen angket. Tambahkan angket untuk ahli materi, ahli media, guru, atau siswa.',
                'icon'    => 'fas fa-clipboard-list',
            ]) ?>
        <?php else : ?>
            <div class="table-responsive">
                <table id="tableAngket" class="table table-bordered table-striped" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode</th>
                            <th>Judul</th>
                            <th>Kelompok</th>
                            <th class="text-center">Aspek</th>
                            <th class="text-center">Butir</th>
                            <th class="text-center">Responden</th>
                            <th>Status</th>
                            <th class="text-center" style="width: 300px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($angket as $no => $item) : ?>
                            <?php $status = $labelStatus[$item['status']] ?? [$item['status'], 'secondary']; ?>
                            <tr>
                                <td><?= $no + 1 ?></td>
                                <td><span class="badge badge-secondary"><?= esc($item['kode']) ?></span></td>
                                <td>
                                    <?= esc($item['judul']) ?>
                                    <?php if (! empty($item['deskripsi'])) : ?>
                                        <div class="small text-muted"><?= esc($item['deskripsi']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= esc($item['label_kelompok']) ?></td>
                                <td class="text-center"><?= esc($item['jumlah_aspek']) ?></td>
                                <td class="text-center"><?= esc($item['jumlah_butir']) ?></td>
                                <td class="text-center"><?= esc($item['jumlah_responden']) ?></td>
                                <td><span class="badge badge-<?= esc($status[1]) ?>"><?= esc($status[0]) ?></span></td>
                                <td class="text-center">
                                    <a href="<?= route_to('admin.angket.kelola', $item['id']) ?>" class="btn btn-secondary btn-sm" title="Kelola aspek dan butir">
                                        <i class="fas fa-list"></i>
                                    </a>
                                    <a href="<?= route_to('admin.angket.rekap', $item['id']) ?>" class="btn btn-info btn-sm" title="Rekap kelayakan">
                                        <i class="fas fa-chart-pie"></i>
                                    </a>
                                    <a href="<?= route_to('admin.angket.edit', $item['id']) ?>" class="btn btn-warning btn-sm" title="Ubah">
                                        <i class="fas fa-edit"></i>
                                    </a>

                                    <?php if ($item['status'] === 'draft') : ?>
                                        <form action="<?= route_to('admin.angket.ubahStatus', $item['id']) ?>" method="post" class="d-inline"
                                              data-konfirmasi="<?= esc($item['judul']) ?>" data-konfirmasi-judul="Aktifkan angket?"
                                              data-konfirmasi-teks="Angket <strong><?= esc($item['judul']) ?></strong> akan dapat diisi oleh responden."
                                              data-konfirmasi-tombol="Ya, Aktifkan">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="status" value="aktif">
                                            <button type="submit" class="btn btn-success btn-sm" title="Aktifkan">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        </form>
                                    <?php elseif ($item['status'] === 'aktif') : ?>
                                        <form action="<?= route_to('admin.angket.ubahStatus', $item['id']) ?>" method="post" class="d-inline"
                                              data-konfirmasi="<?= esc($item['judul']) ?>" data-konfirmasi-judul="Selesaikan angket?"
                                              data-konfirmasi-teks="Angket <strong><?= esc($item['judul']) ?></strong> akan ditutup dan tidak dapat diisi lagi."
                                              data-konfirmasi-tombol="Ya, Selesaikan">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="status" value="selesai">
                                            <button type="submit" class="btn btn-primary btn-sm" title="Selesaikan">
                                                <i class="fas fa-flag-checkered"></i>
                                            </button>
                                        </form>
                                    <?php else : ?>
                                        <form action="<?= route_to('admin.angket.ubahStatus', $item['id']) ?>" method="post" class="d-inline"
                                              data-konfirmasi="<?= esc($item['judul']) ?>" data-konfirmasi-judul="Kembalikan ke draf?"
                                              data-konfirmasi-teks="Angket <strong><?= esc($item['judul']) ?></strong> akan dikembalikan menjadi draf."
                                              data-konfirmasi-tombol="Ya, Kembalikan">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="status" value="draft">
                                            <button type="submit" class="btn btn-outline-secondary btn-sm" title="Kembalikan ke draf">
                                                <i class="fas fa-undo"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <form action="<?= route_to('admin.angket.delete', $item['id']) ?>" method="post" class="d-inline"
                                          data-aksi="hapus" data-konfirmasi="<?= esc($item['judul']) ?>">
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
        if ($('#tableAngket').length) {
            eBelajar.dataTable('#tableAngket', {
                order: [[0, 'asc']],
                columnDefs: [{ targets: 0, orderable: false, searchable: false }]
            });
        }
    });
</script>
<?= $this->endSection() ?>
