<?php
/**
 * Dasbor Penilai (Ahli Materi & Ahli Media).
 *
 * @var string $pageTitle
 * @var array  $daftarAngket
 */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Dasbor Penilai
<?= $this->endSection() ?>

<?= $this->section('subtitle') ?>
<div class="small text-muted">Pengisian angket validasi ahli materi dan ahli media.</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row">
    <div class="col-12 col-lg-6">
        <div class="card card-outline card-primary h-100">
            <div class="card-body">
                <h3 class="h6"><i class="fas fa-user-graduate mr-1 text-primary"></i> Ahli Materi</h3>
                <p class="text-muted small mb-3">
                    Menilai kesesuaian isi materi pembelajaran dengan tujuan pembelajaran
                    dan kurikulum yang berlaku.
                </p>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="card card-outline card-info h-100">
            <div class="card-body">
                <h3 class="h6"><i class="fas fa-desktop mr-1 text-info"></i> Ahli Media</h3>
                <p class="text-muted small mb-3">
                    Menilai kelayakan tampilan, navigasi, dan kemudahan penggunaan aplikasi.
                </p>
            </div>
        </div>
    </div>
</div>

<div class="card card-outline card-success">
    <div class="card-header">
        <h3 class="card-title">Daftar Angket</h3>
        <div class="card-tools">
            <span class="badge badge-success"><?= esc(count($daftarAngket)) ?> angket</span>
        </div>
    </div>
    <div class="card-body">
        <?php if ($daftarAngket === []) : ?>
            <?= view('components/empty_state', [
                'message' => 'Belum ada angket aktif untuk kelompok responden Anda.',
                'icon'    => 'fas fa-clipboard-list',
            ]) ?>
        <?php else : ?>
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Judul</th>
                            <th>Kelompok</th>
                            <th>Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftarAngket as $item) : ?>
                            <tr>
                                <td><?= esc($item['kode']) ?></td>
                                <td><?= esc($item['judul']) ?></td>
                                <td><?= esc(\App\Services\KelayakanService::LABEL_KELOMPOK[$item['kelompok_responden']] ?? $item['kelompok_responden']) ?></td>
                                <td>
                                    <?php if ($item['sudah_diisi']) : ?>
                                        <span class="badge badge-success">Sudah diisi</span>
                                    <?php else : ?>
                                        <span class="badge badge-warning">Belum diisi</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($item['sudah_diisi']) : ?>
                                        <a href="<?= route_to('penilai.angket.hasil', $item['id']) ?>" class="btn btn-info btn-sm">
                                            <i class="fas fa-eye"></i> Hasil
                                        </a>
                                    <?php else : ?>
                                        <a href="<?= route_to('penilai.angket.isi', $item['id']) ?>" class="btn btn-primary btn-sm">
                                            <i class="fas fa-pen"></i> Isi
                                        </a>
                                    <?php endif; ?>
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
