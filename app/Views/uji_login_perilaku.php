<?php
/**
 * Halaman pemeriksaan perilaku tombol masuk (hanya pengembangan/pengujian).
 *
 * Halaman masuk dimuat di dalam iframe. Skrip di halaman induk memeriksa:
 * 1. Tombol kirim nonaktif dan berubah menjadi "Memproses..." saat dikirim.
 * 2. Pengiriman kedua dibatalkan sehingga data tidak terkirim dua kali.
 * 3. Keadaan tombol pulih saat halaman dipulihkan (pageshow).
 * 4. Fokus berpindah ke kolom yang ditandai pesan galat.
 * 5. Tinggi tombol dan kolom kata sandi minimal 44 piksel.
 * 6. Tombol tampil/sembunyi kata sandi tetap bekerja.
 *
 * Hasil ditulis sebagai teks "nama=true/false" pada #hasilLogin agar dapat
 * dibaca oleh peramban headless di tests/uji-browser.php.
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= esc($pageTitle ?? 'Pemeriksaan Perilaku Tombol Masuk') ?></title>
    <style>
        body { font-family: sans-serif; margin: 0; }
        iframe { width: 100%; height: 900px; border: 0; }
        #hasilLogin { padding: 8px; font-family: monospace; font-size: 12px; }
    </style>
</head>
<body>
<iframe id="bingkai" title="Halaman masuk" src="<?= esc(base_url('login'), 'attr') ?>"></iframe>
<div id="hasilLogin">login:pending</div>

<script>
(function () {
    'use strict';

    var hasil = [];
    var bingkai = document.getElementById('bingkai');
    var kotak = document.getElementById('hasilLogin');

    function catat(nama, kondisi, nilai) {
        hasil.push(nama + '=' + (kondisi ? 'true' : 'false'));

        if (!kondisi) {
            hasil.push(nama + '_nilai=' + String(nilai === undefined ? '' : nilai).replace(/[;\r\n]+/g, ' '));
        }
    }

    function tulis() {
        kotak.textContent = hasil.join(';');
    }

    function jalankan(win, doc) {
        var form = doc.querySelector('form[data-form-masuk]');
        var tombol = doc.querySelector('[data-tombol-masuk]');
        var sandi = doc.getElementById('password');
        var pengguna = doc.getElementById('username');
        var toggle = doc.querySelector('[data-toggle-sandi]');

        if (!form || !tombol || !sandi || !pengguna || !toggle) {
            catat('struktur', false, 'formulir masuk tidak lengkap');
            tulis();

            return;
        }

        catat('siap', true);
        catat('publikjs', typeof win.eBelajarPublik.fokusKesalahan === 'function');
        catat('tanpa_jquery', !win.jQuery, win.jQuery ? 'jQuery masih dimuat' : '');

        catat('tinggi_tombol', tombol.getBoundingClientRect().height >= 44, Math.round(tombol.getBoundingClientRect().height));
        catat('tinggi_pengguna', pengguna.getBoundingClientRect().height >= 44, Math.round(pengguna.getBoundingClientRect().height));
        catat('tinggi_sandi', sandi.getBoundingClientRect().height >= 44, Math.round(sandi.getBoundingClientRect().height));
        catat('tinggi_toggle', toggle.getBoundingClientRect().height >= 44, Math.round(toggle.getBoundingClientRect().height));

        // Formulir tidak benar-benar dikirim; handler aplikasi tetap berjalan.
        form.addEventListener('submit', function (event) {
            event.preventDefault();
        }, true);

        var kirim1 = new win.Event('submit', { bubbles: true, cancelable: true });
        form.dispatchEvent(kirim1);

        catat('tombol_nonaktif', tombol.disabled === true, String(tombol.disabled));
        catat('teks_proses', /Memproses\.\.\./.test(tombol.textContent), tombol.textContent);
        catat('aria_busy', tombol.getAttribute('aria-busy') === 'true', tombol.getAttribute('aria-busy'));
        catat('data_proses', form.getAttribute('data-proses') === '1', form.getAttribute('data-proses'));

        var kirim2 = new win.Event('submit', { bubbles: true, cancelable: true });
        form.dispatchEvent(kirim2);
        catat('kirim_kedua_dibatalkan', kirim2.defaultPrevented === true, String(kirim2.defaultPrevented));

        win.dispatchEvent(new win.Event('pageshow'));

        catat('pulih_aktif', tombol.disabled === false, String(tombol.disabled));
        catat('pulih_teks', /Masuk/.test(tombol.textContent) && !/Memproses/.test(tombol.textContent), tombol.textContent);
        catat('pulih_atribut', form.getAttribute('data-proses') === null, form.getAttribute('data-proses'));

        form.setAttribute('data-fokus-error', 'password');
        var berfokus = win.eBelajarPublik.fokusKesalahan(doc);

        catat('fokus_galat', berfokus === true && doc.activeElement && doc.activeElement.id === 'password', doc.activeElement ? doc.activeElement.id : 'tidak ada');
        catat('aria_invalid', sandi.getAttribute('aria-invalid') === 'true', sandi.getAttribute('aria-invalid'));

        toggle.click();
        catat('sandi_tampil', sandi.type === 'text' && toggle.getAttribute('aria-pressed') === 'true', sandi.type);

        toggle.click();
        catat('sandi_tersembunyi', sandi.type === 'password' && toggle.getAttribute('aria-pressed') === 'false', sandi.type);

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

        if (!win || !doc || !doc.getElementById('password') || !doc.querySelector('[data-form-masuk]')
            || !win.eBelajarPublik || !win.eBelajarPublik.siap) {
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
