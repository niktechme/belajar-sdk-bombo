<?php
/**
 * Tampilan hasil percobaan siswa.
 *
 * @var string     $pageTitle
 * @var array      $kuis
 * @var array      $percobaan
 * @var array      $soal
 * @var array      $ringkasan
 * @var float|null $nilaiTertinggi
 */
$labelJenis = [
    'pilihan_ganda' => 'Pilihan Ganda',
    'benar_salah'   => 'Benar / Salah',
    'isian'         => 'Isian Singkat',
    'esai'          => 'Esai',
];
$labelStatus = [
    'berjalan'           => ['Berjalan', 'secondary'],
    'selesai'            => ['Selesai', 'success'],
    'habis_waktu'        => ['Habis Waktu', 'warning'],
    'menunggu_penilaian' => ['Menunggu Penilaian', 'info'],
    'dinilai'            => ['Dinilai', 'primary'],
];

$status = $labelStatus[$percobaan['status']] ?? [$percobaan['status'], 'secondary'];
$angka  = static fn ($nilai): string => number_format((float) $nilai, 2, ',', '.');
$nilai  = (float) $ringkasan['nilai'];
$warna  = $nilai >= 75 ? 'success' : ($nilai >= 60 ? 'warning' : 'danger');
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Hasil: <?= esc($kuis['judul']) ?>
<?= $this->endSection() ?>

<?= $this->section('subtitle') ?>
<div class="small text-muted">
    Percobaan ke-<?= esc($percobaan['nomor_percobaan']) ?>
    &middot; <span class="badge badge-<?= esc($status[1]) ?>"><?= esc($status[0]) ?></span>
</div>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= route_to('siswa.kuis.detail', $kuis['id']) ?>" class="btn btn-secondary btn-sm">
    <i class="fas fa-arrow-left mr-1"></i> Detail Kuis
</a>
<a href="<?= route_to('siswa.kuis') ?>" class="btn btn-primary btn-sm">
    <i class="fas fa-list mr-1"></i> Daftar Kuis
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="student-hero mb-4">
    <div class="row align-items-center">
        <div class="col-12 col-md-8">
            <h2 class="h4 font-weight-bold mb-1">Hasil Pengerjaanmu</h2>
            <p class="mb-0"><?= esc($kuis['judul']) ?></p>
            <?php if ($nilaiTertinggi !== null) : ?>
                <p class="mb-0 small mt-1">
                    Nilai terbaikmu pada kuis ini: <strong><?= esc($angka($nilaiTertinggi)) ?></strong>
                </p>
            <?php endif; ?>
        </div>
        <div class="col-12 col-md-4 text-center text-md-right">
            <div class="student-score-box">
                <span class="student-score"><?= esc($angka($nilai)) ?></span>
                <span class="text-muted small">nilai</span>
            </div>
        </div>
    </div>
</div>

<?php if ($ringkasan['menunggu_penilaian']) : ?>
    <div class="alert alert-info">
        <i class="fas fa-hourglass-half mr-1"></i>
        Sebagian jawaban esai belum dinilai guru. Nilai di atas masih sementara.
    </div>
<?php endif; ?>

<div class="row mb-3">
    <div class="col-6 col-md-3 mb-2">
        <div class="card card-outline card-success h-100">
            <div class="card-body text-center">
                <div class="h3 mb-0 text-success"><?= esc($ringkasan['total_benar']) ?></div>
                <div class="small text-muted">Benar</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3 mb-2">
        <div class="card card-outline card-danger h-100">
            <div class="card-body text-center">
                <div class="h3 mb-0 text-danger"><?= esc($ringkasan['total_salah']) ?></div>
                <div class="small text-muted">Salah</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3 mb-2">
        <div class="card card-outline card-info h-100">
            <div class="card-body text-center">
                <div class="h3 mb-0 text-info"><?= esc($ringkasan['jumlah_soal']) ?></div>
                <div class="small text-muted">Soal Dikerjakan</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3 mb-2">
        <div class="card card-outline card-primary h-100">
            <div class="card-body text-center">
                <div class="h3 mb-0 text-primary">
                    <?= esc($angka($ringkasan['poin'])) ?><small class="text-muted">/<?= esc($angka($ringkasan['total_poin'])) ?></small>
                </div>
                <div class="small text-muted">Poin</div>
            </div>
        </div>
    </div>
