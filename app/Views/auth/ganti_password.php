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

<form action="<?= route_to('auth.gantiPassword.submit') ?>" method="post" autocomplete="off">
    <?= csrf_field() ?>

    <div class="form-group">
        <label for="password_lama">Kata Sandi Lama</label>
        <input type="password" class="form-control" id="password_lama" name="password_lama"
               placeholder="Masukkan kata sandi lama" required>
    </div>

    <div class="form-group">
        <label for="password_baru">Kata Sandi Baru</label>
        <input type="password" class="form-control" id="password_baru" name="password_baru"
               placeholder="Minimal 8 karakter" required minlength="8">
    </div>

    <div class="form-group">
        <label for="password_konfirmasi">Ulangi Kata Sandi Baru</label>
        <input type="password" class="form-control" id="password_konfirmasi" name="password_konfirmasi"
               placeholder="Ulangi kata sandi baru" required minlength="8">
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
