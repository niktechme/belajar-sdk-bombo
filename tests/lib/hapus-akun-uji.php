<?php
/**
 * Menghapus akun uji berdasarkan pola nama pengguna.
 *
 * HANYA berjalan pada basis data uji (lihat tests/lib/koneksi.php).
 *
 * Pemakaian:
 *     php tests/lib/hapus-akun-uji.php "uji-kred-%"
 */

require __DIR__ . '/koneksi.php';

$pola = $argv[1] ?? '';

if ($pola === '' || strlen($pola) < 5) {
    fwrite(STDERR, "Pola nama pengguna wajib diisi (minimal 5 karakter).\n");
    exit(2);
}

$koneksi = koneksiBasisData();
$stmt    = $koneksi->prepare('DELETE FROM users WHERE username LIKE ?');
$stmt->bind_param('s', $pola);
$stmt->execute();
$jumlah = $stmt->affected_rows;
$stmt->close();

echo "Akun uji dihapus: {$jumlah}\n";
exit(0);
