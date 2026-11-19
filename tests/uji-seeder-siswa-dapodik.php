<?php
/**
 * Uji `SiswaDapodikSeeder` pada basis data uji.
 *
 * Cakupan:
 * 1. Berkas sumber hilang ditolak sebelum menulis.
 * 2. Impor Excel berformat Dapodik: header tidak di baris pertama, NIPD/NISN
 *    berawalan nol, normalisasi kelas 3b/6, pembagian 6A/6B, serta NIK, agama,
 *    dan nama orang tua.
 * 3. Baris tanpa NISN tetap diimpor dengan NIPD; kelas asing, JK salah, nama
 *    kosong, tanggal salah, dan NISN/NIPD ganda dilewati serta dilaporkan.
 * 4. Akun siswa dibuat dengan NISN (atau NIPD bila NISN kosong) sebagai nama
 *    pengguna dan kata sandi acak.
 * 5. Kartu login PDF sementara ditulis di `writable/kredensial/`.
 * 6. Impor ulang idempoten: tidak menambah siswa/akun dan tidak mengganti
 *    kata sandi akun yang sudah ada.
 * 7. Kelas tujuan yang belum tersedia menolak seluruh impor (preflight).
 *
 * SELURUH data uji bersifat sintetis dan dihapus di akhir. Basis data yang
 * dipakai wajib basis data uji dari `.env.testing`.
 *
 * Pemakaian:
 *     php tests/uji-seeder-siswa-dapodik.php
 */

require __DIR__ . '/lib/bootstrap-ci.php';
require __DIR__ . '/lib/koneksi.php';
require __DIR__ . '/lib/bersihkan-impor-uji.php';

use App\Database\Seeds\SiswaDapodikSeeder;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$akar      = dirname(__DIR__);
$koneksi   = koneksiBasisData();
$berkasUji = $akar . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'import'
    . DIRECTORY_SEPARATOR . 'uji-siswa-dapodik-' . getmypid() . '.xlsx';
$jumlahCek   = 0;
$jumlahGagal = 0;

/**
 * Mencatat hasil satu pemeriksaan.
 */
function cek(string $nama, bool $kondisi, string $keterangan = ''): void
{
    global $jumlahCek, $jumlahGagal;

    $jumlahCek++;

    if ($kondisi) {
        echo '[OK  ] ' . $nama . PHP_EOL;

        return;
    }

    $jumlahGagal++;

    echo '[GAGAL] ' . $nama . ($keterangan === '' ? '' : ' - ' . $keterangan) . PHP_EOL;
}

/**
 * Menjalankan seeder dan mengembalikan ringkasan.
 *
 * @return array<string, mixed>
 */
function jalankanSeederUji(): array
{
    $seeder = new SiswaDapodikSeeder(new \Config\Database());

    return $seeder->jalankan();
}

/**
 * Mengambil satu baris hasil query.
 *
 * @return array<string, mixed>|null
 */
function ujiBarisSiswa(mysqli $koneksi, string $sql): ?array
{
    $hasil = $koneksi->query($sql);

    if (! $hasil instanceof mysqli_result) {
        return null;
    }

    $baris = $hasil->fetch_assoc();

    return $baris === null ? null : $baris;
}

/**
 * Mengambil satu nilai hasil query.
 *
 * @return mixed
 */
function ujiNilaiSiswa(mysqli $koneksi, string $sql, $bawaan = null)
{
    $baris = ujiBarisSiswa($koneksi, $sql);

    return $baris === null ? $bawaan : reset($baris);
}

/**
 * Mengambil ID kelas berdasarkan nama.
 */
function ujiKelasIdSiswa(mysqli $koneksi, string $nama): int
{
    $stmt = $koneksi->prepare('SELECT id FROM kelas WHERE nama = ? LIMIT 1');
    $stmt->bind_param('s', $nama);
    $stmt->execute();
    $hasil = $stmt->get_result();
    $baris = $hasil->fetch_assoc();
    $stmt->close();

    return $baris === null ? 0 : (int) $baris['id'];
}

/**
 * Menyiapkan kelas 1–6, 3A–6A, dan 3B–6B untuk pengujian.
 */
