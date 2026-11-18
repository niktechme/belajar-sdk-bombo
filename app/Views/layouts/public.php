<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc(trim((string) ($pageTitle ?? 'Beranda'))) ?> | E-Belajar SDK Bombo</title>

    <?= view('components/meta', [
        'pageTitle'     => $pageTitle ?? 'Beranda',
        'metaDeskripsi' => $metaDeskripsi ?? null,
    ]) ?>

    <link rel="stylesheet" href="<?= base_url('assets/css/publik.css') ?>">
    <?= $this->renderSection('styles') ?>
</head>
<body class="halaman-publik">
<a class="lewati-ke-konten" href="#konten">Lewati ke konten utama</a>

<?= $this->renderSection('content') ?>

<script src="<?= base_url('assets/js/publik.js') ?>" defer></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
