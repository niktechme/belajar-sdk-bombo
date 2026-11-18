<?php
/**
 * Impor data guru dari berkas Excel.
 *
 * @var string      $pageTitle
 * @var array|null  $hasil
 * @var array       $kolom
 */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
<?= esc($pageTitle) ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">Unggah Berkas Excel</h3>
    </div>
    <div class="card-body">
        <form action="<?= route_to('admin.guru.prosesImport') ?>" method="post" enctype="multipart/form-data" data-overlay-batas="120">
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="berkas">Berkas Excel (.xlsx) <span class="required-mark">*</span></label>
                <input type="file" class="form-control-file" id="berkas" name="berkas" accept=".xlsx" required>
                <small class="form-text text-muted">
                    Gunakan berkas templat agar nama kolom sesuai. Unduh templat:
                    <a href="<?= route_to('admin.guru.template') ?>" class="ml-1">
                        <i class="fas fa-download mr-1"></i>Unduh Templat Excel
                    </a>
                </small>
            </div>

            <button type="submit" class="btn btn-success">
                <i class="fas fa-upload mr-1"></i> Impor Sekarang
            </button>
            <a href="<?= route_to('admin.guru') ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left mr-1"></i> Kembali
            </a>
        </form>

        <hr>

        <h4 class="mb-2">Kolom yang harus tersedia pada berkas Excel</h4>
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0">
                <thead>
                    <tr>
                        <th>Kolom pada Berkas</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($kolom as $judul => $nama) : ?>
                        <tr>
                            <td><code><?= esc($nama) ?></code></td>
                            <td>
                                <?php
                                $keterangan = match ($judul) {
                                    'nip'           => 'Nomor Induk Pegawai (boleh dikosongkan, tetapi harus unik bila diisi).',
                                    'nik'           => 'Nomor Induk Kependudukan (boleh dikosongkan).',
                                    'nama_lengkap'  => 'Nama lengkap guru (wajib diisi).',
                                    'jenis_kelamin' => 'L atau P (wajib diisi).',
                                    'tempat_lahir'  => 'Tempat lahir (boleh dikosongkan).',
                                    'tanggal_lahir' => 'Tanggal lahir (format YYYY-MM-DD).',
                                    'alamat'        => 'Alamat tempat tinggal.',
                                    'no_hp'         => 'Nomor telepon/handphone.',
                                    'email'         => 'Alamat surel (boleh dikosongkan).',
                                    default         => '',
                                };
                                ?>
                                <?= esc($keterangan) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($hasil !== null) : ?>
    <div class="card card-outline card-<?= $hasil['gagal'] > 0 ? 'warning' : 'success' ?>">
        <div class="card-header">
            <h3 class="card-title">Ringkasan Hasil Impor</h3>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-4">
                    <div class="info-box">
                        <span class="info-box-icon bg-success"><i class="fas fa-check"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Baris Berhasil</span>
                            <span class="info-box-number"><?= esc($hasil['sukses']) ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="info-box">
                        <span class="info-box-icon bg-danger"><i class="fas fa-times"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Baris Gagal</span>
                            <span class="info-box-number"><?= esc($hasil['gagal']) ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="info-box">
                        <span class="info-box-icon bg-info"><i class="fas fa-user"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Akun Dibuat</span>
                            <span class="info-box-number"><?= esc(count($hasil['akun'])) ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($hasil['baris_gagal'] !== []) : ?>
                <h5 class="mt-3">Detail baris gagal</h5>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered">
                        <thead>
                            <tr>
                                <th style="width: 80px;">Baris</th>
                                <th>Pesan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($hasil['baris_gagal'] as $baris) : ?>
                                <tr>
                                    <td><?= esc($baris['baris']) ?></td>
                                    <td><?= esc($baris['pesan']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <?php if ($hasil['akun'] !== []) : ?>
                <h5 class="mt-3">Akun pengguna yang dibuat (kata sandi hanya ditampilkan satu kali)</h5>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered">
                        <thead>
                            <tr>
                                <th>Nama Pengguna</th>
                                <th>Kata Sandi Awal</th>
                                <th>Nama Lengkap</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($hasil['akun'] as $akun) : ?>
                                <tr>
                                    <td><code><?= esc($akun['username']) ?></code></td>
                                    <td><code><?= esc($akun['password']) ?></code></td>
                                    <td><?= esc($akun['nama']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php
                $kartuLogin = array_map(static fn (array $akun): array => [
                    'nama'     => (string) $akun['nama'],
                    'username' => (string) $akun['username'],
                    'password' => (string) $akun['password'],
                    'peran'    => 'guru',
                ], $hasil['akun']);
                ?>
                <form action="<?= route_to('admin.kredensial.pdf') ?>" method="post" target="_blank" class="mt-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="judul" value="Akun Guru Baru">
                    <input type="hidden" name="daftar" value="<?= esc(json_encode($kartuLogin, JSON_UNESCAPED_UNICODE), 'attr') ?>">
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-file-pdf mr-1"></i> Unduh Kartu Login (PDF)
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