function siapkanKelasSiswaUji(mysqli $koneksi): void
{
    for ($tingkat = 3; $tingkat <= 6; $tingkat++) {
        $dasar = (string) $tingkat;
        $a     = $dasar . 'A';
        $b     = $dasar . 'B';

        if (imporUjiKelasAda($koneksi, $dasar)) {
            if (! imporUjiKelasAda($koneksi, $a)) {
                $koneksi->query("UPDATE kelas SET nama = '{$a}', tingkat = 'Kelas {$tingkat}' WHERE nama = '{$dasar}'");
            } else {
                $id = ujiKelasIdSiswa($koneksi, $dasar);

                if ($id > 0 && imporUjiReferensiKelas($koneksi, $id) === 0) {
                    $koneksi->query('DELETE FROM kelas WHERE id = ' . $id);
                }
            }
        }

        if (! imporUjiKelasAda($koneksi, $a)) {
            $koneksi->query("INSERT INTO kelas (nama, tingkat) VALUES ('{$a}', 'Kelas {$tingkat}')");
        }

        if (! imporUjiKelasAda($koneksi, $b)) {
            $koneksi->query("INSERT INTO kelas (nama, tingkat) VALUES ('{$b}', 'Kelas {$tingkat}')");
        }
    }
}

/**
 * Membuat berkas Excel sintetis berformat Dapodik.
 */
