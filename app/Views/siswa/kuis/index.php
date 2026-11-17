<?php
/**
 * Daftar latihan dan ujian untuk siswa.
 *
 * @var string $pageTitle
 * @var array  $kuis
 * @var string $jenisAktif
 */
$labelJenis = [
    'latihan'   => ['Latihan', 'success', 'fas fa-pen-alt'],
    'pre_test'  => ['Pre-Test', 'warning', 'fas fa-flag'],
    'post_test' => ['Post-Test', 'primary', 'fas fa-trophy'],
];
$jenisAktifLabel = $jenisAktif !== '' ? ($labelJenis[$jenisAktif][0] ?? $jenisAktif) : '';

$tombolKerjakanLagi = static function (array $item): string {
    return '<a href="' . route_to('siswa.kuis.detail', $item['id']) . '" class="btn btn-success btn-block mt-2">'
        . '<i class="fas fa-redo mr-1"></i> Kerjakan Lagi</a>';
};
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Latihan dan Ujian
<?= $this->endSection() ?>

<?= $this->section('subtitle') ?>
<div class="small text-muted">Pilih latihan atau ujian yang tersedia untuk kelasmu.</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="student-hero mb-4">
    <div class="row align-items-center">
        <div class="col-12 col-md-8">
            <h2 class="h4 font-weight-bold mb-1">Siap Mengerjakan?</h2>
            <p class="mb-0">
                Kerjakan latihan dengan teliti. Jawabanmu tersimpan otomatis selama waktu masih tersedia.
            </p>
        </div>
        <div class="col-12 col-md-4 text-center text-md-right">
            <i class="fas fa-clipboard-list student-hero-icon"></i>
        </div>
    </div>
</div>

<?php if ($jenisAktifLabel !== '') : ?>
    <div class="alert alert-info d-flex justify-content-between align-items-center">
        <span><i class="fas fa-filter mr-1"></i> Menampilkan: <strong><?= esc($jenisAktifLabel) ?></strong></span>
        <a href="<?= route_to('siswa.kuis') ?>" class="btn btn-sm btn-outline-primary">Tampilkan Semua</a>
    </div>
<?php endif; ?>

<?php if ($kuis === []) : ?>
    <div class="card card-outline card-warning">
        <div class="card-body text-center py-5">
            <i class="fas fa-clipboard empty-state-icon"></i>
            <p class="text-muted mt-2 mb-0">
                <?= $jenisAktifLabel !== ''
                    ? 'Belum ada ' . esc(strtolower($jenisAktifLabel)) . ' yang tersedia. Silakan cek kembali nanti.'
                    : 'Belum ada latihan atau ujian yang tersedia. Silakan cek kembali nanti.' ?>
            </p>
        </div>
    </div>
