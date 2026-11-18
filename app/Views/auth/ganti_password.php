<?php
/**
 * Halaman ganti kata sandi.
 *
 * @var string $pageTitle
 */

$fokusGalat = (string) (session()->getFlashdata('error_field') ?? '');
$kelasGalat = static fn (string $kolom): string => $fokusGalat === $kolom ? ' is-galat' : '';

$kolomSandi = [
    'password_lama'       => ['label' => 'Kata Sandi Lama', 'petunjuk' => 'Masukkan kata sandi lama', 'autocomplete' => 'current-password'],
    'password_baru'       => ['label' => 'Kata Sandi Baru', 'petunjuk' => 'Minimal 8 karakter, memuat huruf dan angka', 'autocomplete' => 'new-password'],
    'password_konfirmasi' => ['label' => 'Konfirmasi Kata Sandi', 'petunjuk' => 'Ulangi kata sandi baru', 'autocomplete' => 'new-password'],
];
?>
<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<h1>Ganti Kata Sandi</h1>
<p class="auth-petunjuk">
    Demi keamanan, kata sandi Anda harus diganti sebelum dapat menggunakan aplikasi.
</p>

<form action="<?= route_to('auth.gantiPassword.submit') ?>" method="post"
      data-fokus-error="<?= esc($fokusGalat, 'attr') ?>">
    <?= csrf_field() ?>

    <?php foreach ($kolomSandi as $id => $data) : ?>
        <div class="kolom">
            <label for="<?= esc($id, 'attr') ?>"><?= esc($data['label']) ?></label>
            <div class="kolom-sandi">
                <input type="password" class="kendali<?= $kelasGalat($id) ?>" id="<?= esc($id, 'attr') ?>"
                       name="<?= esc($id, 'attr') ?>"
                       placeholder="<?= esc($data['petunjuk'], 'attr') ?>"
                       autocomplete="<?= esc($data['autocomplete'], 'attr') ?>"
                       maxlength="255" required
                       <?= $fokusGalat === $id ? 'aria-invalid="true" aria-describedby="pesan-error"' : '' ?>>
                <button type="button" class="tombol-sandi"
                        data-toggle-sandi data-target="<?= esc($id, 'attr') ?>"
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
    <?php endforeach; ?>

    <button type="submit" class="tombol tombol-utama tombol-blok tombol-besar" data-tombol-masuk>
        <span class="teks-tombol">Simpan Kata Sandi Baru</span>
    </button>
</form>
<?= $this->endSection() ?>
