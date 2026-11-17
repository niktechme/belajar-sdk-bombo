<?php
/**
 * Komponen laporan efektivitas belajar (Modul F).
 *
 * @var array<string, mixed>       $laporan
 * @var list<array<string, mixed>> $daftarPasangan
 * @var list<array<string, mixed>> $opsiMapel
 * @var list<array<string, mixed>> $opsiKelas
 * @var array<string, int>         $filter
 * @var string                     $urlFilter
 * @var string                     $urlExcel
 * @var string                     $urlPdf
 * @var string                     $judulLaporan
 */
$pasangan  = $laporan['pasangan'];
$ringkasan = $laporan['ringkasan'];
$preTest   = $laporan['pre'];

$format = static function ($nilai, int $desimal = 2): string {
    return $nilai === null ? '-' : number_format((float) $nilai, $desimal, ',', '.');
};

$warnaKategori = [
    'Tinggi' => 'success',
    'Sedang' => 'warning',
    'Rendah' => 'danger',
];
?>
<div class="row">
    <div class="col-12 col-lg-3 col-md-6">
        <div class="info-box">
            <span class="info-box-icon bg-secondary"><i class="fas fa-arrow-left"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Rata-rata Pre-Test</span>
                <span class="info-box-number"><?= esc($format($ringkasan['rataPre'])) ?></span>
                <span class="info-box-text"><?= esc($ringkasan['jumlahBerpasangan']) ?> siswa berpasangan</span>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-3 col-md-6">
        <div class="info-box">
            <span class="info-box-icon bg-primary"><i class="fas fa-arrow-right"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Rata-rata Post-Test</span>
                <span class="info-box-number"><?= esc($format($ringkasan['rataPost'])) ?></span>
                <span class="info-box-text">KKM <?= esc($format($laporan['kkm'])) ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-3 col-md-6">
        <div class="info-box">
            <span class="info-box-icon bg-warning"><i class="fas fa-chart-line"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Rata-rata N-Gain</span>
                <span class="info-box-number"><?= esc($format($ringkasan['rataGain'], 4)) ?></span>
                <span class="info-box-text">Skala 0–1</span>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-3 col-md-6">
        <div class="info-box">
            <span class="info-box-icon bg-success"><i class="fas fa-check-circle"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Ketuntasan</span>
                <span class="info-box-number"><?= esc($format($ringkasan['persentaseTuntas'])) ?>%</span>
                <span class="info-box-text"><?= esc($ringkasan['jumlahTuntas']) ?> tuntas, <?= esc($ringkasan['jumlahBelum']) ?> belum</span>
            </div>
        </div>
    </div>
