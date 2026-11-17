<?php
/**
 * Daftar percobaan siswa pada sebuah kuis.
 *
 * @var string $pageTitle
 * @var array  $kuis
 * @var array  $percobaan
 */
$labelJenis = [
    'latihan'   => 'Latihan',
    'pre_test'  => 'Pre-Test',
    'post_test' => 'Post-Test',
];
$labelStatus = [
    'berjalan'           => ['Berjalan', 'secondary'],
    'selesai'            => ['Selesai', 'success'],
    'habis_waktu'        => ['Habis Waktu', 'warning'],
    'menunggu_penilaian' => ['Menunggu Penilaian', 'info'],
    'dinilai'            => ['Dinilai', 'primary'],
];

$formatDurasi = static function (int $detik): string {
    if ($detik <= 0) {
        return '-';
    }

    $menit = intdiv($detik, 60);
    $sisa  = $detik % 60;

    return $menit . ' mnt ' . $sisa . ' dtk';
};
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Hasil Kuis
<?= $this->endSection() ?>

<?= $this->section('subtitle') ?>
<div class="small text-muted">
    <?= esc($kuis['judul']) ?>
    &middot; <?= esc($labelJenis[$kuis['jenis']] ?? $kuis['jenis']) ?>
    &middot; <?= esc(count($percobaan)) ?> percobaan
</div>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= route_to('guru.kuis.soal', $kuis['id']) ?>" class="btn btn-primary btn-sm">
    <i class="fas fa-clipboard-list mr-1"></i> Komposisi Soal
</a>
<a href="<?= route_to('guru.hasil') ?>" class="btn btn-secondary btn-sm">
    <i class="fas fa-arrow-left mr-1"></i> Daftar Hasil
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row">
    <div class="col-12 col-md-4 col-xl-3 mb-3">
        <div class="info-box">
            <span class="info-box-icon bg-primary"><i class="fas fa-users"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Percobaan</span>
                <span class="info-box-number"><?= esc(count($percobaan)) ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4 col-xl-3 mb-3">
        <div class="info-box">
            <span class="info-box-icon bg-info"><i class="fas fa-clipboard-check"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Jumlah Soal</span>
                <span class="info-box-number">
                    <?= (int) $kuis['jumlah_soal'] > 0 ? esc($kuis['jumlah_soal']) : 'Semua' ?>
                </span>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4 col-xl-3 mb-3">
        <div class="info-box">
            <span class="info-box-icon bg-warning"><i class="fas fa-clock"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Durasi</span>
                <span class="info-box-number">
                    <?= (int) $kuis['durasi_menit'] > 0 ? esc($kuis['durasi_menit']) . ' menit' : 'Tanpa batas' ?>
                </span>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4 col-xl-3 mb-3">
        <div class="info-box">
            <span class="info-box-icon bg-success"><i class="fas fa-redo"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Batas Percobaan</span>
                <span class="info-box-number"><?= esc($kuis['batas_percobaan']) ?> kali</span>
            </div>
        </div>
    </div>
</div>

<div class="alert alert-info">
    <i class="fas fa-info-circle mr-1"></i>
    <?php if ($kuisPunyaEsai) : ?>
        <strong>Cara mengisi nilai:</strong> klik tombol <em>Nilai</em> pada baris siswa untuk membuka lembar
        jawaban. Soal pilihan ganda, benar/salah, dan isian singkat dinilai otomatis; nilai soal esai
        diisi manual oleh guru.
    <?php else : ?>
        Seluruh soal pada kuis ini dinilai otomatis. Klik tombol <em>Lihat</em> untuk melihat lembar
        jawaban siswa.
    <?php endif; ?>
