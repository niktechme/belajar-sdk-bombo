<?php
/**
 * Rincian satu percobaan siswa beserta penilaian esai.
 *
 * @var string     $pageTitle
 * @var array      $kuis
 * @var array      $percobaan
 * @var array|null $siswa
 * @var array      $soal
 * @var array      $ringkasan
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
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Rincian Percobaan
<?= $this->endSection() ?>

<?= $this->section('subtitle') ?>
<div class="small text-muted">
    <?= esc($kuis['judul']) ?>
    <?php if ($siswa !== null) : ?>
        &middot; <?= esc($siswa['nama_lengkap']) ?>
        <?php if (! empty($siswa['nisn'])) : ?>
            (NISN <?= esc($siswa['nisn']) ?>)
        <?php endif; ?>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= route_to('guru.hasil.kuis', $kuis['id']) ?>" class="btn btn-secondary btn-sm">
    <i class="fas fa-arrow-left mr-1"></i> Daftar Percobaan
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row">
    <div class="col-12 col-md-3 mb-3">
        <div class="card card-outline card-primary h-100">
            <div class="card-body text-center">
                <div class="student-score-box mb-2">
                    <span class="student-score"><?= esc($angka($ringkasan['nilai'])) ?></span>
                    <span class="text-muted small">nilai</span>
                </div>
                <span class="badge badge-<?= esc($status[1]) ?>"><?= esc($status[0]) ?></span>
                <p class="text-muted small mb-0 mt-2">
                    Percobaan ke-<?= esc($percobaan['nomor_percobaan']) ?>
                </p>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-3 mb-3">
        <div class="info-box">
            <span class="info-box-icon bg-success"><i class="fas fa-check"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Benar</span>
                <span class="info-box-number"><?= esc($ringkasan['total_benar']) ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-3 mb-3">
        <div class="info-box">
            <span class="info-box-icon bg-danger"><i class="fas fa-times"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Salah</span>
                <span class="info-box-number"><?= esc($ringkasan['total_salah']) ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-3 mb-3">
        <div class="info-box">
            <span class="info-box-icon bg-info"><i class="fas fa-star"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Poin</span>
                <span class="info-box-number">
                    <?= esc($angka($ringkasan['poin'])) ?>
                    <small class="text-muted">/ <?= esc($angka($ringkasan['total_poin'])) ?></small>
                </span>
            </div>
        </div>
    </div>
</div>

<?php if ($ringkasan['menunggu_penilaian']) : ?>
    <div class="alert alert-info">
        <i class="fas fa-hourglass-half mr-1"></i>
        Masih ada jawaban esai yang belum dinilai. Isi <strong>Skor</strong> pada soal esai di bawah,
        lalu klik <strong>Simpan Penilaian</strong>. Nilai percobaan ini belum final.
    </div>
<?php endif; ?>

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">Lembar Jawaban</h3>
        <div class="card-tools">
            <span class="badge badge-light border"><?= esc(count($soal)) ?> soal</span>
        </div>
    </div>
    <div class="card-body">
        <?php if ($soal === []) : ?>
            <div class="alert alert-info mb-0">Rincian jawaban belum tersedia.</div>
        <?php else : ?>
            <?php foreach ($soal as $no => $item) : ?>
                <?php
                $jawaban  = $item['jawaban'];
                $dataSoal = $item['soal'];
                $opsi     = $item['opsi'];
                $jenis    = (string) $dataSoal['jenis'];
                $esai     = $jenis === 'esai';
                $sudahDinilai = $esai && $jawaban['dinilai_oleh'] !== null;

                if ($esai) {
                    $statusJawaban = $sudahDinilai
                        ? (((float) $jawaban['skor'] > 0) ? ['Benar', 'success'] : ['Salah', 'danger'])
                        : ['Belum dinilai', 'warning'];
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
                        <span class="badge badge-light border">Skor <?= esc($angka($jawaban['skor'])) ?></span>
                    </div>

                    <div class="mt-2" style="white-space: pre-line;"><?= esc($dataSoal['pertanyaan']) ?></div>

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
                                ?>
                                <div class="border rounded px-3 py-2 mb-1
                                    <?= $kunci ? 'border-success bg-light' : '' ?>">
                                    <span class="font-weight-bold mr-2"><?= esc($pilihan['label']) ?>.</span>
                                    <?= esc($pilihan['isi']) ?>
                                    <?php if ($kunci) : ?>
                                        <span class="badge badge-success ml-2">Kunci</span>
                                    <?php endif; ?>
                                    <?php if ($dipilih) : ?>
                                        <span class="badge badge-primary ml-2">Jawaban siswa</span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php elseif ($jenis === 'isian') : ?>
                        <div class="mt-2">
                            <span class="text-muted small">Jawaban siswa:</span>
                            <div class="border rounded px-3 py-2 bg-light">
                                <?= $jawaban['jawaban_teks'] === null || $jawaban['jawaban_teks'] === ''
                                    ? '<em class="text-muted">Tidak dijawab</em>'
                                    : esc($jawaban['jawaban_teks']) ?>
                            </div>
                        </div>
                    <?php else : ?>
                        <div class="mt-2">
                            <span class="text-muted small">Jawaban siswa:</span>
                            <div class="border rounded px-3 py-2 bg-light" style="white-space: pre-line;">
                                <?= $jawaban['jawaban_teks'] === null || $jawaban['jawaban_teks'] === ''
                                    ? '<em class="text-muted">Tidak dijawab</em>'
                                    : esc($jawaban['jawaban_teks']) ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($esai) : ?>
                        <form action="<?= route_to('guru.hasil.nilai', $percobaan['id'], $jawaban['id']) ?>"
                              method="post" class="mt-3 border-top pt-3">
                            <?= csrf_field() ?>
                            <div class="form-row">
                                <div class="form-group col-md-3">
                                    <label for="skor-<?= esc($jawaban['id']) ?>">
                                        Skor (0 &ndash; <?= esc($angka($dataSoal['bobot'])) ?>)
                                    </label>
                                    <input type="number" class="form-control" id="skor-<?= esc($jawaban['id']) ?>"
                                           name="skor" min="0" max="<?= esc($dataSoal['bobot']) ?>" step="0.01"
                                           value="<?= esc($jawaban['skor']) ?>" required>
                                </div>
                                <div class="form-group col-md-9">
                                    <label for="catatan-<?= esc($jawaban['id']) ?>">Catatan Guru</label>
                                    <input type="text" class="form-control" id="catatan-<?= esc($jawaban['id']) ?>"
                                           name="catatan_guru" maxlength="1000"
                                           value="<?= esc((string) ($jawaban['catatan_guru'] ?? '')) ?>"
                                           placeholder="Catatan untuk siswa (opsional)">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="fas fa-save mr-1"></i>
                                <?= $sudahDinilai ? 'Perbarui Penilaian' : 'Simpan Penilaian' ?>
                            </button>
                            <?php if ($sudahDinilai && ! empty($jawaban['dinilai_pada'])) : ?>
                                <small class="text-muted ml-2">
                                    Dinilai <?= esc(date('d-m-Y H:i', strtotime((string) $jawaban['dinilai_pada']))) ?>
                                </small>
                            <?php endif; ?>
                        </form>
                    <?php endif; ?>

                    <?php if (! empty($dataSoal['pembahasan'])) : ?>
                        <div class="alert alert-light border mt-3 mb-0">
                            <strong><i class="fas fa-lightbulb mr-1"></i> Pembahasan</strong>
                            <div style="white-space: pre-line;"><?= esc($dataSoal['pembahasan']) ?></div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
