<?php
/**
 * Pengaturan aplikasi (Modul I).
 *
 * @var string $pageTitle
 * @var array  $pengaturan
 * @var array  $kategori
 */
$tabAktif    = session()->getFlashdata('tab_aktif') ?: 'profil';
$logo        = (string) ($pengaturan['logo'] ?? '');
$logoKustom  = $logo !== '' && is_file(FCPATH . $logo);
$logoUrl     = app_logo_url();
$nilai    = fn (string $kolom, string $bawaan = '') => (string) old($kolom, $pengaturan[$kolom] ?? $bawaan);
$peran    = [
    'admin'   => 'Administrator',
    'guru'    => 'Guru',
    'siswa'   => 'Siswa',
    'penilai' => 'Penilai',
];
$batasiAkses = (string) old('batasi_akses_siswa_kelas', (string) ($pengaturan['batasi_akses_siswa_kelas'] ?? '1')) === '1';
$tingkatLama = old('tingkat_kelas_akses_siswa');
$tingkatIzin = is_array($tingkatLama)
    ? array_map('intval', $tingkatLama)
    : \App\Models\PengaturanModel::uraiTingkatKelas((string) ($pengaturan['tingkat_kelas_akses_siswa'] ?? '5,6'));
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Pengaturan Aplikasi
<?= $this->endSection() ?>

