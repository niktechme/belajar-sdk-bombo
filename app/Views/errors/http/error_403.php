<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($pageTitle ?? 'Akses Ditolak') ?> | E-Belajar SDK Bombo</title>

    <link rel="stylesheet" href="<?= base_url('assets/plugins/fontawesome/css/all.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/adminlte/css/adminlte.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
</head>
<body class="hold-transition layout-fixed public-body">
<div class="wrapper">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center p-5">
                        <i class="fas fa-lock empty-state-icon"></i>
                        <h1 class="h4 mt-3 mb-2">Akses Ditolak</h1>
                        <p class="text-muted mb-4">
                            Anda tidak memiliki hak akses untuk membuka halaman ini.
                            Silakan kembali ke halaman beranda aplikasi.
                        </p>
                        <a href="<?= base_url() ?>" class="btn btn-primary">
                            <i class="fas fa-home mr-1"></i> Kembali ke Beranda
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
