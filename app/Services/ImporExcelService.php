<?php

namespace App\Services;

use App\Models\GuruModel;
use App\Models\KelasModel;
use App\Models\SiswaModel;
use CodeIgniter\HTTP\Files\UploadedFile;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use RuntimeException;

/**
 * Layanan impor data siswa dan guru dari berkas Excel (.xlsx).
 *
 * Setiap baris divalidasi secara terpisah. Baris yang valid disimpan
 * beserta akun penggunanya, sedangkan baris yang bermasalah dikembalikan
 * sebagai daftar galat agar dapat diperbaiki oleh pengguna.
 */
class ImporExcelService
{
    private AkunService $akun;

    public function __construct(AkunService $akun)
    {
        $this->akun = $akun;
    }

    /**
     * Daftar kolom pada berkas Excel untuk masing-masing jenis data.
     *
     * @var array<string, array<string, string>>
     */
    public const KOLOM = [
        'siswa' => [
            'nisn'         => 'NISN',
            'nis'          => 'NIS',
            'nama_lengkap' => 'Nama Lengkap',
            'kelas'        => 'Kelas',
            'jenis_kelamin' => 'Jenis Kelamin',
            'tempat_lahir' => 'Tempat Lahir',
            'tanggal_lahir' => 'Tanggal Lahir',
            'alamat'       => 'Alamat',
            'no_hp'        => 'Nomor HP',
        ],
        'guru' => [
            'nip'           => 'NIP',
            'nuptk'         => 'NUPTK',
            'nik'           => 'NIK',
            'nama_lengkap'  => 'Nama Lengkap',
            'jenis_kelamin' => 'Jenis Kelamin',
            'tempat_lahir'  => 'Tempat Lahir',
            'tanggal_lahir' => 'Tanggal Lahir',
            'alamat'        => 'Alamat',
            'no_hp'         => 'Nomor HP',
            'email'         => 'Surel',
        ],
    ];

    /**
     * Aturan validasi khusus untuk impor berkas Excel.
     *
     * @var array<string, array<string, string>>
     */
    public const ATURAN = [
        'siswa' => [
            'nisn'          => 'required|max_length[20]|is_unique[siswa.nisn]',
            'nis'           => 'permit_empty|max_length[20]',
            'nama_lengkap'  => 'required|max_length[100]',
            'jenis_kelamin' => 'required|in_list[L,P]',
            'tempat_lahir'  => 'permit_empty|max_length[50]',
            'tanggal_lahir' => 'permit_empty|valid_date',
            'alamat'        => 'permit_empty|max_length[500]',
            'no_hp'         => 'permit_empty|max_length[20]',
        ],
        'guru' => [
            'nip'           => 'permit_empty|max_length[30]|is_unique[guru.nip]',
            'nuptk'         => 'permit_empty|max_length[30]|is_unique[guru.nuptk]',
            'nik'           => 'permit_empty|max_length[30]',
            'nama_lengkap'  => 'required|max_length[100]',
            'jenis_kelamin' => 'required|in_list[L,P]',
            'tempat_lahir'  => 'permit_empty|max_length[50]',
            'tanggal_lahir' => 'permit_empty|valid_date',
            'alamat'        => 'permit_empty|max_length[500]',
            'no_hp'         => 'permit_empty|max_length[20]',
            'email'         => 'permit_empty|valid_email|max_length[100]',
        ],
    ];

    /**
     * Memproses berkas Excel siswa.
     *
     * @return array{sukses: int, gagal: int, baris_gagal: list<array{baris: int, pesan: string}>, akun: list<array{username: string, password: string, nama: string}>}
     */
    public function imporSiswa(UploadedFile $file): array
    {
        return $this->proses($file, 'siswa');
    }

    /**
     * Memproses berkas Excel guru.
     *
     * @return array{sukses: int, gagal: int, baris_gagal: list<array{baris: int, pesan: string}>, akun: list<array{username: string, password: string, nama: string}>}
     */
    public function imporGuru(UploadedFile $file): array
    {
        return $this->proses($file, 'guru');
    }

