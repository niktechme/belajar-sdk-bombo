<?php
/**
 * Formulir materi pembelajaran.
 *
 * @var string     $pageTitle
 * @var array|null $materi
 * @var array      $pengampu
 * @var array      $lampiran
 */
$nilai   = fn (string $kolom, $cadangan = '') => old($kolom, $materi[$kolom] ?? $cadangan);
$mapelId = (string) old('mapel_id', $materi['mapel_id'] ?? '');
$kelasId = (string) old('kelas_id', $materi['kelas_id'] ?? '');
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
<?= esc($pageTitle) ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-body">
        <form action="<?= $materi === null ? route_to('guru.materi.save') : route_to('guru.materi.update', $materi['id']) ?>"
              method="post" enctype="multipart/form-data" id="formMateri">
            <?= csrf_field() ?>

            <div class="form-row">
                <div class="form-group col-md-4">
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

                <div class="form-group col-md-4">
                    <label for="kelas_id">Kelas <span class="required-mark">*</span></label>
                    <select class="form-control" id="kelas_id" name="kelas_id" required>
                        <option value="">-- Pilih --</option>
                        <?php foreach ($pengampu as $item) : ?>
                            <option value="<?= esc($item['kelas_id']) ?>" data-mapel="<?= esc($item['mapel_id']) ?>"
                                    <?= $kelasId === (string) $item['kelas_id'] && $mapelId === (string) $item['mapel_id'] ? 'selected' : '' ?>>
                                Kelas <?= esc($item['kelas_nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="form-text text-muted">Hanya mata pelajaran dan kelas yang Anda ampu.</small>
                </div>

                <div class="form-group col-md-4">
                    <label for="status">Status <span class="required-mark">*</span></label>
                    <select class="form-control" id="status" name="status" required>
                        <option value="draft" <?= $nilai('status', 'draft') === 'draft' ? 'selected' : '' ?>>Draft (belum tampil ke siswa)</option>
                        <option value="terbit" <?= $nilai('status', 'draft') === 'terbit' ? 'selected' : '' ?>>Terbit (tampil ke siswa)</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="judul">Judul Materi <span class="required-mark">*</span></label>
                <input type="text" class="form-control" id="judul" name="judul" maxlength="200"
                       value="<?= esc($nilai('judul')) ?>" placeholder="Contoh: Mengenal Bilangan Bulat dan Pecahan" required>
            </div>

            <div class="form-group">
                <label for="tujuan_pembelajaran">Tujuan Pembelajaran</label>
                <textarea class="form-control" id="tujuan_pembelajaran" name="tujuan_pembelajaran" rows="2" maxlength="1000"
                          placeholder="Contoh: Siswa dapat mengenal bilangan bulat sampai 100"><?= esc($nilai('tujuan_pembelajaran')) ?></textarea>
            </div>

            <div class="form-group">
                <label for="isi">Isi Materi</label>
                <textarea class="form-control" id="isi" name="isi"><?= esc($nilai('isi')) ?></textarea>
                <small class="form-text text-muted">
                    Isi ditulis dengan editor teks. HTML yang tidak aman (skrip) dibuang otomatis oleh server.
                </small>
            </div>

            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="tautan_video">Tautan Video YouTube</label>
                    <input type="url" class="form-control" id="tautan_video" name="tautan_video" maxlength="255"
                           value="<?= esc($nilai('tautan_video')) ?>" placeholder="https://www.youtube.com/watch?v=... atau https://youtu.be/...">
                    <small class="form-text text-muted">
                        Hanya URL YouTube: watch, youtu.be, shorts, atau embed. Video diputar melalui youtube-nocookie.com.
                    </small>
                </div>

                <div class="form-group col-md-4">
                    <label for="durasi_menit">Estimasi Durasi (menit) <span class="required-mark">*</span></label>
                    <input type="number" class="form-control" id="durasi_menit" name="durasi_menit" min="0" max="600"
                           value="<?= esc($nilai('durasi_menit', '30')) ?>" required>
                </div>

                <div class="form-group col-md-4">
                    <label for="urutan">Urutan <span class="required-mark">*</span></label>
                    <input type="number" class="form-control" id="urutan" name="urutan" min="1" max="999"
                           value="<?= esc($nilai('urutan', '1')) ?>" required>
                    <small class="form-text text-muted">Urutan tampilan pada halaman belajar siswa.</small>
                </div>
            </div>

            <div class="form-group">
                <label for="gambar">Gambar Sampul</label>
                <input type="file" class="form-control-file" id="gambar" name="gambar" accept="image/jpeg,image/png,image/webp">
                <small class="form-text text-muted">Format JPG, PNG, atau WEBP. Ukuran maksimal 2 MB.</small>
                <?php if (! empty($materi['gambar'])) : ?>
                    <div class="mt-2">
                        <img src="<?= base_url($materi['gambar']) ?>" alt="Gambar sampul"
                             class="img-thumbnail" style="max-width: 260px;">
                    </div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="lampiran">Lampiran (PDF atau gambar)</label>
                <input type="file" class="form-control-file" id="lampiran" name="lampiran[]" multiple
                       accept="application/pdf,image/jpeg,image/png,image/webp">
                <small class="form-text text-muted">Ukuran maksimal 5 MB per berkas. Nama berkas disimpan secara acak.</small>
            </div>

            <?php if ($lampiran !== []) : ?>
                <div class="form-group">
                    <label>Lampiran yang sudah terlampir</label>
                    <ul class="list-group">
                        <?php foreach ($lampiran as $berkas) : ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>
                                    <i class="fas fa-file-alt mr-1"></i>
                                    <?= esc($berkas['nama_file']) ?>
                                    <small class="text-muted">(<?= esc($berkas['tipe']) ?>, <?= esc(round((int) $berkas['ukuran'] / 1024)) ?> KB)</small>
                                </span>
                                <span>
                                    <a href="<?= base_url($berkas['path']) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-info">
                                        <i class="fas fa-eye mr-1"></i> Lihat
                                    </a>
                                    <form action="<?= route_to('guru.materi.hapusLampiran', $berkas['id']) ?>" method="post" class="d-inline" data-aksi="hapus"
                                          data-konfirmasi="Lampiran &quot;<?= esc($berkas['nama_file']) ?>&quot;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save mr-1"></i> Simpan Materi
            </button>
            <a href="<?= route_to('guru.materi') ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left mr-1"></i> Kembali
            </a>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    $(function () {
        // Kelas hanya menampilkan kelas yang diampu pada mata pelajaran terpilih.
        $('#mapel_id').on('change', function () {
            var mapel = String($(this).val() ?? '');

            $('#kelas_id option').each(function () {
                var mapelOpsi = String($(this).attr('data-mapel') ?? '');
                var cocok = mapel === '' || mapelOpsi === mapel;

                $(this).prop('disabled', !cocok).toggle(cocok);
            });

            if ($('#kelas_id option:selected').prop('disabled')) {
                $('#kelas_id').val('');
            }
        }).trigger('change');

        eBelajar.summernote('#isi', {
            height: 320,
            callbacks: {
                onImageUpload: function (files) {
                    for (var i = 0; i < files.length; i++) {
                        (function (file) {
                            var data = new FormData();
                            data.append('gambar', file);

                            eBelajar.ajax({
                                url: '<?= route_to('guru.unggah.gambar') ?>',
                                type: 'POST',
                                data: data,
                                processData: false,
                                contentType: false
                            }).then(function (hasil) {
                                if (hasil.sukses) {
                                    $('#isi').summernote('insertImage', hasil.url);
                                } else {
                                    Swal.fire({ icon: 'error', title: 'Gagal mengunggah', text: hasil.pesan });
                                }
                            });
                        }(files[i]));
                    }
                }
            }
        });
    });
</script>
<?= $this->endSection() ?>
