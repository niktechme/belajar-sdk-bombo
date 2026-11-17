<?php

namespace App\Controllers;

use App\Models\PengaturanModel;
use App\Services\EfektivitasService;
use App\Services\EksporService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Laporan efektivitas belajar (Modul F) untuk admin dan guru.
 *
 * Controller ini hanya mengatur tampilan, filter, dan ekspor. Seluruh
 * perhitungan N-Gain dan ketuntasan berada pada `EfektivitasService`.
 * Lingkup data ditentukan oleh `scopeGuruId()` pada masing-masing area.
 */
abstract class BaseEfektivitasController extends BaseController
{
    protected EfektivitasService $efektivitas;

    public function __construct()
    {
        $this->efektivitas = new EfektivitasService();
    }

    /**
     * Id guru yang membatasi data, atau null untuk seluruh data (admin).
     */
    abstract protected function scopeGuruId(): ?int;

    /**
     * Path view halaman laporan.
     */
    abstract protected function tampilan(): string;

    /**
     * Nama rute halaman index (mis. `admin.efektivitas`).
     */
    abstract protected function ruteIndex(): string;

    /**
     * Judul halaman laporan.
     */
    abstract protected function judulLaporan(): string;

    /**
     * Halaman laporan efektivitas belajar.
     */
    public function index(): ResponseInterface|string
    {
        $filter = $this->ambilFilter();
        $data   = $this->siapkanData($filter);
        $filter['post_test_id'] = $data['post_test_id'];

        return $this->render($this->tampilan(), [
            'pageTitle'       => $this->judulLaporan(),
            'judulLaporan'    => $this->judulLaporan(),
            'laporan'         => $data['laporan'],
            'daftarPasangan'  => $data['daftar'],
            'opsiMapel'       => $data['mapel'],
            'opsiKelas'       => $data['kelas'],
            'filter'          => $filter,
            'urlFilter'       => route_to($this->ruteIndex()),
            'urlExcel'        => route_to($this->ruteIndex() . '.ekspor'),
            'urlPdf'          => route_to($this->ruteIndex() . '.pdf'),
        ]);
    }

    /**
     * Ekspor rekap efektivitas ke Excel.
     */
    public function ekspor(): ResponseInterface
    {
        $data = $this->siapkanData($this->ambilFilter());

        $spreadsheet = (new EksporService())->eksporEfektivitas($data['laporan']['baris'], [
            'kelas' => $data['laporan']['pasangan']['kelas_nama'] ?? '',
        ]);

        return $this->responsExcel($spreadsheet, 'efektivitas-belajar-' . date('Ymd'));
    }

    /**
     * Ekspor rekap efektivitas ke PDF.
     */
    public function pdf(): ResponseInterface
    {
        $data    = $this->siapkanData($this->ambilFilter());
        $laporan = $data['laporan'];
        $baris   = [];

        foreach ($laporan['baris'] as $no => $item) {
            $baris[] = [
                (string) ($no + 1),
                (string) $item['nisn'],
                (string) $item['nama_lengkap'],
                $this->formatNilai($item['nilai_pre']),
                $this->formatNilai($item['nilai_post']),
                $item['gain'] === null ? '-' : number_format((float) $item['gain'], 4, ',', '.'),
                (string) ($item['kategori'] ?? '-'),
                number_format((float) $item['kkm'], 2, ',', '.'),
                $item['tuntas'] === null ? '-' : ($item['tuntas'] ? 'Tuntas' : 'Belum Tuntas'),
            ];
        }

        $pasangan = $laporan['pasangan'];
        $pengaturan = (new PengaturanModel())->aktif();
        $meta     = [
            'sekolah'      => $pengaturan['nama_sekolah'] ?? 'E-Belajar SDK Bombo',
            'mata_pelajaran' => $pasangan['mapel_nama'] ?? '-',
            'kelas'        => isset($pasangan['kelas_nama']) ? 'Kelas ' . $pasangan['kelas_nama'] : '-',
            'pre_test'     => $laporan['pre']['judul'] ?? '-',
            'post_test'    => $pasangan['judul'] ?? '-',
            'tahun_ajaran' => isset($pasangan['tahun']) ? $pasangan['tahun'] . ' Semester ' . $pasangan['semester'] : '-',
            'kkm'          => number_format((float) $laporan['kkm'], 2, ',', '.'),
        ];

        $isi = (new EksporService())->pdfDaftar(
            'Laporan Efektivitas Belajar (N-Gain)',
            ['No', 'NISN', 'Nama Siswa', 'Pre-Test', 'Post-Test', 'N-Gain', 'Kategori', 'KKM', 'Ketuntasan'],
            $baris,
            $meta
        );

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="efektivitas-belajar-' . date('Ymd') . '.pdf"')
            ->setHeader('Cache-Control', 'max-age=0')
            ->setBody($isi);
    }

