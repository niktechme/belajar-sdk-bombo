<?php
/**
 * Meta dasar halaman publik dan autentikasi.
 *
 * Judul selalu berbentuk "Halaman | E-Belajar SDK Bombo". Deskripsi dan
 * gambar Open Graph diambil dari identitas sekolah pada tabel pengaturan,
 * sehingga tidak ada teks yang perlu disunting di dalam view.
 *
 * @var string      $pageTitle
 * @var string|null $metaDeskripsi
 */

$judulHalaman = trim((string) ($pageTitle ?? 'Beranda'));
$judulPenuh   = $judulHalaman === ''
    ? 'E-Belajar SDK Bombo'
    : $judulHalaman . ' | E-Belajar SDK Bombo';

$deskripsi = trim((string) ($metaDeskripsi ?? ''));

if ($deskripsi === '') {
    $deskripsi = 'Media pembelajaran digital untuk guru dan siswa '
        . nama_sekolah()
        . '. Materi, latihan, dan hasil belajar dalam satu tempat.';
}

$logo   = logo_sekolah_url();
$gambar = $logo ?? base_url('assets/img/favicon.svg');
$alamat = current_url();
?>
<meta name="description" content="<?= esc($deskripsi, 'attr') ?>">
<meta name="theme-color" content="#1e6fd9">

<meta property="og:type" content="website">
<meta property="og:site_name" content="E-Belajar SDK Bombo">
<meta property="og:locale" content="id_ID">
<meta property="og:title" content="<?= esc($judulPenuh, 'attr') ?>">
<meta property="og:description" content="<?= esc($deskripsi, 'attr') ?>">
<meta property="og:url" content="<?= esc($alamat, 'attr') ?>">
<meta property="og:image" content="<?= esc($gambar, 'attr') ?>">
<meta name="twitter:card" content="summary">
<meta name="twitter:title" content="<?= esc($judulPenuh, 'attr') ?>">
<meta name="twitter:description" content="<?= esc($deskripsi, 'attr') ?>">

<?php if ($logo !== null) : ?>
    <link rel="icon" href="<?= esc($logo, 'attr') ?>">
    <link rel="apple-touch-icon" href="<?= esc($logo, 'attr') ?>">
<?php else : ?>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/img/favicon.svg') ?>">
<?php endif; ?>
