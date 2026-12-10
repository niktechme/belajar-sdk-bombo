<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Layanan pembuatan berkas ekspor (Excel dan PDF) serta templat impor.
 *
 * Setiap nilai sel bertipe teks ditulis secara eksplisit sebagai teks
 * (DataType::TYPE_STRING) dan diberi awalan tanda kutip bila diawali
 * tanda `=`, `+`, `-`, atau `@` sehingga tidak pernah dieksekusi sebagai
 * formula saat berkas dibuka di Excel/LibreOffice.
 */
class EksporService
{
    /**
     * Karakter yang dapat memicu eksekusi formula di Excel.
     *
     * @var list<string>
     */
    private const KARAKTER_FORMULA = ['=', '+', '-', '@'];

    /**
     * Membuat templat Excel untuk impor data siswa.
     */
    public function templatSiswa(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet      = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Siswa');

        $judul = array_values(ImporExcelService::KOLOM['siswa']);

        $sheet->fromArray($judul, null, 'A1');

        $contoh = [
            '0081234501', 'S-001', 'Yohanes Ndona', '1', 'L', 'Bombo', '2015-01-01', 'Bombo, Sumba Barat Daya', '081238765401',
        ];

        $sheet->fromArray($contoh, null, 'A2');

        foreach (range('A', 'I') as $kolom) {
            $sheet->getColumnDimension($kolom)->setAutoSize(true);
        }

        $sheet->getStyle('A1:I1')->getFont()->setBold(true);
        $sheet->getStyle('A1:I1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('A4', 'Petunjuk pengisian:');
        $sheet->setCellValue('A5', '1. Kolom NISN wajib diisi dan harus unik.');
        $sheet->setCellValue('A6', '2. Kolom Kelas diisi dengan angka 1 sampai 6 sesuai kelas yang tersedia.');
        $sheet->setCellValue('A7', '3. Kolom Jenis Kelamin diisi L (Laki-laki) atau P (Perempuan).');
        $sheet->setCellValue('A8', '4. Format Tanggal Lahir: 2015-01-01.');
        $sheet->setCellValue('A9', '5. Baris contoh pada baris kedua dapat dihapus sebelum diunggah.');
        $sheet->setCellValue('A10', '6. Akun pengguna dibuat otomatis dengan nama pengguna = NISN.');
        $sheet->setCellValue('A11', '7. Kata sandi awal siswa dibuat pendek dan mudah diketik, dan tidak mewajibkan penggantian kata sandi.');

        return $spreadsheet;
    }

    /**
     * Membuat templat Excel untuk impor data guru.
     */
    public function templatGuru(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet      = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Guru');

        $judul = array_values(ImporExcelService::KOLOM['guru']);

        $sheet->fromArray($judul, null, 'A1');

        $contoh = [
            '198704122011011002', '1234567890123456', '5171012504110001', 'Maria Sela Roga, S.Pd', 'P', 'Waikabubak', '1987-04-12',
            'Bombo, Sumba Barat Daya', '081238765401', 'guru1@sdkatolikbombo.sch.id',
        ];

        $sheet->fromArray($contoh, null, 'A2');

        foreach (range('A', 'J') as $kolom) {
            $sheet->getColumnDimension($kolom)->setAutoSize(true);
        }

        $sheet->getStyle('A1:J1')->getFont()->setBold(true);
        $sheet->getStyle('A1:J1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('A4', 'Petunjuk pengisian:');
        $sheet->setCellValue('A5', '1. Kolom Nama Lengkap dan Jenis Kelamin wajib diisi.');
        $sheet->setCellValue('A6', '2. Kolom Jenis Kelamin diisi L (Laki-laki) atau P (Perempuan).');
        $sheet->setCellValue('A7', '3. Format Tanggal Lahir: 1987-04-12.');
        $sheet->setCellValue('A8', '4. NIP, NUPTK, dan NIK boleh dikosongkan. Bila diisi, harus unik.');
        $sheet->setCellValue('A9', '5. Nama pengguna akun guru: NIP, bila kosong memakai NUPTK, lalu NIK, dan terakhir kode otomatis.');
        $sheet->setCellValue('A10', '6. Baris contoh pada baris kedua dapat dihapus sebelum diunggah.');

        return $spreadsheet;
    }

    /**
     * Membuat berkas Excel berisi daftar siswa.
     *
     * @param list<array<string, mixed>> $daftarSiswa
     */
    public function eksporSiswa(array $daftarSiswa): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet      = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Daftar Siswa');

        $judul = ['No', 'NISN', 'NIS', 'Nama Lengkap', 'Kelas', 'L/P', 'Tempat Lahir', 'Tanggal Lahir', 'Alamat', 'Nomor HP', 'Akun'];
        $baris = [];

        foreach ($daftarSiswa as $no => $siswa) {
            $baris[] = [
                (string) ($no + 1),
                (string) $siswa['nisn'],
                (string) $siswa['nis'],
                (string) $siswa['nama_lengkap'],
                (string) ($siswa['kelas_nama'] ?? ''),
                (string) $siswa['jenis_kelamin'],
                (string) $siswa['tempat_lahir'],
                (string) $siswa['tanggal_lahir'],
                (string) $siswa['alamat'],
                (string) $siswa['no_hp'],
                (string) ($siswa['username'] ?? '-'),
            ];
        }

        $this->tulisTabel($sheet, $judul, $baris);

        return $spreadsheet;
    }

    /**
     * Membuat berkas Excel berisi daftar guru.
     *
     * @param list<array<string, mixed>> $daftarGuru
     */
    public function eksporGuru(array $daftarGuru): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet      = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Daftar Guru');

        $judul = ['No', 'NIP', 'NUPTK', 'NIK', 'Nama Lengkap', 'L/P', 'Tempat Lahir', 'Tanggal Lahir', 'Alamat', 'Nomor HP', 'Surel', 'Akun'];
        $baris = [];

        foreach ($daftarGuru as $no => $guru) {
            $baris[] = [
                (string) ($no + 1),
                (string) $guru['nip'],
                (string) $guru['nuptk'],
                (string) $guru['nik'],
                (string) $guru['nama_lengkap'],
                (string) $guru['jenis_kelamin'],
                (string) $guru['tempat_lahir'],
                (string) $guru['tanggal_lahir'],
                (string) $guru['alamat'],
                (string) ($guru['no_hp'] ?? ''),
                (string) $guru['email'],
                (string) ($guru['username'] ?? '-'),
            ];
        }

        $this->tulisTabel($sheet, $judul, $baris);

        return $spreadsheet;
    }

