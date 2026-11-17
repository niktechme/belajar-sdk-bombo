<?php
/**
 * Detail kuis sebelum dikerjakan siswa.
 *
 * @var string      $pageTitle
 * @var array       $kuis
 * @var string      $mapel
 * @var string      $guru
 * @var array       $riwayat
 * @var array|null  $berjalan
 * @var float|null  $nilaiTertinggi
 * @var int         $jumlahKomposisi
 * @var string|null $alasan
 * @var bool        $bisaMulai
 */
$labelJenis = [
    'latihan'   => ['Latihan', 'success'],
    'pre_test'  => ['Pre-Test', 'warning'],
    'post_test' => ['Post-Test', 'primary'],
];
$labelStatus = [
    'berjalan'           => ['Berjalan', 'secondary'],
    'selesai'            => ['Selesai', 'success'],
    'habis_waktu'        => ['Habis Waktu', 'warning'],
    'menunggu_penilaian' => ['Menunggu Penilaian', 'info'],
    'dinilai'            => ['Dinilai', 'primary'],
];
$labelHasil = [
    'tidak'   => 'Hasil tidak ditampilkan',
    'segera'  => 'Hasil tampil setelah selesai mengerjakan',
    'setelah' => 'Hasil tampil setelah kuis ditutup guru',
];

$jenis      = $labelJenis[$kuis['jenis']] ?? [$kuis['jenis'], 'secondary'];
$aturanHasil = (string) ($kuis['tampilkan_hasil'] ?? 'setelah');
$sisaPercobaan = max(0, (int) $kuis['batas_percobaan'] - count($riwayat));

$formatDurasi = static function (int $detik): string {
    if ($detik <= 0) {
        return '-';
    }

    return intdiv($detik, 60) . ' mnt ' . ($detik % 60) . ' dtk';
};
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
<?= esc($kuis['judul']) ?>
<?= $this->endSection() ?>

<?= $this->section('subtitle') ?>
<div class="small text-muted">
    <?= esc($mapel) ?><?= $guru !== '' ? ' &middot; ' . esc($guru) : '' ?>
    &middot; <span class="badge badge-<?= esc($jenis[1]) ?>"><?= esc($jenis[0]) ?></span>
