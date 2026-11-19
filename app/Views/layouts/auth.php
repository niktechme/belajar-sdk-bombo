<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= esc(trim((string) ($pageTitle ?? 'Masuk'))) ?> | <?= esc(app_name()) ?></title>

    <?= view('components/meta', [
        'pageTitle'     => $pageTitle ?? 'Masuk',
        'metaDeskripsi' => $metaDeskripsi ?? null,
    ]) ?>

    <link rel="stylesheet" href="<?= base_url('assets/css/publik.css') ?>">
    <?= $this->renderSection('styles') ?>
</head>
<body class="halaman-auth">
<main class="auth-halaman">
    <div class="auth-kartu">
        <div class="auth-identitas">
            <span class="auth-logo">
                <?= view('components/logo') ?>
            </span>
            <strong><?= esc(nama_sekolah()) ?></strong>
            <span class="auth-nama-aplikasi"><?= esc(app_name()) ?></span>
        </div>

        <div class="auth-panel">
            <?= view('components/flash') ?>
            <?= $this->renderSection('content') ?>
        </div>

        <p class="auth-kaki">&copy; <?= date('Y') ?> <?= esc(nama_sekolah()) ?></p>
    </div>
</main>

<script src="<?= base_url('assets/js/publik.js') ?>" defer></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
