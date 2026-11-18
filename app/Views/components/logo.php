<?php
/**
 * Logo sekolah atau ikon sementara.
 *
 * Logo resmi hanya dipakai setelah diunggah melalui menu Pengaturan.
 * Selama belum ada, ikon topi wisuda dipakai agar halaman tidak kosong.
 */
$logoSekolah = logo_sekolah_url();
?>
<?php if ($logoSekolah !== null) : ?>
    <img src="<?= esc($logoSekolah, 'attr') ?>" alt="Logo <?= esc(nama_sekolah(), 'attr') ?>">
<?php else : ?>
    <svg viewBox="0 0 64 64" role="img" aria-label="Ikon <?= esc(nama_sekolah(), 'attr') ?>" focusable="false">
        <path d="M32 16 10 26l22 10 18-8.18V40h4V26L32 16Z" fill="currentColor"/>
        <path d="M20 32.4V40c0 4.42 5.37 8 12 8s12-3.58 12-8v-7.6l-12 5.45L20 32.4Z" fill="currentColor" opacity=".85"/>
    </svg>
<?php endif; ?>
