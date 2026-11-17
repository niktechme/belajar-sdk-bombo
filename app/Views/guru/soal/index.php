<?php
/**
 * Daftar bank soal milik guru.
 *
 * @var string $pageTitle
 * @var array  $soal
 * @var array  $pengampu
 * @var array  $filter
 * @var array  $tipeSoal
 */
$labelJenis = [
    'pilihan_ganda' => 'Pilihan Ganda',
    'benar_salah'   => 'Benar / Salah',
    'isian'         => 'Isian Singkat',
    'esai'          => 'Esai',
];
$labelSukar = [1 => 'Mudah', 2 => 'Sedang', 3 => 'Sukar'];

$mapelList = [];
$kelasList = [];
$kelasMapel = [];

foreach ($pengampu as $item) {
    $mapelIdItem = (int) $item['mapel_id'];
    $kelasIdItem = (int) $item['kelas_id'];

    $mapelList[$mapelIdItem] = $item['mapel_nama'];
    $kelasList[$kelasIdItem] = $item['kelas_nama'];
    $kelasMapel[$kelasIdItem][$mapelIdItem] = $mapelIdItem;
}

asort($mapelList);
asort($kelasList);

$adaFilter  = (int) $filter['mapel_id'] > 0
    || (int) $filter['kelas_id'] > 0
    || ($filter['jenis'] ?? '') !== '';
$jumlahSoal = count($soal);
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Bank Soal
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= route_to('guru.soal.create') ?>" class="btn btn-primary btn-sm">
    <i class="fas fa-plus mr-1"></i> Tambah Soal
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php if ($pengampu === []) : ?>
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle mr-1"></i>
        Anda belum ditunjuk sebagai pengampu mata pelajaran. Silakan hubungi administrator
        sebelum membuat soal.
    </div>
