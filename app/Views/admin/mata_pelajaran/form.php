<?php
/**
 * Formulir mata pelajaran.
 *
 * @var string     $pageTitle
 * @var array|null $mapel
 */
$nilai = fn (string $kolom, $cadangan = '') => old($kolom, $mapel[$kolom] ?? $cadangan);
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
<?= esc($pageTitle) ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-body">
        <form action="<?= $mapel === null ? route_to('admin.mata_pelajaran.save') : route_to('admin.mata_pelajaran.update', $mapel['id']) ?>" method="post">
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="kode">Kode Mata Pelajaran <span class="required-mark">*</span></label>
                <input type="text" class="form-control" id="kode" name="kode" maxlength="20"
                       value="<?= esc($nilai('kode')) ?>" placeholder="Contoh: MAT" required>
            </div>

            <div class="form-group">
                <label for="nama">Nama Mata Pelajaran <span class="required-mark">*</span></label>
                <input type="text" class="form-control" id="nama" name="nama" maxlength="100"
                       value="<?= esc($nilai('nama')) ?>" placeholder="Contoh: Matematika" required>
            </div>

            <div class="form-group">
                <label for="deskripsi">Deskripsi</label>
                <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3" maxlength="500"><?= esc($nilai('deskripsi')) ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save mr-1"></i> Simpan
            </button>
            <a href="<?= route_to('admin.mata_pelajaran') ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left mr-1"></i> Kembali
            </a>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