    /**
     * Membaca dan memproses berkas Excel.
     *
     * @return array{sukses: int, gagal: int, baris_gagal: list<array{baris: int, pesan: string}>, akun: list<array{username: string, password: string, nama: string}>}
     */
    private function proses(UploadedFile $file, string $jenis): array
    {
        if (! $file->isValid()) {
            throw new RuntimeException('Berkas Excel gagal diunggah: ' . $file->getErrorString());
        }

        $ekstensi = strtolower($file->getClientExtension());

        if ($ekstensi !== 'xlsx') {
            throw new RuntimeException('Format berkas harus .xlsx.');
        }

        $reader  = new Xlsx();
        $spreadsheet = $reader->load($file->getPathname());
        $sheet   = $spreadsheet->getActiveSheet();
        $baris   = $sheet->toArray();

        if ($baris === []) {
            throw new RuntimeException('Berkas Excel tidak berisi data.');
        }

        // Baris pertama berisi judul kolom.
        $judulKolom = array_map(
            static fn ($nilai) => trim((string) preg_replace('/\s+/', ' ', (string) $nilai)),
            array_map('strval', $baris[0])
        );

        $kolom = self::KOLOM[$jenis];

        foreach (array_keys($kolom) as $kunci) {
            if (! in_array($kolom[$kunci], $judulKolom, true)) {
                throw new RuntimeException('Kolom "' . $kolom[$kunci] . '" tidak ditemukan pada berkas Excel.');
            }
        }

        $hasil = [
            'sukses'     => 0,
            'gagal'      => 0,
            'baris_gagal' => [],
            'akun'       => [],
        ];

        $totalBaris = count($baris);

        for ($i = 1; $i < $totalBaris; $i++) {
            $barisData = $baris[$i];

            // Lewati baris kosong.
            $terisi = false;

            foreach ($barisData as $nilai) {
                if (trim((string) $nilai) !== '') {
                    $terisi = true;
                    break;
                }
            }

            if (! $terisi) {
                continue;
            }

            $data = [];

            foreach ($kolom as $kunci => $judul) {
                $posisi = array_search($judul, $judulKolom, true);
                $nilai  = $posisi === false ? '' : trim((string) ($barisData[$posisi] ?? ''));
                $data[$kunci] = $nilai;
            }

            $data = $this->normalisasi($data, $jenis);

            $model  = $jenis === 'siswa' ? new SiswaModel() : new GuruModel();
            $rules  = self::ATURAN[$jenis];

            // Validasi baru untuk setiap baris agar galat baris sebelumnya tidak ikut terbawa.
            $validasi = \Config\Services::validation(null, false);

            if (! $validasi->setRules($rules)->run($data)) {
                $hasil['gagal']++;
                $hasil['baris_gagal'][] = [
                    'baris'  => $i + 1,
                    'pesan'  => implode(' ', $validasi->getErrors()),
                ];

                continue;
            }

            if ($jenis === 'siswa') {
                $kelas = (new KelasModel())->where('nama', $data['kelas'])->first();

                if ($kelas === null) {
                    $hasil['gagal']++;
                    $hasil['baris_gagal'][] = [
                        'baris' => $i + 1,
                        'pesan' => 'Kelas "' . $data['kelas'] . '" tidak ditemukan.',
                    ];

                    continue;
                }

                $data['kelas_id'] = $kelas['id'];
                unset($data['kelas']);

                $akunBaru = $this->akun->buatAkunSiswa($data['nisn'], $data['nama_lengkap']);

                $data['user_id'] = $akunBaru['user_id'];

                $model->insert($data);

                $hasil['akun'][] = [
                    'username' => $akunBaru['username'],
                    'password' => $akunBaru['password'],
                    'nama'     => $data['nama_lengkap'],
                ];
            } else {
                $akunBaru = $this->akun->buatAkunGuru($data['nip'], $data['nama_lengkap'], $data['nuptk'] ?? '', $data['nik'] ?? '');

                $data['user_id'] = $akunBaru['user_id'];

                $model->insert($data);

                $hasil['akun'][] = [
                    'username' => $akunBaru['username'],
                    'password' => $akunBaru['password'],
                    'nama'     => $data['nama_lengkap'],
                ];
            }

            $hasil['sukses']++;
        }

        $spreadsheet->disconnectWorksheets();

        return $hasil;
    }

    /**
     * Menormalkan nilai dari berkas Excel (tanggal, jenis kelamin, dan angka).
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function normalisasi(array $data, string $jenis): array
    {
        if (isset($data['tanggal_lahir']) && $data['tanggal_lahir'] !== '') {
            $tanggal = $data['tanggal_lahir'];

            if (is_numeric($tanggal)) {
                // Serial date pada Excel.
                $tanggal = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $tanggal)->format('Y-m-d');
            } else {
                $waktu = strtotime((string) $tanggal);
                $tanggal = $waktu === false ? $tanggal : date('Y-m-d', $waktu);
            }

            $data['tanggal_lahir'] = $tanggal;
        }

        if (isset($data['jenis_kelamin']) && $data['jenis_kelamin'] !== '') {
            $jk = strtoupper(substr((string) $data['jenis_kelamin'], 0, 1));
            $data['jenis_kelamin'] = in_array($jk, ['L', 'P'], true) ? $jk : '';
        }

        if ($jenis === 'siswa' && isset($data['kelas']) && $data['kelas'] !== '') {
            $data['kelas'] = (string) preg_replace('/\s+/', '', (string) $data['kelas']);
        }

        if ($jenis === 'guru' && isset($data['nip']) && $data['nip'] !== '') {
            $data['nip'] = (string) preg_replace('/\s+/', '', (string) $data['nip']);
        }

        if ($jenis === 'siswa' && isset($data['nisn']) && $data['nisn'] !== '') {
            $data['nisn'] = (string) preg_replace('/\s+/', '', (string) $data['nisn']);
        }

        return $data;
    }
}