    /**
     * Membuat berkas Excel berisi daftar akun pengguna pada suatu kelas.
     *
     * Catatan: kata sandi TIDAK pernah disertakan pada berkas ekspor.
     *
     * @param list<array<string, mixed>> $daftarAkun
     */
    public function eksporAkun(array $daftarAkun): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet      = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Daftar Akun');

        $judul = ['No', 'Nama Pengguna', 'Nama Lengkap', 'Peran', 'Status', 'Terakhir Masuk'];
        $baris = [];

        foreach ($daftarAkun as $no => $akun) {
            $baris[] = [
                (string) ($no + 1),
                (string) $akun['username'],
                (string) $akun['nama_lengkap'],
                (string) $akun['role'],
                ((int) $akun['is_active'] === 1) ? 'Aktif' : 'Nonaktif',
                (string) ($akun['last_login_at'] ?? '-'),
            ];
        }

        $this->tulisTabel($sheet, $judul, $baris);

        return $spreadsheet;
    }

    /**
     * Membuat berkas Excel berisi rekap aktivitas belajar siswa.
     *
     * @param list<array<string, mixed>> $dataAktivitas
     */
    public function eksporAktivitas(array $dataAktivitas): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet      = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Aktivitas Belajar');

        $judul = ['No', 'Tanggal', 'Nama Siswa', 'Kelas', 'Jenis Aktivitas', 'Materi/Kuis', 'Durasi (menit)', 'Keterangan'];
        $baris = [];

        foreach ($dataAktivitas as $no => $item) {
            $durasi = (int) ($item['durasi_detik'] ?? 0);

            $baris[] = [
                (string) ($no + 1),
                (string) ($item['created_at'] ?? ''),
                (string) ($item['nama_siswa'] ?? ''),
                (string) ($item['kelas_nama'] ?? ''),
                (string) ($item['jenis'] ?? ''),
                (string) ($item['judul'] ?? '-'),
                (string) round($durasi / 60, 1),
                (string) ($item['deskripsi'] ?? ''),
            ];
        }

        $this->tulisTabel($sheet, $judul, $baris);

        return $spreadsheet;
    }

    /**
     * Membuat berkas Excel berisi rekap efektivitas belajar (N-Gain).
     *
     * @param list<array<string, mixed>> $baris
     * @param array<string, string>      $meta
     */
    public function eksporEfektivitas(array $baris, array $meta = []): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet      = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Efektivitas Belajar');

        $judul = [
            'No', 'NISN', 'Nama Siswa', 'Kelas', 'Pre-Test', 'Post-Test',
            'N-Gain', 'Kategori', 'KKM', 'Ketuntasan', 'Percobaan Pre', 'Percobaan Post',
        ];
        $data = [];

        foreach ($baris as $no => $item) {
            $data[] = [
                (string) ($no + 1),
                (string) ($item['nisn'] ?? ''),
                (string) ($item['nama_lengkap'] ?? ''),
                (string) ($meta['kelas'] ?? ''),
                $item['nilai_pre'] === null ? '-' : (float) $item['nilai_pre'],
                $item['nilai_post'] === null ? '-' : (float) $item['nilai_post'],
                $item['gain'] === null ? '-' : (float) $item['gain'],
                (string) ($item['kategori'] ?? '-'),
                (float) ($item['kkm'] ?? 0),
                $item['tuntas'] === null ? '-' : ($item['tuntas'] ? 'Tuntas' : 'Belum Tuntas'),
                $item['pre_nomor'] === null ? '-' : (int) $item['pre_nomor'],
                $item['post_nomor'] === null ? '-' : (int) $item['post_nomor'],
            ];
        }

        $this->tulisTabel($sheet, $judul, $data);

        return $spreadsheet;
    }

    /**
     * Membuat berkas Excel berisi rekap kelayakan angket (Modul G).
     *
     * @param array<string, mixed>       $rekap
     * @param list<array<string, mixed>> $baris
     */
    public function eksporKelayakan(array $rekap, array $baris): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Kelayakan');

        $judul = [
            'No', 'Responden', 'Kelompok', 'Tanggal Mengisi', 'Skor Aktual',
            'Skor Ideal', 'Persentase', 'Kategori', 'Interpretasi', 'Saran',
        ];
        $data = [];

        foreach ($baris as $no => $item) {
            $data[] = [
                (string) ($no + 1),
                (string) $item['nama_tampil'],
                (string) ($item['kelompok'] ?? ''),
                (string) ($item['tanggal'] ?? '-'),
                (float) $item['total_aktual'],
                (float) $item['total_ideal'],
                (float) $item['persentase'],
                (string) ($item['kategori']['nama'] ?? '-'),
                (string) ($item['interpretasi']['teks'] ?? $item['kategori']['keterangan'] ?? '-'),
                (string) ($item['saran'] ?? ''),
            ];
        }

        $this->tulisTabel($sheet, $judul, $data);

        $sheetAspek = $spreadsheet->createSheet();
        $sheetAspek->setTitle('Rekap Aspek');

        $judulAspek = ['No', 'Aspek', 'Skor Aktual', 'Skor Ideal', 'Persentase', 'Kategori', 'Interpretasi'];
        $dataAspek  = [];

        foreach ($rekap['aspek'] ?? [] as $no => $item) {
            $dataAspek[] = [
                (string) ($no + 1),
                (string) $item['aspek']['nama_aspek'],
                (float) $item['total_aktual'],
                (float) $item['total_ideal'],
                (float) $item['persentase'],
                (string) ($item['kategori']['nama'] ?? '-'),
                (string) ($item['interpretasi']['teks'] ?? '-'),
            ];
        }

        $this->tulisTabel($sheetAspek, $judulAspek, $dataAspek);

        return $spreadsheet;
    }

    /**
     * Menyusun berkas Excel siap unduh.
     *
     * @return string Isi berkas .xlsx dalam bentuk biner.
     */
    public function buatBerkasExcel(Spreadsheet $spreadsheet): string
    {
        $writer = new Xlsx($spreadsheet);
        $writer->setPreCalculateFormulas(false);

        ob_start();
        $writer->save('php://output');

        return (string) ob_get_clean();
    }

    /**
     * Menyerahkan berkas Excel ke browser.
     */
    public function unduhExcel(Spreadsheet $spreadsheet, string $namaBerkas): void
    {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaBerkas . '.xlsx"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->setPreCalculateFormulas(false);

        $writer->save('php://output');
    }

    /**
     * Membuat kartu login (PDF) dari daftar kredensial.
     *
     * Setiap kartu memuat nama sekolah, nama pengguna, kata sandi awal,
     * peran, dan petunjuk penyimpanan. Kartu dipotong dan dibagikan
     * kepada pengguna; kata sandi tidak disimpan pada basis data.
     *
     * @param list<array{nama?: string, username: string, password: string, peran?: string, kelas?: string}> $daftar
     */
    public function pdfKartuLogin(string $judul, array $daftar): string
    {
        $html = '<html><head><meta charset="utf-8"><style>'
            . 'body{font-family:DejaVu Sans,sans-serif;font-size:10px;color:#222;}'
            . 'h1{font-size:15px;margin:0 0 2px;text-align:center;}'
            . 'h2{font-size:11px;margin:0 0 10px;font-weight:normal;text-align:center;color:#444;}'
            . 'table.kartu{width:100%;border-collapse:separate;border-spacing:6px;}'
            . 'td.kartu{border:1px solid #777;border-radius:6px;padding:8px 10px;width:50%;vertical-align:top;}'
            . '.sekolah{font-size:9px;color:#444;text-transform:uppercase;letter-spacing:.4px;}'
            . '.judul{font-size:12px;font-weight:bold;margin:2px 0 6px;}'
            . '.label{font-size:8px;color:#666;text-transform:uppercase;letter-spacing:.4px;}'
            . '.nilai{font-size:11px;font-weight:bold;}'
            . '.sandi{font-family:DejaVu Sans Mono,monospace;font-size:14px;letter-spacing:1px;}'
            . '.catatan{font-size:8px;color:#555;margin-top:6px;border-top:1px dashed #aaa;padding-top:4px;}'
            . '</style></head><body>';

        $html .= '<h1>Kartu Login Pengguna</h1>';
        $html .= '<h2>' . htmlspecialchars($judul) . '</h2>';
        $html .= '<table class="kartu">';

        $kolom = 0;

        foreach ($daftar as $item) {
            $username = trim((string) ($item['username'] ?? ''));
            $password = (string) ($item['password'] ?? '');

            if ($username === '' || $password === '') {
                continue;
            }

            if ($kolom === 0) {
                $html .= '<tr>';
            }

            $peran = trim((string) ($item['peran'] ?? ''));
            $kelas = trim((string) ($item['kelas'] ?? ''));
            $keterangan = $peran !== '' ? ucfirst($peran) : 'Pengguna';

            if ($kelas !== '') {
                $keterangan .= ' — Kelas ' . $kelas;
            }

            $html .= '<td class="kartu">'
                . '<div class="sekolah">SD Katolik Bombo</div>'
                . '<div class="judul">Kartu Login</div>'
                . '<div class="label">Nama</div>'
                . '<div class="nilai">' . htmlspecialchars((string) ($item['nama'] ?? '-')) . '</div>'
                . '<div class="label" style="margin-top:4px;">Nama Pengguna</div>'
                . '<div class="nilai">' . htmlspecialchars($username) . '</div>'
                . '<div class="label" style="margin-top:4px;">Kata Sandi</div>'
                . '<div class="nilai sandi">' . htmlspecialchars($password) . '</div>'
                . '<div class="label" style="margin-top:4px;">Peran</div>'
                . '<div class="nilai">' . htmlspecialchars($keterangan) . '</div>'
                . '<div class="catatan">Simpan kartu ini dengan aman. Segera ganti kata sandi setelah masuk pertama kali.</div>'
                . '</td>';

            $kolom++;

            if ($kolom === 2) {
                $html .= '</tr>';
                $kolom = 0;
            }
        }

        if ($kolom === 1) {
            $html .= '<td class="kartu" style="border:none;"></td></tr>';
        }

        $html .= '</table>';
        $html .= '<footer style="position:fixed;bottom:0;width:100%;font-size:8px;color:#777;text-align:center;">'
            . 'E-Belajar SDK Bombo &mdash; ' . date('d/m/Y H:i') . ' WITA</footer>';
        $html .= '</body></html>';

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    /**
     * Membuat berkas PDF dari daftar data (dicetak pada halaman akun).
     *
     * @param list<string>           $judulKolom
     * @param list<list<string|int>> $baris
     * @param array<string, string>  $meta
     */
    public function pdfDaftar(string $judul, array $judulKolom, array $baris, array $meta = []): string
    {
        $html = '<html><head><meta charset="utf-8"><style>'
            . 'body{font-family:DejaVu Sans,sans-serif;font-size:11px;color:#222;}'
            . 'h1{font-size:16px;margin:0 0 2px;}'
            . 'h2{font-size:13px;margin:0 0 10px;font-weight:normal;}'
            . 'table{width:100%;border-collapse:collapse;margin-top:10px;}'
            . 'th,td{border:1px solid #999;padding:4px 6px;vertical-align:top;}'
            . 'th{background:#eef2f7;text-align:left;}'
            . 'tr:nth-child(even) td{background:#fafafa;}'
            . '.meta{font-size:10px;color:#555;margin-bottom:4px;}'
            . 'footer{position:fixed;bottom:0;width:100%;font-size:9px;color:#777;text-align:center;}'
            . '</style></head><body>';

        $html .= '<h1>' . htmlspecialchars($meta['sekolah'] ?? 'E-Belajar SDK Bombo') . '</h1>';
        $html .= '<h2>' . htmlspecialchars($judul) . '</h2>';

        foreach ($meta as $kunci => $nilai) {
            if ($kunci === 'sekolah') {
                continue;
            }

            $html .= '<div class="meta"><strong>' . htmlspecialchars(ucfirst(str_replace('_', ' ', $kunci))) . ':</strong> '
                . htmlspecialchars((string) $nilai) . '</div>';
        }

        $html .= '<table><thead><tr>';

        foreach ($judulKolom as $kolom) {
            $html .= '<th>' . htmlspecialchars($kolom) . '</th>';
        }

        $html .= '</tr></thead><tbody>';

        foreach ($baris as $barisData) {
            $html .= '<tr>';

            foreach ($barisData as $sel) {
                $html .= '<td>' . htmlspecialchars((string) $sel) . '</td>';
            }

            $html .= '</tr>';
        }

        $html .= '</tbody></table>';
        $html .= '<footer>E-Belajar SDK Bombo &mdash; ' . date('d/m/Y H:i') . ' WITA</footer>';
        $html .= '</body></html>';

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    /**
     * Menulis judul kolom dan baris data ke lembar kerja.
     *
     * Sel bertipe teks ditulis eksplisit sebagai teks agar tidak
     * dieksekusi sebagai formula.
     *
     * @param list<string>          $judul
     * @param list<list<string|int>> $baris
     */
    private function tulisTabel(Worksheet $sheet, array $judul, array $baris): void
    {
        $kolom = 1;

        foreach ($judul as $teks) {
            $sheet->setCellValueExplicit([$kolom, 1], (string) $teks, DataType::TYPE_STRING);
            $kolom++;
        }

        $barisKe = 2;

        foreach ($baris as $data) {
            $kolom = 1;

            foreach ($data as $nilai) {
                if (is_int($nilai) || is_float($nilai)) {
                    $sheet->setCellValue([$kolom, $barisKe], $nilai);
                } else {
                    $sheet->setCellValueExplicit([$kolom, $barisKe], $this->amankanNilai((string) $nilai), DataType::TYPE_STRING);
                }

                $kolom++;
            }

            $barisKe++;
        }

        $huruf = Coordinate::stringFromColumnIndex(count($judul));

        $sheet->getStyle('A1:' . $huruf . '1')->getFont()->setBold(true);
        $sheet->getStyle('A1:' . $huruf . '1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A1:' . $huruf . '1')->getFill()->setFillType('solid')->getStartColor()->setARGB('FFEEF2F7');

        foreach (range('A', $huruf) as $kolom) {
            $sheet->getColumnDimension($kolom)->setAutoSize(true);
        }
    }

    /**
     * Mengamankan nilai teks agar tidak dieksekusi sebagai formula.
     */
    private function amankanNilai(string $nilai): string
    {
        if ($nilai !== '' && in_array($nilai[0], self::KARAKTER_FORMULA, true)) {
            return "'" . $nilai;
        }

        return $nilai;
    }
}
