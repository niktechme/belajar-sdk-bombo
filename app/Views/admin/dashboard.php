<?php
/**
 * Dasbor akhir Administrator (Modul H).
 *
 * @var string $pageTitle
 * @var array  $statistik
 * @var array  $aktivitasHarian
 * @var array  $distribusiNilai
 * @var array  $komposisiPengguna
 * @var array  $kelayakan
 * @var array  $aktivitasTerbaru
 * @var array  $sistem
 * @var array  $sekolah
 */
$json = static fn ($nilai): string => (string) json_encode($nilai, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$namaSekolah = (string) ($sekolah['nama_sekolah'] ?? 'E-Belajar SDK Bombo');
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Dasbor Administrator
<?= $this->endSection() ?>

<?= $this->section('subtitle') ?>
<div class="small text-muted">Ringkasan menyeluruh aktivitas dan capaian belajar <?= esc($namaSekolah) ?>.</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row">
    <div class="col-12 col-lg-3 col-md-6">
        <div class="info-box">
            <span class="info-box-icon bg-primary"><i class="fas fa-users"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Total Siswa</span>
                <span class="info-box-number"><?= esc($statistik['totalSiswa']) ?></span>
                <span class="info-box-text"><?= esc($statistik['totalKelas']) ?> kelas</span>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-3 col-md-6">
        <div class="info-box">
            <span class="info-box-icon bg-success"><i class="fas fa-chalkboard-teacher"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Total Guru</span>
                <span class="info-box-number"><?= esc($statistik['totalGuru']) ?></span>
                <span class="info-box-text"><?= esc($statistik['totalMapel']) ?> mata pelajaran</span>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-3 col-md-6">
        <div class="info-box">
            <span class="info-box-icon bg-warning"><i class="fas fa-book-open"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Materi Terbit</span>
                <span class="info-box-number"><?= esc($statistik['materiTerbit']) ?></span>
                <span class="info-box-text">dari <?= esc($statistik['totalMateri']) ?> materi</span>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-3 col-md-6">
        <div class="info-box">
            <span class="info-box-icon bg-info"><i class="fas fa-clipboard-list"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Kuis Dipublikasikan</span>
                <span class="info-box-number"><?= esc($statistik['kuisTerbit']) ?></span>
                <span class="info-box-text"><?= esc($statistik['totalSoal']) ?> butir soal</span>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box bg-light border">
            <div class="inner">
                <h3><?= esc($statistik['totalAkun']) ?></h3>
                <p>Akun Pengguna</p>
            </div>
            <div class="icon"><i class="fas fa-user-cog text-secondary"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-light border">
            <div class="inner">
                <h3><?= esc($statistik['percobaanFinal']) ?></h3>
                <p>Percobaan Selesai</p>
            </div>
            <div class="icon"><i class="fas fa-check-circle text-success"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-light border">
            <div class="inner">
                <h3><?= esc(number_format((float) $statistik['rataNilai'], 2, ',', '.')) ?></h3>
                <p>Rata-rata Nilai</p>
            </div>
            <div class="icon"><i class="fas fa-star text-warning"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-light border">
            <div class="inner">
                <h3><?= esc($statistik['aktivitasTujuhHari']) ?></h3>
                <p>Aktivitas 7 Hari Terakhir</p>
            </div>
            <div class="icon"><i class="fas fa-chart-line text-primary"></i></div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title">Aktivitas Belajar 14 Hari Terakhir</h3>
                <div class="card-tools">
                    <span class="badge badge-info"><?= esc($aktivitasHarian['total']) ?> aktivitas</span>
                </div>
            </div>
            <div class="card-body">
                <div style="position: relative; height: 300px;">
                    <canvas id="grafikAktivitas"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card card-outline card-info">
            <div class="card-header"><h3 class="card-title">Komposisi Pengguna</h3></div>
            <div class="card-body">
                <div style="position: relative; height: 300px;">
                    <canvas id="grafikPengguna"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-6">
        <div class="card card-outline card-success">
            <div class="card-header">
                <h3 class="card-title">Distribusi Nilai Percobaan</h3>
                <div class="card-tools"><span class="badge badge-success"><?= esc($distribusiNilai['total']) ?> nilai</span></div>
            </div>
            <div class="card-body">
                <div style="position: relative; height: 280px;">
                    <canvas id="grafikNilai"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card card-outline card-warning">
            <div class="card-header">
                <h3 class="card-title">Ringkasan Kelayakan Angket</h3>
                <div class="card-tools"><a href="<?= route_to('admin.angket') ?>" class="btn btn-sm btn-outline-secondary">Detail</a></div>
            </div>
            <div class="card-body">
                <?php if ($kelayakan['items'] === []) : ?>
                    <div class="text-center text-muted py-5">
                        <i class="fas fa-clipboard-check fa-3x mb-3 d-block"></i>
                        Belum ada angket yang memiliki responden.
                    </div>
                <?php else : ?>
                    <div style="position: relative; height: 280px;">
                        <canvas id="grafikKelayakan"></canvas>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title">Aktivitas Siswa Terbaru</h3>
                <div class="card-tools">
                    <a href="<?= route_to('admin.aktivitas') ?>" class="btn btn-sm btn-outline-secondary">Lihat Laporan</a>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Siswa</th>
                                <th>Jenis</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($aktivitasTerbaru === []) : ?>
                                <tr><td colspan="4" class="text-center text-muted">Belum ada aktivitas siswa.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($aktivitasTerbaru as $item) : ?>
                                <tr>
                                    <td>
                                        <small><?= esc($item['created_at'] !== null ? date('d/m/Y H:i', strtotime((string) $item['created_at'])) : '-') ?></small>
                                    </td>
                                    <td>
                                        <?= esc($item['nama_siswa']) ?>
                                        <?php if (! empty($item['nisn'])) : ?>
                                            <br><small class="text-muted"><?= esc($item['nisn']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge badge-info"><?= esc($item['label_jenis']) ?></span></td>
                                    <td><small><?= esc($item['deskripsi'] ?? '-') ?></small></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card card-outline card-info">
            <div class="card-header"><h3 class="card-title">Kelayakan per Angket</h3></div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <?php if ($kelayakan['items'] === []) : ?>
                        <li class="list-group-item text-muted text-center">Belum ada data.</li>
                    <?php endif; ?>
                    <?php foreach ($kelayakan['items'] as $item) : ?>
                        <li class="list-group-item">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong><?= esc($item['kode']) ?></strong>
                                    <br><small class="text-muted"><?= esc($item['label_kelompok']) ?> &middot; <?= esc($item['jumlah_responden']) ?> responden</small>
                                </div>
                                <div class="text-right">
                                    <span class="badge badge-primary"><?= esc(number_format((float) $item['persentase'], 2, ',', '.')) ?>%</span>
                                    <br><small><?= esc($item['kategori']['nama'] ?? '-') ?></small>
                                    <?php if ((string) ($item['fokus'] ?? '') !== '') : ?>
                                        <br><small class="text-muted">Fokus: <?= esc($item['fokus']) ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-6">
        <div class="card card-outline card-secondary">
            <div class="card-header"><h3 class="card-title">Informasi Sistem</h3></div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <tbody>
                        <tr><td class="text-muted">Versi CodeIgniter</td><td class="text-right"><?= esc($sistem['versiCi']) ?></td></tr>
                        <tr><td class="text-muted">Versi PHP</td><td class="text-right"><?= esc($sistem['versiPhp']) ?></td></tr>
                        <tr><td class="text-muted">Driver basis data</td><td class="text-right"><?= esc($sistem['driverDb']) ?></td></tr>
                        <tr><td class="text-muted">Nama basis data</td><td class="text-right"><?= esc($sistem['namaDb']) ?></td></tr>
                        <tr><td class="text-muted">Zona waktu</td><td class="text-right"><?= esc($sistem['zonaWaktu']) ?></td></tr>
                        <tr><td class="text-muted">Jumlah tabel</td><td class="text-right"><?= esc($sistem['jumlahTabel']) ?></td></tr>
                        <tr>
                            <td class="text-muted">Folder <code>writable</code></td>
                            <td class="text-right">
                                <?php if (! empty($sistem['writable'])) : ?>
                                    <span class="badge badge-success">Dapat ditulis</span>
                                <?php else : ?>
                                    <span class="badge badge-danger">Tidak dapat ditulis</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">Cadangan terakhir</td>
                            <td class="text-right">
                                <?php if (($sistem['namaBackupTerakhir'] ?? '-') !== '-') : ?>
                                    <small><?= esc($sistem['namaBackupTerakhir']) ?><br><?= esc($sistem['backupTerakhir']) ?></small>
                                <?php else : ?>
                                    <span class="text-muted">Belum ada</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="card-footer">
                <a href="<?= route_to('admin.backup') ?>" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-database mr-1"></i> Kelola Cadangan
                </a>
                <a href="<?= route_to('admin.pengaturan') ?>" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-cog mr-1"></i> Pengaturan
                </a>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title">Status Implementasi Modul</h3>
                <div class="card-tools"><span class="badge badge-success">Fase 8 selesai</span></div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm mb-0">
                        <thead>
                            <tr><th style="width: 70px;">Fase</th><th>Modul</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            <tr><td>2</td><td>Autentikasi, filter role, dasbor</td><td><span class="badge badge-success">Selesai</span></td></tr>
                            <tr><td>3</td><td>Master data dan akun pengguna</td><td><span class="badge badge-success">Selesai</span></td></tr>
                            <tr><td>4</td><td>Materi pembelajaran dan aktivitas siswa</td><td><span class="badge badge-success">Selesai</span></td></tr>
                            <tr><td>5</td><td>Bank soal, kuis, pre-test, post-test</td><td><span class="badge badge-success">Selesai</span></td></tr>
                            <tr><td>6</td><td>Efektivitas belajar (N-Gain, ketuntasan)</td><td><span class="badge badge-success">Selesai</span></td></tr>
                            <tr><td>7</td><td>Angket kelayakan</td><td><span class="badge badge-success">Selesai</span></td></tr>
                            <tr><td>8</td><td>Dasbor akhir, pengaturan, backup</td><td><span class="badge badge-success">Selesai</span></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    $(function () {
        var aktivitas = <?= $json($aktivitasHarian) ?>;
        var pengguna  = <?= $json($komposisiPengguna) ?>;
        var nilai     = <?= $json($distribusiNilai) ?>;
        var kelayakan = <?= $json($kelayakan) ?>;

        new Chart(document.getElementById('grafikAktivitas'), {
            type: 'line',
            data: {
                labels: aktivitas.labels,
                datasets: [{
                    label: 'Aktivitas',
                    data: aktivitas.values,
                    borderColor: '#007bff',
                    backgroundColor: 'rgba(0, 123, 255, .12)',
                    fill: true,
                    tension: .3,
                    pointRadius: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
                plugins: { legend: { display: false } }
            }
        });

        new Chart(document.getElementById('grafikPengguna'), {
            type: 'doughnut',
            data: {
                labels: pengguna.labels,
                datasets: [{
                    data: pengguna.values,
                    backgroundColor: ['#dc3545', '#28a745', '#007bff', '#ffc107']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });

        new Chart(document.getElementById('grafikNilai'), {
            type: 'bar',
            data: {
                labels: nilai.labels,
                datasets: [{
                    label: 'Jumlah',
                    data: nilai.values,
                    backgroundColor: ['#dc3545', '#fd7e14', '#ffc107', '#20c997', '#28a745']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
                plugins: { legend: { display: false } }
            }
        });

        var kanvasKelayakan = document.getElementById('grafikKelayakan');

        if (kanvasKelayakan) {
            new Chart(kanvasKelayakan, {
                type: 'bar',
                data: {
                    labels: kelayakan.labels,
                    datasets: [{
                        label: 'Persentase',
                        data: kelayakan.values,
                        backgroundColor: '#17a2b8'
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { x: { beginAtZero: true, max: 100 } },
                    plugins: { legend: { display: false } }
                }
            });
        }
    });
</script>
<?= $this->endSection() ?>