</div>

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title"><?= esc($judulLaporan) ?></h3>
        <div class="card-tools">
            <a href="<?= esc($urlExcel) ?>?<?= http_build_query($filter) ?>" class="btn btn-success btn-sm mr-1">
                <i class="fas fa-file-excel mr-1"></i> Excel
            </a>
            <a href="<?= esc($urlPdf) ?>?<?= http_build_query($filter) ?>" class="btn btn-danger btn-sm">
                <i class="fas fa-file-pdf mr-1"></i> PDF
            </a>
        </div>
    </div>
    <div class="card-body">
        <form method="get" action="<?= esc($urlFilter) ?>" class="form-row mb-3">
            <div class="form-group col-12 col-md-3">
                <label class="small">Mata Pelajaran</label>
                <select name="mapel_id" class="form-control form-control-sm">
                    <option value="">Semua Mata Pelajaran</option>
                    <?php foreach ($opsiMapel as $item) : ?>
                        <option value="<?= esc($item['id']) ?>" <?= (int) $filter['mapel_id'] === (int) $item['id'] ? 'selected' : '' ?>>
                            <?= esc($item['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group col-12 col-md-2">
                <label class="small">Kelas</label>
                <select name="kelas_id" class="form-control form-control-sm">
                    <option value="">Semua Kelas</option>
                    <?php foreach ($opsiKelas as $item) : ?>
                        <option value="<?= esc($item['id']) ?>" <?= (int) $filter['kelas_id'] === (int) $item['id'] ? 'selected' : '' ?>>
                            Kelas <?= esc($item['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group col-12 col-md-5">
                <label class="small">Pasangan Pre-Test &amp; Post-Test</label>
                <select name="post_test_id" class="form-control form-control-sm">
                    <?php if ($daftarPasangan === []) : ?>
                        <option value="">Belum ada pasangan pre-test/post-test</option>
                    <?php endif; ?>
                    <?php foreach ($daftarPasangan as $item) : ?>
                        <option value="<?= esc($item['id']) ?>" <?= (int) $filter['post_test_id'] === (int) $item['id'] ? 'selected' : '' ?>>
                            <?= esc($item['judul']) ?> — pre-test: <?= esc($item['pre_judul']) ?>
                            (<?= esc($item['mapel_nama']) ?>, Kelas <?= esc($item['kelas_nama']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group col-12 col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary btn-sm mr-2">
                    <i class="fas fa-filter mr-1"></i> Terapkan
                </button>
                <a href="<?= esc($urlFilter) ?>" class="btn btn-secondary btn-sm">Atur Ulang</a>
            </div>
        </form>

        <?php if ($pasangan === null) : ?>
            <div class="alert alert-info mb-0">
                <i class="fas fa-info-circle mr-1"></i>
                Belum ada pasangan pre-test dan post-test yang dapat direkap. Buat kuis pre-test dan
                post-test pada mapel serta kelas yang sama, lalu hubungkan keduanya.
            </div>
        <?php else : ?>
            <div class="alert alert-light border mb-3">
                <div class="row">
                    <div class="col-md-6">
                        <strong>Pre-Test:</strong> <?= esc($preTest['judul'] ?? '-') ?><br>
                        <strong>Post-Test:</strong> <?= esc($pasangan['judul']) ?>
                    </div>
                    <div class="col-md-6">
                        <strong>Mapel/Kelas:</strong> <?= esc($pasangan['mapel_nama']) ?>, Kelas <?= esc($pasangan['kelas_nama']) ?><br>
                        <strong>Tahun Ajaran:</strong> <?= esc($pasangan['tahun'] ?? '-') ?> Semester <?= esc($pasangan['semester'] ?? '-') ?>
                    </div>
                </div>
                <div class="small text-muted mt-2">
                    Nilai pre-test memakai percobaan <strong><?= esc($laporan['aturan']['pre'] === 'tertinggi' ? 'tertinggi' : 'pertama') ?></strong>,
                    post-test memakai percobaan <strong><?= esc($laporan['aturan']['post'] === 'tertinggi' ? 'tertinggi' : 'pertama') ?></strong>.
                    KKM: <?= esc($format($laporan['kkm'])) ?>.
                </div>
            </div>

            <div class="row mb-2">
                <div class="col-12 col-lg-5">
                    <div class="card card-body p-2">
                        <canvas id="grafikNilaiEfektivitas" height="190"></canvas>
                    </div>
                </div>
                <div class="col-12 col-lg-3">
                    <div class="card card-body p-2">
                        <canvas id="grafikKategoriEfektivitas" height="190"></canvas>
                    </div>
                </div>
                <div class="col-12 col-lg-4">
                    <div class="card card-body p-2 h-100">
                        <h6 class="mb-2">Sebaran Kategori N-Gain</h6>
                        <?php foreach (['Tinggi', 'Sedang', 'Rendah'] as $kategori) : ?>
                            <div class="d-flex justify-content-between border-bottom py-1">
                                <span>
                                    <span class="badge badge-<?= esc($warnaKategori[$kategori]) ?>"><?= esc($kategori) ?></span>
                                </span>
                                <strong><?= esc($ringkasan['distribusi'][$kategori] ?? 0) ?> siswa</strong>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table id="tableEfektivitas" class="table table-bordered table-striped" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>NISN</th>
                            <th>Nama Siswa</th>
                            <th>Pre-Test</th>
                            <th>Post-Test</th>
                            <th>N-Gain</th>
                            <th>Kategori</th>
                            <th>KKM</th>
                            <th>Ketuntasan</th>
                            <th>Percobaan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($laporan['baris'] as $no => $item) : ?>
                            <tr>
                                <td><?= $no + 1 ?></td>
                                <td><?= esc($item['nisn']) ?></td>
                                <td><?= esc($item['nama_lengkap']) ?></td>
                                <td><?= esc($format($item['nilai_pre'])) ?></td>
                                <td><?= esc($format($item['nilai_post'])) ?></td>
                                <td><?= esc($format($item['gain'], 4)) ?></td>
                                <td>
                                    <?php if ($item['kategori'] === null) : ?>
                                        <span class="text-muted">-</span>
                                    <?php else : ?>
                                        <span class="badge badge-<?= esc($warnaKategori[$item['kategori']] ?? 'secondary') ?>">
                                            <?= esc($item['kategori']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td><?= esc($format($item['kkm'])) ?></td>
                                <td>
                                    <?php if ($item['tuntas'] === null) : ?>
                                        <span class="text-muted">-</span>
                                    <?php elseif ($item['tuntas']) : ?>
                                        <span class="badge badge-success">Tuntas</span>
                                    <?php else : ?>
                                        <span class="badge badge-danger">Belum Tuntas</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        Pre: <?= $item['pre_nomor'] === null ? '-' : 'ke-' . esc($item['pre_nomor']) ?><br>
                                        Post: <?= $item['post_nomor'] === null ? '-' : 'ke-' . esc($item['post_nomor']) ?>
                                    </small>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
