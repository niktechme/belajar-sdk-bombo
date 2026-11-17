<?php
/**
 * Formulir data pengampu.
 *
 * @var string     $pageTitle
 * @var array|null $pengampu
 * @var array      $guru
 * @var array      $mapel
 * @var array      $kelas
 * @var array      $tahunAjaran
 */
$terpilih = fn (string $kolom) => (string) old($kolom, $pengampu[$kolom] ?? '');
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
<?= esc($pageTitle) ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-body">
        <form action="<?= $pengampu === null ? route_to('admin.pengampu.save') : route_to('admin.pengampu.update', $pengampu['id']) ?>" method="post">
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="guru_id">Guru <span class="required-mark">*</span></label>
                <select class="form-control select2" id="guru_id" name="guru_id" required>
                    <option value="">-- Pilih Guru --</option>
                    <?php foreach ($guru as $item) : ?>
                        <option value="<?= esc($item['id']) ?>" <?= $terpilih('guru_id') === (string) $item['id'] ? 'selected' : '' ?>>
                            <?= esc($item['nama_lengkap']) ?> <?= $item['nip'] !== null && $item['nip'] !== '' ? '(' . esc($item['nip']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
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

            <div class="form-group">
                <label for="kelas_id">Kelas <span class="required-mark">*</span></label>
                <select class="form-control select2" id="kelas_id" name="kelas_id" required>
                    <option value="">-- Pilih Kelas --</option>
                    <?php foreach ($kelas as $item) : ?>
                        <option value="<?= esc($item['id']) ?>" <?= $terpilih('kelas_id') === (string) $item['id'] ? 'selected' : '' ?>>
                            Kelas <?= esc($item['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="tahun_ajaran_id">Tahun Ajaran <span class="required-mark">*</span></label>
                <select class="form-control select2" id="tahun_ajaran_id" name="tahun_ajaran_id" required>
                    <option value="">-- Pilih Tahun Ajaran --</option>
                    <?php foreach ($tahunAjaran as $item) : ?>
                        <option value="<?= esc($item['id']) ?>" <?= $terpilih('tahun_ajaran_id') === (string) $item['id'] ? 'selected' : '' ?>>
                            <?= esc($item['tahun']) ?> semester <?= esc($item['semester']) ?>
                            <?= (int) $item['is_active'] === 1 ? '(aktif)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save mr-1"></i> Simpan
            </button>
            <a href="<?= route_to('admin.pengampu') ?>" class="btn btn-secondary">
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
