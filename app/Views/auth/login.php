<?php
/**
 * Halaman masuk aplikasi.
 *
 * @var string $pageTitle
 */

$fokusGalat = (string) (session()->getFlashdata('error_field') ?? '');
$kelasGalat = static fn (string $kolom): string => $fokusGalat === $kolom ? ' is-galat' : '';
?>
<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<h1>Masuk ke Aplikasi</h1>
<p class="auth-petunjuk">Gunakan akun yang diberikan oleh administrator sekolah.</p>

<form action="<?= route_to('auth.login') ?>" method="post" class="form-masuk"
      data-form-masuk data-fokus-error="<?= esc($fokusGalat, 'attr') ?>">
    <?= csrf_field() ?>

    <div class="kolom">
        <label for="username">Nama Pengguna</label>
        <div class="kolom-ikon">
            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <circle cx="12" cy="8" r="3.6" fill="none" stroke="currentColor" stroke-width="1.7"/>
                <path d="M5 20c.7-3.5 3.5-5.6 7-5.6s6.3 2.1 7 5.6" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
            </svg>
            <input type="text" class="kendali<?= $kelasGalat('username') ?>" id="username" name="username"
                   value="<?= esc(old('username'), 'html') ?>"
                   placeholder="Masukkan nama pengguna" autocomplete="username"
                   maxlength="50" required autofocus
                   <?= $fokusGalat === 'username' ? 'aria-invalid="true" aria-describedby="pesan-error"' : '' ?>>
        </div>
    </div>

    <div class="kolom">
        <label for="password">Kata Sandi</label>
        <div class="kolom-sandi">
            <input type="password" class="kendali<?= $kelasGalat('password') ?>" id="password" name="password"
                   placeholder="Masukkan kata sandi" autocomplete="current-password"
                   maxlength="255" required
                   <?= $fokusGalat === 'password' ? 'aria-invalid="true" aria-describedby="pesan-error"' : '' ?>>
            <button type="button" class="tombol-sandi"
                    data-toggle-sandi data-target="password"
                    aria-label="Tampilkan kata sandi" aria-pressed="false"
                    title="Tampilkan kata sandi">
                <svg class="mata-buka" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <path d="M2.5 12S6 6.5 12 6.5 21.5 12 21.5 12 18 17.5 12 17.5 2.5 12 2.5 12Z" fill="none" stroke="currentColor" stroke-width="1.7"/>
                    <circle cx="12" cy="12" r="2.7" fill="none" stroke="currentColor" stroke-width="1.7"/>
                </svg>
                <svg class="mata-tutup" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <path d="M3.5 3.5 20.5 20.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                    <path d="M9.8 6.9A10.6 10.6 0 0 1 12 6.5c6 0 9.5 5.5 9.5 5.5a16 16 0 0 1-3.2 3.6M6 8.6A16.4 16.4 0 0 0 2.5 12S6 17.5 12 17.5a10 10 0 0 0 3.4-.6" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                </svg>
            </button>
        </div>
    </div>

    <button type="submit" class="tombol tombol-utama tombol-blok tombol-besar" data-tombol-masuk>
        <span class="teks-tombol">Masuk</span>
    </button>
</form>

<p class="auth-bantuan">
    Lupa kata sandi? Hubungi administrator sekolah untuk mengatur ulang kata sandi Anda.
</p>
<?= $this->endSection() ?>
