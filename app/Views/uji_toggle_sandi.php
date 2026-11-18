<?php
/**
 * Halaman pemeriksaan perilaku tombol tampil/sembunyi kata sandi.
 *
 * Halaman ini hanya didaftarkan pada lingkungan development/testing
 * (lihat app/Config/Routes.php). Halaman masuk dimuat di dalam iframe
 * dengan asal yang sama, lalu skrip di halaman induk:
 *
 * 1. Memastikan jQuery dan public/assets/js/app.js benar-benar termuat.
 * 2. Mengklik tombol toggle dan memeriksa atribut type, aria-pressed,
 *    aria-label, serta ikon.
 * 3. Mengirim formulir (submit) dan memicu pageshow untuk memastikan
 *    kata sandi kembali tersembunyi.
 *
 * Hasil ditulis sebagai teks "nama=true/false" pada #hasilToggle agar
 * dapat dibaca oleh peramban headless (--dump-dom) di
 * tests/uji-browser.php.
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= esc($pageTitle ?? 'Pemeriksaan Toggle Kata Sandi') ?></title>
    <style>
        body { font-family: sans-serif; margin: 0; }
        iframe { width: 100%; height: 820px; border: 0; }
        #hasilToggle { padding: 8px; font-family: monospace; font-size: 12px; }
    </style>
</head>
<body>
<iframe id="bingkai" title="Halaman masuk" src="<?= esc(base_url('login'), 'attr') ?>"></iframe>
<div id="hasilToggle">toggle:pending</div>

<script>
(function () {
    'use strict';

    var hasil = [];
    var bingkai = document.getElementById('bingkai');
    var kotak = document.getElementById('hasilToggle');

    function catat(nama, kondisi, nilai) {
        hasil.push(nama + '=' + (kondisi ? 'true' : 'false'));

        if (!kondisi) {
            hasil.push(nama + '_nilai=' + String(nilai === undefined ? '' : nilai).replace(/[;\r\n]+/g, ' '));
        }
    }

    function tulis() {
        kotak.textContent = hasil.join(';');
    }

    function labelTombol(tombol) {
        return tombol.getAttribute('aria-label') || '';
    }

    function periksaTersembunyi(doc, tombol, awalan) {
        var input = doc.getElementById('password');

        catat(awalan + '_tipe', !!input && input.type === 'password', input ? input.type : 'input hilang');
        catat(awalan + '_pressed', tombol.getAttribute('aria-pressed') === 'false', tombol.getAttribute('aria-pressed'));
        catat(awalan + '_label', labelTombol(tombol) === 'Tampilkan kata sandi', labelTombol(tombol));
    }

    function periksaTampil(doc, tombol, awalan) {
        var input = doc.getElementById('password');
        var ikon = tombol.querySelector('i');

        catat(awalan + '_tipe', !!input && input.type === 'text', input ? input.type : 'input hilang');
        catat(awalan + '_pressed', tombol.getAttribute('aria-pressed') === 'true', tombol.getAttribute('aria-pressed'));
        catat(awalan + '_label', labelTombol(tombol) === 'Sembunyikan kata sandi', labelTombol(tombol));
        catat(awalan + '_ikon', !!ikon && ikon.classList.contains('fa-eye-slash') && !ikon.classList.contains('fa-eye'), ikon ? ikon.className : 'ikon hilang');
    }

    function jalankan(win, doc) {
        var input = doc.getElementById('password');
        var tombol = doc.querySelector('[data-toggle-sandi]');
        var form = doc.querySelector('form');

        if (!input || !tombol || !form) {
            catat('struktur', false, 'input/tombol/formulir tidak lengkap');
            tulis();

            return;
        }

        // jQuery dan app.js harus benar-benar tersedia sebelum handler dipakai.
        catat('jquery', !!win.jQuery && typeof win.jQuery.fn === 'object', win.jQuery ? win.jQuery.fn.jquery : 'jQuery hilang');
        catat('appjs', !!win.eBelajar && typeof win.eBelajar.sembunyikanSandi === 'function', 'eBelajar tidak tersedia');

        periksaTersembunyi(doc, tombol, 'awal');

        // Klik pertama: kata sandi terlihat.
        tombol.click();
        periksaTampil(doc, tombol, 'klik1');

        // Klik kedua: kata sandi kembali tersembunyi.
        tombol.click();
        periksaTersembunyi(doc, tombol, 'klik2');

        // Submit: formulir tidak benar-benar dikirim, tetapi handler aplikasi
        // tetap dijalankan karena preventDefault tidak menghentikan propagasi.
        form.addEventListener('submit', function (event) {
            event.preventDefault();
        }, true);

        tombol.click();
        periksaTampil(doc, tombol, 'sebelumSubmit');
        form.dispatchEvent(new win.Event('submit', { bubbles: true, cancelable: true }));
        periksaTersembunyi(doc, tombol, 'setelahSubmit');

        // pageshow (misalnya halaman dipulihkan dari bfcache).
        tombol.click();
        periksaTampil(doc, tombol, 'sebelumPageshow');
        win.dispatchEvent(new win.Event('pageshow'));
        periksaTersembunyi(doc, tombol, 'setelahPageshow');

        tulis();
    }

    function coba(sisa) {
        var win;
        var doc;

        try {
            win = bingkai.contentWindow;
            doc = bingkai.contentDocument;
        } catch (e) {
            win = null;
            doc = null;
        }

        if (!win || !doc || !doc.getElementById('password') || !doc.querySelector('[data-toggle-sandi]')
            || !win.jQuery || !win.eBelajar) {
            if (sisa > 0) {
                window.setTimeout(function () {
                    coba(sisa - 1);
                }, 200);

                return;
            }

            catat('siap', false, 'halaman masuk tidak siap');
            tulis();

            return;
        }

        catat('siap', true);
        jalankan(win, doc);
    }

    bingkai.addEventListener('load', function () {
        window.setTimeout(function () {
            coba(60);
        }, 100);
    });
}());
</script>
</body>
</html>
