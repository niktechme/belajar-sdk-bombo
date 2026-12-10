<?php
/**
 * Daftar data pengampu guru.
 *
 * @var string $pageTitle
 * @var array  $pengampu
 * @var array  $guru
 * @var array  $mapel
 * @var array  $kelas
 * @var array  $tahunAjaran
 * @var int    $filterTahun
 * @var int    $filterKelas
 * @var int    $filterMapel
 * @var int    $filterGuru
 * @var array  $jumlahPerTahun
 * @var array  $jumlahPerKelas
 * @var array  $jumlahPerMapel
 * @var array  $jumlahPerGuru
 */
$filterTahun    = $filterTahun ?? 0;
$filterKelas    = $filterKelas ?? 0;
$filterMapel    = $filterMapel ?? 0;
$filterGuru     = $filterGuru ?? 0;
$jumlahPerTahun = $jumlahPerTahun ?? ['total' => 0];
$jumlahPerKelas = $jumlahPerKelas ?? ['total' => 0];
$jumlahPerMapel = $jumlahPerMapel ?? ['total' => 0];
$jumlahPerGuru  = $jumlahPerGuru ?? ['total' => 0];
$totalPengampu  = $jumlahPerTahun['total'] ?? count($pengampu);
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Data Pengampu Guru
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= route_to('admin.pengampu.create') ?>" class="btn btn-primary btn-sm">
    <i class="fas fa-plus mr-1"></i> Tambah Pengampu
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">Daftar Pengampu Guru</h3>
    </div>
    <div class="card-body">
        <?php $filterAktif = $filterTahun > 0 || $filterKelas > 0 || $filterMapel > 0 || $filterGuru > 0; ?>
        <div class="d-flex flex-wrap align-items-center mb-3">
            <form method="get" action="<?= route_to('admin.pengampu') ?>" class="w-100">
                <div class="form-row">
                    <div class="form-group col-12 col-md-6 col-xl-3 mb-2">
                        <label for="filterTahun" class="mb-1">Tahun Ajaran</label>
                        <select id="filterTahun" name="tahun_ajaran" class="form-control form-control-sm w-100" onchange="this.form.submit()">
                            <option value="0" <?= $filterTahun === 0 ? 'selected' : '' ?>>Semua (<?= esc($totalPengampu) ?>)</option>
                            <?php foreach ($tahunAjaran as $itemTahun) : ?>
                                <option value="<?= esc($itemTahun['id']) ?>" <?= (int) $itemTahun['id'] === $filterTahun ? 'selected' : '' ?>>
                                    <?= esc($itemTahun['tahun']) ?> Semester <?= esc($itemTahun['semester']) ?> (<?= esc($jumlahPerTahun[(int) $itemTahun['id']] ?? 0) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-12 col-md-6 col-xl-3 mb-2">
                        <label for="filterKelas" class="mb-1">Kelas</label>
                        <select id="filterKelas" name="kelas" class="form-control form-control-sm w-100" onchange="this.form.submit()">
                            <option value="0" <?= $filterKelas === 0 ? 'selected' : '' ?>>Semua Kelas</option>
                            <?php foreach ($kelas as $itemKelas) : ?>
                                <option value="<?= esc($itemKelas['id']) ?>" <?= (int) $itemKelas['id'] === $filterKelas ? 'selected' : '' ?>>
                                    Kelas <?= esc($itemKelas['nama']) ?> (<?= esc($jumlahPerKelas[(int) $itemKelas['id']] ?? 0) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-12 col-md-6 col-xl-3 mb-2">
                        <label for="filterMapel" class="mb-1">Mata Pelajaran</label>
                        <select id="filterMapel" name="mapel" class="form-control form-control-sm w-100" onchange="this.form.submit()">
                            <option value="0" <?= $filterMapel === 0 ? 'selected' : '' ?>>Semua Mapel</option>
                            <?php foreach ($mapel as $itemMapel) : ?>
                                <option value="<?= esc($itemMapel['id']) ?>" <?= (int) $itemMapel['id'] === $filterMapel ? 'selected' : '' ?>>
                                    <?= esc($itemMapel['nama']) ?> (<?= esc($jumlahPerMapel[(int) $itemMapel['id']] ?? 0) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-12 col-md-6 col-xl-3 mb-2">
                        <label for="filterGuru" class="mb-1">Guru</label>
                        <select id="filterGuru" name="guru" class="form-control form-control-sm w-100" onchange="this.form.submit()">
                            <option value="0" <?= $filterGuru === 0 ? 'selected' : '' ?>>Semua Guru</option>
                            <?php foreach ($guru as $itemGuru) : ?>
                                <option value="<?= esc($itemGuru['id']) ?>" <?= (int) $itemGuru['id'] === $filterGuru ? 'selected' : '' ?>>
                                    <?= esc($itemGuru['nama_lengkap']) ?> (<?= esc($jumlahPerGuru[(int) $itemGuru['id']] ?? 0) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </form>
            <span class="badge badge-info">
                <?php if ($filterAktif) : ?>
                    Menampilkan <?= esc(count($pengampu)) ?> dari <?= esc($totalPengampu) ?> pengampu
                <?php else : ?>
                    <?= esc($totalPengampu) ?> pengampu
                <?php endif; ?>
            </span>
            <?php if ($filterAktif) : ?>
                <a href="<?= route_to('admin.pengampu') ?>" class="btn btn-outline-secondary btn-sm ml-2">
                    <i class="fas fa-times mr-1"></i> Atur Ulang Filter
                </a>
            <?php endif; ?>
        </div>

        <?php if ($pengampu === []) : ?>
            <?= view('components/empty_state', [
                'message' => $filterAktif ? 'Tidak ada pengampu yang cocok dengan filter terpilih.' : 'Belum ada data pengampu.',
                'icon'    => 'fas fa-chalkboard-teacher',
            ]) ?>
            <?php if ($filterAktif) : ?>
                <div class="text-center">
                    <a href="<?= route_to('admin.pengampu') ?>" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-times mr-1"></i> Atur Ulang Filter
                    </a>
                </div>
            <?php endif; ?>
        <?php else : ?>
        <div class="table-responsive">
            <table id="tablePengampu" class="table table-bordered table-striped" style="width:100%">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Guru</th>
                        <th>NIP</th>
                        <th>Mata Pelajaran</th>
                        <th>Kelas</th>
                        <th>Tahun Ajaran</th>
                        <th class="text-center" style="width: 160px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pengampu as $no => $item) : ?>
                        <tr>
                            <td><?= $no + 1 ?></td>
                            <td><?= esc($item['guru_nama']) ?></td>
                            <td><?= ! empty($item['nip']) ? esc($item['nip']) : '-' ?></td>
                            <td><?= esc($item['mapel_nama']) ?></td>
                            <td><?= ! empty($item['kelas_nama']) ? '<span class="badge badge-primary">Kelas ' . esc($item['kelas_nama']) . '</span>' : '-' ?></td>
                            <td><?= esc($item['tahun']) ?> semester <?= esc($item['semester']) ?></td>
                            <td class="text-center">
                                <a href="<?= route_to('admin.pengampu.edit', $item['id']) ?>" class="btn btn-warning btn-sm" title="Ubah">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="<?= route_to('admin.pengampu.delete', $item['id']) ?>" method="post"
                                      class="d-inline" data-aksi="hapus" data-konfirmasi="Pengampu <?= esc($item['guru_nama']) ?> - <?= esc($item['mapel_nama']) ?> kelas <?= esc($item['kelas_nama']) ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-danger btn-sm" title="Hapus">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    $(function () {
        eBelajar.dataTable('#tablePengampu', {
            columnDefs: [{ targets: 0, orderable: false, searchable: false }]
        });
    });
</script>
<?= $this->endSection() ?>
