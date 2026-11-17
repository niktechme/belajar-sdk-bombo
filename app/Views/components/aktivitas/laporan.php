<?php
/**
 * Komponen tabel laporan aktivitas belajar.
 *
 * @var list<array<string, mixed>> $aktivitas
 * @var array<string, int>          $ringkasan
 * @var array                       $kelas
 * @var array                       $siswa
 * @var array                       $materi
 * @var array<string, mixed>        $filter
 * @var string                      $urlFilter
 * @var string                      $urlEkspor
 * @var string                      $judul
 */
$jenisAktivitas = [
    'materi'         => 'Membuka Materi',
    'materi_dibaca'  => 'Sudah Dibaca',
    'materi_selesai' => 'Selesai Belajar',
    'kuis'           => 'Mengerjakan Kuis',
    'login'          => 'Masuk Aplikasi',
    'logout'         => 'Keluar Aplikasi',
];
?>
<div class="row">
    <div class="col-12 col-lg-3 col-md-6">
        <div class="info-box">
            <span class="info-box-icon bg-primary"><i class="fas fa-list"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Total Aktivitas</span>
                <span class="info-box-number"><?= esc($ringkasan['totalData']) ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-3 col-md-6">
        <div class="info-box">
            <span class="info-box-icon bg-success"><i class="fas fa-clock"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Total Durasi (menit)</span>
                <span class="info-box-number"><?= esc(round($ringkasan['totalDurasi'] / 60)) ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-3 col-md-6">
        <div class="info-box">
            <span class="info-box-icon bg-warning"><i class="fas fa-user-check"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Siswa Aktif</span>
                <span class="info-box-number"><?= esc($ringkasan['siswaAktif']) ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-3 col-md-6">
        <div class="info-box">
            <span class="info-box-icon bg-info"><i class="fas fa-flag-checkered"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Materi Selesai</span>
                <span class="info-box-number"><?= esc($ringkasan['materiSelesai']) ?></span>
            </div>
        </div>
    </div>
</div>

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title"><?= esc($judul) ?></h3>
        <div class="card-tools">
            <a href="<?= esc($urlEkspor) ?>?<?= http_build_query($filter) ?>" class="btn btn-success btn-sm">
                <i class="fas fa-file-excel mr-1"></i> Ekspor Excel
            </a>
        </div>
    </div>
    <div class="card-body">
        <form method="get" action="<?= esc($urlFilter) ?>" class="form-row mb-3">
            <div class="form-group col-6 col-md-2">
                <label class="small">Dari Tanggal</label>
                <input type="date" name="dari" class="form-control form-control-sm" value="<?= esc($filter['dari']) ?>">
            </div>
            <div class="form-group col-6 col-md-2">
                <label class="small">Sampai Tanggal</label>
                <input type="date" name="sampai" class="form-control form-control-sm" value="<?= esc($filter['sampai']) ?>">
            </div>
            <div class="form-group col-6 col-md-2">
                <label class="small">Kelas</label>
                <select name="kelas_id" class="form-control form-control-sm">
                    <option value="">Semua Kelas</option>
                    <?php foreach ($kelas as $item) : ?>
                        <option value="<?= esc($item['id']) ?>" <?= (int) $filter['kelas_id'] === (int) $item['id'] ? 'selected' : '' ?>>
                            Kelas <?= esc($item['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group col-6 col-md-2">
                <label class="small">Siswa</label>
                <select name="siswa_id" class="form-control form-control-sm">
                    <option value="">Semua Siswa</option>
                    <?php foreach ($siswa as $item) : ?>
                        <option value="<?= esc($item['id']) ?>" <?= (int) $filter['siswa_id'] === (int) $item['id'] ? 'selected' : '' ?>>
                            <?= esc($item['nama_lengkap']) ?> (<?= esc($item['kelas_nama']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group col-6 col-md-2">
                <label class="small">Materi</label>
                <select name="materi_id" class="form-control form-control-sm">
                    <option value="">Semua Materi</option>
                    <?php foreach ($materi as $item) : ?>
                        <option value="<?= esc($item['id']) ?>" <?= (int) $filter['materi_id'] === (int) $item['id'] ? 'selected' : '' ?>>
                            <?= esc($item['judul']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group col-6 col-md-2">
                <label class="small">Jenis</label>
                <select name="jenis" class="form-control form-control-sm">
                    <option value="">Semua Jenis</option>
                    <?php foreach ($jenisAktivitas as $nilai => $label) : ?>
                        <option value="<?= esc($nilai) ?>" <?= $filter['jenis'] === $nilai ? 'selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group col-12 d-flex align-items-end">
                <button type="submit" class="btn btn-primary btn-sm mr-2">
                    <i class="fas fa-filter mr-1"></i> Terapkan Filter
                </button>
                <a href="<?= esc($urlFilter) ?>" class="btn btn-secondary btn-sm">Atur Ulang</a>
            </div>
        </form>

        <div class="table-responsive">
            <table id="tableAktivitas" class="table table-bordered table-striped" style="width:100%">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Waktu</th>
                        <th>Siswa</th>
                        <th>Kelas</th>
                        <th>Jenis</th>
                        <th>Materi</th>
                        <th>Durasi (menit)</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($aktivitas as $no => $item) : ?>
                        <tr>
                            <td><?= $no + 1 ?></td>
                            <td><small><?= esc($item['created_at']) ?></small></td>
                            <td><?= esc($item['nama_siswa']) ?></td>
                            <td><?= $item['kelas_nama'] !== null ? 'Kelas ' . esc($item['kelas_nama']) : '-' ?></td>
                            <td>
                                <span class="badge badge-<?= esc($item['jenis'] === 'materi_selesai' ? 'success' : ($item['jenis'] === 'materi_dibaca' ? 'info' : 'secondary')) ?>">
                                    <?= esc($jenisAktivitas[$item['jenis']] ?? $item['jenis']) ?>
                                </span>
                            </td>
                            <td><small><?= esc($item['judul'] ?? '-') ?></small></td>
                            <td><?= esc(round((int) ($item['durasi_detik'] ?? 0) / 60, 1)) ?></td>
                            <td><small><?= esc($item['deskripsi']) ?></small></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
