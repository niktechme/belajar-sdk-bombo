<?php
/**
 * Halaman ganti kata sandi.
 *
 * @var string $pageTitle
 */
?>
<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<h2 class="h5 text-center mb-1">Ganti Kata Sandi</h2>
<p class="text-center text-muted small mb-4">
    Demi keamanan, kata sandi Anda harus diganti sebelum dapat menggunakan aplikasi.
</p>

<form action="<?= route_to('auth.gantiPassword.submit') ?>" method="post">
    <?= csrf_field() ?>

    <div class="form-group">
        <label for="password_lama">Kata Sandi Lama</label>
        <div class="input-group input-group-sandi">
            <div class="input-group-prepend">
                <span class="input-group-text"><i class="fas fa-lock"></i></span>
            </div>
            <input type="password" class="form-control" id="password_lama" name="password_lama"
                   placeholder="Masukkan kata sandi lama" autocomplete="current-password"
                   maxlength="255" required>
            <div class="input-group-append">
                <button type="button" class="btn btn-outline-secondary toggle-sandi"
                        data-toggle-sandi data-target="password_lama"
                        aria-label="Tampilkan kata sandi" aria-pressed="false"
                        title="Tampilkan kata sandi">
                    <i class="fas fa-eye" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </div>

    <div class="form-group">
        <label for="password_baru">Kata Sandi Baru</label>
        <div class="input-group input-group-sandi">
            <div class="input-group-prepend">
                <span class="input-group-text"><i class="fas fa-key"></i></span>
            </div>
            <input type="password" class="form-control" id="password_baru" name="password_baru"
                   placeholder="Minimal 8 karakter" autocomplete="new-password"
                   maxlength="255" required minlength="8">
            <div class="input-group-append">
                <button type="button" class="btn btn-outline-secondary toggle-sandi"
                        data-toggle-sandi data-target="password_baru"
                        aria-label="Tampilkan kata sandi" aria-pressed="false"
                        title="Tampilkan kata sandi">
                    <i class="fas fa-eye" aria-hidden="true"></i>
                </button>
            </div>
        </div>
        <small class="form-text text-muted">
            Minimal 8 karakter. Untuk staf: wajib memuat huruf dan angka serta tidak boleh kata sandi umum.
        </small>
    </div>

    <div class="form-group">
        <label for="password_konfirmasi">Ulangi Kata Sandi Baru</label>
        <div class="input-group input-group-sandi">
            <div class="input-group-prepend">
                <span class="input-group-text"><i class="fas fa-check"></i></span>
            </div>
            <input type="password" class="form-control" id="password_konfirmasi" name="password_konfirmasi"
                   placeholder="Ulangi kata sandi baru" autocomplete="new-password"
                   maxlength="255" required minlength="8">
            <div class="input-group-append">
                <button type="button" class="btn btn-outline-secondary toggle-sandi"
                        data-toggle-sandi data-target="password_konfirmasi"
                        aria-label="Tampilkan kata sandi" aria-pressed="false"
                        title="Tampilkan kata sandi">
                    <i class="fas fa-eye" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </div>

    <button type="submit" class="btn btn-primary btn-block btn-lg">
        <i class="fas fa-key mr-1"></i> Simpan Kata Sandi Baru
    </button>
</form>

<form action="<?= route_to('auth.logout') ?>" method="post" class="mt-2">
    <?= csrf_field() ?>
    <button type="submit" class="btn btn-link btn-block text-secondary">
        <i class="fas fa-sign-out-alt mr-1"></i> Keluar tanpa mengganti kata sandi
    </button>
</form>
<?= $this->endSection() ?>
