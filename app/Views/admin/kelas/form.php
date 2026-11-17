<?php
/**
 * Formulir kelas.
 *
 * @var string     $pageTitle
 * @var array|null $kelas
 */
$nilai = fn (string $kolom, $cadangan = '') => old($kolom, $kelas[$kolom] ?? $cadangan);
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
<?= esc($pageTitle) ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-body">
        <form action="<?= $kelas === null ? route_to('admin.kelas.save') : route_to('admin.kelas.update', $kelas['id']) ?>" method="post">
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="nama">Nama Kelas <span class="required-mark">*</span></label>
                <input type="text" class="form-control" id="nama" name="nama" maxlength="20"
                       value="<?= esc($nilai('nama')) ?>" placeholder="Contoh: 1" required>
                <small class="form-text text-muted">Isi dengan angka 1 sampai 6.</small>
            </div>

            <div class="form-group">
                <label for="tingkat">Tingkat</label>
                <input type="text" class="form-control" id="tingkat" name="tingkat" maxlength="20"
                       value="<?= esc($nilai('tingkat')) ?>" placeholder="Contoh: Kelas 1">
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save mr-1"></i> Simpan
            </button>
            <a href="<?= route_to('admin.kelas') ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left mr-1"></i> Kembali
            </a>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
