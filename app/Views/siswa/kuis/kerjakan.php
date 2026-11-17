<?php
/**
 * Halaman pengerjaan kuis siswa.
 *
 * Jawaban disimpan otomatis melalui AJAX ke endpoint `siswa.kuis.jawab`.
 * Kunci jawaban tidak pernah dikirim ke halaman ini.
 *
 * @var string     $pageTitle
 * @var array      $kuis
 * @var array      $percobaan
 * @var array      $soal
 * @var int|null   $sisaDetik
 */
$labelJenis = [
    'pilihan_ganda' => 'Pilihan Ganda',
    'benar_salah'   => 'Benar / Salah',
    'isian'         => 'Isian Singkat',
    'esai'          => 'Esai',
];

$jumlahSoal = count($soal);
$sisa       = $sisaDetik === null ? null : max(0, (int) $sisaDetik);
$menitAwal  = $sisa === null ? null : intdiv($sisa, 60);
$detikAwal  = $sisa === null ? null : $sisa % 60;

$formatWaktu = static function (?int $detik): string {
    if ($detik === null) {
        return 'Tanpa batas';
    }

    return intdiv($detik, 60) . ':' . str_pad((string) ($detik % 60), 2, '0', STR_PAD_LEFT);
};
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
<?= esc($kuis['judul']) ?>
<?= $this->endSection() ?>

<?= $this->section('subtitle') ?>
<div class="small text-muted">
    Percobaan ke-<?= esc($percobaan['nomor_percobaan']) ?>
    &middot; <?= esc($jumlahSoal) ?> soal
    &middot; Jawaban tersimpan otomatis
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary mb-3 sticky-top quiz-toolbar" id="quizToolbar">
    <div class="card-body py-2">
        <div class="d-flex flex-wrap align-items-center justify-content-between">
            <div class="d-flex align-items-center mb-1">
                <i class="fas fa-stopwatch fa-lg text-primary mr-2"></i>
                <div>
                    <div class="small text-muted">Sisa waktu</div>
                    <div class="h5 mb-0 font-weight-bold" id="quiz-timer"><?= esc($formatWaktu($sisa)) ?></div>
                </div>
            </div>

            <div class="quiz-toolbar-progress flex-grow-1 mx-md-4 my-1">
                <div class="d-flex flex-column flex-sm-row justify-content-between small text-muted">
                    <span>Terjawab <strong id="jumlah-terjawab">0</strong> dari <?= esc($jumlahSoal) ?></span>
                    <span id="status-utama" class="quiz-status text-muted" aria-live="polite">Belum ada jawaban tersimpan</span>
                </div>
                <div class="quiz-progress mt-1">
                    <div class="quiz-progress-bar" id="quiz-progress-bar" role="progressbar"
                         aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" style="width: 0%"></div>
                </div>
            </div>

            <form action="<?= route_to('siswa.kuis.selesai', $percobaan['id']) ?>" method="post"
                  id="formSelesai" data-tanpa-overlay>
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-paper-plane mr-1"></i> Kumpulkan Jawaban
                </button>
            </form>
        </div>
    </div>
</div>

