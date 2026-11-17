<?php
/**
 * Menyamakan teks konfirmasi pada seluruh view.
 *
 * Aturan:
 * - Aksi hapus sungguhan memakai data-aksi="hapus" sehingga teks
 *   "akan dihapus" dan tombol "Ya, Hapus" digunakan.
 * - Aksi selain hapus memakai judul, teks, tombol, ikon, dan warna
 *   sendiri melalui atribut data-konfirmasi-*.
 */
$akar = dirname(__DIR__);

$pola = [
    // -----------------------------------------------------------------
    // Aksi hapus sungguhan
    // -----------------------------------------------------------------
    [
        'app/Views/admin/akun/index.php',
        'class="d-inline" data-konfirmasi="Akun ' . "<?= esc(\$item['username']) ?>" . '"',
        'class="d-inline" data-aksi="hapus" data-konfirmasi="Akun ' . "<?= esc(\$item['username']) ?>" . '"',
    ],
    [
        'app/Views/admin/guru/index.php',
        'class="d-inline" data-konfirmasi="Guru ' . "<?= esc(\$item['nama_lengkap']) ?>" . '"',
        'class="d-inline" data-aksi="hapus" data-konfirmasi="Guru ' . "<?= esc(\$item['nama_lengkap']) ?>" . '"',
    ],
    [
        'app/Views/admin/kelas/index.php',
        'class="d-inline" data-konfirmasi="Kelas ' . "<?= esc(\$item['nama']) ?>" . '"',
        'class="d-inline" data-aksi="hapus" data-konfirmasi="Kelas ' . "<?= esc(\$item['nama']) ?>" . '"',
    ],
    [
        'app/Views/admin/kktp/index.php',
        'class="d-inline" data-konfirmasi="KKTP ' . "<?= esc(\$item['kode']) ?>" . '"',
        'class="d-inline" data-aksi="hapus" data-konfirmasi="KKTP ' . "<?= esc(\$item['kode']) ?>" . '"',
    ],
    [
        'app/Views/admin/mata_pelajaran/index.php',
        'class="d-inline" data-konfirmasi="Mata Pelajaran ' . "<?= esc(\$item['nama']) ?>" . '"',
        'class="d-inline" data-aksi="hapus" data-konfirmasi="Mata Pelajaran ' . "<?= esc(\$item['nama']) ?>" . '"',
    ],
    [
        'app/Views/admin/pengampu/index.php',
        'class="d-inline" data-konfirmasi="Pengampu ' . "<?= esc(\$item['guru_nama']) ?>" . '"',
        'class="d-inline" data-aksi="hapus" data-konfirmasi="Pengampu ' . "<?= esc(\$item['guru_nama']) ?>" . '"',
    ],
    [
        'app/Views/admin/siswa/index.php',
        'class="d-inline" data-konfirmasi="Siswa ' . "<?= esc(\$item['nama_lengkap']) ?>" . '"',
        'class="d-inline" data-aksi="hapus" data-konfirmasi="Siswa ' . "<?= esc(\$item['nama_lengkap']) ?>" . '"',
    ],
    [
        'app/Views/admin/tahun_ajaran/index.php',
        'class="d-inline" data-konfirmasi="Tahun Ajaran ' . "<?= esc(\$item['tahun']) ?>" . '"',
        'class="d-inline" data-aksi="hapus" data-konfirmasi="Tahun Ajaran ' . "<?= esc(\$item['tahun']) ?>" . '"',
    ],
    [
        'app/Views/guru/materi/index.php',
        'class="d-inline" data-konfirmasi="Materi ' . "<?= esc(\$item['judul']) ?>" . '"',
        'class="d-inline" data-aksi="hapus" data-konfirmasi="Materi ' . "<?= esc(\$item['judul']) ?>" . '"',
    ],
    [
        'app/Views/guru/materi/form.php',
        'class="d-inline"' . "\n" . '                                          data-konfirmasi="Lampiran ' . "<?= esc(\$berkas['nama_file']) ?>" . '"',
        'class="d-inline" data-aksi="hapus"' . "\n" . '                                          data-konfirmasi="Lampiran ' . "<?= esc(\$berkas['nama_file']) ?>" . '"',
    ],

    // -----------------------------------------------------------------
    // Aksi selain hapus
    // -----------------------------------------------------------------
    [
        'app/Views/admin/akun/index.php',
        'class="d-inline" data-konfirmasi="Atur ulang kata sandi akun ' . "<?= esc(\$item['username']) ?>" . '"',
        'class="d-inline" data-konfirmasi="Atur ulang kata sandi akun ' . "<?= esc(\$item['username']) ?>" . '"'
            . "\n" . '                                          data-konfirmasi-judul="Atur ulang kata sandi?"'
            . "\n" . '                                          data-konfirmasi-teks="Kata sandi akun <strong><?= esc($item[\'username\']) ?></strong> akan diganti dengan kata sandi baru. Pengguna wajib menggantinya saat login berikutnya. Lanjutkan?"'
            . "\n" . '                                          data-konfirmasi-tombol="Ya, Atur Ulang"'
            . "\n" . '                                          data-konfirmasi-ikon="question"'
            . "\n" . '                                          data-konfirmasi-warna="#f39c12"',
    ],
    [
        'app/Views/admin/guru/index.php',
        'class="d-inline" data-konfirmasi="Atur ulang kata sandi akun ' . "<?= esc(\$item['username']) ?>" . '"',
        'class="d-inline" data-konfirmasi="Atur ulang kata sandi akun ' . "<?= esc(\$item['username']) ?>" . '"'
            . "\n" . '                                          data-konfirmasi-judul="Atur ulang kata sandi?"'
            . "\n" . '                                          data-konfirmasi-teks="Kata sandi akun <strong><?= esc($item[\'username\']) ?></strong> akan diganti dengan kata sandi baru. Pengguna wajib menggantinya saat login berikutnya. Lanjutkan?"'
            . "\n" . '                                          data-konfirmasi-tombol="Ya, Atur Ulang"'
            . "\n" . '                                          data-konfirmasi-ikon="question"'
            . "\n" . '                                          data-konfirmasi-warna="#f39c12"',
    ],
    [
        'app/Views/admin/siswa/index.php',
        'class="d-inline" data-konfirmasi="Atur ulang kata sandi akun ' . "<?= esc(\$item['username']) ?>" . '"',
        'class="d-inline" data-konfirmasi="Atur ulang kata sandi akun ' . "<?= esc(\$item['username']) ?>" . '"'
            . "\n" . '                                          data-konfirmasi-judul="Atur ulang kata sandi?"'
            . "\n" . '                                          data-konfirmasi-teks="Kata sandi akun <strong><?= esc($item[\'username\']) ?></strong> akan diganti dengan kata sandi baru. Pengguna wajib menggantinya saat login berikutnya. Lanjutkan?"'
            . "\n" . '                                          data-konfirmasi-tombol="Ya, Atur Ulang"'
            . "\n" . '                                          data-konfirmasi-ikon="question"'
            . "\n" . '                                          data-konfirmasi-warna="#f39c12"',
    ],
    [
        'app/Views/guru/materi/index.php',
        'class="d-inline" data-konfirmasi="Ubah status materi ' . "&quot;<?= esc(\$item['judul']) ?>&quot;" . '"',
        'class="d-inline" data-konfirmasi="Ubah status materi ' . "&quot;<?= esc(\$item['judul']) ?>&quot;" . '"'
            . "\n" . '                                          data-konfirmasi-judul="Ubah status materi?"'
            . "\n" . '                                          data-konfirmasi-teks="Status materi <strong><?= esc($item[\'judul\']) ?></strong> akan diubah menjadi ' . "<?= \$item['status'] === 'terbit' ? 'Draft' : 'Terbit' ?>" . '. Lanjutkan?"'
            . "\n" . '                                          data-konfirmasi-tombol="Ya, Ubah Status"'
            . "\n" . '                                          data-konfirmasi-ikon="question"'
            . "\n" . '                                          data-konfirmasi-warna="#17a2b8"',
    ],
];

foreach ($pola as [$berkas, $lama, $baru]) {
    $lokasi = $akar . '/' . $berkas;

    if (! is_file($lokasi)) {
        fwrite(STDERR, "Berkas tidak ditemukan: {$berkas}\n");

        continue;
    }

    $isi = file_get_contents($lokasi);

    if (! str_contains($isi, $lama)) {
        fwrite(STDERR, "Pola tidak ditemukan pada {$berkas}\n");

        continue;
    }

    $isi = str_replace($lama, $baru, $isi);
    file_put_contents($lokasi, $isi);

    echo "Diperbarui: {$berkas}\n";
}
