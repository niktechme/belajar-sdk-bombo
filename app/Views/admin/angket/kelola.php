<?php
/**
 * Pengelolaan aspek dan butir pernyataan angket.
 *
 * @var string $pageTitle
 * @var array  $angket
 * @var array  $aspek
 * @var float  $ideal
 * @var bool   $terkunci
 * @var int    $jumlahResponden
 */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Kelola Butir Angket
<?= $this->endSection() ?>

<?= $this->section('subtitle') ?>
<div class="small text-muted">
    <?= esc($angket['kode']) ?> &mdash; <?= esc($angket['judul']) ?>
    (<?= esc(\App\Services\KelayakanService::LABEL_KELOMPOK[$angket['kelompok_responden']] ?? $angket['kelompok_responden']) ?>)
</div>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= route_to('admin.angket.rekap', $angket['id']) ?>" class="btn btn-info btn-sm">
    <i class="fas fa-chart-pie mr-1"></i> Rekap
</a>
<a href="<?= route_to('admin.angket.edit', $angket['id']) ?>" class="btn btn-warning btn-sm">
    <i class="fas fa-edit mr-1"></i> Ubah Angket
</a>
<a href="<?= route_to('admin.angket') ?>" class="btn btn-secondary btn-sm">
    <i class="fas fa-arrow-left mr-1"></i> Kembali
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="alert alert-light border">
    <div class="row">
        <div class="col-md-8">
            <strong><?= esc($angket['judul']) ?></strong><br>
            <span class="small text-muted"><?= esc($angket['deskripsi'] ?: 'Tanpa deskripsi.') ?></span>
        </div>
        <div class="col-md-4 text-md-right">
            <span class="badge badge-primary"><?= esc(count($aspek)) ?> aspek</span>
            <span class="badge badge-info">Skor ideal <?= esc(number_format((float) $ideal, 0, ',', '.')) ?></span>
            <span class="badge badge-secondary"><?= esc($jumlahResponden) ?> responden</span>
        </div>
    </div>
</div>

<?php if ($terkunci) : ?>
    <div class="alert alert-warning">
        <i class="fas fa-lock mr-1"></i>
        Angket ini sudah memiliki responden. Aspek dan butir dikunci agar persentase kelayakan yang sudah dihitung tidak berubah.
    </div>
<?php endif; ?>

<?php if (! $terkunci) : ?>
    <div class="card card-outline card-success collapsed-card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-plus mr-1"></i> Tambah Aspek</h3>
            <div class="card-tools">
                <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-plus"></i></button>
            </div>
        </div>
        <div class="card-body">
            <form action="<?= route_to('admin.angket.aspek.save', $angket['id']) ?>" method="post">
                <?= csrf_field() ?>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="small">Nama Aspek <span class="text-danger">*</span></label>
                        <input type="text" name="nama_aspek" maxlength="150" class="form-control" required>
                    </div>
                    <div class="form-group col-md-2">
                        <label class="small">Urutan <span class="text-danger">*</span></label>
                        <input type="number" name="urutan" min="1" value="<?= esc(count($aspek) + 1) ?>" class="form-control" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label class="small">Deskripsi</label>
                        <input type="text" name="deskripsi" maxlength="500" class="form-control">
                    </div>
                </div>
                <button type="submit" class="btn btn-success btn-sm">
                    <i class="fas fa-save mr-1"></i> Simpan Aspek
                </button>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php if ($aspek === []) : ?>
    <div class="card">
        <div class="card-body">
            <?= view('components/empty_state', [
                'message' => 'Belum ada aspek pada angket ini. Tambahkan aspek terlebih dahulu sebelum menambahkan butir.',
                'icon'    => 'fas fa-layer-group',
            ]) ?>
        </div>
    </div>
<?php endif; ?>

