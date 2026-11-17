<?php
/**
 * Formulir tambah/ubah kuis.
 *
 * @var string     $pageTitle
 * @var array|null $kuis
 * @var array      $pengampu
 * @var array      $materi
 * @var array      $tahunAjaran
 * @var array      $pasangan
 */
$nilai = fn (string $kolom, $cadangan = '') => old($kolom, $kuis[$kolom] ?? $cadangan);

$mapelId  = (string) old('mapel_id', $kuis['mapel_id'] ?? '');
$kelasId  = (string) old('kelas_id', $kuis['kelas_id'] ?? '');
$materiId = (string) old('materi_id', $kuis['materi_id'] ?? '');
$jenis    = (string) old('jenis', $kuis['jenis'] ?? 'latihan');

$tahunDefault = '';

foreach ($tahunAjaran as $tahun) {
    if ((int) $tahun['is_active'] === 1) {
        $tahunDefault = (string) $tahun['id'];

        break;
    }
}

if ($tahunDefault === '' && $tahunAjaran !== []) {
    $tahunDefault = (string) $tahunAjaran[0]['id'];
}

$tahunId = (string) old('tahun_ajaran_id', $kuis['tahun_ajaran_id'] ?? $tahunDefault);
$pasanganId = (string) old('pasangan_id', $kuis['pasangan_id'] ?? '');

$formatTanggal = static function ($nilai): string {
    $teks = trim((string) $nilai);

    if ($teks === '') {
        return '';
    }

    return str_replace(' ', 'T', substr($teks, 0, 16));
};

$tanggalMulai   = $formatTanggal(old('tanggal_mulai', $kuis['tanggal_mulai'] ?? ''));
$tanggalSelesai = $formatTanggal(old('tanggal_selesai', $kuis['tanggal_selesai'] ?? ''));

