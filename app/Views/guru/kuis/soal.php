<?php
/**
 * Komposisi soal sebuah kuis.
 *
 * @var string $pageTitle
 * @var array  $kuis
 * @var array  $komposisi
 * @var array  $tersedia
 * @var float  $totalSkor
 * @var bool   $terkunci
 * @var array  $pengampu
 */
$labelJenis = [
    'pilihan_ganda' => 'Pilihan Ganda',
    'benar_salah'   => 'Benar / Salah',
    'isian'         => 'Isian Singkat',
    'esai'          => 'Esai',
];
$labelSukar = [1 => 'Mudah', 2 => 'Sedang', 3 => 'Sukar'];

$namaMapel = '';
$namaKelas = '';

foreach ($pengampu as $item) {
    if ((int) $item['mapel_id'] === (int) $kuis['mapel_id']) {
        $namaMapel = (string) $item['mapel_nama'];
    }

    if ((int) $item['kelas_id'] === (int) $kuis['kelas_id']) {
        $namaKelas = (string) $item['kelas_nama'];
    }
}
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Komposisi Soal
<?= $this->endSection() ?>

<?= $this->section('subtitle') ?>
<div class="small text-muted">
    <?= esc($kuis['judul']) ?>
    <?= $namaMapel !== '' ? ' &middot; ' . esc($namaMapel) : '' ?>
    <?= $namaKelas !== '' ? ' &middot; Kelas ' . esc($namaKelas) : '' ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= route_to('guru.kuis.edit', $kuis['id']) ?>" class="btn btn-warning btn-sm">
    <i class="fas fa-edit mr-1"></i> Ubah Kuis