<?= $this->section('subtitle') ?>
<div class="small text-muted">Profil sekolah, aturan nilai, kebijakan kata sandi, akses siswa berdasarkan kelas, dan kategori kelayakan.</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header p-0 border-bottom-0">
        <ul class="nav nav-tabs" id="tabPengaturan" role="tablist">
            <li class="nav-item">
                <a class="nav-link <?= $tabAktif === 'profil' ? 'active' : '' ?>" id="tab-profil-link"
                   data-toggle="tab" href="#tab-profil" role="tab">
                    <i class="fas fa-school mr-1"></i> Profil Sekolah
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $tabAktif === 'nilai' ? 'active' : '' ?>" id="tab-nilai-link"
                   data-toggle="tab" href="#tab-nilai" role="tab">
                    <i class="fas fa-sliders-h mr-1"></i> Nilai &amp; Kata Sandi
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $tabAktif === 'kategori' ? 'active' : '' ?>" id="tab-kategori-link"
                   data-toggle="tab" href="#tab-kategori" role="tab">
                    <i class="fas fa-layer-group mr-1"></i> Kategori Kelayakan
                </a>
            </li>
        </ul>
    </div>
    <div class="card-body">
        <div class="tab-content">
            <!-- ================= PROFIL SEKOLAH ================= -->
            <div class="tab-pane fade <?= $tabAktif === 'profil' ? 'show active' : '' ?>" id="tab-profil" role="tabpanel">
                <form action="<?= route_to('admin.pengaturan.profil') ?>" method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>

                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label for="nama_sekolah">Nama Sekolah <span class="required-mark">*</span></label>
                                <input type="text" class="form-control" id="nama_sekolah" name="nama_sekolah"
                                       maxlength="150" value="<?= esc($nilai('nama_sekolah')) ?>" required>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="npsn">NPSN</label>
                                    <input type="text" class="form-control" id="npsn" name="npsn"
                                           maxlength="20" value="<?= esc($nilai('npsn')) ?>">
                                </div>
                                <div class="form-group col-md-6">
                                    <label for="telepon">Telepon</label>
                                    <input type="text" class="form-control" id="telepon" name="telepon"
                                           maxlength="30" value="<?= esc($nilai('telepon')) ?>">
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="email">Email</label>
                                    <input type="email" class="form-control" id="email" name="email"
                                           maxlength="100" value="<?= esc($nilai('email')) ?>">
                                </div>
                                <div class="form-group col-md-6">
                                    <label for="website">Website</label>
                                    <input type="text" class="form-control" id="website" name="website"
                                           maxlength="150" value="<?= esc($nilai('website')) ?>">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="alamat">Alamat</label>
                                <textarea class="form-control" id="alamat" name="alamat" rows="3"
                                          maxlength="1000"><?= esc($nilai('alamat')) ?></textarea>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="nama_kepala_sekolah">Nama Kepala Sekolah</label>
                                    <input type="text" class="form-control" id="nama_kepala_sekolah" name="nama_kepala_sekolah"
                                           maxlength="100" value="<?= esc($nilai('nama_kepala_sekolah')) ?>">
                                </div>
                                <div class="form-group col-md-6">
                                    <label for="nip_kepala_sekolah">NIP Kepala Sekolah</label>
                                    <input type="text" class="form-control" id="nip_kepala_sekolah" name="nip_kepala_sekolah"
                                           maxlength="30" value="<?= esc($nilai('nip_kepala_sekolah')) ?>">
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="logo">Logo Sekolah</label>
                                <div class="border rounded p-3 text-center mb-2 bg-light">
                                    <img src="<?= esc($logoUrl, 'attr') ?>" alt="Logo sekolah" class="img-fluid"
                                         style="max-height: 160px;">
                                    <?php if (! $logoKustom) : ?>
                                        <div class="small text-muted mt-2">Logo bawaan aplikasi</div>
                                    <?php endif; ?>
                                </div>
                                <div class="custom-file">
                                    <input type="file" class="custom-file-input" id="logo" name="logo"
                                           accept="image/jpeg,image/png,image/webp">
                                    <label class="custom-file-label" for="logo">Pilih berkas...</label>
                                </div>
                                <small class="form-text text-muted">
                                    JPG, PNG, atau WEBP maksimal 2 MB. Unggah logo resmi sekolah di sini;
                                    logo dipakai pada landing page dan halaman masuk. Selama belum
                                    diunggah, logo bawaan aplikasi dipakai.
                                </small>

                                <?php if ($logo !== '') : ?>
                                    <div class="form-check mt-2">
                                        <input type="checkbox" class="form-check-input" id="hapus_logo" name="hapus_logo" value="1">
                                        <label class="form-check-label" for="hapus_logo">Hapus logo saat menyimpan</label>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save mr-1"></i> Simpan Profil
                    </button>
                </form>
            </div>

            <!-- ================= NILAI & KATA SANDI ================= -->
            <div class="tab-pane fade <?= $tabAktif === 'nilai' ? 'show active' : '' ?>" id="tab-nilai" role="tabpanel">
                <form action="<?= route_to('admin.pengaturan.nilai') ?>" method="post">
                    <?= csrf_field() ?>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="card card-outline card-info">
                                <div class="card-header"><h3 class="card-title">Aturan Pemilihan Nilai</h3></div>
                                <div class="card-body">
                                    <div class="form-group">
                                        <label for="pilih_nilai_pre">Nilai Pre-Test</label>
                                        <select class="form-control" id="pilih_nilai_pre" name="pilih_nilai_pre" required>
                                            <option value="pertama" <?= $nilai('pilih_nilai_pre', 'pertama') === 'pertama' ? 'selected' : '' ?>>Percobaan pertama</option>
                                            <option value="tertinggi" <?= $nilai('pilih_nilai_pre', 'pertama') === 'tertinggi' ? 'selected' : '' ?>>Nilai tertinggi</option>
                                        </select>
                                        <small class="form-text text-muted">Nilai pre-test yang dipakai pada laporan efektivitas.</small>
                                    </div>

                                    <div class="form-group mb-0">
                                        <label for="pilih_nilai_post">Nilai Post-Test</label>
                                        <select class="form-control" id="pilih_nilai_post" name="pilih_nilai_post" required>
                                            <option value="pertama" <?= $nilai('pilih_nilai_post', 'tertinggi') === 'pertama' ? 'selected' : '' ?>>Percobaan pertama</option>
                                            <option value="tertinggi" <?= $nilai('pilih_nilai_post', 'tertinggi') === 'tertinggi' ? 'selected' : '' ?>>Nilai tertinggi</option>
                                        </select>
                                        <small class="form-text text-muted">Nilai post-test yang dipakai pada laporan efektivitas.</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="card card-outline card-warning">
                                <div class="card-header"><h3 class="card-title">Paksa Ganti Kata Sandi</h3></div>
                                <div class="card-body">
                                    <p class="text-muted small">Akun baru atau akun yang kata sandinya diatur ulang wajib mengganti kata sandi saat login berikutnya.</p>

                                    <?php foreach ($peran as $kunci => $label) :
                                        $namaKolom = 'wajib_ganti_sandi_' . $kunci;
                                        $aktif     = (string) old($namaKolom, $pengaturan[$namaKolom] ?? ($kunci === 'siswa' ? '0' : '1')) === '1';
                                        ?>
                                        <div class="custom-control custom-switch mb-2">
                                            <input type="hidden" name="<?= esc($namaKolom) ?>" value="0">
                                            <input type="checkbox" class="custom-control-input" id="<?= esc($namaKolom) ?>"
                                                   name="<?= esc($namaKolom) ?>" value="1" <?= $aktif ? 'checked' : '' ?>>
                                            <label class="custom-control-label" for="<?= esc($namaKolom) ?>"><?= esc($label) ?></label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mt-3">
                        <div class="col-12">
                            <div class="card card-outline card-success">
                                <div class="card-header"><h3 class="card-title">Akses Siswa Berdasarkan Kelas</h3></div>
                                <div class="card-body">
                                    <div class="custom-control custom-switch mb-2">
                                        <input type="hidden" name="batasi_akses_siswa_kelas" value="0">
                                        <input type="checkbox" class="custom-control-input" id="batasi_akses_siswa_kelas"
                                               name="batasi_akses_siswa_kelas" value="1" <?= $batasiAkses ? 'checked' : '' ?>>
                                        <label class="custom-control-label" for="batasi_akses_siswa_kelas">Batasi akses siswa berdasarkan tingkat kelas</label>
                                    </div>
                                    <p class="text-muted small mb-2">
                                        Hanya siswa pada tingkat kelas terpilih yang dapat masuk ke aplikasi. Akun demo tidak dibatasi.
                                        Bila batasan dinonaktifkan, seluruh siswa dapat masuk seperti sebelumnya.
                                    </p>
                                    <label>Tingkat kelas yang diizinkan</label>
                                    <div>
                                        <?php for ($tingkat = 1; $tingkat <= 6; $tingkat++) : ?>
                                            <div class="custom-control custom-checkbox custom-control-inline">
                                                <input type="checkbox" class="custom-control-input" id="tingkat_kelas_akses_siswa_<?= $tingkat ?>"
                                                       name="tingkat_kelas_akses_siswa[]" value="<?= $tingkat ?>"
                                                       <?= in_array($tingkat, $tingkatIzin, true) ? 'checked' : '' ?>>
                                                <label class="custom-control-label" for="tingkat_kelas_akses_siswa_<?= $tingkat ?>">Kelas <?= $tingkat ?></label>
                                            </div>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save mr-1"></i> Simpan Aturan
                    </button>
                </form>
            </div>

            <!-- ================= KATEGORI KELAYAKAN ================= -->
            <div class="tab-pane fade <?= $tabAktif === 'kategori' ? 'show active' : '' ?>" id="tab-kategori" role="tabpanel">
                <div class="row">
                    <div class="col-lg-4">
                        <div class="card card-outline card-success">
                            <div class="card-header"><h3 class="card-title">Tambah Kategori</h3></div>
                            <div class="card-body">
                                <form action="<?= route_to('admin.pengaturan.kategori.save') ?>" method="post">
                                    <?= csrf_field() ?>

                                    <div class="form-group">
                                        <label for="nama">Nama Kategori <span class="required-mark">*</span></label>
                                        <input type="text" class="form-control" id="nama" name="nama" maxlength="50"
                                               value="<?= esc(old('nama')) ?>" placeholder="Contoh: Sangat Layak" required>
                                    </div>

                                    <div class="form-row">
                                        <div class="form-group col-6">
                                            <label for="min_persentase">Batas Bawah <span class="required-mark">*</span></label>
                                            <input type="number" step="0.01" min="0" max="100" class="form-control"
                                                   id="min_persentase" name="min_persentase" value="<?= esc(old('min_persentase')) ?>" required>
                                        </div>
                                        <div class="form-group col-6">
                                            <label for="max_persentase">Batas Atas <span class="required-mark">*</span></label>
                                            <input type="number" step="0.01" min="0" max="100" class="form-control"
                                                   id="max_persentase" name="max_persentase" value="<?= esc(old('max_persentase')) ?>" required>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label for="keterangan">Keterangan</label>
                                        <input type="text" class="form-control" id="keterangan" name="keterangan"
                                               maxlength="150" value="<?= esc(old('keterangan')) ?>">
                                    </div>

                                    <button type="submit" class="btn btn-success">
                                        <i class="fas fa-plus mr-1"></i> Tambah Kategori
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-8">
                        <div class="card card-outline card-primary">
                            <div class="card-header"><h3 class="card-title">Daftar Kategori</h3></div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped mb-0">
                                        <thead>
                                            <tr>
                                                <th style="width: 60px;">No</th>
                                                <th>Kategori</th>
                                                <th>Rentang</th>
                                                <th>Keterangan</th>
                                                <th class="text-center" style="width: 140px;">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if ($kategori === []) : ?>
                                                <tr><td colspan="5" class="text-center text-muted">Belum ada kategori.</td></tr>
                                            <?php endif; ?>
                                            <?php foreach ($kategori as $no => $item) : ?>
                                                <tr>
                                                    <td><?= $no + 1 ?></td>
                                                    <td><strong><?= esc($item['nama']) ?></strong></td>
                                                    <td>
                                                        <?= esc(number_format((float) $item['min_persentase'], 2, ',', '.')) ?>%
                                                        &ndash;
                                                        <?= esc(number_format((float) $item['max_persentase'], 2, ',', '.')) ?>%
                                                    </td>
                                                    <td><small><?= esc($item['keterangan'] ?? '-') ?></small></td>
                                                    <td class="text-center">
                                                        <button type="button" class="btn btn-warning btn-sm" data-toggle="modal"
                                                                data-target="#modalKategori<?= (int) $item['id'] ?>" title="Ubah">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <form action="<?= route_to('admin.pengaturan.kategori.delete', $item['id']) ?>"
                                                              method="post" class="d-inline" data-aksi="hapus"
                                                              data-konfirmasi="kategori <?= esc($item['nama']) ?>">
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
                            </div>
                        </div>
                    </div>
                </div>

                <?php foreach ($kategori as $item) : ?>
                    <div class="modal fade" id="modalKategori<?= (int) $item['id'] ?>" tabindex="-1" role="dialog"
                         aria-labelledby="modalKategoriLabel<?= (int) $item['id'] ?>" aria-hidden="true">
                        <div class="modal-dialog" role="document">
                            <form action="<?= route_to('admin.pengaturan.kategori.update', $item['id']) ?>" method="post">
                                <?= csrf_field() ?>
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="modalKategoriLabel<?= (int) $item['id'] ?>">Ubah Kategori</h5>
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="form-group">
                                            <label>Nama Kategori <span class="required-mark">*</span></label>
                                            <input type="text" class="form-control" name="nama" maxlength="50"
                                                   value="<?= esc($item['nama']) ?>" required>
                                        </div>
                                        <div class="form-row">
                                            <div class="form-group col-6">
                                                <label>Batas Bawah <span class="required-mark">*</span></label>
                                                <input type="number" step="0.01" min="0" max="100" class="form-control"
                                                       name="min_persentase" value="<?= esc($item['min_persentase']) ?>" required>
                                            </div>
                                            <div class="form-group col-6">
                                                <label>Batas Atas <span class="required-mark">*</span></label>
                                                <input type="number" step="0.01" min="0" max="100" class="form-control"
                                                       name="max_persentase" value="<?= esc($item['max_persentase']) ?>" required>
                                            </div>
                                        </div>
                                        <div class="form-group mb-0">
                                            <label>Keterangan</label>
                                            <input type="text" class="form-control" name="keterangan" maxlength="150"
                                                   value="<?= esc($item['keterangan'] ?? '') ?>">
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save mr-1"></i> Simpan
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    $(function () {
        // Tampilkan nama berkas logo yang dipilih.
        $('.custom-file-input').on('change', function () {
            var nama = this.files && this.files.length ? this.files[0].name : 'Pilih berkas...';
            $(this).next('.custom-file-label').text(nama);
        });
    });
</script>
<?= $this->endSection() ?>