<?php else : ?>
    <div class="row">
        <?php foreach ($kuis as $item) : ?>
            <?php
            $jenis    = $labelJenis[$item['jenis']] ?? [$item['jenis'], 'secondary', 'fas fa-file-alt'];
            $berjalan = $item['percobaan_berjalan'];
            $ditutup  = (string) $item['status'] === 'selesai';
            $dipublikasikan = (string) $item['status'] === 'dipublikasikan';
            $idHasil  = $item['id_hasil'];
            $sudahSelesai = (int) $item['percobaan_selesai'] > 0;
            $aturanHasil  = (string) $item['aturan_hasil'];
            $bolehLihatHasil = $item['hasil_boleh_dilihat'] === true;
            $bisaKerjakanLagi = $dipublikasikan
                && $sudahSelesai
                && $item['alasan'] === null
                && (int) $item['sisa_percobaan'] > 0;
            $catatanTidakBisaUlang = $dipublikasikan && $item['alasan'] !== null;
            ?>
            <div class="col-12 col-md-6 col-xl-4 mb-3">
                <div class="card card-outline card-<?= esc($jenis[1]) ?> h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="badge badge-<?= esc($jenis[1]) ?>">
                                <i class="<?= esc($jenis[2]) ?> mr-1"></i><?= esc($jenis[0]) ?>
                            </span>
                            <?php if ($item['nilai_tertinggi'] !== null && $bolehLihatHasil) : ?>
                                <span class="badge badge-light border">
                                    Nilai terbaik <?= esc(number_format((float) $item['nilai_tertinggi'], 2, ',', '.')) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <h3 class="h5 font-weight-bold"><?= esc($item['judul']) ?></h3>
                        <p class="text-muted small mb-2">
                            <i class="fas fa-book mr-1"></i><?= esc($item['mapel_nama']) ?>
                            <span class="ml-2"><i class="fas fa-chalkboard-teacher mr-1"></i><?= esc($item['guru_nama']) ?></span>
                        </p>

                        <?php if (! empty($item['deskripsi'])) : ?>
                            <p class="small text-muted"><?= esc(character_limiter((string) $item['deskripsi'], 120)) ?></p>
                        <?php endif; ?>

                        <ul class="list-unstyled small text-muted mb-3">
                            <li>
                                <i class="fas fa-list-ol mr-1"></i>
                                <?= (int) $item['jumlah_soal'] > 0 ? esc($item['jumlah_soal']) . ' soal' : 'Seluruh soal' ?>
                            </li>
                            <li>
                                <i class="fas fa-clock mr-1"></i>
                                <?= (int) $item['durasi_menit'] > 0 ? esc($item['durasi_menit']) . ' menit' : 'Tanpa batas waktu' ?>
                            </li>
                            <li>
                                <i class="fas fa-redo mr-1"></i>
                                Sisa percobaan: <?= esc($item['sisa_percobaan']) ?> dari <?= esc($item['batas_percobaan']) ?>
                            </li>
                        </ul>

                        <div class="mt-auto">
                            <?php if ($berjalan !== null) : ?>
                                <div class="alert alert-warning py-2 small">
                                    <i class="fas fa-hourglass-half mr-1"></i>
                                    Kamu masih memiliki percobaan yang sedang berjalan.
                                </div>
                                <a href="<?= route_to('siswa.kuis.kerjakan', $berjalan['id']) ?>" class="btn btn-warning btn-block">
                                    <i class="fas fa-play mr-1"></i> Lanjutkan
                                </a>
                            <?php elseif ($sudahSelesai && $bolehLihatHasil) : ?>
                                <a href="<?= route_to('siswa.kuis.hasil', $idHasil) ?>" class="btn btn-info btn-block">
                                    <i class="fas fa-chart-bar mr-1"></i> Lihat Hasil
                                </a>
                                <?= $bisaKerjakanLagi ? $tombolKerjakanLagi($item) : '' ?>
                                <?php if ($catatanTidakBisaUlang) : ?>
                                    <span class="d-block text-muted small mt-2"><?= esc($item['alasan']) ?></span>
                                <?php endif; ?>
                            <?php elseif ($sudahSelesai && $aturanHasil === 'tidak') : ?>
                                <div class="alert alert-secondary py-2 small mb-0">
                                    <i class="fas fa-eye-slash mr-1"></i> Hasil Tidak Ditampilkan
                                </div>
                                <?= $bisaKerjakanLagi ? $tombolKerjakanLagi($item) : '' ?>
                                <?php if ($catatanTidakBisaUlang) : ?>
                                    <span class="d-block text-muted small mt-2"><?= esc($item['alasan']) ?></span>
                                <?php endif; ?>
                            <?php elseif ($sudahSelesai) : ?>
                                <div class="alert alert-info py-2 small mb-0">
                                    <i class="fas fa-hourglass-half mr-1"></i> Menunggu hasil
                                    <span class="d-block text-muted">Hasil akan tampil setelah kuis ditutup oleh guru.</span>
                                </div>
                                <?= $bisaKerjakanLagi ? $tombolKerjakanLagi($item) : '' ?>
                                <?php if ($catatanTidakBisaUlang) : ?>
                                    <span class="d-block text-muted small mt-2"><?= esc($item['alasan']) ?></span>
                                <?php endif; ?>
                            <?php elseif ($ditutup) : ?>
                                <div class="alert alert-secondary py-2 small mb-0">
                                    <i class="fas fa-lock mr-1"></i> Kuis Ditutup
                                </div>
                            <?php elseif ($dipublikasikan && $item['alasan'] === null) : ?>
                                <a href="<?= route_to('siswa.kuis.detail', $item['id']) ?>" class="btn btn-success btn-block">
                                    <i class="fas fa-play mr-1"></i> Mulai
                                </a>
                            <?php else : ?>
                                <div class="alert alert-light border py-2 small mb-0">
                                    <i class="fas fa-lock mr-1"></i>
                                    <?= esc($item['alasan'] ?? 'Kuis ini belum dapat dikerjakan.') ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