<?php foreach ($aspek as $nomorAspek => $barisAspek) : ?>
    <?php
    $idealAspek = 0.0;

    foreach ($barisAspek['items'] as $butir) {
        $idealAspek += (float) $butir['skala_max'];
    }
    ?>
    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title">
                <?= $nomorAspek + 1 ?>. <?= esc($barisAspek['nama_aspek']) ?>
                <span class="badge badge-light ml-1"><?= esc(count($barisAspek['items'])) ?> butir</span>
                <span class="badge badge-light">ideal <?= esc(number_format($idealAspek, 0, ',', '.')) ?></span>
            </h3>
            <div class="card-tools">
                <?php if (! $terkunci) : ?>
                    <button type="button" class="btn btn-warning btn-sm" data-toggle="collapse"
                            data-target="#ubahAspek<?= (int) $barisAspek['id'] ?>">
                        <i class="fas fa-edit"></i>
                    </button>
                    <form action="<?= route_to('admin.angket.aspek.delete', $angket['id'], $barisAspek['id']) ?>" method="post" class="d-inline"
                          data-aksi="hapus" data-konfirmasi="<?= esc($barisAspek['nama_aspek']) ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-danger btn-sm" title="Hapus aspek">
                            <i class="fas fa-trash"></i>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <?php if (! $terkunci) : ?>
            <div id="ubahAspek<?= (int) $barisAspek['id'] ?>" class="collapse">
                <div class="card-body bg-light border-bottom">
                    <form action="<?= route_to('admin.angket.aspek.update', $angket['id'], $barisAspek['id']) ?>" method="post">
                        <?= csrf_field() ?>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label class="small">Nama Aspek <span class="text-danger">*</span></label>
                                <input type="text" name="nama_aspek" maxlength="150" class="form-control"
                                       value="<?= esc($barisAspek['nama_aspek']) ?>" required>
                            </div>
                            <div class="form-group col-md-2">
                                <label class="small">Urutan <span class="text-danger">*</span></label>
                                <input type="number" name="urutan" min="1" class="form-control"
                                       value="<?= esc($barisAspek['urutan']) ?>" required>
                            </div>
                            <div class="form-group col-md-4">
                                <label class="small">Deskripsi</label>
                                <input type="text" name="deskripsi" maxlength="500" class="form-control"
                                       value="<?= esc($barisAspek['deskripsi']) ?>">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-warning btn-sm">
                            <i class="fas fa-save mr-1"></i> Perbarui Aspek
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <div class="card-body">
            <?php if (! empty($barisAspek['deskripsi'])) : ?>
                <p class="text-muted small"><?= esc($barisAspek['deskripsi']) ?></p>
            <?php endif; ?>

            <?php if ($barisAspek['items'] === []) : ?>
                <div class="alert alert-light border mb-0">Belum ada butir pada aspek ini.</div>
            <?php else : ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm mb-0">
                        <thead>
                            <tr>
                                <th style="width: 60px;">No</th>
                                <th style="width: 80px;">Urutan</th>
                                <th>Pernyataan</th>
                                <th style="width: 110px;">Skala</th>
                                <th style="width: 90px;">Bobot</th>
                                <?php if (! $terkunci) : ?>
                                    <th style="width: 120px;" class="text-center">Aksi</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($barisAspek['items'] as $nomorButir => $butir) : ?>
                                <tr>
                                    <td><?= $nomorButir + 1 ?></td>
                                    <td><?= esc($butir['urutan']) ?></td>
                                    <td><?= esc($butir['pertanyaan']) ?></td>
                                    <td><?= esc($butir['skala_min']) ?> &ndash; <?= esc($butir['skala_max']) ?></td>
                                    <td><?= esc($butir['bobot']) ?></td>
                                    <?php if (! $terkunci) : ?>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-warning btn-sm" data-toggle="collapse"
                                                    data-target="#ubahButir<?= (int) $butir['id'] ?>" title="Ubah butir">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <form action="<?= route_to('admin.angket.butir.delete', $angket['id'], $butir['id']) ?>" method="post" class="d-inline"
                                                  data-aksi="hapus" data-konfirmasi="<?= esc(mb_substr($butir['pertanyaan'], 0, 60)) ?>">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-danger btn-sm" title="Hapus butir">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                                <?php if (! $terkunci) : ?>
                                    <tr id="ubahButir<?= (int) $butir['id'] ?>" class="collapse">
                                        <td colspan="6" class="bg-light">
                                            <form action="<?= route_to('admin.angket.butir.update', $angket['id'], $butir['id']) ?>" method="post">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="aspek_id" value="<?= (int) $barisAspek['id'] ?>">
                                                <div class="form-row">
                                                    <div class="form-group col-md-6">
                                                        <label class="small">Pernyataan <span class="text-danger">*</span></label>
                                                        <textarea name="pertanyaan" rows="2" maxlength="500" class="form-control" required><?= esc($butir['pertanyaan']) ?></textarea>
                                                    </div>
                                                    <div class="form-group col-6 col-md-1">
                                                        <label class="small">Min</label>
                                                        <input type="number" name="skala_min" min="1" max="5" class="form-control" value="<?= esc($butir['skala_min']) ?>" required>
                                                    </div>
                                                    <div class="form-group col-6 col-md-1">
                                                        <label class="small">Maks</label>
                                                        <input type="number" name="skala_max" min="1" max="5" class="form-control" value="<?= esc($butir['skala_max']) ?>" required>
                                                    </div>
                                                    <div class="form-group col-6 col-md-1">
                                                        <label class="small">Bobot</label>
                                                        <input type="number" name="bobot" min="0" step="0.01" class="form-control" value="<?= esc($butir['bobot']) ?>" required>
                                                    </div>
                                                    <div class="form-group col-6 col-md-1">
                                                        <label class="small">Urutan</label>
                                                        <input type="number" name="urutan" min="1" class="form-control" value="<?= esc($butir['urutan']) ?>" required>
                                                    </div>
                                                    <div class="form-group col-md-2 d-flex align-items-end">
                                                        <button type="submit" class="btn btn-warning btn-sm">
                                                            <i class="fas fa-save mr-1"></i> Perbarui
                                                        </button>
                                                    </div>
                                                </div>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <?php if (! $terkunci) : ?>
            <div class="card-footer">
                <form action="<?= route_to('admin.angket.butir.save', $angket['id']) ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aspek_id" value="<?= (int) $barisAspek['id'] ?>">
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label class="small">Butir Pernyataan Baru <span class="text-danger">*</span></label>
                            <textarea name="pertanyaan" rows="2" maxlength="500" class="form-control" required></textarea>
                        </div>
                        <div class="form-group col-4 col-md-1">
                            <label class="small">Min</label>
                            <input type="number" name="skala_min" min="1" max="5" value="1" class="form-control" required>
                        </div>
                        <div class="form-group col-4 col-md-1">
                            <label class="small">Maks</label>
                            <input type="number" name="skala_max" min="1" max="5" value="5" class="form-control" required>
                        </div>
                        <div class="form-group col-4 col-md-1">
                            <label class="small">Bobot</label>
                            <input type="number" name="bobot" min="0" step="0.01" value="1" class="form-control" required>
                        </div>
                        <div class="form-group col-6 col-md-1">
                            <label class="small">Urutan</label>
                            <input type="number" name="urutan" min="1" value="<?= esc(count($barisAspek['items']) + 1) ?>" class="form-control" required>
                        </div>
                        <div class="form-group col-6 col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-success btn-sm">
                                <i class="fas fa-plus mr-1"></i> Tambah Butir
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>
<?php endforeach; ?>
<?= $this->endSection() ?>
