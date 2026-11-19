<?php
/**
 * Logo aplikasi.
 *
 * app_logo_url() selalu mengembalikan berkas yang tersedia: logo unggahan
 * bila ada, atau logo default pada aset publik. Cache-buster pada URL
 * membuat logo baru langsung tampil tanpa membersihkan cache browser.
 */
?>
<img src="<?= esc(app_logo_url(), 'attr') ?>" alt="Logo <?= esc(nama_sekolah(), 'attr') ?>">