<?php if ($sisa === null) : ?>
    <div class="alert alert-info">
        <i class="fas fa-infinity mr-1"></i> Kuis ini tidak memiliki batas waktu. Kerjakan dengan tenang.
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-12 col-lg-8 order-2 order-lg-1">
        <?php foreach ($soal as $no => $item) : ?>
            <?php
            $jawaban  = $item['jawaban'];
            $dataSoal = $item['soal'];
            $opsi     = $item['opsi'];
            $jenis    = (string) $dataSoal['jenis'];
            ?>
            <div class="card card-outline card-primary mb-3 soal-kartu"
                 id="soal-<?= esc($dataSoal['id']) ?>"
                 data-soal="<?= esc($dataSoal['id']) ?>"
                 data-urutan="<?= esc($jawaban['urutan_soal']) ?>"
                 data-urutan-opsi="<?= esc($jawaban['urutan_opsi'] === null ? '' : $jawaban['urutan_opsi']) ?>">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="badge badge-primary">Soal <?= $no + 1 ?></span>
                        <span class="badge badge-secondary d-none status-soal">Belum disimpan</span>
                    </div>

                    <div class="small text-muted mb-2"><?= esc($labelJenis[$jenis] ?? $jenis) ?></div>

                    <div class="mb-3" style="white-space: pre-line; font-size: 1.05rem;">
                        <?= esc($dataSoal['pertanyaan']) ?>
                    </div>

                    <?php if (! empty($dataSoal['gambar'])) : ?>
                        <img src="<?= base_url($dataSoal['gambar']) ?>" class="img-fluid rounded mb-3"
                             style="max-width: 100%;" alt="Gambar soal">
                    <?php endif; ?>

                    <?php if (in_array($jenis, ['pilihan_ganda', 'benar_salah'], true)) : ?>
                        <div class="pilihan-jawaban">
                            <?php foreach ($opsi as $pilihan) : ?>
                                <?php $dipilih = (int) $jawaban['opsi_id'] === (int) $pilihan['id']; ?>
                                <label class="quiz-option d-block<?= $dipilih ? ' is-selected' : '' ?>">
                                    <input type="radio" class="sr-only pilihan"
                                           name="jawaban[<?= esc($dataSoal['id']) ?>]"
                                           value="<?= esc($pilihan['id']) ?>"
                                           data-soal="<?= esc($dataSoal['id']) ?>"
                                           <?= $dipilih ? 'checked' : '' ?>>
                                    <span class="badge badge-light border mr-2"><?= esc($pilihan['label']) ?></span>
                                    <?= esc($pilihan['isi']) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php elseif ($jenis === 'isian') : ?>
                        <label class="sr-only" for="teks-<?= esc($dataSoal['id']) ?>">Jawaban isian</label>
                        <input type="text" class="form-control form-control-lg jawaban-teks"
                               id="teks-<?= esc($dataSoal['id']) ?>"
                               data-soal="<?= esc($dataSoal['id']) ?>"
                               value="<?= esc((string) $jawaban['jawaban_teks']) ?>"
                               placeholder="Tulis jawaban singkatmu di sini" autocomplete="off">
                    <?php else : ?>
                        <label class="sr-only" for="teks-<?= esc($dataSoal['id']) ?>">Jawaban esai</label>
                        <textarea class="form-control jawaban-teks" rows="6"
                                  id="teks-<?= esc($dataSoal['id']) ?>"
                                  data-soal="<?= esc($dataSoal['id']) ?>"
                                  placeholder="Tulis jawabanmu dengan lengkap di sini"><?= esc((string) $jawaban['jawaban_teks']) ?></textarea>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>

        <div class="card card-outline card-success mb-3">
            <div class="card-body text-center">
                <p class="mb-2">Sudah yakin dengan seluruh jawabanmu?</p>
                <button type="button" class="btn btn-success btn-lg" id="tombolSelesaiBawah">
                    <i class="fas fa-paper-plane mr-1"></i> Kumpulkan Jawaban
                </button>
                <p class="text-muted small mb-0 mt-2">
                    Setelah dikumpulkan, jawaban tidak dapat diubah lagi.
                </p>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4 order-1 order-lg-2 mb-3 mb-lg-0">
        <div class="card card-outline card-info sticky-top quiz-nav" id="quizNav">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-list-ol mr-1"></i> Navigasi Soal</h3>
            </div>
            <div class="card-body">
                <div class="d-flex flex-wrap">
                    <?php foreach ($soal as $no => $item) : ?>
                        <?php
                        $terjawab = $item['jawaban']['opsi_id'] !== null
                            || trim((string) $item['jawaban']['jawaban_teks']) !== '';
                        ?>
                        <a href="#soal-<?= esc($item['soal']['id']) ?>"
                           class="btn btn-sm mr-2 mb-2 nav-soal <?= $terjawab ? 'btn-success' : 'btn-outline-secondary' ?>"
                           data-target="soal-<?= esc($item['soal']['id']) ?>">
                            <?= $no + 1 ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <hr>

                <div class="small text-muted">
                    <div class="d-flex align-items-center mb-1">
                        <span class="quiz-legend-swatch quiz-legend-done" aria-hidden="true"></span>
                        <span>Sudah dijawab</span>
                    </div>
                    <div class="d-flex align-items-center">
                        <span class="quiz-legend-swatch quiz-legend-todo" aria-hidden="true"></span>
                        <span>Belum dijawab</span>
                    </div>
                </div>

                <button type="button" class="btn btn-success btn-block mt-3" id="tombolSelesaiSamping">
                    <i class="fas fa-paper-plane mr-1"></i> Kumpulkan Jawaban
                </button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    $(function () {
        var percobaanId = <?= (int) $percobaan['id'] ?>;
        var urlJawab    = '<?= route_to('siswa.kuis.jawab', $percobaan['id']) ?>';
        var jumlahSoal  = <?= (int) $jumlahSoal ?>;
        var sisaDetik   = <?= $sisa === null ? 'null' : (int) $sisa ?>;
        var mulai       = Date.now();
        var timer       = null;
        var sedangSelesai = false;
        var jadwalSimpan  = {};
        var menungguSimpan = {};

        function durasiDetik() {
            return Math.max(0, Math.floor((Date.now() - mulai) / 1000));
        }

        function kartuSoal(soalId) {
            return $('#soal-' + soalId);
        }

        function jawabanSoal(soalId) {
            var kartu = kartuSoal(soalId);
            var opsi  = kartu.find('.pilihan:checked').val() || '';
            var teks  = kartu.find('.jawaban-teks').val() || '';

            return {
                soal_id: soalId,
                opsi_id: opsi,
                jawaban_teks: teks,
                durasi_detik: durasiDetik(),
                urutan_soal: kartu.data('urutan'),
                urutan_opsi: kartu.data('urutan-opsi')
            };
        }

        function sudahDijawab(soalId) {
            var kartu = kartuSoal(soalId);

            return kartu.find('.pilihan:checked').length > 0
                || $.trim(kartu.find('.jawaban-teks').val() || '') !== '';
        }

        function jumlahTerjawab() {
            var jumlah = 0;

            $('.soal-kartu').each(function () {
                if (sudahDijawab($(this).data('soal'))) {
                    jumlah++;
                }
            });

            return jumlah;
        }

        function tandaiBelumTersimpan(soalId) {
            menungguSimpan[soalId] = true;
        }

        function tandaiTersimpan(soalId) {
            delete menungguSimpan[soalId];
        }

        function adaPerubahanBelumTersimpan() {
            return Object.keys(menungguSimpan).length > 0;
        }

        // Menempatkan bilah alat dan navigasi tepat di bawah header yang tetap.
        function aturLengket() {
            var tinggiHeader  = $('.main-header').outerHeight() || 57;
            var tinggiToolbar = $('#quizToolbar').outerHeight() || 80;

            $('#quizToolbar').css('top', tinggiHeader + 'px');
            $('#quizNav').css('top', (tinggiHeader + tinggiToolbar + 16) + 'px');
            document.documentElement.style.setProperty(
                '--quiz-scroll-offset',
                (tinggiHeader + tinggiToolbar + 16) + 'px'
            );
        }

        function perbaruiKemajuan() {
            var terjawab = jumlahTerjawab();

            $('.soal-kartu').each(function () {
                var id = $(this).data('soal');
                var sudah = sudahDijawab(id);

                $('.nav-soal[data-target="soal-' + id + '"]')
                    .toggleClass('btn-success', sudah)
                    .toggleClass('btn-outline-secondary', !sudah);
            });

            var persen = jumlahSoal > 0 ? Math.round((terjawab / jumlahSoal) * 100) : 0;

            $('#jumlah-terjawab').text(terjawab);
            $('#quiz-progress-bar')
                .css('width', persen + '%')
                .attr('aria-valuenow', persen);
        }

        function statusKartu(soalId, teks, kelas) {
            var badge = kartuSoal(soalId).find('.status-soal');

            badge.removeClass('d-none badge-secondary badge-info badge-success badge-danger')
                .addClass(kelas)
                .text(teks);
        }

        function simpanSoal(soalId) {
            var data = jawabanSoal(soalId);

            statusKartu(soalId, 'Menyimpan...', 'badge-info');
            $('#status-utama').text('Menyimpan jawaban...').removeClass('text-danger text-success');

            return eBelajar.ajax({
                url: urlJawab,
                method: 'POST',
                data: data
            }).then(function (respons) {
                if (respons.sukses) {
                    tandaiTersimpan(soalId);
                    statusKartu(soalId, 'Tersimpan', 'badge-success');
                    $('#status-utama').text('Tersimpan otomatis').removeClass('text-danger').addClass('text-success');
                } else {
                    statusKartu(soalId, 'Gagal menyimpan', 'badge-danger');
                    $('#status-utama').text('Gagal menyimpan jawaban').removeClass('text-success').addClass('text-danger');
                }

                perbaruiKemajuan();

                return respons;
            }, function (xhr) {
                var pesan = 'Jawaban belum tersimpan. Periksa koneksi lalu coba lagi.';

                if (xhr.responseJSON && xhr.responseJSON.pesan) {
                    pesan = xhr.responseJSON.pesan;
                }

                statusKartu(soalId, 'Gagal menyimpan', 'badge-danger');
                $('#status-utama').text(pesan).removeClass('text-success').addClass('text-danger');

                return $.Deferred().reject(xhr).promise();
            });
        }

        function jadwalkanSimpan(soalId) {
            window.clearTimeout(jadwalSimpan[soalId]);
            jadwalSimpan[soalId] = window.setTimeout(function () {
                simpanSoal(soalId);
            }, 700);
        }

        function simpanSemua() {
            var daftarSoal = [];

            $('.soal-kartu').each(function () {
                daftarSoal.push($(this).data('soal'));
            });

            // Simpan berurutan agar token CSRF dari respons sebelumnya sempat
            // diperbarui sebelum permintaan berikutnya dikirim.
            return daftarSoal.reduce(function (rantai, soalId) {
                return rantai.then(function () {
                    return simpanSoal(soalId).then(null, function () {
                        return null;
                    });
                });
            }, $.Deferred().resolve().promise());
        }

        function kirimFormSelesai() {
            // Ambil token terbaru sekali lagi sebelum form dikirim sebagai
            // permintaan biasa, karena token lama sudah tidak berlaku setelah
            // autosave.
            eBelajar.perbaruiToken().always(function () {
                document.getElementById('formSelesai').submit();
            });
        }

        // Pilihan jawaban: simpan segera setelah dipilih.
        $('.pilihan').on('change', function () {
            var soalId = $(this).data('soal');

            kartuSoal(soalId).find('.quiz-option').removeClass('is-selected');
            $(this).closest('.quiz-option').addClass('is-selected');
            tandaiBelumTersimpan(soalId);
            perbaruiKemajuan();

            window.clearTimeout(jadwalSimpan[soalId]);
            simpanSoal(soalId);
        });

        // Isian dan esai: simpan setelah siswa berhenti mengetik.
        $('.jawaban-teks').on('input', function () {
            var soalId = $(this).data('soal');

            tandaiBelumTersimpan(soalId);
            perbaruiKemajuan();
            jadwalkanSimpan(soalId);
        }).on('blur', function () {
            var soalId = $(this).data('soal');

            window.clearTimeout(jadwalSimpan[soalId]);
            simpanSoal(soalId);
        });

        function selesaikan() {
            if (sedangSelesai) {
                return;
            }

            var belumDijawab = jumlahSoal - jumlahTerjawab();
            var pesan        = 'Pastikan seluruh jawaban sudah benar. Jawaban <strong>tidak dapat diubah</strong> setelah dikumpulkan.';

            if (belumDijawab > 0) {
                pesan = '<p class="mb-2 font-weight-bold text-warning">Masih ada '
                    + belumDijawab + ' soal yang belum dijawab.</p>' + pesan;
            }

            Swal.fire({
                icon: belumDijawab > 0 ? 'warning' : 'question',
                title: 'Kumpulkan jawaban?',
                html: pesan,
                showCancelButton: true,
                confirmButtonText: 'Ya, Kumpulkan',
                cancelButtonText: 'Periksa Lagi',
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                reverseButtons: true,
                focusCancel: true
            }).then(function (hasil) {
                if (!hasil.isConfirmed) {
                    return;
                }

                sedangSelesai = true;

                if (timer) {
                    timer.stop();
                }

                eBelajar.bukaOverlay('Menyimpan jawaban...');

                simpanSemua().always(function () {
                    kirimFormSelesai();
                });
            });
        }

        $('#formSelesai').on('submit', function (event) {
            if (sedangSelesai) {
                return;
            }

            event.preventDefault();
            selesaikan();
        });

        $('#tombolSelesaiBawah, #tombolSelesaiSamping').on('click', selesaikan);

        // Timer hanya berjalan bila percobaan memiliki tenggat.
        if (sisaDetik !== null) {
            timer = eBelajar.timer(sisaDetik, function () {
                if (sedangSelesai) {
                    return;
                }

                sedangSelesai = true;

                Swal.fire({
                    icon: 'warning',
                    title: 'Waktu habis!',
                    text: 'Waktu pengerjaan telah habis. Jawaban yang sudah tersimpan akan dikumpulkan sekarang.',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    confirmButtonText: 'Lihat Hasil',
                    confirmButtonColor: '#ff9f43'
                }).then(function () {
                    eBelajar.bukaOverlay('Mengumpulkan jawaban...');

                    simpanSemua().always(function () {
                        kirimFormSelesai();
                    });
                });
            });
        }

        // Peringatan hanya muncul bila masih ada jawaban yang belum tersimpan.
        $(window).on('beforeunload', function () {
            if (sedangSelesai || !adaPerubahanBelumTersimpan()) {
                return;
            }

            return 'Jawaban mungkin belum tersimpan. Yakin ingin meninggalkan halaman ini?';
        });

        // Tandai soal yang sudah terjawab saat halaman pertama dimuat.
        perbaruiKemajuan();
        aturLengket();
        $(window).on('resize', aturLengket);
    });
</script>
<?= $this->endSection() ?>