</div>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= route_to('siswa.kuis') ?>" class="btn btn-secondary btn-sm">
    <i class="fas fa-arrow-left mr-1"></i> Daftar Kuis
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="student-hero mb-4">
    <div class="row align-items-center">
        <div class="col-12 col-md-8">
            <h2 class="h4 font-weight-bold mb-1"><?= esc($kuis['judul']) ?></h2>
            <p class="mb-0">
                <?= (int) $kuis['jumlah_soal'] > 0 ? esc($kuis['jumlah_soal']) . ' soal' : 'Seluruh soal' ?>
                &middot;
                <?= (int) $kuis['durasi_menit'] > 0 ? esc($kuis['durasi_menit']) . ' menit' : 'Tanpa batas waktu' ?>
                &middot; <?= esc($jumlahKomposisi) ?> soal tersedia
            </p>
        </div>
        <div class="col-12 col-md-4 text-center text-md-right">
            <i class="<?= esc($jenis[1] === 'warning' ? 'fas fa-flag' : ($jenis[1] === 'primary' ? 'fas fa-trophy' : 'fas fa-pen-alt')) ?> student-hero-icon"></i>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12 col-lg-8 mb-3">
        <div class="card card-outline card-<?= esc($jenis[1]) ?>">
            <div class="card-header">
                <h3 class="card-title">Petunjuk Pengerjaan</h3>
            </div>
            <div class="card-body">
                <?php if (! empty($kuis['deskripsi'])) : ?>
                    <p style="white-space: pre-line;"><?= esc($kuis['deskripsi']) ?></p>
                <?php else : ?>
                    <p class="text-muted">Kerjakan seluruh soal dengan teliti. Jawaban tersimpan otomatis.</p>
                <?php endif; ?>

                <ul class="mb-0">
                    <li>Batas percobaan: <strong><?= esc($kuis['batas_percobaan']) ?> kali</strong>.</li>
                    <li>Sisa percobaanmu: <strong><?= esc($sisaPercobaan) ?> kali</strong>.</li>
                    <li>Urutan soal dan pilihan jawaban dapat diacak oleh guru.</li>
                    <li><?= esc($labelHasil[$aturanHasil] ?? $labelHasil['setelah']) ?>.</li>
                </ul>
            </div>
        </div>

        <?php if ($riwayat !== []) : ?>
            <div class="card card-outline card-info">
                <div class="card-header">
                    <h3 class="card-title">Riwayat Percobaan</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0">
                            <thead>
                                <tr>
                                    <th>Ke-</th>
                                    <th>Mulai</th>
                                    <th>Selesai</th>
                                    <th>Durasi</th>
                                    <th>Nilai</th>
                                    <th>Status</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($riwayat as $baris) : ?>
                                    <?php $status = $labelStatus[$baris['status']] ?? [$baris['status'], 'secondary']; ?>
                                    <tr>
                                        <td><?= esc($baris['nomor_percobaan']) ?></td>
                                        <td><?= ! empty($baris['started_at']) ? esc(date('d-m-Y H:i', strtotime((string) $baris['started_at']))) : '-' ?></td>
                                        <td><?= ! empty($baris['finished_at']) ? esc(date('d-m-Y H:i', strtotime((string) $baris['finished_at']))) : '-' ?></td>
                                        <td><?= esc($formatDurasi((int) $baris['durasi_detik'])) ?></td>
                                        <td>
                                            <?= esc(number_format((float) $baris['nilai'], 2, ',', '.')) ?>
                                        </td>
                                        <td><span class="badge badge-<?= esc($status[1]) ?>"><?= esc($status[0]) ?></span></td>
                                        <td class="text-center">
                                            <?php if ((string) $baris['status'] === 'berjalan') : ?>
                                                <a href="<?= route_to('siswa.kuis.kerjakan', $baris['id']) ?>" class="btn btn-warning btn-sm">
                                                    Lanjutkan
                                                </a>
                                            <?php else : ?>
                                                <a href="<?= route_to('siswa.kuis.hasil', $baris['id']) ?>" class="btn btn-info btn-sm">
                                                    Hasil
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
        <?php endif; ?>
    </div>

    <div class="col-12 col-lg-4 mb-3">
        <div class="card card-outline card-primary">
            <div class="card-body text-center">
                <?php if ($nilaiTertinggi !== null) : ?>
                    <div class="student-score-box mb-3">
                        <span class="student-score"><?= esc(number_format($nilaiTertinggi, 2, ',', '.')) ?></span>
                        <span class="text-muted small">nilai terbaik</span>
                    </div>
                <?php endif; ?>

                <?php if ($berjalan !== null) : ?>
                    <div class="alert alert-warning small">
                        Kamu masih memiliki percobaan yang sedang berjalan. Lanjutkan sekarang sebelum waktu habis.
                    </div>
                    <a href="<?= route_to('siswa.kuis.kerjakan', $berjalan['id']) ?>" class="btn btn-warning btn-block btn-lg">
                        <i class="fas fa-play mr-1"></i> Lanjutkan Mengerjakan
                    </a>
                <?php elseif ($bisaMulai) : ?>
                    <form action="<?= route_to('siswa.kuis.mulai', $kuis['id']) ?>" method="post"
                          data-konfirmasi="<?= esc($kuis['judul']) ?>"
                          data-konfirmasi-judul="Mulai mengerjakan?"
                          data-konfirmasi-teks="Kuis <strong><?= esc($kuis['judul']) ?></strong> akan dimulai sekarang. Waktu pengerjaan akan berjalan. Lanjutkan?"
                          data-konfirmasi-tombol="Ya, Mulai"
                          data-konfirmasi-ikon="question"
                          data-konfirmasi-warna="#28a745">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-success btn-block btn-lg">
                            <i class="fas fa-play mr-1"></i> Mulai Mengerjakan
                        </button>
                    </form>
                <?php else : ?>
                    <div class="alert alert-light border small mb-0">
                        <?= esc($alasan ?? 'Kuis ini belum dapat dikerjakan.') ?>
                    </div>
                <?php endif; ?>

                <a href="<?= route_to('siswa.kuis') ?>" class="btn btn-link btn-block mt-2">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali ke daftar
                </a>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