</div>

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">Daftar Percobaan Siswa</h3>
    </div>
    <div class="card-body">
        <?php if ($percobaan === []) : ?>
            <div class="alert alert-info mb-0">
                <i class="fas fa-info-circle mr-1"></i>
                Belum ada siswa yang mengerjakan kuis ini.
            </div>
        <?php else : ?>
            <div class="table-responsive">
                <table id="tablePercobaan" class="table table-bordered table-striped" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Siswa</th>
                            <th>Kelas</th>
                            <th class="text-nowrap" style="min-width: 110px;">Percobaan</th>
                            <th>Mulai</th>
                            <th>Selesai</th>
                            <th>Durasi</th>
                            <th>Benar</th>
                            <th>Salah</th>
                            <th>Nilai</th>
                            <th>Status</th>
                            <th class="text-center text-nowrap" style="width: 190px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($percobaan as $no => $item) : ?>
                            <?php
                            $status = $labelStatus[$item['status']] ?? [$item['status'], 'secondary'];
                            $perluNilai = $item['perlu_nilai'] === true;
                            $sudahDinilaiEsai = ! $perluNilai
                                && $item['punya_esai'] === true
                                && (int) $item['esai_dinilai'] > 0;
                            $statusTampil = $perluNilai ? ['Menunggu Penilaian', 'warning'] : $status;
                            ?>
                            <tr>
                                <td><?= $no + 1 ?></td>
                                <td>
                                    <strong><?= esc($item['siswa_nama']) ?></strong>
                                    <?php if (! empty($item['nisn'])) : ?>
                                        <br><small class="text-muted">NISN <?= esc($item['nisn']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?= $item['kelas_nama'] === null ? '-' : 'Kelas ' . esc($item['kelas_nama']) ?></td>
                                <td class="text-nowrap"><?= esc($item['nomor_percobaan']) ?></td>
                                <td>
                                    <?= ! empty($item['started_at']) ? esc(date('d-m-Y H:i', strtotime((string) $item['started_at']))) : '-' ?>
                                </td>
                                <td>
                                    <?= ! empty($item['finished_at']) ? esc(date('d-m-Y H:i', strtotime((string) $item['finished_at']))) : '-' ?>
                                </td>
                                <td><?= esc($formatDurasi((int) $item['durasi_detik'])) ?></td>
                                <td><?= esc($item['total_benar']) ?></td>
                                <td><?= esc($item['total_salah']) ?></td>
                                <td><strong><?= esc(number_format((float) $item['nilai'], 2, ',', '.')) ?></strong></td>
                                <td><span class="badge badge-<?= esc($statusTampil[1]) ?>"><?= esc($statusTampil[0]) ?></span></td>
                                <td class="text-center text-nowrap">
                                    <?php if ($perluNilai) : ?>
                                        <a href="<?= route_to('guru.hasil.percobaan', $item['id']) ?>"
                                           class="btn btn-sm btn-warning"
                                           title="Nilai jawaban esai">
                                            <i class="fas fa-pen mr-1"></i> Nilai
                                        </a>
                                    <?php elseif ($sudahDinilaiEsai) : ?>
                                        <a href="<?= route_to('guru.hasil.percobaan', $item['id']) ?>"
                                           class="btn btn-sm btn-info"
                                           title="Lihat lembar jawaban">
                                            <i class="fas fa-eye mr-1"></i> Lihat
                                        </a>
                                        <a href="<?= route_to('guru.hasil.percobaan', $item['id']) ?>"
                                           class="btn btn-sm btn-warning"
                                           title="Ubah nilai esai">
                                            <i class="fas fa-edit mr-1"></i> Ubah Nilai
                                        </a>
                                    <?php else : ?>
                                        <a href="<?= route_to('guru.hasil.percobaan', $item['id']) ?>"
                                           class="btn btn-sm btn-info"
                                           title="Lihat lembar jawaban">
                                            <i class="fas fa-eye mr-1"></i> Lihat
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

<?= $this->section('scripts') ?>
<script>
    $(function () {
        eBelajar.dataTable('#tablePercobaan', {
            columnDefs: [{ targets: 0, orderable: false, searchable: false }]
        });
    });
</script>
<?= $this->endSection() ?>
