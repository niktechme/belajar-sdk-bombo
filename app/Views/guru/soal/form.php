<?php
/**
 * Formulir tambah/ubah soal.
 *
 * @var string     $pageTitle
 * @var array|null $soal
 * @var array      $opsi
 * @var array      $kunci
 * @var array      $pengampu
 * @var array      $materi
 * @var bool       $terkunci
 * @var array      $nilaiAwal Nilai awal saat kembali dari "Simpan & Tambah Lagi".
 */
$labelJenis = [
    'pilihan_ganda' => 'Pilihan Ganda',
    'benar_salah'   => 'Benar / Salah',
    'isian'         => 'Isian Singkat',
    'esai'          => 'Esai',
];

$nilaiAwal = is_array($nilaiAwal ?? null) ? $nilaiAwal : [];

$nilai    = fn (string $kolom, $cadangan = '') => old($kolom, $soal[$kolom] ?? $nilaiAwal[$kolom] ?? $cadangan);
$mapelId  = (string) old('mapel_id', $soal['mapel_id'] ?? $nilaiAwal['mapel_id'] ?? '');
$kelasId  = (string) old('kelas_id', $soal['kelas_id'] ?? $nilaiAwal['kelas_id'] ?? '');
$materiId = (string) old('materi_id', $soal['materi_id'] ?? $nilaiAwal['materi_id'] ?? '');
$jenis    = (string) old('jenis', $soal['jenis'] ?? $nilaiAwal['jenis'] ?? 'pilihan_ganda');

if (! array_key_exists($jenis, $labelJenis)) {
    $jenis = 'pilihan_ganda';
}

$tingkat = (string) old('tingkat_kesukaran', $soal['tingkat_kesukaran'] ?? $nilaiAwal['tingkat_kesukaran'] ?? '1');

if (! in_array($tingkat, ['1', '2', '3'], true)) {
    $tingkat = '1';
}

$opsiLama = old('opsi');

if (! is_array($opsiLama)) {
    $opsiLama = [];

    foreach ($opsi as $barisOpsi) {
        $opsiLama[(string) $barisOpsi['label']] = (string) $barisOpsi['isi'];
    }
}

$kunciOpsi = (string) old('kunci_opsi', '');

if ($kunciOpsi === '') {
    foreach ($opsi as $barisOpsi) {
        if ((int) $barisOpsi['is_kunci'] === 1) {
            $kunciOpsi = (string) $barisOpsi['label'];

            break;
        }
    }
}

$kunciLama = old('kunci');

if (! is_array($kunciLama)) {
    $kunciLama = $kunci;
}

if ($kunciLama === []) {
    $kunciLama = [''];
}

// Daftar mapel dan kelas dibuat unik agar dropdown tidak menampilkan
// pilihan yang sama berulang kali saat guru mengampu beberapa kelas.
$mapelUnik = [];
$kelasUnik = [];

foreach ($pengampu as $item) {
    $mapelIdItem = (int) $item['mapel_id'];
    $kelasIdItem = (int) $item['kelas_id'];

    $mapelUnik[$mapelIdItem] = $item['mapel_nama'];
    $kelasUnik[$kelasIdItem]['nama']            = $item['kelas_nama'];
    $kelasUnik[$kelasIdItem]['mapel'][$mapelIdItem] = $mapelIdItem;
}

asort($mapelUnik);
uasort($kelasUnik, static fn (array $a, array $b): int => strnatcasecmp((string) $a['nama'], (string) $b['nama']));

$panjangPertanyaan = mb_strlen((string) $nilai('pertanyaan'));
$panjangPembahasan = mb_strlen((string) $nilai('pembahasan'));
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
<?= esc($pageTitle) ?>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= route_to('guru.soal') ?>" class="btn btn-outline-secondary btn-sm">
    <i class="fas fa-arrow-left mr-1"></i> Kembali
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php if ($terkunci) : ?>
    <div class="alert alert-warning">
        <i class="fas fa-lock mr-1"></i>
        Soal ini sudah dipakai pada kuis yang memiliki percobaan siswa. Jenis soal, opsi, dan kunci
        jawaban tidak dapat diubah. Anda masih dapat mengubah pertanyaan, pembahasan, dan bobot.
    </div>
