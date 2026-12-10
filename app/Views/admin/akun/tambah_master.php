<?php
/**
 * Tambah akun pengguna dari data master (siswa atau guru) yang belum memiliki akun.
 *
 * @var string $pageTitle
 * @var string $judul
 * @var string $deskripsi
 * @var string $namaCentang
 * @var list<array{0: string, 1: string}> $kolom
 * @var array  $baris
 * @var string $routeSimpan
 * @var string $pesanKosong
 * @var array  $daftarKelas
 * @var string $routeFilter
 * @var int    $kelasDipilih
 * @var array  $jumlahPerKelas
 */
$daftarKelas    = $daftarKelas ?? [];
$routeFilter    = $routeFilter ?? '';
$kelasDipilih   = $kelasDipilih ?? 0;
$jumlahPerKelas = $jumlahPerKelas ?? ['total' => 0];
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
<?= esc($pageTitle) ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title"><?= esc($judul) ?></h3>
        <div class="card-tools">
            <?php if ($daftarKelas !== []) : ?>
                <form method="get" action="<?= route_to($routeFilter) ?>" class="form-inline">
                    <select name="kelas" class="form-control form-control-sm" onchange="this.form.submit()">
                        <option value="0" <?= $kelasDipilih === 0 ? 'selected' : '' ?>>Semua Kelas (<?= esc($jumlahPerKelas['total'] ?? 0) ?>)</option>
                        <?php foreach ($daftarKelas as $itemKelas) : ?>
                            <option value="<?= esc($itemKelas['id']) ?>" <?= (int) $itemKelas['id'] === $kelasDipilih ? 'selected' : '' ?>>
                                Kelas <?= esc($itemKelas['nama']) ?> (<?= esc($jumlahPerKelas[(int) $itemKelas['id']] ?? 0) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            <?php endif; ?>
            <span class="badge badge-info"><?= esc(count($baris)) ?> data tanpa akun</span>
        </div>
    </div>
    <div class="card-body">
        <div class="alert alert-info">
            <i class="fas fa-info-circle mr-1"></i>
            <?= esc($deskripsi) ?>
        </div>

        <?php if ($baris === []) : ?>
            <?= view('components/empty_state', [
                'message' => $pesanKosong,
                'icon'    => 'fas fa-user-check',
            ]) ?>
        <?php else : ?>
            <form id="formTambahAkunMaster" action="<?= route_to($routeSimpan) ?>" method="post">
                <?= csrf_field() ?>
                <div class="mb-3 d-flex flex-wrap align-items-center">
                    <button type="submit" id="btnBuatAkun" class="btn btn-primary btn-sm mr-2" disabled>
                        <i class="fas fa-save mr-1"></i> Buat Akun Terpilih (<span id="jumlahTerpilih">0</span>)
                    </button>
                    <small class="text-muted">Centang data pada halaman tabel ini (kotak centang di kepala tabel memilih semua pada halaman), lalu klik Buat Akun Terpilih. Kartu login akan ditampilkan setelah akun dibuat.</small>
                </div>

                <div class="table-responsive">
                    <table id="tableTambahAkunMaster" class="table table-bordered table-striped" style="width:100%">
                        <thead>
                            <tr>
                                <th style="width: 30px;"><input type="checkbox" id="pilihSemuaMaster" title="Pilih semua pada halaman ini"></th>
                                <th>No</th>
                                <?php foreach ($kolom as $kolomItem) : ?>
                                    <th><?= esc($kolomItem[1]) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($baris as $no => $item) : ?>
                                <tr>
                                    <td><input type="checkbox" class="master-checkbox" name="<?= esc($namaCentang) ?>[]" value="<?= esc($item['id']) ?>"></td>
                                    <td><?= $no + 1 ?></td>
                                    <?php foreach ($kolom as $kolomItem) : ?>
                                        <td>
                                            <?php if ($kolomItem[0] === 'kelas_nama') : ?>
                                                <?= ! empty($item['kelas_nama']) ? 'Kelas ' . esc($item['kelas_nama']) : '-' ?>
                                            <?php else : ?>
                                                <?= esc($item[$kolomItem[0]] ?? '-') ?>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </form>
        <?php endif; ?>

        <a href="<?= route_to('admin.akun') ?>" class="btn btn-secondary mt-3">
            <i class="fas fa-arrow-left mr-1"></i> Kembali ke Daftar Akun
        </a>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    $(function () {
        eBelajar.dataTable('#tableTambahAkunMaster', {
            columnDefs: [{ targets: [0, 1], orderable: false, searchable: false }]
        });

        var tombolBuat = $('#btnBuatAkun');

        function segarkanTombol() {
            var jumlah = $('input.master-checkbox:checked').length;
            $('#jumlahTerpilih').text(jumlah);
            tombolBuat.prop('disabled', jumlah === 0);
        }

        $('#pilihSemuaMaster').on('change', function () {
            $('.master-checkbox').prop('checked', this.checked);
            segarkanTombol();
        });

        $(document).on('change', '.master-checkbox', segarkanTombol);

        segarkanTombol();
    });
</script>
<?= $this->endSection() ?>
