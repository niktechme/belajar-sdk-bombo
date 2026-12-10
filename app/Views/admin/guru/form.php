<?php

/**
 * Formulir data guru.
 *
 * @var string     $pageTitle
 * @var array|null $guru
 */
$nilai = fn(string $kolom, $cadangan = '') => old($kolom, $guru[$kolom] ?? $cadangan);
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
<?= esc($pageTitle) ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-body">
        <form action="<?= $guru === null ? route_to('admin.guru.save') : route_to('admin.guru.update', $guru['id']) ?>"
            method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="nip">NIP</label>
                    <input type="text" class="form-control" id="nip" name="nip" maxlength="30"
                        value="<?= esc($nilai('nip')) ?>" placeholder="Nomor Induk Pegawai">
                </div>

                <div class="form-group col-md-4">
                    <label for="nik">NIK</label>
                    <input type="text" class="form-control" id="nik" name="nik" maxlength="30"
                        value="<?= esc($nilai('nik')) ?>" placeholder="Nomor Induk Kependudukan">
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

            <div class="form-group">
                <label for="nama_lengkap">Nama Lengkap <span class="required-mark">*</span></label>
                <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" maxlength="100"
                    value="<?= esc($nilai('nama_lengkap')) ?>" placeholder="Nama lengkap guru" required>
            </div>
            <?php
            $daftarJabatan = ['Guru Kelas', 'Guru Mata Pelajaran', 'Kepala Sekolah'];
            $jabatanSaatIni = (string) ($nilai('jabatan') ?: 'Guru Kelas');

            // Jabatan dari impor yang tidak ada di daftar (mis. "Guru Mapel") tetap ditampilkan
            if (! in_array($jabatanSaatIni, $daftarJabatan, true)) {
                $daftarJabatan[] = $jabatanSaatIni;
            }
            ?>
            <div class="form-group">
                <label for="nuptk">NUPTK</label>
                <input type="text" class="form-control" id="nuptk" name="nuptk" maxlength="30"
                    value="<?= esc($nilai('nuptk')) ?>" placeholder="Nomor Unik Pendidik dan Tenaga Kependidikan">
            </div>
            <div class="form-group">
                <label for="jabatan">Jabatan <span class="required-mark">*</span></label>
                <select class="form-control" id="jabatan" name="jabatan" required>
                    <?php foreach ($daftarJabatan as $opsi) : ?>
                        <option value="<?= esc($opsi) ?>" <?= $jabatanSaatIni === $opsi ? 'selected' : '' ?>>
                            <?= esc($opsi) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="tempat_lahir">Tempat Lahir</label>
                    <input type="text" class="form-control" id="tempat_lahir" name="tempat_lahir" maxlength="50"
                        value="<?= esc($nilai('tempat_lahir')) ?>" placeholder="Contoh: Waikabubak">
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

            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="no_hp">Nomor HP</label>
                    <input type="text" class="form-control" id="no_hp" name="no_hp" maxlength="20"
                        value="<?= esc($nilai('no_hp')) ?>" placeholder="Contoh: 081238765401">
                </div>

                <div class="form-group col-md-6">
                    <label for="email">Surel</label>
                    <input type="email" class="form-control" id="email" name="email" maxlength="100"
                        value="<?= esc($nilai('email')) ?>" placeholder="contoh@sekolah.sch.id">
                </div>
            </div>

            <div class="form-group">
                <label for="foto">Foto Profil</label>
                <input type="file" class="form-control-file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
                <small class="form-text text-muted">Format JPG, PNG, atau WEBP. Ukuran maksimal 2 MB.</small>
                <?php if (! empty($guru['foto'])) : ?>
                    <div class="mt-2">
                        <img src="<?= base_url($guru['foto']) ?>" alt="Foto <?= esc($guru['nama_lengkap']) ?>"
                            class="img-thumbnail rounded-circle" style="width:90px;height:90px;object-fit:cover;">
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($guru === null) : ?>
                <div class="form-group">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="buat_akun" name="buat_akun" value="1" checked>
                        <label class="custom-control-label" for="buat_akun">
                            Buat akun pengguna otomatis (nama pengguna = NIP, kata sandi acak)
                        </label>
                    </div>
                </div>
            <?php endif; ?>

            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save mr-1"></i> Simpan
            </button>
            <a href="<?= route_to('admin.guru') ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left mr-1"></i> Kembali
            </a>
        </form>
    </div>
</div>
<?= $this->endSection() ?>