<?php
/**
 * Formulir akun pengguna.
 *
 * @var string     $pageTitle
 * @var array|null $akun
 */
$nilai = fn (string $kolom, $cadangan = '') => old($kolom, $akun[$kolom] ?? $cadangan);
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
<?= esc($pageTitle) ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-body">
        <form action="<?= $akun === null ? route_to('admin.akun.save') : route_to('admin.akun.update', $akun['id']) ?>" method="post">
            <?= csrf_field() ?>

            <?php if ($akun === null) : ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle mr-1"></i>
                    Formulir ini untuk <strong>admin/penilai</strong>. Akun siswa/guru dibuat dari data master: <a href="<?= route_to('admin.akun.tambahSiswa') ?>">Tambah Akun Siswa</a> · <a href="<?= route_to('admin.akun.tambahGuru') ?>">Tambah Akun Guru</a>.
                </div>
            <?php endif; ?>

            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="username">Nama Pengguna <span class="required-mark">*</span></label>
                    <input type="text" class="form-control" id="username" name="username" maxlength="50"
                           value="<?= esc($nilai('username')) ?>" placeholder="Contoh: siswa1 atau NISN" required>
                    <?php if ($akun !== null) : ?>
                        <small class="form-text text-muted">Untuk siswa, gunakan NISN sebagai nama pengguna.</small>
                    <?php endif; ?>
                </div>

                <div class="form-group col-md-6">
                    <label for="email">Surel</label>
                    <input type="email" class="form-control" id="email" name="email" maxlength="100"
                           value="<?= esc($nilai('email')) ?>" placeholder="contoh@sekolah.sch.id">
                </div>
            </div>

            <div class="form-group">
                <label for="nama_lengkap">Nama Lengkap <span class="required-mark">*</span></label>
                <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" maxlength="100"
                       value="<?= esc($nilai('nama_lengkap')) ?>" placeholder="Nama lengkap pengguna" required>
            </div>

            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="role">Peran <span class="required-mark">*</span></label>
                    <select class="form-control" id="role" name="role" required>
                        <option value="">-- Pilih --</option>
                        <option value="admin" <?= $nilai('role') === 'admin' ? 'selected' : '' ?>>Administrator</option>
                        <?php if ($akun !== null) : ?>
                            <option value="guru" <?= $nilai('role') === 'guru' ? 'selected' : '' ?>>Guru</option>
                            <option value="siswa" <?= $nilai('role') === 'siswa' ? 'selected' : '' ?>>Siswa</option>
                        <?php endif; ?>
                        <option value="penilai" <?= $nilai('role') === 'penilai' ? 'selected' : '' ?>>Penilai</option>
                    </select>
                </div>

                <div class="form-group col-md-4">
                    <label for="is_active">Status</label>
                    <select class="form-control" id="is_active" name="is_active">
                        <option value="1" <?= $nilai('is_active', '1') === '1' ? 'selected' : '' ?>>Aktif</option>
                        <option value="0" <?= $nilai('is_active', '1') === '0' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>

                <div class="form-group col-md-4">
                    <label for="password">Kata Sandi</label>
                    <div class="input-group input-group-sandi">
                        <input type="password" class="form-control" id="password" name="password" maxlength="255"
                               autocomplete="new-password"
                               placeholder="<?= $akun === null ? 'Kosongkan untuk membuat acak' : 'Kosongkan bila tidak diubah' ?>">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-outline-secondary toggle-sandi"
                                    data-toggle-sandi data-target="password"
                                    aria-label="Tampilkan kata sandi" aria-pressed="false"
                                    title="Tampilkan kata sandi">
                                <i class="fas fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                    <small class="form-text text-muted">
                        <?= $akun === null ? 'Bila dikosongkan, sistem membuat kata sandi acak.' : 'Pengguna wajib mengganti kata sandi yang baru.' ?>
                        Minimal 8 karakter; untuk staf wajib memuat huruf dan angka serta tidak boleh kata sandi umum.
                    </small>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save mr-1"></i> Simpan
            </button>
            <a href="<?= route_to('admin.akun') ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left mr-1"></i> Kembali
            </a>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
