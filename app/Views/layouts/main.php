<?php
/**
 * Tema khusus per area: ramah anak untuk siswa, teal profesional untuk
 * guru. Penentuan dilakukan berdasarkan peran pengguna, dan tetap
 * berlaku pada halaman area yang dibuka langsung (sebelum autentikasi
 * aktif pada Fase 2).
 */
$router     = service('router');
$kontroller = (string) $router->controllerName();
$pathAwal   = ltrim(service('uri')->getPath(), '/');

if (str_starts_with($pathAwal, 'index.php/')) {
    $pathAwal = substr($pathAwal, strlen('index.php/'));
}

$areaSiswa = current_role() === 'siswa'
    || str_contains($kontroller, '\\Siswa\\')
    || str_starts_with($pathAwal, 'siswa');

$areaGuru = current_role() === 'guru'
    || str_contains($kontroller, '\\Guru\\')
    || str_starts_with($pathAwal, 'guru');

// Tautan dan teks beranda pada header mengikuti peran pengguna agar tidak
// selalu tertulis "Beranda" (misalnya "Dasbor" atau "Beranda Belajar").
$tautanBeranda = route_to('home');
$labelBeranda  = 'Beranda';
$ikonBeranda   = 'fas fa-home';

foreach (menu_items(current_role()) as $grupHeader) {
    foreach ($grupHeader['items'] as $itemHeader) {
        if ($itemHeader['key'] === dashboard_route(current_role())) {
            $tautanBeranda = $itemHeader['url'];
            $labelBeranda  = $itemHeader['label'];
            $ikonBeranda   = $itemHeader['icon'];
            break 2;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token-name" content="<?= esc(csrf_token()) ?>">
    <meta name="csrf-token" content="<?= esc(csrf_hash()) ?>">
    <meta name="base-url" content="<?= esc(base_url()) ?>">
    <title><?= esc($pageTitle ?? 'Beranda') ?> | <?= esc(app_name()) ?></title>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="<?= base_url('assets/plugins/fontawesome/css/all.min.css') ?>">
    <!-- Select2 -->
    <link rel="stylesheet" href="<?= base_url('assets/plugins/select2/css/select2.min.css') ?>">
    <!-- DataTables -->
    <link rel="stylesheet" href="<?= base_url('assets/plugins/datatables/css/dataTables.dataTables.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/datatables/css/dataTables.bootstrap4.min.css') ?>">
    <!-- Summernote -->
    <link rel="stylesheet" href="<?= base_url('assets/plugins/summernote/css/summernote.min.css') ?>">
    <!-- AdminLTE -->
    <link rel="stylesheet" href="<?= base_url('assets/adminlte/css/adminlte.min.css') ?>">
    <!-- Kustomisasi aplikasi -->
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/student.css') ?>">

    <?= $this->renderSection('styles') ?>
</head>
<body class="hold-transition sidebar-mini layout-fixed app-body<?= $areaSiswa ? ' student-theme' : ($areaGuru ? ' teacher-theme' : '') ?>">
<div class="wrapper">

    <!-- ============ HEADER / NAVBAR ============ -->
    <nav class="main-header navbar navbar-expand navbar-white navbar-light border-0">
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#" role="button" aria-label="Buka/tutup menu">
                    <i class="fas fa-bars"></i>
                </a>
            </li>
            <li class="nav-item d-none d-sm-inline-block">
                <a href="<?= esc($tautanBeranda) ?>" class="nav-link<?= menu_is_active(['key' => dashboard_route(current_role()), 'url' => $tautanBeranda]) ? ' active' : '' ?>">
                    <i class="<?= esc($ikonBeranda) ?>"></i>
                    <span class="d-none d-md-inline ml-1"><?= esc($labelBeranda) ?></span>
                </a>
            </li>
        </ul>

        <ul class="navbar-nav ml-auto">
            <li class="nav-item dropdown">
                <a class="nav-link d-flex align-items-center" data-toggle="dropdown" href="#" id="navbarDropdownUser" role="button" aria-haspopup="true" aria-expanded="false">
                    <span class="mr-2 d-none d-sm-inline text-capitalize">
                        <?= esc(user_display_name()) ?>
                        <span class="badge badge-info ml-1"><?= esc(role_label(current_role())) ?></span>
                    </span>
                    <span class="user-avatar"><i class="fas fa-user-circle"></i></span>
                </a>
                <div class="dropdown-menu dropdown-menu-right dropdown-menu-lg" aria-labelledby="navbarDropdownUser">
                    <span class="dropdown-item dropdown-header text-left">
                        <strong><?= esc(user_display_name()) ?></strong><br>
                        <small><?= esc(role_label(current_role())) ?></small>
                    </span>
                    <div class="dropdown-divider"></div>
                    <span class="dropdown-item-text text-muted small">
                        Aplikasi Pembelajaran Digital<br>SD Katolik Bombo
                    </span>
                    <div class="dropdown-divider"></div>
                    <form action="<?= route_to('auth.logout') ?>" method="post" class="px-3">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-link btn-block text-danger px-0 text-left">
                            <i class="fas fa-sign-out-alt mr-2"></i> Keluar
                        </button>
                    </form>
                </div>
            </li>
        </ul>
    </nav>

    <!-- ============ SIDEBAR ============ -->
    <aside class="main-sidebar sidebar-dark-primary elevation-4">
        <a href="<?= base_url() ?>" class="brand-link">
            <img src="<?= esc(app_logo_url(), 'attr') ?>" alt="Logo <?= esc(nama_sekolah(), 'attr') ?>"
                 class="brand-logo">
            <span class="brand-text font-weight-light"><?= esc(app_name()) ?></span>
        </a>
        <div class="sidebar">
            <?= view('components/sidebar') ?>
        </div>
    </aside>

    <!-- ============ KONTEN ============ -->
    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-sm-8">
                        <h1 class="m-0 text-dark page-title"><?= esc($this->renderSection('title')) ?></h1>
                        <?= $this->renderSection('subtitle') ?>
                    </div>
                    <div class="col-sm-4 text-right">
                        <?= $this->renderSection('header_actions') ?>
                    </div>
                </div>
            </div>
        </section>

        <section class="content">
            <div class="container-fluid">
                <?= view('components/flash') ?>
                <?= $this->renderSection('content') ?>
            </div>
        </section>
    </div>

    <!-- ============ FOOTER ============ -->
    <footer class="main-footer">
        <strong>E-Belajar SDK Bombo</strong>
        &mdash; SD Katolik Bombo, Sumba Barat Daya, NTT
        <div class="float-right d-none d-sm-inline">
            Versi 1.0 &copy; <?= date('Y') ?>
        </div>
    </footer>
</div>

<!-- ============ OVERLAY PROSES ============ -->
<div id="overlay-proses" class="overlay-proses" style="display: none;" role="alert" aria-live="assertive">
    <div class="overlay-kotak">
        <div class="overlay-spinner" aria-hidden="true"></div>
        <p class="overlay-teks mb-1">Memproses...</p>
        <p class="overlay-ketikan mb-0">Mohon tunggu sebentar, jangan menutup halaman ini.</p>
    </div>
</div>

<!-- ============ JAVASCRIPT ============ -->
<script src="<?= base_url('assets/plugins/jquery/jquery.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/bootstrap4/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= base_url('assets/adminlte/js/adminlte.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/sweetalert2/sweetalert2.all.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/datatables/js/dataTables.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/datatables/js/dataTables.bootstrap4.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/select2/js/select2.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/summernote/js/summernote.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/summernote/js/summernote-bs4.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/chartjs/chart.umd.min.js') ?>"></script>
<script src="<?= base_url('assets/js/app.js') ?>"></script>

<?= $this->renderSection('scripts') ?>
</body>
</html>
