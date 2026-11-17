<?php
/**
 * Daftar materi untuk siswa.
 *
 * @var string $pageTitle
 * @var array  $materi
 * @var string $kelas
 * @var array  $progress
 */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Materi Belajar
<?= $this->endSection() ?>

<?= $this->section('subtitle') ?>
<div class="small text-muted">Materi yang tersedia untuk kelas <?= esc($kelas) ?>.</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="student-hero mb-4">
    <div class="row align-items-center">
        <div class="col-12 col-md-8">
            <h2 class="h4 font-weight-bold mb-1">Ayo Belajar!</h2>
            <p class="mb-0">
                Kamu sudah menyelesaikan <strong><?= esc($progress['selesai']) ?></strong> dari
                <strong><?= esc($progress['total']) ?></strong> materi.
            </p>
            <div class="quiz-progress mt-2">
                <div class="quiz-progress-bar" role="progressbar"
                     style="width: <?= $progress['total'] > 0 ? round(($progress['selesai'] / $progress['total']) * 100) : 0 ?>%"></div>
            </div>
        </div>
        <div class="col-12 col-md-4 text-center text-md-right">
            <i class="fas fa-book-reader student-hero-icon"></i>
        </div>
    </div>
</div>

<?php if ($materi === []) : ?>
    <div class="card card-outline card-warning">
        <div class="card-body text-center py-5">
            <i class="fas fa-book-open empty-state-icon"></i>
            <p class="text-muted mt-2 mb-0">Belum ada materi yang tersedia. Silakan cek kembali nanti.</p>
        </div>
    </div>
<?php else : ?>
    <div class="row">
        <?php foreach ($materi as $item) : ?>
            <div class="col-12 col-md-6 col-xl-4 mb-3">
                <div class="card card-outline <?= ! empty($item['selesai']) ? 'card-success' : 'card-primary' ?> h-100 student-materi-card">
                    <?php if (! empty($item['gambar'])) : ?>
                        <img src="<?= base_url($item['gambar']) ?>" class="card-img-top student-materi-gambar" alt="Gambar materi">
                    <?php endif; ?>
                    <div class="card-body">
                        <span class="badge badge-primary mb-2"><?= esc($item['mapel_nama']) ?></span>
                        <?php if (! empty($item['selesai'])) : ?>
                            <span class="badge badge-success mb-2" title="Kamu sudah menyelesaikan materi ini">
                                <i class="fas fa-check-circle mr-1"></i>Selesai
                            </span>
                        <?php endif; ?>
                        <h3 class="h5"><?= esc($item['judul']) ?></h3>
                        <p class="text-muted small mb-2">
                            <i class="fas fa-chalkboard-teacher mr-1"></i><?= esc($item['guru_nama']) ?>
                            <span class="ml-2"><i class="fas fa-clock mr-1"></i><?= esc($item['durasi_menit']) ?> menit</span>
                        </p>
                        <a href="<?= route_to('siswa.materi.belajar', $item['id']) ?>"
                           class="btn btn-block btn-lg <?= ! empty($item['selesai']) ? 'btn-outline-success' : 'btn-primary' ?>">
                            <i class="fas <?= ! empty($item['selesai']) ? 'fa-check-circle' : 'fa-book-open' ?> mr-1"></i>
                            <?= ! empty($item['selesai']) ? 'Belajar Lagi' : 'Mulai Belajar' ?>
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
