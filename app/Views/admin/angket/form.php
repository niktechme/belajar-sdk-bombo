<?php
/**
 * Formulir tambah/ubah instrumen angket.
 *
 * @var string     $pageTitle
 * @var array|null $angket
 */
$kelompok = [
    'ahli_materi' => 'Ahli Materi',
    'ahli_media'  => 'Ahli Media',
    'guru'        => 'Guru',
    'siswa'       => 'Siswa',
];
$status = [
    'draft'   => 'Draf',
    'aktif'   => 'Aktif',
    'selesai' => 'Selesai',
];

$data = static function (string $kunci, $bawaan = '') use ($angket) {
    return old($kunci, $angket[$kunci] ?? $bawaan);
};
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
<?= esc($pageTitle) ?>
<?= $this->endSection() ?>

<?= $this->section('subtitle') ?>
<div class="small text-muted">Tentukan identitas instrumen, kelompok responden, dan statusnya.</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row">
    <div class="col-12 col-lg-8">
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title"><?= esc($pageTitle) ?></h3>
            </div>
            <form action="<?= $angket === null ? route_to('admin.angket.save') : route_to('admin.angket.update', $angket['id']) ?>" method="post">
                <?= csrf_field() ?>
                <div class="card-body">
                    <div class="form-group">
                        <label for="kode">Kode Angket <span class="text-danger">*</span></label>
                        <input type="text" id="kode" name="kode" maxlength="30" class="form-control"
                               value="<?= esc($data('kode')) ?>" placeholder="Contoh: AM-01" required>
                        <small class="form-text text-muted">Kode unik untuk membedakan instrumen, maksimal 30 karakter.</small>
                    </div>

                    <div class="form-group">
                        <label for="judul">Judul Angket <span class="text-danger">*</span></label>
                        <input type="text" id="judul" name="judul" maxlength="200" class="form-control"
                               value="<?= esc($data('judul')) ?>" placeholder="Contoh: Angket Validasi Ahli Materi" required>
                    </div>

                    <div class="form-group">
                        <label for="deskripsi">Deskripsi</label>
                        <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="1000" class="form-control"
                                  placeholder="Tujuan dan cakupan instrumen"><?= esc($data('deskripsi')) ?></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="kelompok_responden">Kelompok Responden <span class="text-danger">*</span></label>
                                <select id="kelompok_responden" name="kelompok_responden" class="form-control" required>
                                    <option value="">Pilih kelompok</option>
                                    <?php foreach ($kelompok as $nilai => $label) : ?>
                                        <option value="<?= esc($nilai) ?>" <?= $data('kelompok_responden') === $nilai ? 'selected' : '' ?>>
                                            <?= esc($label) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="form-text text-muted">Hanya ahli materi dan ahli media yang mengisi melalui akun penilai.</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="status">Status <span class="text-danger">*</span></label>
                                <select id="status" name="status" class="form-control" required>
                                    <?php foreach ($status as $nilai => $label) : ?>
                                        <option value="<?= esc($nilai) ?>" <?= $data('status', 'draft') === $nilai ? 'selected' : '' ?>>
                                            <?= esc($label) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="form-text text-muted">Angket hanya dapat diisi saat berstatus aktif.</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save mr-1"></i> Simpan
                    </button>
                    <a href="<?= route_to('admin.angket') ?>" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
