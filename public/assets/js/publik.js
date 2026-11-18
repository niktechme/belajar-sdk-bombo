/*!
 * E-Belajar SDK Bombo
 * Perilaku halaman publik dan autentikasi (tanpa jQuery).
 *
 * 1. Tombol tampil/sembunyi kata sandi.
 * 2. Tombol kirim dinonaktifkan dan berubah menjadi "Memproses..." saat
 *    formulir dikirim, sehingga klik ganda tidak mengirim data dua kali.
 * 3. Fokus otomatis ke kolom yang berkaitan dengan pesan galat.
 * 4. Seluruh keadaan dikembalikan saat halaman dipulihkan dari cache.
 */
(function () {
    'use strict';

    var labelTampil   = 'Tampilkan kata sandi';
    var labelSembunyi = 'Sembunyikan kata sandi';

    function tombolKirim(form) {
        return form.querySelector('[data-tombol-masuk], button[type="submit"], input[type="submit"]');
    }

    function perbaruiTombolSandi(tombol, tampil) {
        tombol.setAttribute('aria-pressed', tampil ? 'true' : 'false');
        tombol.setAttribute('aria-label', tampil ? labelSembunyi : labelTampil);
        tombol.setAttribute('title', tampil ? labelSembunyi : labelTampil);
    }

    function sembunyikanSandi(akar) {
        var cakupan = akar || document;
        var tombol  = cakupan.querySelectorAll('[data-toggle-sandi]');
        var i;

        for (i = 0; i < tombol.length; i++) {
            var input = document.getElementById(tombol[i].getAttribute('data-target'));

            if (input && input.type === 'text') {
                input.type = 'password';
            }

            perbaruiTombolSandi(tombol[i], false);
        }
    }

    function tandaiProses(form) {
        if (form.getAttribute('data-proses') === '1') {
            return false;
        }

        form.setAttribute('data-proses', '1');

        var tombol = tombolKirim(form);

        if (tombol) {
            if (!tombol.hasAttribute('data-teks-asli')) {
                tombol.setAttribute('data-teks-asli', tombol.innerHTML);
            }

            tombol.disabled = true;
            tombol.setAttribute('aria-busy', 'true');
            tombol.innerHTML = '<span class="pemutar" aria-hidden="true"></span>'
                + '<span class="teks-proses">Memproses...</span>';
        }

        return true;
    }

    function pulihkanFormulir(form) {
        if (form.getAttribute('data-proses') !== '1') {
            return;
        }

        form.removeAttribute('data-proses');

        var tombol = tombolKirim(form);

        if (!tombol) {
            return;
        }

        tombol.disabled = false;
        tombol.removeAttribute('aria-busy');

        if (tombol.hasAttribute('data-teks-asli')) {
            tombol.innerHTML = tombol.getAttribute('data-teks-asli');
        }
    }

    /**
     * Memindahkan fokus ke kolom yang ditandai `data-fokus-error` pada
     * formulir, atau ke `data-fokus` pada pesan galat.
     */
    function fokusKesalahan(akar) {
        var cakupan = akar || document;
        var nama    = '';
        var form    = cakupan.querySelector('form[data-fokus-error]');

        if (form) {
            nama = (form.getAttribute('data-fokus-error') || '').trim();
        }

        if (nama === '') {
            var pesan = cakupan.querySelector('[data-fokus]');

            if (pesan) {
                nama = (pesan.getAttribute('data-fokus') || '').trim();
            }
        }

        if (nama === '') {
            return false;
        }

        var input = document.getElementById(nama);

        if (!input) {
            return false;
        }

        input.setAttribute('aria-invalid', 'true');
        input.focus();

        return document.activeElement === input;
    }

    document.addEventListener('click', function (event) {
        var tombol = event.target.closest ? event.target.closest('[data-toggle-sandi]') : null;

        if (!tombol) {
            return;
        }

        event.preventDefault();

        var input = document.getElementById(tombol.getAttribute('data-target'));

        if (!input) {
            return;
        }

        var tampil = input.type === 'password';

        input.type = tampil ? 'text' : 'password';
        perbaruiTombolSandi(tombol, tampil);
        input.focus();

        var akhir = input.value.length;

        try {
            input.setSelectionRange(akhir, akhir);
        } catch (e) {
            // Tipe input tertentu tidak mendukung setSelectionRange.
        }
    });

    document.addEventListener('click', function (event) {
        var penutup = event.target.closest
            ? event.target.closest('[data-tutup-alert], .alert [data-dismiss="alert"]')
            : null;

        if (!penutup) {
            return;
        }

        var kotak = penutup.closest('.alert');

        if (kotak && kotak.parentNode) {
            kotak.parentNode.removeChild(kotak);
        }
    });

    document.addEventListener('submit', function (event) {
        var form = event.target;

        if (!form || form.tagName !== 'FORM') {
            return;
        }

        if (form.hasAttribute('data-tanpa-proses')) {
            return;
        }

        // Kata sandi selalu dikembalikan ke kondisi tersembunyi saat
        // formulir dikirim, termasuk bila pengguna sempat menekan tombol
        // tampil/sembunyi.
        sembunyikanSandi(form);

        // Pengiriman kedua (klik ganda atau tombol Enter ditekan ulang)
        // dibatalkan sebelum mencapai server.
        if (form.getAttribute('data-proses') === '1') {
            event.preventDefault();

            return;
        }

        tandaiProses(form);
    }, false);

    window.addEventListener('pageshow', function () {
        var formulir = document.querySelectorAll('form[data-proses]');
        var i;

        for (i = 0; i < formulir.length; i++) {
            pulihkanFormulir(formulir[i]);
        }

        sembunyikanSandi(document);
    });

    window.eBelajarPublik = {
        siap: false,
        sembunyikanSandi: sembunyikanSandi,
        fokusKesalahan: fokusKesalahan,
        tandaiProses: tandaiProses,
        pulihkanFormulir: pulihkanFormulir
    };

    function siapkan() {
        sembunyikanSandi(document);
        fokusKesalahan(document);

        window.eBelajarPublik.siap = true;
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', siapkan);
    } else {
        siapkan();
    }
}());
