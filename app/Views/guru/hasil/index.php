<?php
/**
 * Rekap hasil kuis milik guru.
 *
 * @var string $pageTitle
 * @var array  $kuis
 */
$labelJenis = [
    'latihan'   => 'Latihan',
    'pre_test'  => 'Pre-Test',
    'post_test' => 'Post-Test',
];
$labelStatus = [
    'draft'          => ['Draft', 'secondary'],
    'dipublikasikan' => ['Dipublikasikan', 'success'],
    'selesai'        => ['Selesai', 'dark'],
];

$angka = static function ($nilai): string {
    return $nilai === null ? '-' : number_format((float) $nilai, 2, ',', '.');
};
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Hasil Kuis
<?= $this->endSection() ?>

<?= $this->section('subtitle') ?>
<div class="small text-muted">Rekap nilai siswa pada kuis dan asesmen yang Anda ampu.</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">Rekap Kuis</h3>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="tableHasilGuru" class="table table-bordered table-striped" style="width:100%">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kuis</th>
                        <th>Mapel / Kelas</th>
                        <th>Jenis</th>
                        <th>Status</th>
                        <th>Percobaan</th>
                        <th>Rata-rata</th>
                        <th>Tertinggi</th>
                        <th>Terendah</th>
                        <th>Menunggu Nilai</th>
                        <th class="text-center" style="width: 130px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($kuis as $no => $item) : ?>
                        <?php $status = $labelStatus[$item['status']] ?? [$item['status'], 'secondary']; ?>
                        <tr>
                            <td><?= $no + 1 ?></td>
                            <td>
                                <strong><?= esc($item['judul']) ?></strong>
                                <?php if (! empty($item['tanggal_selesai'])) : ?>
                                    <br><small class="text-muted">
                                        Selesai <?= esc(date('d-m-Y H:i', strtotime((string) $item['tanggal_selesai']))) ?>
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= esc($item['mapel_nama']) ?><br>
                                <small class="text-muted">Kelas <?= esc($item['kelas_nama']) ?></small>
                            </td>
                            <td><?= esc($labelJenis[$item['jenis']] ?? $item['jenis']) ?></td>
                            <td><span class="badge badge-<?= esc($status[1]) ?>"><?= esc($status[0]) ?></span></td>
                            <td><?= esc($item['jumlah_percobaan']) ?></td>
                            <td><?= esc($angka($item['rata_rata'])) ?></td>
                            <td><?= esc($angka($item['nilai_tertinggi'])) ?></td>
                            <td><?= esc($angka($item['nilai_terendah'])) ?></td>
                            <td>
                                <?php if ((int) $item['menunggu_nilai'] > 0) : ?>
                                    <span class="badge badge-warning"><?= esc($item['menunggu_nilai']) ?> esai</span>
                                <?php else : ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if ((int) $item['menunggu_nilai'] > 0) : ?>
                                    <a href="<?= route_to('guru.hasil.kuis', $item['id']) ?>" class="btn btn-warning btn-sm"
                                       title="Isi nilai esai yang masih menunggu">
                                        <i class="fas fa-pen mr-1"></i> Nilai
                                    </a>
                                <?php else : ?>
                                    <a href="<?= route_to('guru.hasil.kuis', $item['id']) ?>" class="btn btn-info btn-sm" title="Lihat hasil">
                                        <i class="fas fa-chart-bar mr-1"></i> Hasil
                                    </a>
                                <?php endif; ?>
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
        eBelajar.dataTable('#tableHasilGuru', {
            columnDefs: [{ targets: 0, orderable: false, searchable: false }]
        });
    });
</script>
<?= $this->endSection() ?>
