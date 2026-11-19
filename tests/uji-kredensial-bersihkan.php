<?php
/**
 * Uji perintah `kredensial:bersihkan`.
 *
 * Memastikan:
 * 1. Berkas `writable/kredensial/*.txt` dan `*.pdf` yang lebih lama dari
 *    batas umur yang dihapus (kartu login hasil impor berakhiran .pdf).
 * 2. Berkas baru, berkas non-txt/pdf, dan berkas di subfolder TIDAK dihapus.
 * 3. Mode `--uji` hanya menampilkan rencana tanpa menghapus berkas.
 * 4. Perintah dapat dijalankan dan melaporkan jumlah berkas.
 *
 * Uji ini tidak menyentuh basis data. Berkas uji memakai awalan `uji-`
 * dan selalu dibersihkan di akhir.
 *
 * Pemakaian:
 *     php tests/uji-kredensial-bersihkan.php
 */

require_once __DIR__ . '/lib/lingkungan-uji.php';

muatLingkunganUji();

$akar = dirname(__DIR__);

$jumlahCek   = 0;
$jumlahGagal = 0;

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
 * Menjalankan perintah dan mengembalikan keluaran beserta kode keluar.
 *
 * @param list<string> $perintah
 *
 * @return array{kode: int, keluaran: string}
 */
function jalankan(array $perintah, string $akar): array
{
    $deskriptor = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];

    $proses = proc_open($perintah, $deskriptor, $pipa, $akar);

    if (! is_resource($proses)) {
        return ['kode' => 255, 'keluaran' => 'proc_open gagal'];
    }

    fclose($pipa[0]);

    $keluaran = (string) stream_get_contents($pipa[1]);
    $galat    = (string) stream_get_contents($pipa[2]);

    fclose($pipa[1]);
    fclose($pipa[2]);

    $kode = proc_close($proses);

    return ['kode' => $kode, 'keluaran' => $keluaran . $galat];
}

function hapusBerkas(string $jalur): void
{
    if (is_file($jalur)) {
        @unlink($jalur);
    }
}

$folder = $akar . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'kredensial';
$sub    = $folder . DIRECTORY_SEPARATOR . 'sub-uji';
$awalan = 'uji-bersih-' . bin2hex(random_bytes(4));

$berkasLama   = $folder . DIRECTORY_SEPARATOR . $awalan . '-lama.txt';
$berkasBaru   = $folder . DIRECTORY_SEPARATOR . $awalan . '-baru.txt';
$berkasPdfLama = $folder . DIRECTORY_SEPARATOR . $awalan . '-lama.pdf';
$berkasPdfBaru = $folder . DIRECTORY_SEPARATOR . $awalan . '-baru.pdf';
$berkasLog    = $folder . DIRECTORY_SEPARATOR . $awalan . '-lama.log';
$berkasSub    = $sub . DIRECTORY_SEPARATOR . $awalan . '-sub.txt';
$berkasPratinjau = $folder . DIRECTORY_SEPARATOR . $awalan . '-pratinjau.txt';

try {
    if (! is_dir($folder) && ! mkdir($folder, 0700, true) && ! is_dir($folder)) {
        throw new RuntimeException('Folder kredensial tidak dapat dibuat: ' . $folder);
    }

    if (! is_dir($sub) && ! mkdir($sub, 0700, true) && ! is_dir($sub)) {
        throw new RuntimeException('Subfolder uji tidak dapat dibuat: ' . $sub);
    }

    file_put_contents($berkasLama, "sandi-lama\n");
    file_put_contents($berkasBaru, "sandi-baru\n");
    file_put_contents($berkasPdfLama, "%PDF-1.4\nkartu-lama\n");
    file_put_contents($berkasPdfBaru, "%PDF-1.4\nkartu-baru\n");
    file_put_contents($berkasLog, "bukan-txt\n");
    file_put_contents($berkasSub, "sub\n");
    file_put_contents($berkasPratinjau, "pratinjau\n");

    $umurLama = time() - 1200; // 20 menit, melewati batas 15 menit.

    touch($berkasLama, $umurLama);
    touch($berkasPdfLama, $umurLama);
    touch($berkasLog, $umurLama);
    touch($berkasSub, $umurLama);
    touch($berkasPratinjau, $umurLama);

    // 1. Mode pratinjau tidak menghapus apa pun.
    $pratinjau = jalankan([PHP_BINARY, 'spark', 'kredensial:bersihkan', '--uji'], $akar);

    cek('Perintah kredensial:bersihkan --uji berhasil', $pratinjau['kode'] === 0, 'kode ' . $pratinjau['kode']);
    cek('Mode --uji melaporkan mode uji', str_contains($pratinjau['keluaran'], 'Mode uji'));
    cek('Mode --uji tidak menghapus berkas lama', is_file($berkasLama));
    cek('Mode --uji tidak menghapus PDF lama', is_file($berkasPdfLama));
    cek('Mode --uji melaporkan berkas yang akan dihapus', str_contains($pratinjau['keluaran'], basename($berkasLama)));
    cek('Mode --uji melaporkan PDF yang akan dihapus', str_contains($pratinjau['keluaran'], basename($berkasPdfLama)));

    // 2. Eksekusi nyata.
    $hapus = jalankan([PHP_BINARY, 'spark', 'kredensial:bersihkan'], $akar);

    cek('Perintah kredensial:bersihkan berhasil', $hapus['kode'] === 0, 'kode ' . $hapus['kode']);
    cek('Berkas .txt kedaluwarsa dihapus', ! is_file($berkasLama));
    cek('Berkas .txt baru dipertahankan', is_file($berkasBaru));
    cek('Kartu login .pdf kedaluwarsa dihapus', ! is_file($berkasPdfLama));
    cek('Kartu login .pdf baru dipertahankan', is_file($berkasPdfBaru));
    cek('Berkas non-txt/pdf dipertahankan', is_file($berkasLog));
    cek('Berkas .txt di subfolder dipertahankan (tidak rekursif)', is_file($berkasSub));
    cek('Perintah melaporkan total berkas kedaluwarsa', str_contains($hapus['keluaran'], 'Total berkas kedaluwarsa:'));
} finally {
    hapusBerkas($berkasLama);
    hapusBerkas($berkasBaru);
    hapusBerkas($berkasPdfLama);
    hapusBerkas($berkasPdfBaru);
    hapusBerkas($berkasLog);
    hapusBerkas($berkasPratinjau);
    hapusBerkas($berkasSub);

    if (is_dir($sub)) {
        @rmdir($sub);
    }
}

echo PHP_EOL . 'Total pemeriksaan: ' . $jumlahCek . ', gagal: ' . $jumlahGagal . PHP_EOL;

exit($jumlahGagal === 0 ? 0 : 1);
