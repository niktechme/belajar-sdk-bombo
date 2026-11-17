<?php
/**
 * Uji statis atas view: konsistensi teks konfirmasi.
 *
 * Aturan yang diperiksa:
 * 1. Setiap pemakaian `data-konfirmasi` harus salah satu dari:
 *    - aksi hapus sungguhan (`data-aksi="hapus"`), atau
 *    - memiliki judul dan teks konfirmasi sendiri
 *      (`data-konfirmasi-judul` dan `data-konfirmasi-teks`).
 * 2. Teks "dihapus" dan tombol "Ya, Hapus" hanya boleh muncul pada
 *    konfirmasi aksi hapus.
 * 3. Tombol/tautan "Detail" atau "Lihat" tidak boleh memakai
 *    konfirmasi apa pun.
 *
 * Pemakaian:
 *     php tests/uji-view-konfirmasi.php
 */

$akar = dirname(__DIR__) . '/app/Views';

$berkas = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($akar));

$masalah  = [];
$jumlah   = 0;
$formHapus = 0;
$formLain  = 0;

foreach ($berkas as $file) {
    if ($file->getExtension() !== 'php') {
        continue;
    }

    $relatif = str_replace('\\', '/', str_replace(dirname(__DIR__) . '/', '', $file->getPathname()));
    $isi     = file_get_contents($file->getPathname());

    // Ambil setiap blok formulir yang memuat data-konfirmasi.
    // Pencarian dilakukan manual karena atribut form memuat tanda ">" pada
    // ekspresi PHP (mis. route_to()).
    $posisi = 0;

    while (($posisi = strpos($isi, 'data-konfirmasi', $posisi)) !== false) {
        $awalForm = strrpos(substr($isi, 0, $posisi), '<form');
        $akhirForm = strpos($isi, '</form>', $posisi);

        if ($awalForm === false || $akhirForm === false) {
            $posisi += 16;

            continue;
        }

        $form = substr($isi, $awalForm, $akhirForm - $awalForm);
        $posisi = $akhirForm;

        $jumlah++;

        $isHapus    = str_contains($form, 'data-aksi="hapus"');
        $punyaJudul = str_contains($form, 'data-konfirmasi-judul=');
        $punyaTeks  = str_contains($form, 'data-konfirmasi-teks=');

        if ($isHapus) {
            $formHapus++;
        } elseif ($punyaJudul && $punyaTeks) {
            $formLain++;
        } else {
            $masalah[] = "{$relatif}: konfirmasi tanpa data-aksi=\"hapus\" maupun judul/teks sendiri.";

            continue;
        }

        // Teks hapus hanya boleh pada aksi hapus.
        if (! $isHapus) {
            if (stripos($form, 'dihapus') !== false || stripos($form, 'Ya, Hapus') !== false) {
                $masalah[] = "{$relatif}: konfirmasi non-hapus memuat kata \"dihapus\" atau tombol \"Ya, Hapus\".";
            }
        }
    }

    // Tombol Lihat/Detail tidak boleh memakai konfirmasi.
    preg_match_all('/<a\b[^>]*>[^<]*(Lihat|Detail)[^<]*<\/a>/s', $isi, $tautan);

    foreach ($tautan[0] as $tautanItem) {
        if (str_contains($tautanItem, 'data-konfirmasi')) {
            $masalah[] = "{$relatif}: tautan Lihat/Detail memakai konfirmasi.";
        }
    }
}

echo "Formulir dengan konfirmasi diperiksa: {$jumlah} (hapus: {$formHapus}, lainnya: {$formLain})\n";

if ($masalah !== []) {
    echo "MASALAH DITEMUKAN:\n";

    foreach ($masalah as $item) {
        echo "  - {$item}\n";
    }

    exit(1);
}

echo "Seluruh konfirmasi pada view konsisten.\n";

exit(0);
