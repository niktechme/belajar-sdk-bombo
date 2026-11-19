<?php
/**
 * Halaman belajar materi (ramah anak).
 *
 * @var string     $pageTitle
 * @var array      $materi
 * @var string     $mapel
 * @var string     $guru
 * @var string|null $embed
 * @var string|null $video_id
 * @var string|null $video_tonton
 * @var array      $lampiran
 * @var bool       $sudahDibaca
 * @var bool       $sudahSelesai
 * @var int        $durasiDetik
 */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
<?= esc($materi['judul']) ?>
<?= $this->endSection() ?>

<?= $this->section('subtitle') ?>
<div class="small text-muted"><?= esc($mapel) ?> &mdash; <?= esc($guru) ?></div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row">
    <div class="col-12 col-lg-8">
        <div class="card card-outline card-primary">
            <div class="card-body student-materi-isi">
                <?php if ($sudahSelesai) : ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle mr-1"></i> Kamu sudah menyelesaikan materi ini. Terima kasih!
                    </div>
                <?php elseif ($sudahDibaca) : ?>
                    <div class="alert alert-info">
                        <i class="fas fa-book-reader mr-1"></i> Materi ini sudah kamu baca. Tekan tombol
                        <strong>Selesai Belajar</strong> di bawah ini bila sudah paham.
                    </div>
                <?php endif; ?>

                <?php if (! empty($materi['gambar'])) : ?>
                    <img src="<?= base_url($materi['gambar']) ?>" class="img-fluid rounded mb-3" alt="Gambar materi">
                <?php endif; ?>

                <?php if ($embed !== null && $video_id !== null) : ?>
                    <div class="student-video mb-3" id="video-pembelajaran">
                        <div class="student-video-player" id="video-player" hidden>
                            <iframe class="student-video-iframe"
                                    title="Video pembelajaran: <?= esc($materi['judul']) ?>"
                                    data-src="<?= esc($embed) ?>"
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                    allowfullscreen
                                    loading="lazy"
                                    referrerpolicy="strict-origin-when-cross-origin"
                                    hidden></iframe>
                        </div>

                        <div class="student-video-offline alert alert-info mt-2 mb-0" id="video-offline" role="status" hidden>
                            <i class="fas fa-wifi mr-1"></i> Video memerlukan koneksi internet.
                            Sambungkan internet lalu muat ulang halaman.
                        </div>

                        <div class="student-video-aksi mt-2">
                            <a href="<?= esc((string) $video_tonton) ?>" target="_blank" rel="noopener noreferrer"
                               class="btn btn-sm btn-outline-danger">
                                <i class="fab fa-youtube mr-1"></i> Buka di YouTube
                            </a>
                        </div>

                        <noscript>
                            <div class="alert alert-warning mt-2 mb-0">
                                Video memerlukan JavaScript.
                                <a href="<?= esc((string) $video_tonton) ?>" target="_blank" rel="noopener noreferrer">Buka di YouTube</a>.
                            </div>
                        </noscript>
                    </div>
                <?php else : ?>
                    <div class="student-video-kosong alert alert-light border mb-3" role="status">
                        <i class="fas fa-info-circle mr-1"></i> Video belum tersedia.
                    </div>
                <?php endif; ?>

                <?php if (! empty($materi['tujuan_pembelajaran'])) : ?>
                    <div class="alert alert-light border">
                        <strong><i class="fas fa-bullseye mr-1"></i> Tujuan Pembelajaran</strong>
                        <div><?= esc($materi['tujuan_pembelajaran']) ?></div>
                    </div>
                <?php endif; ?>

                <div class="student-materi-konten">
                    <?= $materi['isi'] ?>
                </div>

                <?php if ($lampiran !== []) : ?>
                    <hr>
                    <h4 class="h6"><i class="fas fa-paperclip mr-1"></i> Lampiran</h4>
                    <div class="list-group">
                        <?php foreach ($lampiran as $berkas) : ?>
                            <a href="<?= base_url($berkas['path']) ?>" target="_blank" rel="noopener"
                               class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                <span>
                                    <i class="fas fa-file-alt mr-2"></i><?= esc($berkas['nama_file']) ?>
                                    <small class="text-muted">(<?= esc($berkas['tipe']) ?>)</small>
                                </span>
                                <span class="badge badge-info">Unduh</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card card-outline card-info">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-tasks mr-1"></i> Kemajuan Belajar</h3>
            </div>
            <div class="card-body text-center">
                <div class="student-score-box mb-3">
                    <span class="student-score"><?= esc(round($durasiDetik / 60)) ?></span>
                    <span class="text-muted small">menit belajar</span>
                </div>

                <?php if (! $sudahDibaca) : ?>
                    <form action="<?= route_to('siswa.materi.tandaiDibaca', $materi['id']) ?>" method="post" class="mb-2">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-info btn-block btn-lg">
                            <i class="fas fa-book mr-1"></i> Sudah Dibaca
                        </button>
                    </form>
                <?php else : ?>
                    <div class="alert alert-info py-2">
                        <i class="fas fa-check mr-1"></i> Sudah ditandai dibaca
                    </div>
                <?php endif; ?>

                <?php if (! $sudahSelesai) : ?>
                    <form action="<?= route_to('siswa.materi.tandaiSelesai', $materi['id']) ?>" method="post">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-success btn-block btn-lg">
                            <i class="fas fa-flag-checkered mr-1"></i> Selesai Belajar
                        </button>
                    </form>
                <?php else : ?>
                    <div class="alert alert-success py-2">
                        <i class="fas fa-check mr-1"></i> Materi selesai
                    </div>
                <?php endif; ?>

                <a href="<?= route_to('siswa.materi') ?>" class="btn btn-link btn-block">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali ke daftar materi
                </a>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    $(function () {
        // Heartbeat durasi belajar: dikirim setiap 30 detik memakai eBelajar.ajax
        // sehingga token CSRF selalu disertakan dan diperbarui bila perlu.
        var mulai = Date.now();
        var durasiAwal = <?= esc($durasiDetik) ?>;
        var terkirim = durasiAwal;

        function kirimDurasi() {
            var total = Math.floor((Date.now() - mulai) / 1000) + durasiAwal;

            if (total <= terkirim) {
                return;
            }

            terkirim = total;

            eBelajar.ajax({
                url: '<?= route_to('siswa.materi.heartbeat') ?>',
                type: 'POST',
                data: {
                    materi_id: <?= esc($materi['id']) ?>,
                    durasi: total
                }
            }).then(function () {
                var kotak = document.getElementById('durasi-belajar');
                if (kotak) { kotak.textContent = Math.floor(total / 60); }
            });
        }

        setInterval(kirimDurasi, 30000);

        // Kirim juga saat halaman ditutup agar durasi tidak hilang.
        $(window).on('beforeunload', function () {
            var total = Math.floor((Date.now() - mulai) / 1000) + durasiAwal;
            if (total <= terkirim) { return; }

            var data = new FormData();
            data.append('csrf_token_name', eBelajar.csrfToken().value);
            data.append('materi_id', '<?= esc($materi['id']) ?>');
            data.append('durasi', total);

            navigator.sendBeacon('<?= route_to('siswa.materi.heartbeat') ?>', data);
        });
    });

    // Video YouTube hanya dimuat saat perangkat online. Saat offline, iframe
    // dilepas agar tidak mencoba memuat dan pengguna melihat pesan yang jelas.
    (function () {
        var wadah = document.getElementById('video-pembelajaran');

        if (!wadah) {
            return;
        }

        var pemutar = document.getElementById('video-player');
        var bingkai = wadah.querySelector('iframe[data-src]');
        var pesan   = document.getElementById('video-offline');

        if (!pemutar || !bingkai || !pesan) {
            return;
        }

        function tampilkanPesan() {
            bingkai.removeAttribute('src');
            bingkai.hidden = true;
            pemutar.hidden = true;
            pesan.hidden = false;
        }

        function muatVideo() {
            if (!navigator.onLine) {
                tampilkanPesan();

                return;
            }

            var src = bingkai.getAttribute('data-src');

            pesan.hidden = true;
            pemutar.hidden = false;
            bingkai.hidden = false;

            if (src && bingkai.getAttribute('src') !== src) {
                bingkai.setAttribute('src', src);
            }
        }

        window.addEventListener('online', muatVideo);
        window.addEventListener('offline', tampilkanPesan);
        muatVideo();
    })();
</script>
<?= $this->endSection() ?>
