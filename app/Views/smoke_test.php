<?php
/**
 * Halaman pemeriksaan tampilan (hanya pada lingkungan pengembangan).
 *
 * Halaman ini dipakai oleh pengujian otomatis berbasis peramban
 * (tests/uji-browser.php) untuk memastikan:
 * - Tidak ada galat JavaScript pada halaman.
 * - Indikator pemrosesan DataTables tidak menggantung.
 * - Tabel berhasil digambar.
 *
 * Rute halaman ini hanya didaftarkan ketika ENVIRONMENT = development.
 */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/plugins/summernote/css/summernote.min.css') ?>">
<?= $this->endSection() ?>

<?= $this->section('title') ?>
Pemeriksaan Tampilan
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- Elemen pemicu pemuatan font ikon editor (disembunyikan dari mata pengguna). -->
<span class="note-icon note-icon-bold" style="position:absolute;left:-9999px;top:-9999px;">B</span>

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">Tabel Uji</h3>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="tableUji" class="table table-bordered table-striped" style="width:100%">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama</th>
                        <th>Kelas</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td>1</td><td>Uji Satu</td><td>Kelas 1</td></tr>
                    <tr><td>2</td><td>Uji Dua</td><td>Kelas 2</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<form id="formUjiToken" action="#" method="post" style="display:none;">
    <?= csrf_field() ?>
</form>
<div id="csrfStatus">csrf:pending</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    // Penangkap galat JavaScript ditampilkan pada DOM agar dapat diperiksa
    // oleh pengujian otomatis.
    window.addEventListener('error', function (e) {
        var d = document.createElement('div');
        d.id = 'debugError';
        d.textContent = 'ERROR: ' + e.message + ' @ ' + e.filename + ':' + e.lineno;
        document.body.appendChild(d);
    });
</script>
<script>
    // Pemeriksaan font ikon editor: hasil ditulis ke DOM agar dapat
    // diperiksa oleh pengujian otomatis.
    (function () {
        var d = document.createElement('div');
        d.id = 'fontStatus';
        d.textContent = 'font:pending';
        document.body.appendChild(d);

        var tulis = function () {
            var tersedia = document.fonts && document.fonts.check('16px summernote') ? 'true' : 'false';
            d.textContent = 'font:' + tersedia;
        };

        if (document.fonts && document.fonts.load) {
            document.fonts.load('16px summernote').then(tulis).catch(tulis);
        }

        setTimeout(tulis, 2500);
    })();
</script>
<script>
    $(function () {
        eBelajar.dataTable('#tableUji', {
            columnDefs: [{ targets: 0, orderable: false, searchable: false }]
        });
    });
</script>
<script>
    // Pemeriksaan sinkronisasi token CSRF: token pada form biasa harus ikut
    // diperbarui ketika respons AJAX membawa token baru.
    (function () {
        var status = document.getElementById('csrfStatus');
        var input  = document.querySelector('#formUjiToken input[name="csrf_token_name"]');

        if (!input) {
            status.textContent = 'csrf:false';
            return;
        }

        input.value = 'token-lama';
        eBelajar.simpanToken({ csrf_token_name: 'csrf_token_name', csrf_hash: 'token-baru' });
        status.textContent = 'csrf:' + (input.value === 'token-baru' ? 'true' : 'false');
    })();
</script>
<?= $this->endSection() ?>