$labelJenis = [
    'latihan'   => 'Latihan',
    'pre_test'  => 'Pre-Test',
    'post_test' => 'Post-Test',
];
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
<?= esc($pageTitle) ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-body">
        <form action="<?= $kuis === null ? route_to('guru.kuis.save') : route_to('guru.kuis.update', $kuis['id']) ?>"
              method="post" id="formKuis">
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="judul">Judul Kuis <span class="required-mark">*</span></label>
                <input type="text" class="form-control" id="judul" name="judul" maxlength="200"
                       value="<?= esc($nilai('judul')) ?>" placeholder="Contoh: Latihan Bilangan Bulat" required>
            </div>

            <div class="form-row">
                <div class="form-group col-md-3">
                    <label for="mapel_id">Mata Pelajaran <span class="required-mark">*</span></label>
                    <select class="form-control" id="mapel_id" name="mapel_id" required>
                        <option value="">-- Pilih --</option>
                        <?php foreach ($pengampu as $item) : ?>
                            <option value="<?= esc($item['mapel_id']) ?>" <?= $mapelId === (string) $item['mapel_id'] ? 'selected' : '' ?>>
                                <?= esc($item['mapel_nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group col-md-3">
                    <label for="kelas_id">Kelas <span class="required-mark">*</span></label>
                    <select class="form-control" id="kelas_id" name="kelas_id" required>
                        <option value="">-- Pilih --</option>
                        <?php foreach ($pengampu as $item) : ?>
                            <option value="<?= esc($item['kelas_id']) ?>" data-mapel="<?= esc($item['mapel_id']) ?>"
                                    <?= $kelasId === (string) $item['kelas_id'] ? 'selected' : '' ?>>
                                Kelas <?= esc($item['kelas_nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group col-md-3">
                    <label for="tahun_ajaran_id">Tahun Ajaran <span class="required-mark">*</span></label>
                    <select class="form-control" id="tahun_ajaran_id" name="tahun_ajaran_id" required>
                        <option value="">-- Pilih --</option>
                        <?php foreach ($tahunAjaran as $tahun) : ?>
                            <option value="<?= esc($tahun['id']) ?>" <?= $tahunId === (string) $tahun['id'] ? 'selected' : '' ?>>
                                <?= esc($tahun['tahun']) ?> &mdash; Semester <?= esc($tahun['semester']) ?><?= (int) $tahun['is_active'] === 1 ? ' (aktif)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group col-md-3">
                    <label for="jenis">Jenis Kuis <span class="required-mark">*</span></label>
                    <select class="form-control" id="jenis" name="jenis" required>
                        <?php foreach ($labelJenis as $kode => $label) : ?>
                            <option value="<?= esc($kode) ?>" <?= $jenis === $kode ? 'selected' : '' ?>>
                                <?= esc($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-6" id="grup-pasangan">
                    <label for="pasangan_id">Kuis Pasangan</label>
                    <select class="form-control" id="pasangan_id" name="pasangan_id">
                        <option value="">-- Tanpa pasangan --</option>
                        <?php foreach ($pasangan as $item) : ?>
                            <option value="<?= esc($item['id']) ?>"
                                    data-jenis="<?= esc($item['jenis']) ?>"
                                    data-mapel="<?= esc($item['mapel_id']) ?>"
                                    data-kelas="<?= esc($item['kelas_id']) ?>"
                                    data-tahun="<?= esc($item['tahun_ajaran_id']) ?>"
                                    <?= $pasanganId === (string) $item['id'] ? 'selected' : '' ?>>
                                <?= esc($item['judul']) ?> (<?= esc($labelJenis[$item['jenis']] ?? $item['jenis']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="form-text text-muted" id="petunjuk-pasangan">
                        Pre-test dan post-test yang berpasangan harus memiliki mapel, kelas, dan tahun ajaran yang sama.
                    </small>
                </div>

                <div class="form-group col-md-6">
                    <label for="materi_id">Materi Terkait</label>
                    <select class="form-control" id="materi_id" name="materi_id">
                        <option value="">-- Tidak terkait materi --</option>
                        <?php foreach ($materi as $item) : ?>
                            <option value="<?= esc($item['id']) ?>"
                                    data-mapel="<?= esc($item['mapel_id']) ?>"
                                    data-kelas="<?= esc($item['kelas_id']) ?>"
                                    <?= $materiId === (string) $item['id'] ? 'selected' : '' ?>>
                                <?= esc($item['judul']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="deskripsi">Deskripsi / Petunjuk Pengerjaan</label>
                <textarea class="form-control" id="deskripsi" name="deskripsi" rows="2" maxlength="1000"
                          placeholder="Contoh: Kerjakan soal berikut dengan teliti."><?= esc($nilai('deskripsi')) ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group col-md-3">
                    <label for="durasi_menit">Durasi (menit)</label>
                    <input type="number" class="form-control" id="durasi_menit" name="durasi_menit" min="0" max="1440"
                           value="<?= esc($nilai('durasi_menit', '30')) ?>" required>
                    <small class="form-text text-muted">Isi 0 untuk tanpa batas waktu.</small>
                </div>

                <div class="form-group col-md-3">
                    <label for="jumlah_soal">Jumlah Soal Diambil</label>
                    <input type="number" class="form-control" id="jumlah_soal" name="jumlah_soal" min="0" max="500"
                           value="<?= esc($nilai('jumlah_soal', '0')) ?>" required>
                    <small class="form-text text-muted">0 berarti seluruh soal pada komposisi.</small>
                </div>

                <div class="form-group col-md-3">
                    <label for="batas_percobaan">Batas Percobaan <span class="required-mark">*</span></label>
                    <input type="number" class="form-control" id="batas_percobaan" name="batas_percobaan" min="1" max="50"
                           value="<?= esc($nilai('batas_percobaan', '1')) ?>" required>
                </div>

                <div class="form-group col-md-3">
                    <label for="skor_per_soal">Skor Bawaan per Soal</label>
                    <input type="number" class="form-control" id="skor_per_soal" name="skor_per_soal" min="0" max="100" step="0.01"
                           value="<?= esc($nilai('skor_per_soal', '0')) ?>">
                    <small class="form-text text-muted">Skor yang berlaku tetap diatur pada komposisi soal.</small>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-3">
                    <label for="tanggal_mulai">Tanggal Mulai</label>
                    <input type="datetime-local" class="form-control" id="tanggal_mulai" name="tanggal_mulai"
                           value="<?= esc($tanggalMulai) ?>">
                    <small class="form-text text-muted">Kosongkan bila tanpa jadwal mulai.</small>
                </div>

                <div class="form-group col-md-3">
                    <label for="tanggal_selesai">Tanggal Selesai</label>
                    <input type="datetime-local" class="form-control" id="tanggal_selesai" name="tanggal_selesai"
                           value="<?= esc($tanggalSelesai) ?>">
                    <small class="form-text text-muted">Kosongkan bila tanpa batas akhir.</small>
                </div>

                <div class="form-group col-md-3">
                    <label for="tampilkan_hasil">Tampilkan Hasil</label>
                    <select class="form-control" id="tampilkan_hasil" name="tampilkan_hasil" required>
                        <option value="setelah" <?= $nilai('tampilkan_hasil', 'setelah') === 'setelah' ? 'selected' : '' ?>>
                            Setelah kuis ditutup
                        </option>
                        <option value="segera" <?= $nilai('tampilkan_hasil') === 'segera' ? 'selected' : '' ?>>
                            Segera setelah siswa selesai
                        </option>
                        <option value="tidak" <?= $nilai('tampilkan_hasil') === 'tidak' ? 'selected' : '' ?>>
                            Tidak ditampilkan
                        </option>
                    </select>
                </div>

                <div class="form-group col-md-3">
                    <label for="status">Status <span class="required-mark">*</span></label>
                    <select class="form-control" id="status" name="status" required>
                        <option value="draft" <?= $nilai('status', 'draft') === 'draft' ? 'selected' : '' ?>>Draft</option>
                        <option value="dipublikasikan" <?= $nilai('status') === 'dipublikasikan' ? 'selected' : '' ?>>Dipublikasikan</option>
                        <option value="selesai" <?= $nilai('status') === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-6">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="acak_soal" name="acak_soal" value="1"
                               <?= (int) $nilai('acak_soal', '1') === 1 ? 'checked' : '' ?>>
                        <label class="custom-control-label" for="acak_soal">Acak urutan soal untuk setiap percobaan</label>
                    </div>
                    <div class="custom-control custom-checkbox mt-2">
                        <input type="checkbox" class="custom-control-input" id="acak_opsi" name="acak_opsi" value="1"
                               <?= (int) $nilai('acak_opsi', '0') === 1 ? 'checked' : '' ?>>
                        <label class="custom-control-label" for="acak_opsi">Acak urutan opsi jawaban</label>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save mr-1"></i> Simpan Kuis
            </button>
            <a href="<?= route_to('guru.kuis') ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left mr-1"></i> Kembali
            </a>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    $(function () {
        function saringPilihan() {
            var jenis  = $('#jenis').val();
            var mapel  = $('#mapel_id').val();
            var kelas  = $('#kelas_id').val();
            var tahun  = $('#tahun_ajaran_id').val();

            // Pasangan yang dicari: pre-test memilih post-test, dan sebaliknya.
            var lawan = jenis === 'pre_test' ? 'post_test' : 'pre_test';
            var tampil = jenis !== 'latihan';

            $('#grup-pasangan').toggle(tampil);

            $('#pasangan_id option').each(function () {
                if ($(this).val() === '') {
                    return;
                }

                var cocok = tampil
                    && $(this).data('jenis') === lawan
                    && String($(this).data('mapel')) === String(mapel)
                    && String($(this).data('kelas')) === String(kelas)
                    && String($(this).data('tahun')) === String(tahun);

                $(this).prop('disabled', !cocok).toggle(cocok);
            });

            if ($('#pasangan_id option:selected').prop('disabled')) {
                $('#pasangan_id').val('');
            }

            $('#pasangan_id').prop('required', jenis === 'post_test');
            $('#petunjuk-pasangan').text(
                jenis === 'post_test'
                    ? 'Post-test wajib memiliki pasangan pre-test dengan mapel, kelas, dan tahun ajaran yang sama.'
                    : 'Pasangan bersifat opsional untuk pre-test.'
            );
        }

        function saringKelasDanMateri() {
            var mapel = $('#mapel_id').val();
            var kelas = $('#kelas_id').val();

            $('#kelas_id option').each(function () {
                var cocok = mapel === '' || String($(this).data('mapel')) === String(mapel);
                $(this).prop('disabled', !cocok).toggle(cocok);
            });

            if ($('#kelas_id option:selected').prop('disabled')) {
                $('#kelas_id').val('');
                kelas = '';
            }

            $('#materi_id option').each(function () {
                var cocok = $(this).val() === ''
                    || (String($(this).data('mapel')) === String(mapel) && String($(this).data('kelas')) === String(kelas));
                $(this).prop('disabled', !cocok).toggle(cocok);
            });

            if ($('#materi_id option:selected').prop('disabled')) {
                $('#materi_id').val('');
            }
        }

        $('#mapel_id').on('change', function () {
            saringKelasDanMateri();
            saringPilihan();
        });

        $('#kelas_id, #tahun_ajaran_id, #jenis').on('change', saringPilihan);
        $('#kelas_id').on('change', saringKelasDanMateri);

        saringKelasDanMateri();
        saringPilihan();
    });
</script>
<?= $this->endSection() ?>
