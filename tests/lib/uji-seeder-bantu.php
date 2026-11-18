<?php
/**
 * Pembantu uji seeder produksi.
 *
 * Hanya berjalan pada basis data uji (dijaga oleh tests/lib/koneksi.php).
 *
 * Pemakaian:
 *     php tests/lib/uji-seeder-bantu.php hapus-admin
 *     php tests/lib/uji-seeder-bantu.php hitung-admin
 *     php tests/lib/uji-seeder-bantu.php hitung-demo
 *     php tests/lib/uji-seeder-bantu.php hitung-akun
 */

require_once __DIR__ . '/koneksi.php';

$perintah = (string) ($argv[1] ?? '');
$koneksi  = koneksiBasisData();

$hitung = static function (mysqli $koneksi, string $sql): int {
    $hasil = $koneksi->query($sql);

    if (! $hasil instanceof mysqli_result) {
        return 0;
    }

    return (int) ($hasil->fetch_assoc()['jumlah'] ?? 0);
};

switch ($perintah) {
    case 'hapus-admin':
        $koneksi->query("DELETE FROM users WHERE username = 'admin' AND role = 'admin'");
        echo json_encode(['terhapus' => $koneksi->affected_rows], JSON_UNESCAPED_UNICODE) . PHP_EOL;
        break;

    case 'hitung-admin':
        echo json_encode([
            'admin' => $hitung($koneksi, "SELECT COUNT(*) AS jumlah FROM users WHERE role = 'admin'"),
        ], JSON_UNESCAPED_UNICODE) . PHP_EOL;
        break;

    case 'hitung-demo':
        echo json_encode([
            'demo' => $hitung($koneksi, 'SELECT COUNT(*) AS jumlah FROM users WHERE is_demo = 1'),
        ], JSON_UNESCAPED_UNICODE) . PHP_EOL;
        break;

    case 'hitung-akun':
        echo json_encode([
            'akun' => $hitung($koneksi, 'SELECT COUNT(*) AS jumlah FROM users'),
        ], JSON_UNESCAPED_UNICODE) . PHP_EOL;
        break;

    case 'cari':
        $username = (string) ($argv[2] ?? '');
        $stmt     = $koneksi->prepare('SELECT COUNT(*) AS jumlah FROM users WHERE username = ?');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $hasilCari = $stmt->get_result();
        $jumlah    = $hasilCari === false ? 0 : (int) ($hasilCari->fetch_assoc()['jumlah'] ?? 0);
        $stmt->close();

        echo json_encode(['ada' => $jumlah], JSON_UNESCAPED_UNICODE) . PHP_EOL;
        break;

    default:
        fwrite(STDERR, "Perintah tidak dikenal.\n");
        $koneksi->close();
        exit(1);
}

$koneksi->close();
exit(0);
