<?php
/**
 * Formulir pengisian angket oleh penilai.
 *
 * @var string $pageTitle
 * @var array  $angket
 * @var array  $aspek
 * @var float  $ideal
 * @var string $nama
 * @var string $dasarRoute
 */
$dasarRoute = $dasarRoute ?? 'penilai.angket';
$labelSkor = [
    1 => 'Sangat Tidak Setuju',
    2 => 'Tidak Setuju',
    3 => 'Cukup',
    4 => 'Setuju',
    5 => 'Sangat Setuju',
];
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Isi Angket Kelayakan
<?= $this->endSection() ?>

<?= $this->section('subtitle') ?>
<div class="small text-muted">
    <?= esc($angket['kode']) ?> &mdash; <?= esc($angket['judul']) ?>
    (<?= esc(\App\Services\KelayakanService::LABEL_KELOMPOK[$angket['kelompok_responden']] ?? $angket['kelompok_responden']) ?>)
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="alert alert-info">
    <i class="fas fa-info-circle mr-1"></i>
    Berikan penilaian sesuai kondisi sebenarnya. Skor ideal angket ini adalah
    <strong><?= esc(number_format((float) $ideal, 0, ',', '.')) ?></strong>.
    Jawaban yang sudah dikirim tidak dapat diubah.
</div>

<form action="<?= route_to($dasarRoute . '.simpan', $angket['id']) ?>" method="post" id="formAngket">
    <?= csrf_field() ?>

    <div class="card card-outline card-primary">
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="nama_responden">Nama Responden</label>
                        <input type="text" id="nama_responden" name="nama_responden" maxlength="150" class="form-control"
                               value="<?= esc(old('nama_responden', $nama)) ?>">
                    </div>
                </div>
                <div class="col-md-6 d-flex align-items-center">
                    <div class="custom-control custom-checkbox mt-md-3">
                        <input type="checkbox" id="is_anonim" name="is_anonim" value="1" class="custom-control-input"
                               <?= old('is_anonim') === '1' ? 'checked' : '' ?>>
                        <label for="is_anonim" class="custom-control-label">Sembunyikan nama saya pada rekap (anonim)</label>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php foreach ($aspek as $nomorAspek => $barisAspek) : ?>
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title"><?= $nomorAspek + 1 ?>. <?= esc($barisAspek['nama_aspek']) ?></h3>
            </div>
            <div class="card-body">
                <?php if (! empty($barisAspek['deskripsi'])) : ?>
                    <p class="text-muted small"><?= esc($barisAspek['deskripsi']) ?></p>
                <?php endif; ?>

                <?php if ($barisAspek['items'] === []) : ?>
                    <div class="alert alert-light border mb-0">Belum ada butir pada aspek ini.</div>
                <?php else : ?>
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 45px;">No</th>
                                    <th>Pernyataan</th>
                                    <?php for ($skor = 1; $skor <= 5; $skor++) : ?>
                                        <th class="text-center" style="width: 90px;">
                                            <div class="font-weight-bold"><?= $skor ?></div>
                                            <div class="small text-muted font-weight-normal"><?= esc($labelSkor[$skor] ?? '') ?></div>
                                        </th>
                                    <?php endfor; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($barisAspek['items'] as $nomorButir => $butir) : ?>
                                    <?php
                                    $itemId  = (int) $butir['id'];
                                    $dipilih = old('skor.' . $itemId);
                                    ?>
                                    <tr>
                                        <td><?= $nomorButir + 1 ?></td>
                                        <td><?= esc($butir['pertanyaan']) ?></td>
                                        <?php for ($skor = (int) $butir['skala_min']; $skor <= (int) $butir['skala_max']; $skor++) : ?>
                                            <td class="text-center">
                                                <div class="custom-control custom-radio d-inline-block">
                                                    <input type="radio" id="skor<?= $itemId ?>-<?= $skor ?>"
                                                           name="skor[<?= $itemId ?>]" value="<?= $skor ?>"
                                                           class="custom-control-input"
                                                           <?= (string) $dipilih === (string) $skor ? 'checked' : '' ?> required>
                                                    <label for="skor<?= $itemId ?>-<?= $skor ?>" class="custom-control-label">&nbsp;</label>
                                                </div>
                                            </td>
                                        <?php endfor; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <div class="card card-outline card-secondary">
        <div class="card-header">
            <h3 class="card-title">Saran dan Masukan</h3>
        </div>
        <div class="card-body">
            <textarea name="saran" rows="4" maxlength="1000" class="form-control"
                      placeholder="Tuliskan saran perbaikan atau masukan untuk pengembang (opsional)."><?= esc(old('saran')) ?></textarea>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-paper-plane mr-1"></i> Kirim Jawaban
            </button>
            <a href="<?= route_to($dasarRoute) ?>" class="btn btn-secondary">Batal</a>
        </div>
    </div>
</form>
<?= $this->endSection() ?>
