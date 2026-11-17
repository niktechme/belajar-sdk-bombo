<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= esc($pageTitle ?? 'E-Belajar SDK Bombo') ?></title>

    <link rel="stylesheet" href="<?= base_url('assets/plugins/fontawesome/css/all.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/adminlte/css/adminlte.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">

    <?= $this->renderSection('styles') ?>
</head>
<body class="hold-transition layout-fixed auth-body">
<div class="wrapper">
    <div class="container auth-container">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-9 col-md-7 col-lg-5">
                <div class="auth-brand text-center mb-3">
                    <span class="brand-mark brand-mark-lg"><i class="fas fa-graduation-cap"></i></span>
                    <h1 class="h4 mt-2 mb-0">E-Belajar SDK Bombo</h1>
                    <p class="text-muted mb-0">Aplikasi Pembelajaran Berbasis Teknologi Digital</p>
                    <p class="text-muted small mb-0">SD Katolik Bombo &mdash; Sumba Barat Daya, NTT</p>
                </div>

                <div class="card card-outline card-primary shadow-sm">
                    <div class="card-body">
                        <?= view('components/flash') ?>
                        <?= $this->renderSection('content') ?>
                    </div>
                </div>

                <p class="text-center text-muted small mt-3 mb-0">
                    &copy; <?= date('Y') ?> SD Katolik Bombo
                </p>
            </div>
        </div>
    </div>
</div>

<script src="<?= base_url('assets/plugins/jquery/jquery.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/bootstrap4/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/sweetalert2/sweetalert2.all.min.js') ?>"></script>
<script src="<?= base_url('assets/js/app.js') ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