<?php else : ?>
    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title mb-0">
                Daftar Soal
                <?php if ($jumlahSoal > 0) : ?>
                    <span class="badge badge-light border ml-1"><?= esc($jumlahSoal) ?> soal</span>
                <?php endif; ?>
            </h3>
            <div class="card-tools card-tools-filter">
                <form method="get" action="<?= route_to('guru.soal') ?>" class="form-inline filter-soal">
                    <label class="sr-only" for="filterMapel">Mata pelajaran</label>
                    <select id="filterMapel" name="mapel_id" class="form-control form-control-sm mr-2 mb-1">
                        <option value="">Semua Mata Pelajaran</option>
                        <?php foreach ($mapelList as $id => $nama) : ?>
                            <option value="<?= esc($id) ?>" <?= (int) $filter['mapel_id'] === (int) $id ? 'selected' : '' ?>>
                                <?= esc($nama) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label class="sr-only" for="filterKelas">Kelas</label>
                    <select id="filterKelas" name="kelas_id" class="form-control form-control-sm mr-2 mb-1">
                        <option value="">Semua Kelas</option>
                        <?php foreach ($kelasList as $id => $nama) : ?>
                            <option value="<?= esc($id) ?>"
                                    data-mapel="<?= esc(implode(',', array_unique($kelasMapel[$id] ?? []))) ?>"
                                    <?= (int) $filter['kelas_id'] === (int) $id ? 'selected' : '' ?>>
                                Kelas <?= esc($nama) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label class="sr-only" for="filterJenis">Jenis soal</label>
                    <select id="filterJenis" name="jenis" class="form-control form-control-sm mr-2 mb-1">
                        <option value="">Semua Jenis</option>
                        <?php foreach ($tipeSoal as $jenis) : ?>
                            <option value="<?= esc($jenis) ?>" <?= $filter['jenis'] === $jenis ? 'selected' : '' ?>>
                                <?= esc($labelJenis[$jenis] ?? $jenis) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <button type="submit" class="btn btn-sm btn-primary mr-2 mb-1">
                        <i class="fas fa-filter mr-1"></i> Terapkan
                    </button>
                    <?php if ($adaFilter) : ?>
                        <a href="<?= route_to('guru.soal') ?>" class="btn btn-sm btn-outline-secondary mb-1">
                            <i class="fas fa-undo mr-1"></i> Reset Filter
                        </a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
        <div class="card-body">
            <?php if ($jumlahSoal === 0) : ?>
                <div class="text-center py-5">
                    <i class="fas <?= $adaFilter ? 'fa-search' : 'fa-clipboard-list' ?> empty-state-icon"></i>
                    <h5 class="mt-3">
                        <?= $adaFilter ? 'Tidak ada soal yang cocok' : 'Belum ada soal' ?>
                    </h5>
                    <p class="text-muted mb-3">
                        <?php if ($adaFilter) : ?>
                            Coba ubah atau reset filter untuk melihat soal lainnya.
                        <?php else : ?>
                            Mulai isi bank soal dengan menambahkan soal pertama Anda.
                        <?php endif; ?>
                    </p>
                    <?php if ($adaFilter) : ?>
                        <a href="<?= route_to('guru.soal') ?>" class="btn btn-outline-secondary">
                            <i class="fas fa-undo mr-1"></i> Reset Filter
                        </a>
                    <?php else : ?>
                        <a href="<?= route_to('guru.soal.create') ?>" class="btn btn-primary">
                            <i class="fas fa-plus mr-1"></i> Tambah Soal Pertama
                        </a>
                    <?php endif; ?>
                </div>
            <?php else : ?>
                <p class="text-muted small d-md-none mb-2">
                    <i class="fas fa-arrows-alt-h mr-1"></i>
                    Geser tabel ke samping untuk melihat kolom lainnya.
                </p>
                <div class="table-responsive">
                    <table id="tableSoalGuru" class="table table-bordered table-striped" style="width:100%">
                        <thead>
                            <tr>
                                <th style="width: 55px;">No</th>
                                <th>Pertanyaan</th>
                                <th>Mapel / Kelas</th>
                                <th>Jenis</th>
                                <th>Tingkat</th>
                                <th>Bobot</th>
                                <th>Dipakai</th>
                                <th class="text-center" style="width: 190px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($soal as $no => $item) : ?>
                                <?php
                                $ringkas = character_limiter(strip_tags((string) $item['pertanyaan']), 80);
                                ?>
                                <tr>
                                    <td class="text-muted"><?= $no + 1 ?></td>
                                    <td>
                                        <span class="d-block">
                                            <?= esc(character_limiter(strip_tags((string) $item['pertanyaan']), 110)) ?>
                                        </span>
                                        <?php if (! empty($item['gambar']) || $item['terkunci']) : ?>
                                            <div class="mt-1">
                                                <?php if (! empty($item['gambar'])) : ?>
                                                    <span class="badge badge-light border" title="Soal memiliki gambar">
                                                        <i class="fas fa-image text-success mr-1"></i> Gambar
                                                    </span>
                                                <?php endif; ?>
                                                <?php if ($item['terkunci']) : ?>
                                                    <span class="badge badge-warning"
                                                          title="Sudah dipakai pada kuis yang memiliki percobaan siswa">
                                                        <i class="fas fa-lock mr-1"></i> Terkunci
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="font-weight-bold d-block"><?= esc($item['mapel_nama']) ?></span>
                                        <small class="text-muted">
                                            <?= $item['kelas_nama'] === null ? 'Tanpa kelas' : 'Kelas ' . esc($item['kelas_nama']) ?>
                                        </small>
                                    </td>
                                    <td><?= esc($labelJenis[$item['jenis']] ?? $item['jenis']) ?></td>
                                    <td><?= esc($labelSukar[(int) $item['tingkat_kesukaran']] ?? '-') ?></td>
                                    <td><?= esc(number_format((float) $item['bobot'], 2, ',', '.')) ?></td>
                                    <td>
                                        <?php if ((int) $item['jumlah_kuis'] > 0) : ?>
                                            <span class="badge badge-info"
                                                  title="Dipakai pada: <?= esc((string) ($item['daftar_kuis'] ?? '')) ?>">
                                                <?= esc($item['jumlah_kuis']) ?> kuis
                                            </span>
                                        <?php else : ?>
                                            <span class="text-muted small">Belum dipakai</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="aksi-soal">
                                            <a href="<?= route_to('guru.soal.edit', $item['id']) ?>"
                                               class="btn btn-warning btn-sm" title="Ubah soal"
                                               aria-label="Ubah soal">
                                                <i class="fas fa-edit mr-1"></i> Ubah
                                            </a>
                                            <?php if ($item['terkunci']) : ?>
                                                <span class="text-muted small"
                                                      title="Soal tidak dapat dihapus karena sudah dipakai pada kuis yang memiliki percobaan siswa">
                                                    <i class="fas fa-lock mr-1"></i> Terkunci
                                                </span>
                                            <?php else : ?>
                                                <form action="<?= route_to('guru.soal.delete', $item['id']) ?>" method="post"
                                                      class="d-inline"
                                                      data-aksi="hapus"
                                                      data-konfirmasi="Soal &quot;<?= esc($ringkas) ?>&quot;"
                                                      data-konfirmasi-judul="Hapus soal?"
                                                      data-konfirmasi-teks="<?= esc('Soal “' . $ringkas . '” akan dihapus permanen beserta opsi dan kunci jawabannya. Tindakan ini tidak dapat dibatalkan.', 'attr') ?>"
                                                      data-konfirmasi-tombol="Ya, Hapus Soal">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="btn btn-danger btn-sm" title="Hapus soal"
                                                            aria-label="Hapus soal">
                                                        <i class="fas fa-trash mr-1"></i> Hapus
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    $(function () {
        // Kelas pada filter mengikuti mata pelajaran yang dipilih.
        function saringKelasFilter() {
            var mapel = String($('#filterMapel').val() || '');

            $('#filterKelas option').each(function () {
                if (this.value === '') {
                    return;
                }

                var daftar = String($(this).data('mapel') || '').split(',').filter(function (id) {
                    return id !== '';
                });
                var cocok = mapel === '' || daftar.indexOf(mapel) !== -1;

                $(this).prop('disabled', !cocok).prop('hidden', !cocok);
            });

            var $terpilih = $('#filterKelas option:selected');

            if ($terpilih.length && $terpilih.val() !== '' && $terpilih.prop('disabled')) {
                $('#filterKelas').val('');
            }
        }

        $('#filterMapel').on('change', saringKelasFilter);
        saringKelasFilter();

        if (!document.getElementById('tableSoalGuru')) {
            return;
        }

        // Nomor baris dihitung ulang setiap kali tabel diurutkan atau
        // dipindah halaman, sehingga tidak pernah menampilkan nomor ganda.
        eBelajar.dataTable('#tableSoalGuru', {
            columnDefs: [{ targets: 0, orderable: false, searchable: false }],
            drawCallback: function () {
                var api = this.api();
                var mulai = api.page.info().start;

                api.column(0, { page: 'current' }).nodes().each(function (sel, i) {
                    sel.innerHTML = mulai + i + 1;
                });
            }
        });
    });
</script>
<?= $this->endSection() ?>