    /**
     * Membaca filter dari permintaan.
     *
     * @return array{post_test_id: int, mapel_id: int, kelas_id: int}
     */
    protected function ambilFilter(): array
    {
        return [
            'post_test_id' => (int) ($this->request->getGet('post_test_id') ?? 0),
            'mapel_id'     => (int) ($this->request->getGet('mapel_id') ?? 0),
            'kelas_id'     => (int) ($this->request->getGet('kelas_id') ?? 0),
        ];
    }

    /**
     * Menyiapkan daftar pasangan, pilihan filter, dan hasil rekap.
     *
     * @param array{post_test_id: int, mapel_id: int, kelas_id: int} $filter
     *
     * @return array<string, mixed>
     */
    protected function siapkanData(array $filter): array
    {
        $guruId = $this->scopeGuruId();
        $semua  = $this->efektivitas->daftarPasangan($guruId);

        $daftar = array_values(array_filter(
            $semua,
            static function (array $item) use ($filter): bool {
                if ($filter['mapel_id'] > 0 && (int) $item['mapel_id'] !== $filter['mapel_id']) {
                    return false;
                }

                if ($filter['kelas_id'] > 0 && (int) $item['kelas_id'] !== $filter['kelas_id']) {
                    return false;
                }

                return true;
            }
        ));

        $idTersedia = array_map(static fn (array $item): int => (int) $item['id'], $daftar);
        $postTestId = $filter['post_test_id'];

        if ($postTestId <= 0 || ! in_array($postTestId, $idTersedia, true)) {
            $postTestId = $idTersedia[0] ?? 0;
        }

        $laporan = $postTestId > 0
            ? $this->efektivitas->rekap($postTestId, $guruId)
            : $this->efektivitas->rekapKosong();

        return [
            'laporan'      => $laporan,
            'daftar'       => $daftar,
            'mapel'        => $this->opsiUnik($semua, 'mapel_id', 'mapel_nama'),
            'kelas'        => $this->opsiUnik($semua, 'kelas_id', 'kelas_nama'),
            'post_test_id' => $postTestId,
        ];
    }

    /**
     * Mengambil pasangan unik untuk pilihan filter.
     *
     * @param list<array<string, mixed>> $daftar
     *
     * @return list<array{id: int, nama: string}>
     */
    protected function opsiUnik(array $daftar, string $kolomId, string $kolomNama): array
    {
        $hasil = [];

        foreach ($daftar as $item) {
            $id = (int) $item[$kolomId];

            if (! isset($hasil[$id])) {
                $hasil[$id] = [
                    'id'   => $id,
                    'nama' => (string) $item[$kolomNama],
                ];
            }
        }

        return array_values($hasil);
    }

    /**
     * Format nilai untuk laporan PDF.
     */
    protected function formatNilai(?float $nilai): string
    {
        return $nilai === null ? '-' : number_format($nilai, 2, ',', '.');
    }
}
