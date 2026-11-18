<?php
/**
 * Halaman masuk aplikasi.
 *
 * @var string $pageTitle
 */
?>
<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<h2 class="h5 text-center mb-4">Masuk ke Aplikasi</h2>

<form action="<?= route_to('auth.login') ?>" method="post">
    <?= csrf_field() ?>

    <div class="form-group">
        <label for="username">Nama Pengguna</label>
        <div class="input-group">
            <div class="input-group-prepend">
                <span class="input-group-text"><i class="fas fa-user"></i></span>
            </div>
            <input type="text" class="form-control" id="username" name="username"
                   value="<?= esc(old('username'), 'html') ?>"
                   placeholder="Masukkan nama pengguna" autocomplete="username"
                   maxlength="50" required autofocus>
        </div>
    </div>

    <div class="form-group">
        <label for="password">Kata Sandi</label>
        <div class="input-group input-group-sandi">
            <div class="input-group-prepend">
                <span class="input-group-text"><i class="fas fa-lock"></i></span>
            </div>
            <input type="password" class="form-control" id="password" name="password"
                   placeholder="Masukkan kata sandi" autocomplete="current-password"
                   maxlength="255" required>
            <div class="input-group-append">
                <button type="button" class="btn btn-outline-secondary toggle-sandi"
                        data-toggle-sandi data-target="password"
                        aria-label="Tampilkan kata sandi" aria-pressed="false"
                        title="Tampilkan kata sandi">
                    <i class="fas fa-eye" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </div>

    <button type="submit" class="btn btn-primary btn-block btn-lg">
        <i class="fas fa-sign-in-alt mr-1"></i> Masuk
    </button>
</form>

<p class="text-muted small text-center mt-4 mb-0">
    Lupa kata sandi? Hubungi administrator sekolah untuk mengatur ulang kata sandi Anda.
</p>
<?= $this->endSection() ?>
