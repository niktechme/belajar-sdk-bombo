<?php
/**
 * Landing page (halaman publik sebelum masuk).
 *
 * @var string $pageTitle
 */
?>
<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<div class="landing-wrapper py-4">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-10">

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4 p-md-5 text-center">
                        <span class="brand-mark brand-mark-xl mx-auto mb-3 d-inline-flex align-items-center justify-content-center">
                            <i class="fas fa-graduation-cap"></i>
                        </span>
                        <h1 class="h3 font-weight-bold mb-2">E-Belajar SDK Bombo</h1>
                        <p class="lead text-muted mb-3">
                            Aplikasi Pembelajaran Berbasis Teknologi Digital untuk Meningkatkan
                            Kualitas Pembelajaran pada Sekolah Dasar Katolik Bombo
                        </p>
                        <p class="text-muted mb-4">
                            SD Katolik Bombo &mdash; Sumba Barat Daya, Nusa Tenggara Timur
                            &nbsp;|&nbsp; Kurikulum Merdeka &nbsp;|&nbsp; Metode R&amp;D Model ADDIE
                        </p>

                        <div class="d-flex flex-column flex-sm-row justify-content-center">
                            <a href="<?= route_to('auth.login') ?>" class="btn btn-primary btn-lg px-4 mb-2 mb-sm-0 mr-sm-2">
                                <i class="fas fa-sign-in-alt mr-2"></i> Masuk ke Aplikasi
                            </a>
                            <a href="#fitur" class="btn btn-outline-secondary btn-lg px-4 mb-2">
                                <i class="fas fa-info-circle mr-2"></i> Lihat Fitur
                            </a>
                        </div>
                        <p class="text-muted small mt-3 mb-0">
                            Gunakan akun percobaan yang tersedia pada halaman masuk untuk
                            menjelajahi aplikasi.
                        </p>
                    </div>
                </div>

                <div class="row" id="fitur">
                    <div class="col-12 col-md-6 col-lg-3 mb-3">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body text-center">
                                <i class="fas fa-book-open feature-icon text-primary"></i>
                                <h2 class="h6 mt-2">Materi Pembelajaran</h2>
                                <p class="small text-muted mb-0">
                                    Materi per mata pelajaran dan kelas, lengkap dengan gambar,
                                    lampiran PDF, dan video pembelajaran.
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-6 col-lg-3 mb-3">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body text-center">
                                <i class="fas fa-clipboard-check feature-icon text-success"></i>
                                <h2 class="h6 mt-2">Kuis &amp; Pretest/Posttest</h2>
                                <p class="small text-muted mb-0">
                                    Latihan dengan penomoran waktu, acak soal, penilaian
                                    otomatis, dan hasil yang langsung tampil.
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-6 col-lg-3 mb-3">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body text-center">
                                <i class="fas fa-chart-line feature-icon text-warning"></i>
                                <h2 class="h6 mt-2">Efektivitas Belajar</h2>
                                <p class="small text-muted mb-0">
                                    Rekap nilai pre-test dan post-test, perhitungan N-Gain,
                                    ketuntasan KKTP, serta grafik dan ekspor data.
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-6 col-lg-3 mb-3">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body text-center">
                                <i class="fas fa-clipboard-list feature-icon text-info"></i>
                                <h2 class="h6 mt-2">Angket Kelayakan</h2>
                                <p class="small text-muted mb-0">
                                    Instrumen dinamis untuk ahli materi, ahli media, guru,
                                    dan siswa dengan skala Likert 1&ndash;5.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h6 mb-3">Tahapan Pengembangan (Model ADDIE)</h2>
                        <div class="row text-center">
                            <div class="col-6 col-md-2 mb-3">
                                <span class="badge badge-secondary p-2">Analyze</span>
                            </div>
                            <div class="col-6 col-md-2 mb-3">
                                <span class="badge badge-secondary p-2">Design</span>
                            </div>
                            <div class="col-6 col-md-2 mb-3">
                                <span class="badge badge-primary p-2">Develop</span>
                            </div>
                            <div class="col-6 col-md-2 mb-3">
                                <span class="badge badge-info p-2">Implement</span>
                            </div>
                            <div class="col-6 col-md-2 mb-3">
                                <span class="badge badge-success p-2">Evaluate</span>
                            </div>
                        </div>
                        <p class="small text-muted mb-0 text-center">
                            Produk ini merupakan hasil tahap Development dan akan digunakan pada
                            tahap Implementation (uji coba terbatas dan uji coba luas) serta Evaluation.
                        </p>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
