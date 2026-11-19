<?php
/**
 * Membersihkan sisa data uji impor data sekolah.
 *
 * Hanya dipakai pada basis data uji. Fungsi ini mengembalikan kelas ke
 * kondisi awal (1–6), menghapus guru/akun/siswa/kuis sintetis berawalan
 * "Uji", dan menghapus kartu login PDF hasil uji.
 *
 * Dipakai oleh tests/lib/reset-data-uji.php dan
 * tests/uji-impor-data-sekolah.php.
 */

/**
 * Memeriksa apakah kelas dengan nama tertentu ada.
 */
function imporUjiKelasAda(mysqli $koneksi, string $nama): bool
{
    $stmt = $koneksi->prepare('SELECT id FROM kelas WHERE nama = ? LIMIT 1');
    $stmt->bind_param('s', $nama);
    $stmt->execute();
    $hasil = $stmt->get_result();
    $ada   = $hasil->fetch_assoc() !== null;
    $stmt->close();

    return $ada;
}

/**
 * Menghitung seluruh referensi yang memakai sebuah kelas.
 */
function imporUjiReferensiKelas(mysqli $koneksi, int $kelasId): int
{
    $total = 0;

    foreach (['siswa', 'kuis', 'materi', 'pengampu', 'mapel_kktp', 'soal'] as $tabel) {
        $res = $koneksi->query("SELECT COUNT(*) AS jumlah FROM `{$tabel}` WHERE kelas_id = {$kelasId}");

        if ($res instanceof mysqli_result) {
            $total += (int) ($res->fetch_assoc()['jumlah'] ?? 0);
        }
    }

    return $total;
}

/**
 * Menghapus kelas bila tidak dipakai tabel lain.
 */
function imporUjiHapusKelasKosong(mysqli $koneksi, string $nama): void
{
    $stmt = $koneksi->prepare('SELECT id FROM kelas WHERE nama = ? LIMIT 1');
    $stmt->bind_param('s', $nama);
    $stmt->execute();
    $hasil = $stmt->get_result();
    $baris = $hasil->fetch_assoc();
    $stmt->close();

    if ($baris === null) {
        return;
    }

    $id = (int) $baris['id'];

    if (imporUjiReferensiKelas($koneksi, $id) === 0) {
        $koneksi->query('DELETE FROM kelas WHERE id = ' . $id);
    }
}

/**
 * Membersihkan data uji impor.
 */
function bersihkanImporUji(mysqli $koneksi, string $akar): void
{
    // Kumpulkan akun guru uji sebelum baris guru dihapus.
    $userIds = [];

    $res = $koneksi->query(
        "SELECT DISTINCT user_id FROM guru
         WHERE (nama_lengkap LIKE 'Uji %' OR nuptk LIKE '009999%' OR nip LIKE '009999%')
           AND user_id IS NOT NULL"
    );

    if ($res instanceof mysqli_result) {
        while ($baris = $res->fetch_assoc()) {
            $userIds[] = (int) $baris['user_id'];
        }
    }

    // Pengampu milik guru uji.
    $koneksi->query(
        "DELETE p FROM pengampu p
         INNER JOIN guru g ON g.id = p.guru_id
         WHERE g.nama_lengkap LIKE 'Uji %' OR g.nuptk LIKE '009999%' OR g.nip LIKE '009999%'"
    );

    // Pengampu pada kelas yang akan dihapus (3B–6B).
    $koneksi->query(
        "DELETE p FROM pengampu p
         INNER JOIN kelas k ON k.id = p.kelas_id
         WHERE k.nama IN ('3B','4B','5B','6B')"
    );

    // Kuis dan siswa sintetis.
    $koneksi->query("DELETE FROM kuis WHERE judul LIKE 'UJI9 %'");
    $koneksi->query("DELETE FROM siswa WHERE nisn LIKE 'UJI9%'");
    $koneksi->query("DELETE FROM siswa WHERE nisn LIKE 'UJI7%'");
    // Siswa sintetis tanpa NISN memakai NIPD 9xxx sebagai identitas.
    $koneksi->query(
        "DELETE FROM siswa
         WHERE nisn IS NULL AND nis = '9004' AND nama_lengkap LIKE 'Uji %'"
    );
    $koneksi->query("DELETE FROM users WHERE username LIKE 'UJI7%'");
    $koneksi->query("DELETE FROM users WHERE username = '9004' AND role = 'siswa' AND email IS NULL");

    // Guru sintetis.
    $koneksi->query(
        "DELETE FROM guru
         WHERE nama_lengkap LIKE 'Uji %' OR nuptk LIKE '009999%' OR nip LIKE '009999%'"
    );

    // Akun sintetis.
    $koneksi->query("DELETE FROM users WHERE username LIKE 'uji.%'");

    foreach ($userIds as $id) {
        $koneksi->query('DELETE FROM users WHERE id = ' . $id);
    }

    // Kembalikan kelas 3A–6A menjadi 3–6 (ID tetap).
    foreach (['3', '4', '5', '6'] as $tingkat) {
        $namaA = $tingkat . 'A';

        if (imporUjiKelasAda($koneksi, $tingkat) && imporUjiKelasAda($koneksi, $namaA)) {
            imporUjiHapusKelasKosong($koneksi, $namaA);
        } elseif (imporUjiKelasAda($koneksi, $namaA) && ! imporUjiKelasAda($koneksi, $tingkat)) {
            $stmt = $koneksi->prepare(
                'UPDATE kelas SET nama = ?, wali_kelas_id = NULL, ruangan = NULL, kurikulum = NULL WHERE nama = ?'
            );
            $stmt->bind_param('ss', $tingkat, $namaA);
            $stmt->execute();
            $stmt->close();
        }
    }

    // Hapus kelas 3B–6B yang tidak terpakai.
    foreach (['3B', '4B', '5B', '6B'] as $nama) {
        imporUjiHapusKelasKosong($koneksi, $nama);
    }

    // Kolom baru pada kelas dasar dikosongkan.
    $koneksi->query(
        "UPDATE kelas SET wali_kelas_id = NULL, ruangan = NULL, kurikulum = NULL
         WHERE nama IN ('1','2','3','4','5','6')"
    );

    // Kartu login/kredensial sisa uji.
    foreach (glob($akar . '/writable/kredensial/impor-data-sekolah-*.pdf') ?: [] as $berkas) {
        @unlink($berkas);
    }

    foreach (glob($akar . '/writable/kredensial/siswa-dapodik-*.pdf') ?: [] as $berkas) {
        @unlink($berkas);
    }

    foreach (glob($akar . '/writable/kredensial/uji-bersih-*') ?: [] as $berkas) {
        @unlink($berkas);
    }
}