<?php endif; ?>

<div class="card card-outline card-primary">
    <div class="card-body">
        <form action="<?= $soal === null ? route_to('guru.soal.save') : route_to('guru.soal.update', $soal['id']) ?>"
              method="post" enctype="multipart/form-data" id="formSoal">
            <?= csrf_field() ?>

            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="mapel_id">Mata Pelajaran <span class="required-mark">*</span></label>
                    <select class="form-control" id="mapel_id" name="mapel_id" required <?= $terkunci ? 'disabled' : '' ?>>
                        <option value="">-- Pilih --</option>
                        <?php foreach ($mapelUnik as $id => $nama) : ?>
                            <option value="<?= esc($id) ?>" <?= $mapelId === (string) $id ? 'selected' : '' ?>>
                                <?= esc($nama) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($terkunci) : ?>
                        <input type="hidden" name="mapel_id" value="<?= esc($mapelId) ?>">
                    <?php endif; ?>
                </div>

                <div class="form-group col-md-4">
                    <label for="kelas_id">Kelas <span class="required-mark">*</span></label>
                    <select class="form-control" id="kelas_id" name="kelas_id" required <?= $terkunci ? 'disabled' : '' ?>>
                        <option value="">-- Pilih --</option>
                        <?php foreach ($kelasUnik as $id => $dataKelas) : ?>
                            <option value="<?= esc($id) ?>"
                                    data-mapel="<?= esc(implode(',', array_unique($dataKelas['mapel']))) ?>"
                                    <?= $kelasId === (string) $id ? 'selected' : '' ?>>
                                Kelas <?= esc($dataKelas['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($terkunci) : ?>
                        <input type="hidden" name="kelas_id" value="<?= esc($kelasId) ?>">
                    <?php endif; ?>
                </div>

                <div class="form-group col-md-4">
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

            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="jenis">Jenis Soal <span class="required-mark">*</span></label>
                    <select class="form-control" id="jenis" name="jenis" required <?= $terkunci ? 'disabled' : '' ?>>
                        <?php foreach ($labelJenis as $kode => $label) : ?>
                            <option value="<?= esc($kode) ?>" <?= $jenis === $kode ? 'selected' : '' ?>>
                                <?= esc($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($terkunci) : ?>
                        <input type="hidden" name="jenis" value="<?= esc($jenis) ?>">
                    <?php endif; ?>
                    <small class="form-text text-muted" id="petunjukJenis"></small>
                </div>

                <div class="form-group col-md-4">
                    <label for="tingkat_kesukaran">Tingkat Kesukaran <span class="required-mark">*</span></label>
                    <select class="form-control" id="tingkat_kesukaran" name="tingkat_kesukaran" required>
                        <?php foreach ([1 => 'Mudah', 2 => 'Sedang', 3 => 'Sukar'] as $kode => $label) : ?>
                            <option value="<?= esc($kode) ?>" <?= $tingkat === (string) $kode ? 'selected' : '' ?>>
                                <?= esc($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group col-md-4">
                    <label for="bobot">Bobot / Poin Maksimal <span class="required-mark">*</span></label>
                    <input type="number" class="form-control" id="bobot" name="bobot" min="0" max="100" step="0.01"
                           value="<?= esc($nilai('bobot', '1')) ?>" required>
                    <small class="form-text text-muted">Menjadi skor bawaan saat soal ditambahkan ke kuis.</small>
                </div>
            </div>

            <div class="form-group">
                <div class="d-flex justify-content-between align-items-end">
                    <label for="pertanyaan" class="mb-1">Pertanyaan <span class="required-mark">*</span></label>
                    <small class="text-muted" id="hitungPertanyaan"><?= esc($panjangPertanyaan) ?>/1000</small>
                </div>
                <textarea class="form-control" id="pertanyaan" name="pertanyaan" rows="4" maxlength="1000"
                          data-penghitung="hitungPertanyaan"
                          placeholder="Tuliskan pertanyaan soal..." required><?= esc($nilai('pertanyaan')) ?></textarea>
                <small class="form-text text-muted">Tulis pertanyaan dengan jelas dan tanpa singkatan yang membingungkan.</small>
            </div>

            <div class="form-group">
                <label for="gambar">Gambar Soal</label>
                <input type="file" class="form-control-file" id="gambar" name="gambar" accept="image/jpeg,image/png,image/webp">
                <small class="form-text text-muted">Format JPG, PNG, atau WEBP. Ukuran maksimal 2 MB.</small>
                <?php if (! empty($soal['gambar'])) : ?>
                    <div class="mt-2">
                        <img src="<?= base_url($soal['gambar']) ?>" alt="Gambar soal" class="img-thumbnail" style="max-width: 260px;">
                    </div>
                <?php endif; ?>
            </div>

            <div class="bagian-opsi" data-jenis="pilihan_ganda" <?= $jenis === 'pilihan_ganda' ? '' : 'style="display: none;"' ?>>
                <hr>
                <h4 class="h6"><i class="fas fa-list-ol mr-1"></i> Opsi Jawaban</h4>
                <p class="text-muted small">Isi minimal dua opsi, lalu tandai satu opsi sebagai kunci jawaban.</p>

                <?php foreach (['A', 'B', 'C', 'D'] as $label) : ?>
                    <div class="input-group mb-2">
                        <div class="input-group-prepend">
                            <span class="input-group-text font-weight-bold" style="min-width: 2.5rem; justify-content: center;">
                                <?= esc($label) ?>
                            </span>
                        </div>
                        <input type="text" class="form-control" name="opsi[<?= esc($label) ?>]" maxlength="1000"
                               placeholder="Isi opsi <?= esc($label) ?>"
                               value="<?= esc($opsiLama[$label] ?? '') ?>"
                               <?= $terkunci ? 'readonly' : '' ?>>
                        <div class="input-group-append">
                            <div class="input-group-text">
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="radio" name="kunci_opsi"
                                           id="kunci_opsi_<?= esc($label) ?>" value="<?= esc($label) ?>"
                                           <?= $jenis === 'pilihan_ganda' && $kunciOpsi === $label ? 'checked' : '' ?>
                                           <?= $terkunci ? 'disabled' : '' ?>>
                                    <label class="form-check-label" for="kunci_opsi_<?= esc($label) ?>">Kunci</label>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <small class="form-text text-muted">Opsi yang dikosongkan tidak disimpan.</small>
            </div>

            <div class="bagian-opsi" data-jenis="benar_salah" <?= $jenis === 'benar_salah' ? '' : 'style="display: none;"' ?>>
                <hr>
                <h4 class="h6"><i class="fas fa-check-double mr-1"></i> Kunci Benar / Salah</h4>
                <p class="text-muted small">Pilih jawaban yang benar untuk pernyataan pada soal.</p>
                <div class="custom-control custom-radio custom-control-inline">
                    <input class="custom-control-input" type="radio" name="kunci_opsi" id="kunci_benar" value="A"
                           <?= $jenis === 'benar_salah' && $kunciOpsi === 'A' ? 'checked' : '' ?>
                           <?= $terkunci ? 'disabled' : '' ?>>
                    <label class="custom-control-label" for="kunci_benar">Benar</label>
                </div>
                <div class="custom-control custom-radio custom-control-inline">
                    <input class="custom-control-input" type="radio" name="kunci_opsi" id="kunci_salah" value="B"
                           <?= $jenis === 'benar_salah' && $kunciOpsi === 'B' ? 'checked' : '' ?>
                           <?= $terkunci ? 'disabled' : '' ?>>
                    <label class="custom-control-label" for="kunci_salah">Salah</label>
                </div>
            </div>

            <div class="bagian-opsi" data-jenis="isian" <?= $jenis === 'isian' ? '' : 'style="display: none;"' ?>>
                <hr>
                <h4 class="h6"><i class="fas fa-keyboard mr-1"></i> Kunci Jawaban Isian</h4>
                <p class="text-muted small">
                    Satu soal isian boleh memiliki beberapa kunci yang diterima. Jawaban siswa
                    dibandingkan tanpa membedakan huruf besar/kecil.
                </p>
                <div id="daftarKunci">
                    <?php foreach (array_values($kunciLama) as $index => $isiKunci) : ?>
                        <div class="input-group mb-2 kunci-baris">
                            <div class="input-group-prepend">
                                <span class="input-group-text kunci-label">Kunci <?= $index + 1 ?></span>
                            </div>
                            <input type="text" class="form-control" name="kunci[]" maxlength="255"
                                   value="<?= esc((string) $isiKunci) ?>" placeholder="Teks kunci jawaban"
                                   <?= $terkunci ? 'readonly' : '' ?>>
                            <?php if (! $terkunci) : ?>
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-danger hapus-kunci"
                                            title="Hapus kunci ini" aria-label="Hapus kunci ini">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if (! $terkunci) : ?>
                    <button type="button" class="btn btn-outline-primary btn-sm" id="tambahKunci">
                        <i class="fas fa-plus mr-1"></i> Tambah kunci alternatif
                    </button>
                    <small class="form-text text-muted">
                        Tambahkan variasi jawaban yang juga dianggap benar, misalnya “58” dan “lima puluh delapan”.
                    </small>
                <?php endif; ?>
            </div>

            <div class="bagian-opsi" data-jenis="esai" <?= $jenis === 'esai' ? '' : 'style="display: none;"' ?>>
                <hr>
                <div class="alert alert-info mb-0">
                    <i class="fas fa-pen mr-1"></i>
                    Soal esai tidak memakai opsi. Jawaban siswa akan dinilai manual oleh guru.
                </div>
            </div>

            <?php if ($terkunci && $kunciOpsi !== '') : ?>
                <input type="hidden" name="kunci_opsi" value="<?= esc($kunciOpsi) ?>">
            <?php endif; ?>

            <div class="form-group mt-3">
                <div class="d-flex justify-content-between align-items-end">
                    <label for="pembahasan" class="mb-1">Pembahasan</label>
                    <small class="text-muted" id="hitungPembahasan"><?= esc($panjangPembahasan) ?>/2000</small>
                </div>
                <textarea class="form-control" id="pembahasan" name="pembahasan" rows="3" maxlength="2000"
                          data-penghitung="hitungPembahasan"
                          placeholder="Penjelasan jawaban yang benar (opsional)"><?= esc($nilai('pembahasan')) ?></textarea>
            </div>

            <div class="form-aksi-lengket">
                <button type="submit" name="aksi" value="simpan" class="btn btn-primary">
                    <i class="fas fa-save mr-1"></i> Simpan Soal
                </button>
                <?php if ($soal === null) : ?>
                    <button type="submit" name="aksi" value="simpan_tambah" class="btn btn-success">
                        <i class="fas fa-plus-circle mr-1"></i>
                        <span class="d-none d-sm-inline">Simpan &amp; Tambah Lagi</span>
                        <span class="d-sm-none">Simpan &amp; Baru</span>
                    </button>
                <?php endif; ?>
                <a href="<?= route_to('guru.soal') ?>" class="btn btn-outline-secondary ml-auto d-none d-sm-inline-block">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali
                </a>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    $(function () {
        var petunjukJenis = {
            pilihan_ganda: 'Isi 2 sampai 4 opsi, lalu tandai satu opsi sebagai kunci jawaban.',
            benar_salah: 'Pilih apakah pernyataan pada soal bernilai benar atau salah.',
            isian: 'Isi minimal satu kunci jawaban. Tambahkan variasi jawaban bila diperlukan.',
            esai: 'Jawaban esai dinilai manual oleh guru, jadi tidak perlu kunci jawaban.'
        };

        function perbaruiBagian() {
            var jenis = $('#jenis').val();

            $('.bagian-opsi').each(function () {
                $(this).toggle($(this).data('jenis') === jenis);
            });

            $('#petunjukJenis').text(petunjukJenis[jenis] || '');
        }

        $('#jenis').on('change', perbaruiBagian);
        perbaruiBagian();

        // Kelas hanya menampilkan kelas yang diampu pada mapel terpilih.
        function saringKelas() {
            var mapel = String($('#mapel_id').val() || '');

            $('#kelas_id option').each(function () {
                if (this.value === '') {
                    return;
                }

                var daftar = String($(this).data('mapel') || '').split(',').filter(function (id) {
                    return id !== '';
                });
                var cocok = mapel === '' || daftar.indexOf(mapel) !== -1;

                $(this).prop('disabled', !cocok).prop('hidden', !cocok);
            });

            var $terpilih = $('#kelas_id option:selected');

            if ($terpilih.length && $terpilih.val() !== '' && $terpilih.prop('disabled')) {
                $('#kelas_id').val('');
            }
        }

        // Materi mengikuti mapel dan kelas yang dipilih.
        function saringMateri() {
            var mapel = String($('#mapel_id').val() || '');
            var kelas = String($('#kelas_id').val() || '');

            $('#materi_id option').each(function () {
                if (this.value === '') {
                    return;
                }

                var cocokMapel = mapel === '' || String($(this).data('mapel')) === mapel;
                var cocokKelas = kelas === '' || String($(this).data('kelas')) === kelas;
                var cocok = cocokMapel && cocokKelas;

                $(this).prop('disabled', !cocok).prop('hidden', !cocok);
            });

            var $terpilih = $('#materi_id option:selected');

            if ($terpilih.length && $terpilih.val() !== '' && $terpilih.prop('disabled')) {
                $('#materi_id').val('');
            }
        }

        $('#mapel_id').on('change', function () {
            saringKelas();
            saringMateri();
        });

        $('#kelas_id').on('change', saringMateri);

        saringKelas();
        saringMateri();

        // Kunci isian dapat ditambah dan dihapus tanpa memuat ulang halaman.
        function rapikanKunci() {
            var $baris = $('#daftarKunci .kunci-baris');

            $baris.each(function (i) {
                $(this).find('.kunci-label').text('Kunci ' + (i + 1));
            });

            $baris.find('.hapus-kunci').prop('disabled', $baris.length <= 1);
        }

        $('#tambahKunci').on('click', function () {
            var $baris = $('#daftarKunci .kunci-baris').first().clone();

            $baris.find('input').val('');
            $('#daftarKunci').append($baris);
            rapikanKunci();
            $baris.find('input').trigger('focus');
        });

        $('#daftarKunci').on('click', '.hapus-kunci', function () {
            if ($('#daftarKunci .kunci-baris').length <= 1) {
                return;
            }

            $(this).closest('.kunci-baris').remove();
            rapikanKunci();
        });

        rapikanKunci();

        // Penghitung karakter membantu guru mengetahui sisa ruang isian.
        $('[data-penghitung]').each(function () {
            var $input  = $(this);
            var $target = $('#' + $input.data('penghitung'));
            var batas   = parseInt($input.attr('maxlength'), 10) || 0;

            function perbarui() {
                var jumlah = $input.val().length;

                $target.text(jumlah + '/' + batas);
                $target.toggleClass('text-danger', batas > 0 && jumlah >= batas);
            }

            $input.on('input', perbarui);
            perbarui();
        });
    });
</script>
<?= $this->endSection() ?>
