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

<form action="<?= route_to('auth.login') ?>" method="post" autocomplete="off">
    <?= csrf_field() ?>

    <div class="form-group">
        <label for="username">Nama Pengguna</label>
        <div class="input-group">
            <div class="input-group-prepend">
                <span class="input-group-text"><i class="fas fa-user"></i></span>
            </div>
            <input type="text" class="form-control" id="username" name="username"
                   value="<?= esc(old('username'), 'html') ?>"
                   placeholder="Masukkan nama pengguna" required autofocus>
        </div>
    </div>

    <div class="form-group">
        <label for="password">Kata Sandi</label>
        <div class="input-group">
            <div class="input-group-prepend">
                <span class="input-group-text"><i class="fas fa-lock"></i></span>
            </div>
            <input type="password" class="form-control" id="password" name="password"
                   placeholder="Masukkan kata sandi" required>
        </div>
    </div>

    <button type="submit" class="btn btn-primary btn-block btn-lg">
        <i class="fas fa-sign-in-alt mr-1"></i> Masuk
    </button>
</form>

<hr class="my-4">
<p class="text-muted small mb-2">Akun percobaan untuk pengujian aplikasi:</p>
<ul class="list-unstyled small text-muted mb-0">
    <li><strong>admin</strong> / admin123 &mdash; Administrator</li>
    <li><strong>guru1</strong>, <strong>guru2</strong> / guru123 &mdash; Guru</li>
    <li><strong>siswa1</strong>&hellip;<strong>siswa4</strong> / siswa123 &mdash; Siswa</li>
    <li><strong>penilai1</strong>, <strong>penilai2</strong> / penilai123 &mdash; Penilai</li>
</ul>
<?= $this->endSection() ?>
