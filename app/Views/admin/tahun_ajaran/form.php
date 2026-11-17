<?php
/**
 * Formulir tahun ajaran.
 *
 * @var string     $pageTitle
 * @var array|null $tahunAjaran
 */
$nilai = fn (string $kolom, $cadangan = '') => old($kolom, $tahunAjaran[$kolom] ?? $cadangan);
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
<?= esc($pageTitle) ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-body">
        <form action="<?= $tahunAjaran === null ? route_to('admin.tahun_ajaran.save') : route_to('admin.tahun_ajaran.update', $tahunAjaran['id']) ?>" method="post">
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="tahun">Tahun Ajaran <span class="required-mark">*</span></label>
                <input type="text" class="form-control" id="tahun" name="tahun" maxlength="20"
                       value="<?= esc($nilai('tahun')) ?>" placeholder="Contoh: 2025/2026" required>
                <small class="form-text text-muted">Tuliskan format Tahun/Tahun, contoh 2025/2026.</small>
            </div>

            <div class="form-group">
                <label for="semester">Semester <span class="required-mark">*</span></label>
                <select class="form-control" id="semester" name="semester" required>
                    <option value="1" <?= old('semester', $nilai('semester', '1')) === '1' ? 'selected' : '' ?>>Semester 1 (Ganjil)</option>
                    <option value="2" <?= old('semester', $nilai('semester', '1')) === '2' ? 'selected' : '' ?>>Semester 2 (Genap)</option>
                </select>
            </div>

            <div class="form-group">
                <label for="is_active">Status Aktif</label>
                <select class="form-control" id="is_active" name="is_active">
                    <option value="0" <?= old('is_active', $nilai('is_active', '0')) === '0' ? 'selected' : '' ?>>Tidak Aktif</option>
                    <option value="1" <?= old('is_active', $nilai('is_active', '0')) === '1' ? 'selected' : '' ?>>Aktif</option>
                </select>
                <small class="form-text text-muted">Mengaktifkan satu tahun ajaran akan menonaktifkan tahun ajaran lain.</small>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save mr-1"></i> Simpan
            </button>
            <a href="<?= route_to('admin.tahun_ajaran') ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left mr-1"></i> Kembali
            </a>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
