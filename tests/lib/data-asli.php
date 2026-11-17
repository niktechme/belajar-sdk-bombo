<?php
/**
 * Pembantu pengujian Fase 4.
 *
 * Membuat data "asli" (bukan demo) berupa siswa, percobaan kuis, dan
 * aktivitas belajar, lalu memeriksa apakah data tersebut tetap utuh
 * setelah perintah `php spark demo:bersihkan` dijalankan.
 *
 * Pemakaian:
 *     php tests/lib/data-asli.php buat
 *     php tests/lib/data-asli.php cek
 */

$akar = dirname(__DIR__, 2);

require $akar . '/vendor/autoload.php';

$perintah = $argv[1] ?? 'cek';

if (! in_array($perintah, ['buat', 'cek'], true)) {
    fwrite(STDERR, "Perintah tidak dikenal. Gunakan: buat atau cek\n");

    exit(1);
}

require __DIR__ . '/koneksi.php';

$koneksi = koneksiBasisData();

if ($perintah === 'buat') {
    // 1. Siswa asli (is_demo = 0) tanpa akun pengguna.
    $nisn = '0099999222';

    $koneksi->query("DELETE FROM aktivitas_siswa WHERE deskripsi = 'Aktivitas data asli'");
    $koneksi->query("DELETE FROM percobaan_jawaban WHERE percobaan_id IN (SELECT id FROM percobaan WHERE nomor_percobaan = 99)");
    $koneksi->query("DELETE FROM percobaan WHERE nomor_percobaan = 99");
    $koneksi->query("DELETE FROM siswa WHERE nisn = '{$nisn}'");

    $kelas = 0;
    $hasil = $koneksi->query("SELECT id FROM kelas WHERE nama = '1' LIMIT 1");

    if ($hasil && $baris = $hasil->fetch_assoc()) {
        $kelas = (int) $baris['id'];
    }

    $koneksi->query(
        "INSERT INTO siswa (nisn, nis, nama_lengkap, kelas_id, jenis_kelamin, tempat_lahir, "
        . "tanggal_lahir, alamat, no_hp, foto, is_demo, created_at, updated_at) "
        . "VALUES ('{$nisn}', 'S-922', 'Siswa Data Asli', {$kelas}, 'L', 'Bombo', '2015-01-01', "
        . "'Bombo', '', '', 0, NOW(), NOW())"
    );

    $siswaId = (int) $koneksi->insert_id;

    // 2. Kuis asli (is_demo = 0) dan percobaan kuis asli (is_demo = 0).
    $kuis  = 0;
    $mapel = 0;
    $kelas = 0;
    $guru  = 0;

    $hasil = $koneksi->query("SELECT id FROM mata_pelajaran ORDER BY id LIMIT 1");
    if ($hasil && $baris = $hasil->fetch_assoc()) {
        $mapel = (int) $baris['id'];
    }

    $hasil = $koneksi->query("SELECT id FROM kelas ORDER BY id LIMIT 1");
    if ($hasil && $baris = $hasil->fetch_assoc()) {
        $kelas = (int) $baris['id'];
    }

    // Guru data asli (is_demo = 0) agar tidak bergantung pada data demo.
    $nipUji = '9999999999999999';
    $koneksi->query("DELETE FROM guru WHERE nip = '{$nipUji}'");
    $koneksi->query(
        "INSERT INTO guru (user_id, nip, nuptk, nik, nama_lengkap, jenis_kelamin, tempat_lahir, "
        . "tanggal_lahir, alamat, no_hp, email, foto, is_demo, created_at, updated_at) "
        . "VALUES (NULL, '{$nipUji}', '', '', 'Guru Data Asli', 'L', 'Bombo', '1985-01-01', 'Bombo', '', '', '', 0, NOW(), NOW())"
    );
    $guru = (int) $koneksi->insert_id;

    $koneksi->query("DELETE FROM kuis WHERE judul = 'Kuis Data Asli'");

    // Tahun ajaran aktif (wajib pada kuis sejak Fase 5A).
    $tahunAjaran = 0;
    $hasil = $koneksi->query("SELECT id FROM tahun_ajaran WHERE is_active = 1 ORDER BY id ASC LIMIT 1");
    $baris = $hasil ? $hasil->fetch_assoc() : false;

    if (! $baris) {
        $hasil = $koneksi->query("SELECT id FROM tahun_ajaran ORDER BY id ASC LIMIT 1");
        $baris = $hasil ? $hasil->fetch_assoc() : false;
    }

    if ($baris) {
        $tahunAjaran = (int) $baris['id'];
    }

    $koneksi->query(
        "INSERT INTO kuis (judul, mapel_id, kelas_id, guru_id, jenis, pasangan_id, deskripsi, durasi_menit, "
        . "acak_soal, jumlah_soal, batas_percobaan, skor_per_soal, tanggal_mulai, tanggal_selesai, status, "
        . "tahun_ajaran_id, acak_opsi, tampilkan_hasil, is_demo, created_at, updated_at) "
        . "VALUES ('Kuis Data Asli', {$mapel}, {$kelas}, {$guru}, 'latihan', NULL, 'Kuis data asli untuk uji', 30, "
        . "1, 4, 1, 25, NULL, NULL, 'dipublikasikan', {$tahunAjaran}, 0, 'setelah', 0, NOW(), NOW())"
    );

    $kuis = (int) $koneksi->insert_id;

    if ($koneksi->errno !== 0) {
        fwrite(STDERR, 'Galat SQL: ' . $koneksi->error . PHP_EOL);
    }

    $koneksi->query(
        "INSERT INTO percobaan (kuis_id, siswa_id, nomor_percobaan, started_at, finished_at, durasi_detik, "
        . "jumlah_soal, total_benar, total_salah, nilai, status, is_demo, created_at, updated_at) "
        . "VALUES ({$kuis}, {$siswaId}, 99, NOW(), NOW(), 300, 4, 3, 1, 75.00, 'selesai', 0, NOW(), NOW())"
    );

    $percobaanId = (int) $koneksi->insert_id;

    // 3. Aktivitas belajar asli (is_demo = 0).
    $koneksi->query(
        "INSERT INTO aktivitas_siswa (siswa_id, jenis, ref_id, deskripsi, durasi_detik, ip_address, "
        . "user_agent, is_demo, created_at) "
        . "VALUES ({$siswaId}, 'materi', 9001, 'Aktivitas data asli', 300, '127.0.0.1', 'uji', 0, NOW())"
    );

    echo json_encode([
        'siswa_id'      => $siswaId,
        'percobaan_id'  => $percobaanId,
        'nisn'          => $nisn,
    ], JSON_UNESCAPED_UNICODE);

    exit(0);
}

