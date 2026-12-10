/*!
 * E-Belajar SDK Bombo
 * Helper JavaScript bersama untuk seluruh halaman.
 */
(function ($) {
    'use strict';

    var eBelajar = window.eBelajar || {};

    /* ---------------------------------------------------------------- */
    /* DataTables                                                        */
    /* ---------------------------------------------------------------- */
    eBelajar.dtBahasa = {
        emptyTable: 'Belum ada data.',
        info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
        infoEmpty: 'Tidak ada data untuk ditampilkan',
        infoFiltered: '(disaring dari _MAX_ data keseluruhan)',
        lengthMenu: 'Tampilkan _MENU_ data',
        loadingRecords: 'Memuat data...',
        processing: 'Memuat data...',
        search: 'Cari:',
        searchPlaceholder: 'Kata kunci...',
        zeroRecords: 'Data yang dicari tidak ditemukan',
        paginate: {
            first: 'Awal',
            last: 'Akhir',
            next: 'Berikutnya',
            previous: 'Sebelumnya'
        },
        aria: {
            sortAscending: ': urut naik',
            sortDescending: ': urut turun'
        }
    };

    /**
     * Inisialisasi DataTable dengan pengaturan bawaan aplikasi.
     */
    eBelajar.dataTable = function (selector, options) {
        var defaults = {
            language: eBelajar.dtBahasa,
            // Tabel master data berukuran kecil dan dimuat di sisi peramban,
            // sehingga indikator pemrosesan tidak diperlukan.
            processing: false,
            autoWidth: false,
            pageLength: 10,
            order: [],
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'Semua']]
            // Tata letak (panjang data, kotak cari, info, pagination) memakai
            // layout bawaan DataTables 2.x: kotak cari rata kanan dan
            // pagination sebaris. Konfigurasi `dom` lama (gaya v1) membuat
            // kotak cari berhenti di tengah dan pagination melipat aneh.
        };

        return $(selector).DataTable($.extend(true, defaults, options || {}));
    };

    /* ---------------------------------------------------------------- */
    /* Select2                                                           */
    /* ---------------------------------------------------------------- */
    eBelajar.select2 = function (selector, options) {
        var defaults = {
            theme: 'default',
            width: '100%',
            placeholder: 'Pilih data',
            allowClear: true
        };

        return $(selector).select2($.extend(true, defaults, options || {}));
    };

    /* ---------------------------------------------------------------- */
    /* Summernote (editor materi)                                        */
    /* ---------------------------------------------------------------- */
    eBelajar.summernote = function (selector, options) {
        var defaults = {
            height: 320,
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'italic', 'underline', 'superscript', 'subscript', 'clear']],
                ['fontname', ['fontname']],
                ['fontsize', ['fontsize', 'small', 'medium', 'large']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['table', ['table']],
                ['insert', ['link', 'picture', 'video']],
                ['view', ['fullscreen', 'codeview', 'help']],
                ['height', ['height']]
            ],
            fontNames: ['Arial', 'Calibri', 'Comic Sans MS', 'Courier New', 'Times New Roman', 'Verdana'],
            callbacks: {
                onImageUpload: function (files) {
                    // Unggah gambar Rich Text dilakukan oleh sisi server pada modul materi.
                    for (var i = 0; i < files.length; i++) {
                        eBelajar.summernoteUpload(files[i]);
                    }
                }
            }
        };

        return $(selector).summernote($.extend(true, defaults, options || {}));
    };

    /**
     * Placeholder unggah gambar Summernote.
     * Pada Fase 4 modul materi, fungsi ini diarahkan ke endpoint unggah
     * gambar milik server.
     */
    eBelajar.summernoteUpload = function (file) {
        Swal.fire({
            icon: 'info',
            title: 'Unggah gambar',
            text: 'Fitur unggah gambar akan aktif pada modul materi (Fase 4).'
        });
    };

    /* ---------------------------------------------------------------- */
    /* Konfirmasi hapus (SweetAlert2)                                     */
    /* ---------------------------------------------------------------- */
    eBelajar.konfirmasiHapus = function (formSelector, options) {
        var settings = $.extend({
            title: 'Hapus data?',
            text: 'Data yang dihapus tidak dapat dikembalikan. Lanjutkan?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d'
        }, options || {});

        Swal.fire(settings).then(function (result) {
            if (result.isConfirmed) {
                var form = $(formSelector);
                if (form.length && form[0].tagName.toLowerCase() === 'form') {
                    form.trigger('submit');
                } else {
                    window.location.href = settings.url;
                }
            }
        });
    };

    /* ---------------------------------------------------------------- */
    /* Konfirmasi aksi (SweetAlert2)                                       */
    /*                                                                  */
    /* Teks konfirmasi ditentukan dari atribut pada elemen:              */
    /*   data-konfirmasi        nama objek yang dikenai                   */
    /*   data-konfirmasi-judul  judul dialog                             */
    /*   data-konfirmasi-teks   kalimat penjelasan                       */
    /*   data-konfirmasi-tombol teks tombol utama                        */
    /*   data-konfirmasi-ikon   ikon (warning, info, question, success)   */
    /*   data-konfirmasi-warna  warna tombol utama                       */
    /*                                                                  */
    /* Kata "dihapus" dan tombol "Ya, Hapus" hanya dipakai untuk aksi    */
    /* hapus sungguhan (data-aksi="hapus").                             */
    /* ---------------------------------------------------------------- */
    eBelajar.pengaturanKonfirmasi = function (el) {
        var element = $(el);
        var nama    = element.data('konfirmasi') || 'data ini';
        var hapus   = String(element.attr('data-aksi') || '').toLowerCase() === 'hapus';

        var pengaturan = {
            title: element.data('konfirmasi-judul') || (hapus ? 'Hapus data?' : 'Konfirmasi'),
            html: element.data('konfirmasi-teks')
                || (hapus
                    ? 'Data <strong>' + nama + '</strong> akan dihapus dan tidak dapat dikembalikan.<br>Lanjutkan?'
                    : 'Lanjutkan tindakan pada <strong>' + nama + '</strong>?'),
            icon: element.data('konfirmasi-ikon') || (hapus ? 'warning' : 'question'),
            showCancelButton: true,
            confirmButtonText: element.data('konfirmasi-tombol') || (hapus ? 'Ya, Hapus' : 'Ya, Lanjutkan'),
            cancelButtonText: 'Batal',
            confirmButtonColor: element.data('konfirmasi-warna') || (hapus ? '#dc3545' : '#1e6fd9'),
            cancelButtonColor: '#6c757d',
            reverseButtons: true,
            focusCancel: true
        };

        return pengaturan;
    };

    /**
     * Menampilkan dialog konfirmasi lalu mengirim formulir bila disetujui.
     */
    eBelajar.konfirmasiKirim = function (form) {
        Swal.fire(eBelajar.pengaturanKonfirmasi(form)).then(function (hasil) {
            if (hasil.isConfirmed) {
                eBelajar.bukaOverlay('Memproses...');
                form.submit();
            }
        });
    };

    /* ---------------------------------------------------------------- */
    /* Overlay proses                                                    */
    /*                                                                  */
    /* Overlay hanya ditampilkan pada formulir yang benar-benar        */
    /* memproses data, dan selalu ditutup pada semua jalur: halaman      */
    /* selesai dimuat, permintaan AJAX selesai/gagal, halaman dipulihkan  */
    /* dari bfcache, serta pengaman waktu (bawaan 15 detik).             */
    /*                                                                  */
    /* Batas waktu dapat diatur per formulir melalui atribut             */
    /* data-overlay-batas="<detik>" (misalnya 120 detik untuk impor     */
    /* berkas besar), dan tombol submit dinonaktifkan selama proses     */
    /* agar formulir tidak terkirim dua kali.                          */
    /* ---------------------------------------------------------------- */
    eBelajar._timerOverlay = null;
    eBelajar._tombolProses = null;

    eBelajar.bukaOverlay = function (pesan, opsi) {
        var overlay = document.getElementById('overlay-proses');
        var pengaturan = opsi || {};

        if (!overlay) {
            return;
        }

        var batas = typeof pengaturan.batas === 'number' ? pengaturan.batas : 15000;

        var teks = overlay.querySelector('.overlay-teks');

        if (teks && pesan) {
            teks.textContent = pesan;
        }

        overlay.style.display = 'flex';

        window.clearTimeout(eBelajar._timerOverlay);

        // Pengaman waktu: proses yang berjalan terlalu lama ditutup otomatis.
        eBelajar._timerOverlay = window.setTimeout(function () {
            eBelajar.tutupOverlay();

            Swal.fire({
                icon: 'warning',
                title: 'Proses dibatalkan',
                text: 'Proses berlangsung lebih dari ' + Math.round(batas / 1000)
                    + ' detik dan dihentikan. Silakan periksa koneksi jaringan lalu ulangi langkah Anda.',
                confirmButtonText: 'Muat Ulang Halaman',
                showCancelButton: true,
                cancelButtonText: 'Tutup'
            }).then(function (hasil) {
                if (hasil.isConfirmed) {
                    window.location.reload();
                }
            });
        }, batas);

        // Nonaktifkan tombol submit selama proses berjalan.
        var form = pengaturan.form || null;

        if (form) {
            var tombol = form.querySelector('button[type="submit"], input[type="submit"]');

            if (tombol) {
                tombol.disabled = true;
                eBelajar._tombolProses = tombol;
            }
        }
    };

    eBelajar.tutupOverlay = function () {
        var overlay = document.getElementById('overlay-proses');

        window.clearTimeout(eBelajar._timerOverlay);
        eBelajar._timerOverlay = null;

        if (eBelajar._tombolProses) {
            eBelajar._tombolProses.disabled = false;
            eBelajar._tombolProses = null;
        }

        if (!overlay) {
            return;
        }

        overlay.style.display = 'none';
    };

    /* ---------------------------------------------------------------- */
    /* Timer kuis                                                        */
    /* ---------------------------------------------------------------- */
    eBelajar.timer = function (seconds, onFinish) {
        var remaining = seconds;

        function tampilkan() {
            var el = document.getElementById('quiz-timer');

            if (!el) {
                return;
            }

            var minutes = Math.floor(remaining / 60);
            var secs    = remaining % 60;

            el.textContent = minutes + ':' + (secs < 10 ? '0' + secs : secs);
            el.classList.toggle('is-warning', remaining <= 60);
            el.classList.toggle('is-danger', remaining <= 10);
        }

        tampilkan();

        var interval = window.setInterval(function () {
            remaining -= 1;

            tampilkan();

            if (remaining <= 0) {
                window.clearInterval(interval);
                if (typeof onFinish === 'function') {
                    onFinish();
                }
            }
        }, 1000);

        return {
            stop: function () {
                window.clearInterval(interval);
            },
            remaining: function () {
                return remaining;
            }
        };
    };

    /* ---------------------------------------------------------------- */
    /* Tampil/sembunyi kata sandi                                        */
    /*                                                                  */
    /* Tombol memakai <button type="button"> dengan atribut             */
    /* data-toggle-sandi dan data-target berisi id input sandi.         */
    /* Tanpa onclick sebaris agar kompatibel dengan CSP.                 */
    /* ---------------------------------------------------------------- */
    var labelTampilSandi    = 'Tampilkan kata sandi';
    var labelSembunyiSandi  = 'Sembunyikan kata sandi';

    function perbaruiTombolSandi(tombol, tampil) {
        var ikon = tombol.querySelector('i');

        tombol.setAttribute('aria-pressed', tampil ? 'true' : 'false');
        tombol.setAttribute('title', tampil ? labelSembunyiSandi : labelTampilSandi);
        tombol.setAttribute('aria-label', tampil ? labelSembunyiSandi : labelTampilSandi);

        if (ikon) {
            ikon.classList.toggle('fa-eye', !tampil);
            ikon.classList.toggle('fa-eye-slash', tampil);
        }
    }

    /**
     * Mengembalikan seluruh input sandi pada cakupan tertentu ke kondisi
     * tersembunyi. Dipanggil saat formulir dikirim dan saat halaman
     * dipulihkan dari cache peramban (pageshow).
     */
    eBelajar.sembunyikanSandi = function (scope) {
        var akar   = scope || document;
        var tombol = akar.querySelectorAll('[data-toggle-sandi]');

        for (var i = 0; i < tombol.length; i++) {
            var input = document.getElementById(tombol[i].getAttribute('data-target'));

            if (input && input.type === 'text') {
                input.type = 'password';
            }

            perbaruiTombolSandi(tombol[i], false);
        }
    };

    $(document).on('click', '[data-toggle-sandi]', function (event) {
        event.preventDefault();

        var tombol = this;
        var input  = document.getElementById(tombol.getAttribute('data-target'));

        if (!input) {
            return;
        }

        var tampil = input.type === 'password';

        input.type = tampil ? 'text' : 'password';
        perbaruiTombolSandi(tombol, tampil);

        // Fokus tetap di input dan kursor berada di akhir teks.
        input.focus();

        var akhir = input.value.length;

        try {
            input.setSelectionRange(akhir, akhir);
        } catch (e) {
            // Tipe input tertentu tidak mendukung setSelectionRange.
        }
    });

    $(document).on('submit', 'form', function () {
        eBelajar.sembunyikanSandi(this);
    });

    $(window).on('pageshow', function () {
        eBelajar.sembunyikanSandi(document);
    });

    window.eBelajar = eBelajar;

    /* ---------------------------------------------------------------- */
    /* Token CSRF dan permintaan AJAX                                    */
    /* ---------------------------------------------------------------- */
    eBelajar.baseUrl = function () {
        var meta = document.querySelector('meta[name="base-url"]');

        return meta ? meta.getAttribute('content') : '/';
    };

    /**
     * Mengambil nama dan nilai token CSRF dari halaman.
     */
    eBelajar.csrfToken = function () {
        var metaName  = document.querySelector('meta[name="csrf-token-name"]');
        var metaValue = document.querySelector('meta[name="csrf-token"]');

        return {
            name: metaName ? metaName.getAttribute('content') : 'csrf_token_name',
            value: metaValue ? metaValue.getAttribute('content') : ''
        };
    };

    /**
     * Menyimpan token CSRF terbaru ke meta tag dan seluruh input tersembunyi
     * pada halaman. Form biasa (non-AJAX) tetap memakai token yang sama
     * setelah autosave meregenerasi token.
     */
    eBelajar.simpanToken = function (data) {
        var metaName  = document.querySelector('meta[name="csrf-token-name"]');
        var metaValue = document.querySelector('meta[name="csrf-token"]');
        var namaToken = data.csrf_token_name || (metaName ? metaName.getAttribute('content') : 'csrf_token_name');

        if (metaName && data.csrf_token_name) {
            metaName.setAttribute('content', data.csrf_token_name);
        }

        if (metaValue && data.csrf_hash) {
            metaValue.setAttribute('content', data.csrf_hash);
        }

        if (data.csrf_hash) {
            var inputToken = document.getElementsByName(namaToken);

            for (var i = 0; i < inputToken.length; i++) {
                if (inputToken[i].tagName === 'INPUT') {
                    inputToken[i].value = data.csrf_hash;
                }
            }
        }
    };

    /**
     * Mengambil token CSRF terbaru dari server (dipakai ketika token
     * pada halaman sudah tidak berlaku).
     */
    eBelajar.perbaruiToken = function () {
        return $.ajax({
            url: eBelajar.baseUrl() + 'csrf-token',
            type: 'GET',
            dataType: 'json'
        }).then(function (data) {
            eBelajar.simpanToken(data);

            return data;
        });
    };

    /**
     * Permintaan AJAX yang selalu membawa token CSRF.
     *
     * Jika server menolak karena token tidak berlaku (status 403), token
     * diperbarui secara otomatis dan permintaan diulang satu kali.
     *
     * Contoh:
     *     eBelajar.ajax({
     *         url: 'siswa/kuis/jawab',
     *         data: { soal_id: 1, opsi_id: 2 }
     *     });
     */
    eBelajar.ajax = function (options) {
        var opts = $.extend({
            method: 'POST',
            dataType: 'json',
            percobaanUlang: 1
        }, options || {});

        var token   = eBelajar.csrfToken();
        var headers = $.extend({}, opts.headers || {});

        headers[token.name] = token.value;
        headers['X-CSRF-TOKEN'] = token.value;
        headers['X-Requested-With'] = 'XMLHttpRequest';

        function kirim() {
            return $.ajax($.extend({}, opts, { headers: headers }));
        }

        return kirim().catch(function (xhr) {
            if (xhr.status === 403 && opts.percobaanUlang > 0) {
                return eBelajar.perbaruiToken().then(function (data) {
                    headers[data.csrf_token_name] = data.csrf_hash;
                    headers['X-CSRF-TOKEN'] = data.csrf_hash;
                    opts.percobaanUlang = opts.percobaanUlang - 1;

                    return kirim();
                });
            }

            return $.Deferred().reject(xhr).promise();
        });
    };

    /* ---------------------------------------------------------------- */
    /* Konfirmasi aksi pada formulir                                    */
    /* ---------------------------------------------------------------- */
    $(document).on('submit', 'form[data-konfirmasi]', function (event) {
        event.preventDefault();

        eBelajar.konfirmasiKirim(this);
    });

    /* ---------------------------------------------------------------- */
    /* Overlay proses pada formulir                                      */
    /* ---------------------------------------------------------------- */
    $(document).on('submit', 'form', function (event) {
        var form = this;
        var metode = String(form.getAttribute('method') || 'get').toLowerCase();

        // Hanya formulir POST yang benar-benar memproses data.
        if (metode !== 'post') {
            return;
        }

        // Formulir dengan konfirmasi menampilkan dialog lebih dahulu.
        if (form.hasAttribute('data-konfirmasi')) {
            return;
        }

        // Formulir yang ditandai bebas overlay (mis. pencarian/filter).
        if (form.hasAttribute('data-tanpa-overlay')) {
            return;
        }

        // Batas waktu dapat diatur per formulir (dalam detik).
        var atributBatas = form.getAttribute('data-overlay-batas');
        var batas = atributBatas !== null ? parseInt(atributBatas, 10) * 1000 : undefined;

        eBelajar.bukaOverlay('Memproses...', { form: form, batas: batas });
    });

    /* Tutup overlay pada semua jalur keluar. */
    $(window).on('pageshow', function (event) {
        // Halaman dipulihkan dari bfcache: overlay lama harus ditutup.
        if (event.originalEvent && event.originalEvent.persisted) {
            eBelajar.tutupOverlay();
        }
    });

    $(window).on('beforeunload pagehide', function () {
        eBelajar.tutupOverlay();
    });

    $(document).on('ajaxError', function () {
        eBelajar.tutupOverlay();
    });

    $(document).on('ajaxComplete', function () {
        eBelajar.tutupOverlay();
    });

    /* ---------------------------------------------------------------- */
    /* Inisialisasi otomatis                                             */
    /* ---------------------------------------------------------------- */
    $(function () {
        $('[data-select2]').each(function () {
            eBelajar.select2($(this));
        });

        $('[data-toggle="tooltip"]').tooltip();

        // Sembunyikan indikator pemrosesan DataTables setelah tabel digambar.
        $('.dt-container').find('.dt-processing').hide();
    });
}(jQuery));
