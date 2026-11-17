<?php
/**
 * Formulir KKTP.
 *
 * @var string     $pageTitle
 * @var array|null $kktp
 * @var array      $mapel
 * @var array      $kelas
 * @var array      $tahunAjaran
 */
$terpilih = fn (string $kolom) => (string) old($kolom, $kktp[$kolom] ?? '');
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
<?= esc($pageTitle) ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-body">
        <form action="<?= $kktp === null ? route_to('admin.kktp.save') : route_to('admin.kktp.update', $kktp['id']) ?>" method="post">
            <?= csrf_field() ?>

            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="mapel_id">Mata Pelajaran <span class="required-mark">*</span></label>
                    <select class="form-control select2" id="mapel_id" name="mapel_id" required>
                        <option value="">-- Pilih Mata Pelajaran --</option>
                        <?php foreach ($mapel as $item) : ?>
                            <option value="<?= esc($item['id']) ?>" <?= $terpilih('mapel_id') === (string) $item['id'] ? 'selected' : '' ?>>
                                <?= esc($item['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group col-md-3">
                    <label for="kelas_id">Kelas <span class="required-mark">*</span></label>
                    <select class="form-control select2" id="kelas_id" name="kelas_id" required>
                        <option value="">-- Pilih --</option>
                        <?php foreach ($kelas as $item) : ?>
                            <option value="<?= esc($item['id']) ?>" <?= $terpilih('kelas_id') === (string) $item['id'] ? 'selected' : '' ?>>
                                Kelas <?= esc($item['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group col-md-3">
                    <label for="tahun_ajaran_id">Tahun Ajaran <span class="required-mark">*</span></label>
                    <select class="form-control select2" id="tahun_ajaran_id" name="tahun_ajaran_id" required>
                        <option value="">-- Pilih --</option>
                        <?php foreach ($tahunAjaran as $item) : ?>
                            <option value="<?= esc($item['id']) ?>" <?= $terpilih('tahun_ajaran_id') === (string) $item['id'] ? 'selected' : '' ?>>
                                <?= esc($item['tahun']) ?> sem <?= esc($item['semester']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="kode">Kode KKTP <span class="required-mark">*</span></label>
                <input type="text" class="form-control" id="kode" name="kode" maxlength="30"
                       value="<?= esc($terpilih('kode')) ?>" placeholder="Contoh: KKTP-01" required>
            </div>

            <div class="form-group">
                <label for="deskripsi">Rumusan KKTP <span class="required-mark">*</span></label>
                <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3" maxlength="1000" required><?= esc($terpilih('deskripsi')) ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="skor_maks">Skor Maksimum <span class="required-mark">*</span></label>
                    <input type="number" step="0.01" min="0" class="form-control" id="skor_maks" name="skor_maks"
                           value="<?= esc(old('skor_maks', $kktp['skor_maks'] ?? '100')) ?>" required>
                </div>

                <div class="form-group col-md-4">
                    <label for="bobot">Bobot <span class="required-mark">*</span></label>
                    <input type="number" step="0.01" min="0" class="form-control" id="bobot" name="bobot"
                           value="<?= esc(old('bobot', $kktp['bobot'] ?? '1')) ?>" required>
                </div>

                <div class="form-group col-md-4">
                    <label for="nilai_kkm">Nilai Ketuntasan (KKM) <span class="required-mark">*</span></label>
                    <input type="number" step="0.01" min="0" max="100" class="form-control" id="nilai_kkm" name="nilai_kkm"
                           value="<?= esc(old('nilai_kkm', $kktp['nilai_kkm'] ?? '75')) ?>" required>
                    <small class="form-text text-muted">Nilai minimum post-test untuk dinyatakan tuntas.</small>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save mr-1"></i> Simpan
            </button>
            <a href="<?= route_to('admin.kktp') ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left mr-1"></i> Kembali
            </a>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    $(function () {
        $('.select2').each(function () {
            eBelajar.select2($(this));
        });
    });
</script>
<?= $this->endSection() ?>