// Pemeriksaan: apakah data asli masih ada.
$hasil = $koneksi->query("SELECT COUNT(*) AS jml FROM siswa WHERE nisn = '0099999222' AND is_demo = 0");
$siswa = (int) ($hasil->fetch_assoc()['jml'] ?? 0);

$hasil = $koneksi->query("SELECT COUNT(*) AS jml FROM percobaan WHERE nomor_percobaan = 99 AND is_demo = 0");
$percobaan = (int) ($hasil->fetch_assoc()['jml'] ?? 0);

$hasil = $koneksi->query("SELECT COUNT(*) AS jml FROM aktivitas_siswa WHERE deskripsi = 'Aktivitas data asli' AND is_demo = 0");
$aktivitas = (int) ($hasil->fetch_assoc()['jml'] ?? 0);

$hasil = $koneksi->query("SELECT COUNT(*) AS jml FROM siswa WHERE is_demo = 1");
$siswaDemo = (int) ($hasil->fetch_assoc()['jml'] ?? 0);

echo json_encode([
    'siswa_asli'     => $siswa,
    'percobaan_asli' => $percobaan,
    'aktivitas_asli' => $aktivitas,
    'siswa_demo'     => $siswaDemo,
], JSON_UNESCAPED_UNICODE);

exit(0);