function buatBerkasSiswaUji(string $jalur): void
{
    $folder = dirname($jalur);

    if (! is_dir($folder)) {
        mkdir($folder, 0775, true);
    }

    $spreadsheet = new Spreadsheet();
    $sheet       = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Daftar Peserta Didik');

    $sheet->setCellValue('A1', 'Daftar Peserta Didik');
    $sheet->setCellValue('A2', 'SD UJI SINTETIS');
    $sheet->setCellValue('A3', 'Kecamatan Uji, Kabupaten Uji, Provinsi Uji');
    $sheet->setCellValue('A4', 'Tanggal Unduh: 2026-10-10 21:39:05');

    $sheet->fromArray(
        ['No', 'Nama', 'NIPD', 'JK', 'NISN', 'Tempat Lahir', 'Tanggal Lahir', 'NIK', 'Agama', 'Alamat', 'Nama Orang Tua', null, 'Kelas'],
        null,
        'A5'
    );
    $sheet->setCellValue('K6', 'AYAH');
    $sheet->setCellValue('L6', 'IBU');

    $baris = [
        [1, 'Uji Siswa Satu', '0007', 'L', 'UJI7000001', 'Bombo', '2015-01-02', '5318000000000001', 'Katholik', 'Alamat Uji Satu', 'Ayah Uji', 'Ibu Uji', 'Kelas 1'],
        [2, 'Uji Siswa Dua', '9002', 'P', 'UJI7000002', '', '2014-12-31', '5318000000000002', 'Katholik', 'Alamat Uji Dua', 'Ayah Uji', 'Ibu Uji', 'Kelas 3b'],
        [3, 'Uji Siswa Tiga', '9003', 'L', 'UJI7000003', 'Kadu', '', '5318000000000003', 'Katholik', 'Alamat Uji Tiga', 'Ayah Uji', 'Ibu Uji', 'Kelas 6'],
        [4, 'Uji Tanpa Nisn', '9004', 'P', '', 'Bondo', '2016-02-03', '5318000000000004', 'Katholik', 'Alamat Uji Empat', 'Ayah Uji', 'Ibu Uji', 'Kelas 2'],
        [5, 'Uji Kelas Asing', '9005', 'L', 'UJI7000004', 'Iru', '2015-03-04', '5318000000000005', 'Katholik', 'Alamat Uji Lima', 'Ayah Uji', 'Ibu Uji', 'Kelas 9'],
        [6, 'Uji Jk Salah', '9006', 'X', 'UJI7000005', 'Bebe', '2015-04-05', '5318000000000006', 'Katholik', 'Alamat Uji Enam', 'Ayah Uji', 'Ibu Uji', 'Kelas 1'],
        [7, 'Uji Nisn Ganda', '9007', 'P', 'UJI7000001', 'Bombo', '2015-05-06', '5318000000000007', 'Katholik', 'Alamat Uji Tujuh', 'Ayah Uji', 'Ibu Uji', 'Kelas 1'],
        [8, '', '9008', 'L', 'UJI7000006', 'Bombo', '2015-06-07', '5318000000000008', 'Katholik', 'Alamat Uji Delapan', 'Ayah Uji', 'Ibu Uji', 'Kelas 1'],
        [9, 'Uji Tanggal Salah', '9009', 'L', 'UJI7000007', 'Bombo', 'bukan-tanggal', '5318000000000009', 'Katholik', 'Alamat Uji Sembilan', 'Ayah Uji', 'Ibu Uji', 'Kelas 1'],
        [10, 'Uji Siswa Empat', '9010', 'P', 'UJI7000008', 'Bombo', '2015-07-08', '5318000000000010', 'Katholik', 'Alamat Uji Sepuluh', 'Ayah Uji', 'Ibu Uji', 'Kelas 6'],
    ];

    $nomorBaris = 7;

    foreach ($baris as $data) {
        // NIPD dan NISN ditulis sebagai teks agar awalan nol tidak hilang.
        $sheet->setCellValueExplicit('A' . $nomorBaris, (string) $data[0], DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('B' . $nomorBaris, (string) $data[1], DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('C' . $nomorBaris, (string) $data[2], DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('D' . $nomorBaris, (string) $data[3], DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('E' . $nomorBaris, (string) $data[4], DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('F' . $nomorBaris, (string) $data[5], DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('G' . $nomorBaris, (string) $data[6], DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('H' . $nomorBaris, (string) $data[7], DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('I' . $nomorBaris, (string) $data[8], DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('J' . $nomorBaris, (string) $data[9], DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('K' . $nomorBaris, (string) $data[10], DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('L' . $nomorBaris, (string) $data[11], DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('M' . $nomorBaris, (string) $data[12], DataType::TYPE_STRING);
        $nomorBaris++;
    }

    (new Xlsx($spreadsheet))->save($jalur);
    $spreadsheet->disconnectWorksheets();
}

//---------------------------------------------------------------------
// Persiapan
//---------------------------------------------------------------------
bersihkanImporUji($koneksi, $akar);
siapkanKelasSiswaUji($koneksi);
buatBerkasSiswaUji($berkasUji);
putenv(SiswaDapodikSeeder::ENV_BERKAS . '=' . $berkasUji);

echo 'Berkas uji : ' . $berkasUji . PHP_EOL;

try {
    //-----------------------------------------------------------------
    // 1. Berkas hilang
    //-----------------------------------------------------------------
    putenv(SiswaDapodikSeeder::ENV_BERKAS . '=' . $berkasUji . '.tidak-ada');
    $pesanHilang = '';

    try {
        jalankanSeederUji();
    } catch (Throwable $e) {
        $pesanHilang = $e->getMessage();
    }

    cek('Berkas sumber hilang ditolak', str_contains($pesanHilang, 'tidak ditemukan'), $pesanHilang);
    cek(
        'Berkas hilang tidak membuat siswa',
        (int) ujiNilaiSiswa($koneksi, "SELECT COUNT(*) FROM siswa WHERE nisn LIKE 'UJI7%'") === 0
    );

    putenv(SiswaDapodikSeeder::ENV_BERKAS . '=' . $berkasUji);

    //-----------------------------------------------------------------
    // 2. Impor pertama
    //-----------------------------------------------------------------
    $hasil = jalankanSeederUji();

    cek('Lima siswa valid dibuat', (int) $hasil['dibuat'] === 5, (string) $hasil['dibuat']);
    cek('Tidak ada siswa diperbarui', (int) $hasil['diperbarui'] === 0);
    cek('Lima akun siswa dibuat', (int) $hasil['akun_baru'] === 5, (string) $hasil['akun_baru']);
    cek('Lima baris tidak diimpor', count($hasil['dilewati_baris']) === 5, (string) count($hasil['dilewati_baris']));
    cek('Satu siswa tanpa NISN dilaporkan', (int) $hasil['tanpa_nisn'] === 1, (string) $hasil['tanpa_nisn']);

    $siswaSatu  = ujiBarisSiswa($koneksi, "SELECT * FROM siswa WHERE nisn = 'UJI7000001'");
    $siswaDua   = ujiBarisSiswa($koneksi, "SELECT * FROM siswa WHERE nisn = 'UJI7000002'");
    $siswaTiga  = ujiBarisSiswa($koneksi, "SELECT * FROM siswa WHERE nisn = 'UJI7000003'");
    $siswaEmpat = ujiBarisSiswa($koneksi, "SELECT * FROM siswa WHERE nisn = 'UJI7000008'");
    $siswaTanpa = ujiBarisSiswa($koneksi, "SELECT * FROM siswa WHERE nis = '9004'");

    cek('Siswa pertama tersimpan', $siswaSatu !== null);
    cek('NIPD berawalan nol tetap utuh', ($siswaSatu['nis'] ?? '') === '0007', (string) ($siswaSatu['nis'] ?? ''));
    cek('Nama siswa dipertahankan', ($siswaSatu['nama_lengkap'] ?? '') === 'Uji Siswa Satu');
    cek('Jenis kelamin L tersimpan', ($siswaSatu['jenis_kelamin'] ?? '') === 'L');
    cek('Tanggal lahir tersimpan', ($siswaSatu['tanggal_lahir'] ?? '') === '2015-01-02', (string) ($siswaSatu['tanggal_lahir'] ?? ''));
    cek('Tempat lahir tersimpan', ($siswaSatu['tempat_lahir'] ?? '') === 'Bombo');
    cek('Alamat tersimpan', ($siswaSatu['alamat'] ?? '') === 'Alamat Uji Satu');
    cek('NIK tersimpan', ($siswaSatu['nik'] ?? '') === '5318000000000001', (string) ($siswaSatu['nik'] ?? ''));
    cek('Agama tersimpan', ($siswaSatu['agama'] ?? '') === 'Katholik', (string) ($siswaSatu['agama'] ?? ''));
    cek('Nama ayah dari subheader tersimpan', ($siswaSatu['nama_ayah'] ?? '') === 'Ayah Uji', (string) ($siswaSatu['nama_ayah'] ?? ''));
    cek('Nama ibu dari subheader tersimpan', ($siswaSatu['nama_ibu'] ?? '') === 'Ibu Uji', (string) ($siswaSatu['nama_ibu'] ?? ''));
    cek('Data impor ditandai bukan demo', (int) ($siswaSatu['is_demo'] ?? 1) === 0);
    cek('Siswa terhubung ke akun', (int) ($siswaSatu['user_id'] ?? 0) > 0);
    cek('Kelas 1 dipetakan ke kelas 1', (int) ($siswaSatu['kelas_id'] ?? 0) === ujiKelasIdSiswa($koneksi, '1'));
    cek('Kelas 3b dipetakan ke 3B', (int) ($siswaDua['kelas_id'] ?? 0) === ujiKelasIdSiswa($koneksi, '3B'));
    cek('Kelas 6 pertama masuk 6A', (int) ($siswaTiga['kelas_id'] ?? 0) === ujiKelasIdSiswa($koneksi, '6A'));
    cek('Kelas 6 kedua masuk 6B', (int) ($siswaEmpat['kelas_id'] ?? 0) === ujiKelasIdSiswa($koneksi, '6B'));
    cek(
        'Tanggal lahir kosong menjadi NULL',
        $siswaTiga !== null && array_key_exists('tanggal_lahir', $siswaTiga) && $siswaTiga['tanggal_lahir'] === null
    );
    cek('Siswa tanpa NISN tetap dibuat', $siswaTanpa !== null);
    cek(
        'NISN siswa tanpa NISN dibiarkan NULL',
        $siswaTanpa !== null && array_key_exists('nisn', $siswaTanpa) && $siswaTanpa['nisn'] === null
    );

    $akunSatu = ujiBarisSiswa($koneksi, "SELECT * FROM users WHERE username = 'UJI7000001'");
    $akunTanpa = ujiBarisSiswa($koneksi, "SELECT * FROM users WHERE username = '9004'");

    cek('Akun siswa memakai NISN sebagai nama pengguna', $akunSatu !== null);
    cek('Akun tanpa NISN memakai NIPD sebagai nama pengguna', $akunTanpa !== null);
    cek('Peran akun adalah siswa', ($akunSatu['role'] ?? '') === 'siswa');
    cek(
        'Surel akun siswa NULL',
        $akunSatu !== null && array_key_exists('email', $akunSatu) && $akunSatu['email'] === null
    );
    cek('Akun siswa aktif', (int) ($akunSatu['is_active'] ?? 0) === 1);
    cek(
        'Kata sandi tersimpan sebagai hash',
        isset($akunSatu['password_hash']) && str_starts_with((string) $akunSatu['password_hash'], '$2y$')
    );

    cek('Siswa kelas asing tidak dibuat', (int) ujiNilaiSiswa($koneksi, "SELECT COUNT(*) FROM siswa WHERE nama_lengkap = 'Uji Kelas Asing'") === 0);
    cek('Siswa JK salah tidak dibuat', (int) ujiNilaiSiswa($koneksi, "SELECT COUNT(*) FROM siswa WHERE nama_lengkap = 'Uji Jk Salah'") === 0);
    cek('NISN ganda tidak membuat baris kedua', (int) ujiNilaiSiswa($koneksi, "SELECT COUNT(*) FROM siswa WHERE nisn = 'UJI7000001'") === 1);
    cek('Nama kosong tidak dibuat', (int) ujiNilaiSiswa($koneksi, "SELECT COUNT(*) FROM siswa WHERE nisn = 'UJI7000006'") === 0);
    cek('Tanggal salah tidak dibuat', (int) ujiNilaiSiswa($koneksi, "SELECT COUNT(*) FROM siswa WHERE nisn = 'UJI7000007'") === 0);

    $pdf = (string) ($hasil['kredensial_pdf'] ?? '');
    cek('Kartu login PDF dibuat', $pdf !== '' && is_file($pdf), $pdf);
    cek('Kartu login PDF berisi data', $pdf !== '' && is_file($pdf) && filesize($pdf) > 0);
    cek('Nama berkas kartu login sesuai pola', $pdf !== '' && str_starts_with(basename($pdf), 'siswa-dapodik-'));

    if (DIRECTORY_SEPARATOR === '\\') {
        cek('Izin 0600 tidak diperiksa pada Windows', true);
    } else {
        cek('Izin kartu login 0600', $pdf !== '' && (fileperms($pdf) & 0777) === 0600, $pdf === '' ? '' : decoct(fileperms($pdf) & 0777));
    }

    //-----------------------------------------------------------------
    // 3. Idempoten
    //-----------------------------------------------------------------
    $hashAwal = (string) ($akunSatu['password_hash'] ?? '');
    $koneksi->query("UPDATE siswa SET nama_lengkap = 'Uji Diubah' WHERE nisn = 'UJI7000001'");

    $hasilUlang = jalankanSeederUji();

    cek('Impor ulang tidak membuat siswa baru', (int) $hasilUlang['dibuat'] === 0);
    cek('Impor ulang memperbarui lima siswa', (int) $hasilUlang['diperbarui'] === 5, (string) $hasilUlang['diperbarui']);
    cek('Impor ulang tidak membuat akun baru', (int) $hasilUlang['akun_baru'] === 0);
    cek('Impor ulang tidak membuat PDF baru', ($hasilUlang['kredensial_pdf'] ?? null) === null);
    cek(
        'Nama siswa dipulihkan dari sumber',
        (string) ujiNilaiSiswa($koneksi, "SELECT nama_lengkap FROM siswa WHERE nisn = 'UJI7000001'") === 'Uji Siswa Satu'
    );
    cek(
        'Jumlah akun siswa tidak bertambah',
        (int) ujiNilaiSiswa(
            $koneksi,
            "SELECT COUNT(*) FROM users WHERE username LIKE 'UJI7%' OR username = '9004'"
        ) === 5
    );
    cek(
        'Kata sandi akun lama tidak diganti',
        (string) ujiNilaiSiswa($koneksi, "SELECT password_hash FROM users WHERE username = 'UJI7000001'") === $hashAwal
    );
    cek(
        'Jumlah siswa tetap lima',
        (int) ujiNilaiSiswa(
            $koneksi,
            "SELECT COUNT(*) FROM siswa WHERE nisn LIKE 'UJI7%' OR (nisn IS NULL AND nis = '9004')"
        ) === 5
    );
    cek(
        'Siswa tanpa NISN tetap tanpa NISN saat impor ulang',
        (int) ujiNilaiSiswa($koneksi, "SELECT COUNT(*) FROM siswa WHERE nis = '9004' AND nisn IS NULL") === 1
    );

    //-----------------------------------------------------------------
    // 4. Preflight kelas tujuan belum ada
    //-----------------------------------------------------------------
    $koneksi->query("UPDATE kelas SET nama = '3X' WHERE nama = '3B'");
    $pesanKelas = '';

    try {
        jalankanSeederUji();
    } catch (Throwable $e) {
        $pesanKelas = $e->getMessage();
    }

    cek('Kelas tujuan hilang menolak impor', str_contains($pesanKelas, '3B'), $pesanKelas);
    cek(
        'Preflight tidak menulis perubahan',
        (int) ujiNilaiSiswa(
            $koneksi,
            "SELECT COUNT(*) FROM siswa WHERE nisn LIKE 'UJI7%' OR (nisn IS NULL AND nis = '9004')"
        ) === 5
    );

    $koneksi->query("UPDATE kelas SET nama = '3B' WHERE nama = '3X'");
} finally {
    bersihkanImporUji($koneksi, $akar);

    if (is_file($berkasUji)) {
        @unlink($berkasUji);
    }

    $sisa = glob($akar . '/writable/kredensial/siswa-dapodik-*.pdf') ?: [];

    foreach ($sisa as $berkas) {
        @unlink($berkas);
    }

    putenv(SiswaDapodikSeeder::ENV_BERKAS);
}

echo PHP_EOL;
echo 'Total pemeriksaan: ' . $jumlahCek . ', gagal: ' . $jumlahGagal . PHP_EOL;

exit($jumlahGagal === 0 ? 0 : 1);