</div>

<div class="card card-outline card-<?= esc($warna) ?>">
    <div class="card-header">
        <h3 class="card-title">Rincian Jawaban</h3>
    </div>
    <div class="card-body">
        <?php foreach ($soal as $no => $item) : ?>
            <?php
            $jawaban  = $item['jawaban'];
            $dataSoal = $item['soal'];
            $opsi     = $item['opsi'];
            $jenis    = (string) $dataSoal['jenis'];
            $esai     = $jenis === 'esai';
            $belumDinilai = $esai && $jawaban['dinilai_oleh'] === null;

            if ($belumDinilai) {
                $statusJawaban = ['Menunggu penilaian', 'warning'];
            } elseif ((int) $jawaban['is_benar'] === 1) {
                $statusJawaban = ['Benar', 'success'];
            } else {
                $statusJawaban = ['Salah', 'danger'];
            }
            ?>
            <div class="border rounded p-3 mb-3">
                <div class="d-flex justify-content-between align-items-start">
                    <span class="badge badge-primary">Soal <?= $no + 1 ?></span>
                    <span class="badge badge-<?= esc($statusJawaban[1]) ?>"><?= esc($statusJawaban[0]) ?></span>
                </div>

                <div class="mt-2">
                    <span class="badge badge-light border"><?= esc($labelJenis[$jenis] ?? $jenis) ?></span>
                    <span class="badge badge-light border">
                        Skor <?= esc($angka($jawaban['skor'])) ?> / <?= esc($angka($dataSoal['bobot'])) ?>
                    </span>
                </div>

                <div class="mt-2" style="white-space: pre-line; font-size: 1.02rem;">
                    <?= esc($dataSoal['pertanyaan']) ?>
                </div>

                <?php if (! empty($dataSoal['gambar'])) : ?>
                    <img src="<?= base_url($dataSoal['gambar']) ?>" class="img-fluid rounded mt-2 mb-2"
                         style="max-width: 320px;" alt="Gambar soal">
                <?php endif; ?>

                <?php if (in_array($jenis, ['pilihan_ganda', 'benar_salah'], true)) : ?>
                    <div class="mt-2">
                        <?php foreach ($opsi as $pilihan) : ?>
                            <?php
                            $dipilih = (int) $jawaban['opsi_id'] === (int) $pilihan['id'];
                            $kunci   = (int) $pilihan['is_kunci'] === 1;
                            $kelas   = $kunci ? 'border-success bg-light' : 'border-light';
                            ?>
                            <div class="border rounded px-3 py-2 mb-1 <?= esc($kelas) ?>">
                                <span class="font-weight-bold mr-2"><?= esc($pilihan['label']) ?>.</span>
                                <?= esc($pilihan['isi']) ?>
                                <?php if ($kunci) : ?>
                                    <span class="badge badge-success ml-2">Kunci</span>
                                <?php endif; ?>
                                <?php if ($dipilih) : ?>
                                    <span class="badge badge-<?= $kunci ? 'success' : 'danger' ?> ml-2">Jawabanmu</span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else : ?>
                    <div class="mt-2">
                        <span class="text-muted small">Jawabanmu:</span>
                        <div class="border rounded px-3 py-2 bg-light" style="white-space: pre-line;">
                            <?= $jawaban['jawaban_teks'] === null || $jawaban['jawaban_teks'] === ''
                                ? '<em class="text-muted">Tidak dijawab</em>'
                                : esc($jawaban['jawaban_teks']) ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($esai && ! empty($jawaban['catatan_guru'])) : ?>
                    <div class="alert alert-info mt-2 mb-0 py-2">
                        <strong><i class="fas fa-comment-dots mr-1"></i> Catatan Guru:</strong>
                        <?= esc($jawaban['catatan_guru']) ?>
                    </div>
                <?php endif; ?>

                <?php if (! empty($dataSoal['pembahasan'])) : ?>
                    <div class="alert alert-light border mt-2 mb-0">
                        <strong><i class="fas fa-lightbulb mr-1"></i> Pembahasan</strong>
                        <div style="white-space: pre-line;"><?= esc($dataSoal['pembahasan']) ?></div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?= $this->endSection() ?>
