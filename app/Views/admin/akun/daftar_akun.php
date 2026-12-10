<?php
/**
 * Daftar akun pengguna pada suatu kelas.
 *
 * @var string $pageTitle
 * @var array  $kelas
 * @var array  $akun
 */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
<?= esc($pageTitle) ?>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= route_to('admin.akun.daftarAkun', $kelas['id']) ?>?format=pdf" class="btn btn-danger btn-sm">
    <i class="fas fa-file-pdf mr-1"></i> Unduh PDF
</a>
<a href="<?= route_to('admin.akun.daftarAkun', $kelas['id']) ?>?format=excel" class="btn btn-success btn-sm">
    <i class="fas fa-file-excel mr-1"></i> Unduh Excel
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">Kelas <?= esc($kelas['nama']) ?></h3>
        <div class="card-tools">
            <span class="badge badge-info"><?= esc(count($akun)) ?> akun</span>
        </div>
    </div>
    <div class="card-body">
        <?php if ($akun === []) : ?>
            <?= view('components/empty_state', [
                'message' => 'Belum ada akun pengguna pada kelas ini.',
                'icon'    => 'fas fa-user-friends',
            ]) ?>
        <?php else : ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle mr-1"></i>
                Menghapus akun hanya menghapus <strong>akun login</strong> siswa. Data siswa pada kelas ini tetap ada (tanpa akun) dan dapat dibuatkan akun baru kembali.
            </div>

            <form id="formHapusAkunTerpilih" action="<?= route_to('admin.akun.hapusKelas', $kelas['id']) ?>" method="post"
                  data-aksi="hapus" data-konfirmasi="akun terpilih kelas <?= esc($kelas['nama']) ?>"
                  data-konfirmasi-judul="Hapus akun terpilih?"
                  data-konfirmasi-teks="Akun siswa terpilih pada kelas <strong><?= esc($kelas['nama']) ?></strong> akan dihapus dan tidak dapat dikembalikan. Data siswa tetap ada. Lanjutkan?"
                  data-konfirmasi-tombol="Ya, Hapus">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="terpilih">
                <div class="mb-3 d-flex flex-wrap align-items-center">
                    <button type="submit" id="btnHapusTerpilih" class="btn btn-danger btn-sm mr-2" disabled>
                        <i class="fas fa-trash mr-1"></i> Hapus Terpilih (<span id="jumlahTerpilih">0</span>)
                    </button>
                    <small class="text-muted">Centang akun pada halaman tabel ini (tombol centang di kepala tabel memilih semua pada halaman), lalu pilih Hapus Terpilih.</small>
                </div>
                <div class="table-responsive">
                    <table id="tableAkunKelas" class="table table-bordered table-striped" style="width:100%">
                        <thead>
                            <tr>
                                <th style="width: 30px;"><input type="checkbox" id="pilihSemuaAkun" title="Pilih semua akun pada halaman ini"></th>
                                <th>No</th>
                                <th>NISN</th>
                                <th>NIS</th>
                                <th>Nama Pengguna</th>
                                <th>Nama Lengkap</th>
                                <th>Status</th>
                                <th>Terakhir Masuk</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($akun as $no => $item) : ?>
                                <tr>
                                    <td><input type="checkbox" class="akun-kelas-checkbox" name="akun_id[]" value="<?= esc($item['id']) ?>"></td>
                                    <td><?= $no + 1 ?></td>
                                    <td><?= esc($item['nisn']) ?></td>
                                    <td><?= esc($item['nis']) ?></td>
                                    <td><code><?= esc($item['username']) ?></code></td>
                                    <td><?= esc($item['nama_lengkap']) ?></td>
                                    <td>
                                        <?php if ((int) $item['is_active'] === 1) : ?>
                                            <span class="badge badge-success">Aktif</span>
                                        <?php else : ?>
                                            <span class="badge badge-danger">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><small><?= esc($item['last_login_at']) ?></small></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </form>

            <form action="<?= route_to('admin.akun.hapusKelas', $kelas['id']) ?>" method="post" class="mt-3"
                  data-aksi="hapus" data-konfirmasi="seluruh akun kelas <?= esc($kelas['nama']) ?>"
                  data-konfirmasi-judul="Hapus semua akun kelas ini?"
                  data-konfirmasi-teks="Seluruh <strong><?= esc(count($akun)) ?> akun siswa</strong> pada kelas <strong><?= esc($kelas['nama']) ?></strong> akan dihapus dan tidak dapat dikembalikan. Data siswa tetap ada. Lanjutkan?"
                  data-konfirmasi-tombol="Ya, Hapus Semua">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="semua">
                <button type="submit" class="btn btn-outline-danger btn-sm">
                    <i class="fas fa-trash-alt mr-1"></i> Hapus Semua Akun Kelas <?= esc($kelas['nama']) ?> (<?= esc(count($akun)) ?> akun)
                </button>
            </form>
        <?php endif; ?>

        <a href="<?= route_to('admin.akun.daftarKelas') ?>" class="btn btn-secondary mt-3">
            <i class="fas fa-arrow-left mr-1"></i> Kembali
        </a>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    $(function () {
        eBelajar.dataTable('#tableAkunKelas', {
            columnDefs: [{ targets: [0, 1], orderable: false, searchable: false }]
        });

        var formTerpilih = $('#formHapusAkunTerpilih');
        var tombolTerpilih = $('#btnHapusTerpilih');

        function segarkanTombolTerpilih() {
            var jumlah = $('input.akun-kelas-checkbox:checked').length;
            $('#jumlahTerpilih').text(jumlah);
            tombolTerpilih.prop('disabled', jumlah === 0);
            var teks = 'Sebanyak <strong>' + jumlah + ' akun siswa</strong> terpilih pada kelas <strong><?= esc($kelas['nama']) ?></strong> akan dihapus dan tidak dapat dikembalikan. Data siswa tetap ada. Lanjutkan?';
            formTerpilih.attr('data-konfirmasi-teks', teks).data('konfirmasi-teks', teks);
        }

        $('#pilihSemuaAkun').on('change', function () {
            $('.akun-kelas-checkbox').prop('checked', this.checked);
            segarkanTombolTerpilih();
        });

        $(document).on('change', '.akun-kelas-checkbox', segarkanTombolTerpilih);

        segarkanTombolTerpilih();
    });
</script>
<?= $this->endSection() ?>
