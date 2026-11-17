<?php
/**
 * Formulir data siswa.
 *
 * @var string     $pageTitle
 * @var array|null $siswa
 * @var array      $kelas
 */
$nilai = fn (string $kolom, $cadangan = '') => old($kolom, $siswa[$kolom] ?? $cadangan);
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
<?= esc($pageTitle) ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-body">
        <form action="<?= $siswa === null ? route_to('admin.siswa.save') : route_to('admin.siswa.update', $siswa['id']) ?>"
              method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="nisn">NISN <span class="required-mark">*</span></label>
                    <input type="text" class="form-control" id="nisn" name="nisn" maxlength="20"
                           value="<?= esc($nilai('nisn')) ?>" placeholder="Nomor Induk Siswa Nasional" required>
                    <small class="form-text text-muted">NISN juga menjadi nama pengguna akun siswa.</small>
                </div>

                <div class="form-group col-md-4">
                    <label for="nis">NIS</label>
                    <input type="text" class="form-control" id="nis" name="nis" maxlength="20"
                           value="<?= esc($nilai('nis')) ?>" placeholder="Nomor Induk Siswa">
                </div>

                <div class="form-group col-md-4">
                    <label for="kelas_id">Kelas <span class="required-mark">*</span></label>
                    <select class="form-control select2" id="kelas_id" name="kelas_id" required>
                        <option value="">-- Pilih Kelas --</option>
                        <?php foreach ($kelas as $item) : ?>
                            <option value="<?= esc($item['id']) ?>" <?= $nilai('kelas_id') === (string) $item['id'] ? 'selected' : '' ?>>
                                Kelas <?= esc($item['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-8">
                    <label for="nama_lengkap">Nama Lengkap <span class="required-mark">*</span></label>
                    <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" maxlength="100"
                           value="<?= esc($nilai('nama_lengkap')) ?>" placeholder="Nama lengkap siswa" required>
                </div>

                <div class="form-group col-md-4">
                    <label for="jenis_kelamin">Jenis Kelamin <span class="required-mark">*</span></label>
                    <select class="form-control" id="jenis_kelamin" name="jenis_kelamin" required>
                        <option value="">-- Pilih --</option>
                        <option value="L" <?= $nilai('jenis_kelamin') === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                        <option value="P" <?= $nilai('jenis_kelamin') === 'P' ? 'selected' : '' ?>>Perempuan</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="tempat_lahir">Tempat Lahir</label>
                    <input type="text" class="form-control" id="tempat_lahir" name="tempat_lahir" maxlength="50"
                           value="<?= esc($nilai('tempat_lahir')) ?>" placeholder="Contoh: Bombo">
                </div>

                <div class="form-group col-md-6">
                    <label for="tanggal_lahir">Tanggal Lahir</label>
                    <input type="date" class="form-control" id="tanggal_lahir" name="tanggal_lahir"
                           value="<?= esc($nilai('tanggal_lahir')) ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="alamat">Alamat</label>
                <textarea class="form-control" id="alamat" name="alamat" rows="2" maxlength="500"><?= esc($nilai('alamat')) ?></textarea>
            </div>

            <div class="form-group">
                <label for="no_hp">Nomor HP</label>
                <input type="text" class="form-control" id="no_hp" name="no_hp" maxlength="20"
                       value="<?= esc($nilai('no_hp')) ?>" placeholder="Contoh: 081238765401">
            </div>

            <div class="form-group">
                <label for="foto">Foto Profil</label>
                <input type="file" class="form-control-file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
                <small class="form-text text-muted">Format JPG, PNG, atau WEBP. Ukuran maksimal 2 MB.</small>
                <?php if (! empty($siswa['foto'])) : ?>
                    <div class="mt-2">
                        <img src="<?= base_url($siswa['foto']) ?>" alt="Foto <?= esc($siswa['nama_lengkap']) ?>"
                             class="img-thumbnail rounded-circle" style="width:90px;height:90px;object-fit:cover;">
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($siswa === null) : ?>
                <div class="form-group">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="buat_akun" name="buat_akun" value="1" checked>
                        <label class="custom-control-label" for="buat_akun">
                            Buat akun pengguna otomatis (nama pengguna = NISN, kata sandi acak)
                        </label>
                    </div>
                </div>
            <?php endif; ?>

            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save mr-1"></i> Simpan
            </button>
            <a href="<?= route_to('admin.siswa') ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left mr-1"></i> Kembali
            </a>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    $(function () {
        $('.select2').each(function () {
            eBelajar.select2($(this));
        });
    });
</script>
<?= $this->endSection() ?>
