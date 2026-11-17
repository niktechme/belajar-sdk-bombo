<?php
/**
 * Daftar kuis dan asesmen milik guru.
 *
 * @var string $pageTitle
 * @var array  $kuis
 * @var array  $pengampu
 * @var array  $filter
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

$mapelList = [];
$kelasList = [];

foreach ($pengampu as $item) {
    $mapelList[$item['mapel_id']] = $item['mapel_nama'];
    $kelasList[$item['kelas_id']] = $item['kelas_nama'];
}
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Kuis dan Asesmen
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= route_to('guru.kuis.create') ?>" class="btn btn-primary btn-sm">
    <i class="fas fa-plus mr-1"></i> Tambah Kuis
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php if ($pengampu === []) : ?>
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle mr-1"></i>
        Anda belum ditunjuk sebagai pengampu mata pelajaran. Silakan hubungi administrator
        sebelum membuat kuis.
    </div>
<?php else : ?>
    <div class="alert alert-light border">
        <i class="fas fa-info-circle text-info mr-1"></i>
        Soal pilihan ganda, benar/salah, dan isian singkat dinilai otomatis. Untuk menilai soal esai,
        buka menu <strong>Hasil Kuis</strong>, pilih kuis, lalu klik tombol <strong>Nilai</strong> pada siswa.
    </div>

    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title">Daftar Kuis</h3>
            <div class="card-tools">
                <form method="get" action="<?= route_to('guru.kuis') ?>" class="form-inline">
                    <select name="mapel_id" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                        <option value="">Semua Mata Pelajaran</option>
                        <?php foreach ($mapelList as $id => $nama) : ?>
                            <option value="<?= esc($id) ?>" <?= (int) $filter['mapel_id'] === (int) $id ? 'selected' : '' ?>>
                                <?= esc($nama) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select name="kelas_id" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                        <option value="">Semua Kelas</option>
                        <?php foreach ($kelasList as $id => $nama) : ?>
                            <option value="<?= esc($id) ?>" <?= (int) $filter['kelas_id'] === (int) $id ? 'selected' : '' ?>>
                                Kelas <?= esc($nama) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select name="jenis" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                        <option value="">Semua Jenis</option>
                        <?php foreach ($labelJenis as $kode => $label) : ?>
                            <option value="<?= esc($kode) ?>" <?= $filter['jenis'] === $kode ? 'selected' : '' ?>>
                                <?= esc($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select name="status" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        <?php foreach ($labelStatus as $kode => $info) : ?>
                            <option value="<?= esc($kode) ?>" <?= $filter['status'] === $kode ? 'selected' : '' ?>>
                                <?= esc($info[0]) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <noscript><button type="submit" class="btn btn-sm btn-secondary">Terapkan</button></noscript>
                </form>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="tableKuisGuru" class="table table-bordered table-striped" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Judul</th>
                            <th>Mapel / Kelas</th>
                            <th>Jenis</th>
                            <th>Soal</th>
                            <th>Durasi</th>
                            <th>Batas</th>
                            <th>Status</th>
                            <th>Percobaan</th>
                            <th class="text-center" style="width: 220px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($kuis as $no => $item) : ?>
                            <?php $status = $labelStatus[$item['status']] ?? [$item['status'], 'secondary']; ?>
                            <tr>
                                <td><?= $no + 1 ?></td>
                                <td>
                                    <strong><?= esc($item['judul']) ?></strong>
                                    <?php if ($item['terkunci']) : ?>
                                        <span class="badge badge-warning ml-1" title="Kuis sudah memiliki percobaan siswa">
                                            <i class="fas fa-lock"></i> Terkunci
                                        </span>
                                    <?php endif; ?>
                                    <?php if (! empty($item['tanggal_mulai']) || ! empty($item['tanggal_selesai'])) : ?>
                                        <br><small class="text-muted">
                                            <?= ! empty($item['tanggal_mulai']) ? 'Mulai ' . esc(date('d-m-Y H:i', strtotime((string) $item['tanggal_mulai']))) : '' ?>
                                            <?= ! empty($item['tanggal_selesai']) ? ' &middot; Selesai ' . esc(date('d-m-Y H:i', strtotime((string) $item['tanggal_selesai']))) : '' ?>
                                        </small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= esc($item['mapel_nama']) ?><br>
                                    <small class="text-muted">Kelas <?= esc($item['kelas_nama']) ?> &middot; <?= esc($item['tahun']) ?> Smt <?= esc($item['semester']) ?></small>
                                </td>
                                <td><?= esc($labelJenis[$item['jenis']] ?? $item['jenis']) ?></td>
                                <td>
                                    <?= esc($item['jumlah_komposisi']) ?> soal
                                    <?php if ((int) $item['jumlah_soal'] > 0) : ?>
                                        <br><small class="text-muted">diambil <?= esc($item['jumlah_soal']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?= (int) $item['durasi_menit'] > 0 ? esc($item['durasi_menit']) . ' menit' : 'Tanpa batas' ?></td>
                                <td><?= esc($item['batas_percobaan']) ?> kali</td>
                                <td><span class="badge badge-<?= esc($status[1]) ?>"><?= esc($status[0]) ?></span></td>
                                <td><?= esc($item['jumlah_percobaan']) ?></td>
                                <td class="text-center">
                                    <div class="d-flex justify-content-center align-items-center" style="gap: .25rem;">
                                        <a href="<?= route_to('guru.kuis.soal', $item['id']) ?>"
                                           class="btn btn-sm btn-primary" title="Kelola soal kuis"
                                           aria-label="Kelola soal kuis <?= esc($item['judul'], 'attr') ?>">
                                            <i class="fas fa-clipboard-list"></i>
                                        </a>
                                        <a href="<?= route_to('guru.hasil.kuis', $item['id']) ?>"
                                           class="btn btn-sm btn-info" title="Lihat hasil dan nilai esai"
                                           aria-label="Lihat hasil dan nilai esai <?= esc($item['judul'], 'attr') ?>">
                                            <i class="fas fa-chart-bar"></i>
                                        </a>
                                        <a href="<?= route_to('guru.kuis.edit', $item['id']) ?>"
                                           class="btn btn-sm btn-warning" title="Ubah kuis"
                                           aria-label="Ubah kuis <?= esc($item['judul'], 'attr') ?>">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php if ($item['terkunci']) : ?>
                                            <span class="d-inline-flex" title="Kuis terkunci tidak dapat dihapus">
                                                <button type="button" class="btn btn-sm btn-danger"
                                                        title="Kuis terkunci tidak dapat dihapus"
                                                        aria-label="Hapus kuis <?= esc($item['judul'], 'attr') ?> (terkunci)"
                                                        disabled>
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </span>
                                        <?php else : ?>
                                            <form action="<?= route_to('guru.kuis.delete', $item['id']) ?>" method="post" class="d-inline-flex"
                                                  data-aksi="hapus" data-konfirmasi="Kuis &quot;<?= esc($item['judul']) ?>&quot;">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm btn-danger" title="Hapus kuis"
                                                        aria-label="Hapus kuis <?= esc($item['judul'], 'attr') ?>">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                    <form action="<?= route_to('guru.kuis.ubahStatus', $item['id']) ?>" method="post"
                                          class="d-flex justify-content-center align-items-center mt-1" style="gap: .25rem;"
                                          data-konfirmasi="Status kuis &quot;<?= esc($item['judul']) ?>&quot;"
                                          data-konfirmasi-judul="Ubah status kuis?"
                                          data-konfirmasi-teks="Status kuis <strong><?= esc($item['judul']) ?></strong> akan diubah. Lanjutkan?"
                                          data-konfirmasi-tombol="Ya, Ubah Status"
                                          data-konfirmasi-ikon="question"
                                          data-konfirmasi-warna="#17a2b8">
                                        <?= csrf_field() ?>
                                        <select name="status" class="form-control form-control-sm" style="width: 130px;">
                                            <?php foreach ($labelStatus as $kode => $info) : ?>
                                                <option value="<?= esc($kode) ?>" <?= $item['status'] === $kode ? 'selected' : '' ?>>
                                                    <?= esc($info[0]) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-secondary"
                                                title="Simpan Status" aria-label="Simpan Status">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    $(function () {
        eBelajar.dataTable('#tableKuisGuru', {
            columnDefs: [{ targets: 0, orderable: false, searchable: false }]
        });
    });
</script>
<?= $this->endSection() ?>