</a>
<a href="<?= route_to('guru.kuis') ?>" class="btn btn-secondary btn-sm">
    <i class="fas fa-arrow-left mr-1"></i> Daftar Kuis
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php if ($terkunci) : ?>
    <div class="alert alert-warning">
        <i class="fas fa-lock mr-1"></i>
        Kuis ini sudah memiliki percobaan siswa. Komposisi soal dikunci dan tidak dapat
        ditambah, diubah, maupun dihapus agar jawaban siswa tetap sesuai.
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-12 col-lg-8">
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title">Soal pada Kuis</h3>
                <div class="card-tools">
                    <span class="badge badge-info">
                        <?= count($komposisi) ?> soal &middot; total skor <?= esc(number_format($totalSkor, 2, ',', '.')) ?>
                    </span>
                </div>
            </div>
            <div class="card-body">
                <?php if ($komposisi === []) : ?>
                    <div class="alert alert-info mb-0">
                        <i class="fas fa-info-circle mr-1"></i>
                        Belum ada soal pada kuis ini. Tambahkan soal dari bank soal di samping.
                    </div>
                <?php else : ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped align-middle">
                            <thead>
                                <tr>
                                    <th style="width: 45px;">No</th>
                                    <th>Pertanyaan</th>
                                    <th style="width: 120px;">Jenis</th>
                                    <th style="width: 90px;">Tingkat</th>
                                    <th style="width: 150px;">Urutan &amp; Skor</th>
                                    <th style="width: 70px;" class="text-center">&times;</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($komposisi as $no => $item) : ?>
                                    <tr>
                                        <td><?= $no + 1 ?></td>
                                        <td>
                                            <strong><?= esc(character_limiter(strip_tags((string) $item['pertanyaan']), 120)) ?></strong>
                                            <?php if (! empty($item['gambar'])) : ?>
                                                <i class="fas fa-image text-success ml-1" title="Ada gambar soal"></i>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= esc($labelJenis[$item['jenis']] ?? $item['jenis']) ?></td>
                                        <td><?= esc($labelSukar[(int) $item['tingkat_kesukaran']] ?? '-') ?></td>
                                        <td>
                                            <?php if ($terkunci) : ?>
                                                <span class="badge badge-light border">Urutan <?= esc($item['urutan']) ?></span>
                                                <span class="badge badge-light border">Skor <?= esc(number_format((float) $item['skor'], 2, ',', '.')) ?></span>
                                            <?php else : ?>
                                                <form action="<?= route_to('guru.kuis.ubahSoal', $kuis['id'], $item['id']) ?>"
                                                      method="post" class="form-inline">
                                                    <?= csrf_field() ?>
                                                    <input type="number" name="urutan" class="form-control form-control-sm mr-1"
                                                           style="width: 58px;" min="0" max="999" value="<?= esc($item['urutan']) ?>"
                                                           title="Urutan tampil" aria-label="Urutan soal">
                                                    <input type="number" name="skor" class="form-control form-control-sm mr-1"
                                                           style="width: 72px;" min="0" max="100" step="0.01"
                                                           value="<?= esc($item['skor']) ?>" title="Skor soal" aria-label="Skor soal">
                                                    <button type="submit" class="btn btn-secondary btn-sm" title="Simpan urutan dan skor">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($terkunci) : ?>
                                                <button type="button" class="btn btn-danger btn-sm" title="Komposisi terkunci" disabled>
                                                    <i class="fas fa-lock"></i>
                                                </button>
                                            <?php else : ?>
                                                <form action="<?= route_to('guru.kuis.hapusSoal', $kuis['id'], $item['id']) ?>"
                                                      method="post" data-aksi="hapus"
                                                      data-konfirmasi="Soal pada kuis &quot;<?= esc($kuis['judul']) ?>&quot;">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="btn btn-danger btn-sm" title="Lepas dari kuis">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </form>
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
    </div>

    <div class="col-12 col-lg-4">
        <div class="card card-outline card-info">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-info-circle mr-1"></i> Ringkasan Kuis</h3>
            </div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-6">Jenis</dt>
                    <dd class="col-6"><?= esc($labelJenis[$kuis['jenis']] ?? $kuis['jenis']) ?></dd>
                    <dt class="col-6">Jumlah komposisi</dt>
                    <dd class="col-6"><?= esc(count($komposisi)) ?> soal</dd>
                    <dt class="col-6">Jumlah diambil</dt>
                    <dd class="col-6">
                        <?= (int) $kuis['jumlah_soal'] > 0 ? esc($kuis['jumlah_soal']) . ' soal' : 'Seluruh soal' ?>
                    </dd>
                    <dt class="col-6">Total skor</dt>
                    <dd class="col-6"><?= esc(number_format($totalSkor, 2, ',', '.')) ?></dd>
                    <dt class="col-6">Durasi</dt>
                    <dd class="col-6">
                        <?= (int) $kuis['durasi_menit'] > 0 ? esc($kuis['durasi_menit']) . ' menit' : 'Tanpa batas' ?>
                    </dd>
                    <dt class="col-6">Batas percobaan</dt>
                    <dd class="col-6"><?= esc($kuis['batas_percobaan']) ?> kali</dd>
                </dl>
            </div>
        </div>

        <?php if (! $terkunci) : ?>
            <div class="card card-outline card-success">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-plus-circle mr-1"></i> Tambah Soal</h3>
                </div>
                <div class="card-body">
                    <?php if ($tersedia === []) : ?>
                        <p class="text-muted mb-0">
                            Tidak ada soal lain pada bank soal Anda untuk mata pelajaran dan kelas kuis ini.
                            <a href="<?= route_to('guru.soal.create') ?>">Buat soal baru</a> terlebih dahulu.
                        </p>
                    <?php else : ?>
                        <form action="<?= route_to('guru.kuis.tambahSoal', $kuis['id']) ?>" method="post" id="formTambahSoal">
                            <?= csrf_field() ?>
                            <div class="table-responsive" style="max-height: 360px; overflow-y: auto;">
                                <table class="table table-sm table-hover mb-2">
                                    <thead>
                                        <tr>
                                            <th style="width: 34px;">
                                                <input type="checkbox" id="centangSemua" title="Pilih semua soal">
                                            </th>
                                            <th>Soal</th>
                                            <th style="width: 82px;">Skor</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($tersedia as $item) : ?>
                                            <tr>
                                                <td>
                                                    <input type="checkbox" class="pilih-soal" name="soal_id[]"
                                                           value="<?= esc($item['id']) ?>" aria-label="Pilih soal">
                                                </td>
                                                <td>
                                                    <strong class="small"><?= esc(character_limiter(strip_tags((string) $item['pertanyaan']), 80)) ?></strong>
                                                    <br>
                                                    <small class="text-muted">
                                                        <?= esc($labelJenis[$item['jenis']] ?? $item['jenis']) ?>
                                                        &middot; bobot <?= esc(number_format((float) $item['bobot'], 2, ',', '.')) ?>
                                                        <?php if (! empty($item['materi_judul'])) : ?>
                                                            &middot; <?= esc($item['materi_judul']) ?>
                                                        <?php endif; ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <input type="number" name="skor[<?= esc($item['id']) ?>]"
                                                           class="form-control form-control-sm skor-soal"
                                                           min="0" max="100" step="0.01"
                                                           value="<?= esc($item['bobot']) ?>" disabled
                                                           aria-label="Skor soal">
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <button type="submit" class="btn btn-success btn-block">
                                <i class="fas fa-plus mr-1"></i> Tambahkan Soal Terpilih
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    $(function () {
        // Skor hanya dapat diisi untuk soal yang dicentang.
        function perbaruiSkor() {
            $('.pilih-soal').each(function () {
                $(this).closest('tr').find('.skor-soal').prop('disabled', !$(this).is(':checked'));
            });
        }

        $('.pilih-soal').on('change', perbaruiSkor);

        $('#centangSemua').on('change', function () {
            $('.pilih-soal').prop('checked', $(this).is(':checked')).trigger('change');
        });

        perbaruiSkor();
    });
</script>
<?= $this->endSection() ?>
