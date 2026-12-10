<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AngketAspekModel;
use App\Models\AngketItemModel;
use App\Models\AngketModel;
use App\Models\AngketRespondenModel;
use App\Models\PengaturanModel;
use App\Services\EksporService;
use App\Services\KelayakanService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Modul G: pengelolaan instrumen angket kelayakan dan rekapnya.
 *
 * Struktur instrumen (aspek dan butir) dikunci setelah angket memiliki
 * responden agar persentase kelayakan yang sudah dihitung tidak berubah.
 */
class AngketController extends BaseController
{
    private AngketModel $angket;
    private AngketAspekModel $aspek;
    private AngketItemModel $item;
    private AngketRespondenModel $responden;
    private KelayakanService $kelayakan;

    public function __construct()
    {
        $this->angket    = new AngketModel();
        $this->aspek     = new AngketAspekModel();
        $this->item      = new AngketItemModel();
        $this->responden = new AngketRespondenModel();
        $this->kelayakan = new KelayakanService();
    }

    /**
     * Daftar instrumen angket.
     */
    public function index(): ResponseInterface|string
    {
        return $this->render('admin/angket/index', [
            'pageTitle' => 'Angket Kelayakan',
            'angket'    => $this->kelayakan->daftarAngket(),
        ]);
    }

    /**
     * Formulir tambah angket.
     */
    public function create(): ResponseInterface|string
    {
        return $this->render('admin/angket/form', [
            'pageTitle' => 'Tambah Angket Kelayakan',
            'angket'    => null,
        ]);
    }

    /**
     * Menyimpan angket baru.
     */
    public function save(): ResponseInterface
    {
        $data = $this->ambilDataAngket();

        if (! $this->validateData($data, $this->angket->rules())) {
            return redirect()
                ->to(route_to('admin.angket.create'))
                ->withInput()
                ->with('error', $this->pesanValidasi());
        }

        $this->angket->insert($data);

        return redirect()
            ->to(route_to('admin.angket'))
            ->with('success', 'Instrumen angket berhasil ditambahkan. Tambahkan aspek dan butir pernyataan sebelum mengaktifkannya.');
    }

    /**
     * Formulir ubah angket.
     */
    public function edit(int $id): ResponseInterface|string
    {
        $angket = $this->angket->find($id);

        if ($angket === null) {
            return redirect()->to(route_to('admin.angket'))->with('error', 'Instrumen angket tidak ditemukan.');
        }

        return $this->render('admin/angket/form', [
            'pageTitle' => 'Ubah Angket Kelayakan',
            'angket'    => $angket,
        ]);
    }

    /**
     * Menyimpan perubahan angket.
     */
    public function update(int $id): ResponseInterface
    {
        if ($this->angket->find($id) === null) {
            return redirect()->to(route_to('admin.angket'))->with('error', 'Instrumen angket tidak ditemukan.');
        }

        $data = $this->ambilDataAngket();

        if (! $this->validateData($data, $this->angket->rules($id))) {
            return redirect()
                ->to(route_to('admin.angket.edit', $id))
                ->withInput()
                ->with('error', $this->pesanValidasi());
        }

        if ($data['status'] === 'aktif' && ! $this->punyaButir($id)) {
            return redirect()
                ->to(route_to('admin.angket.edit', $id))
                ->withInput()
                ->with('error', 'Angket belum memiliki butir pernyataan sehingga belum dapat diaktifkan.');
        }

        $this->angket->update($id, $data);

        return redirect()
            ->to(route_to('admin.angket'))
            ->with('success', 'Instrumen angket berhasil diperbarui.');
    }

    /**
     * Menghapus angket beserta aspek, butir, dan jawabannya.
     */
    public function delete(int $id): ResponseInterface
    {
        if ($this->angket->find($id) === null) {
            return redirect()->to(route_to('admin.angket'))->with('error', 'Instrumen angket tidak ditemukan.');
        }

        if ($this->jumlahResponden($id) > 0) {
            return redirect()
                ->to(route_to('admin.angket'))
                ->with('error', 'Angket yang sudah memiliki responden tidak dapat dihapus.');
        }

        $this->angket->delete($id);

        return redirect()
            ->to(route_to('admin.angket'))
            ->with('success', 'Instrumen angket berhasil dihapus.');
    }

    /**
     * Mengubah status angket (draft, aktif, selesai).
     */
    public function ubahStatus(int $id): ResponseInterface
    {
        if ($this->angket->find($id) === null) {
            return redirect()->to(route_to('admin.angket'))->with('error', 'Instrumen angket tidak ditemukan.');
        }

        $status = (string) $this->request->getPost('status');

        if (! in_array($status, ['draft', 'aktif', 'selesai'], true)) {
            return redirect()->to(route_to('admin.angket'))->with('error', 'Status angket tidak dikenal.');
        }

        if ($status === 'aktif' && ! $this->punyaButir($id)) {
            return redirect()
                ->to(route_to('admin.angket'))
                ->with('error', 'Angket belum memiliki butir pernyataan sehingga belum dapat diaktifkan.');
        }

        $this->angket->update($id, ['status' => $status]);

        return redirect()
            ->to(route_to('admin.angket'))
            ->with('success', 'Status angket berhasil diubah menjadi ' . $status . '.');
    }

    /**
     * Halaman pengelolaan aspek dan butir pernyataan.
     */
    public function kelola(int $id): ResponseInterface|string
    {
        $struktur = $this->kelayakan->angketTerstruktur($id);

        if ($struktur === null) {
            return redirect()->to(route_to('admin.angket'))->with('error', 'Instrumen angket tidak ditemukan.');
        }

        return $this->render('admin/angket/kelola', [
            'pageTitle'      => 'Kelola Butir Angket',
            'angket'         => $struktur['angket'],
            'aspek'          => $struktur['aspek'],
            'ideal'          => $struktur['ideal'],
            'terkunci'       => $this->jumlahResponden($id) > 0,
            'jumlahResponden' => $this->jumlahResponden($id),
        ]);
    }

    /**
     * Menyimpan aspek baru.
     */
    public function simpanAspek(int $id): ResponseInterface
    {
        if ($this->angket->find($id) === null) {
            return redirect()->to(route_to('admin.angket'))->with('error', 'Instrumen angket tidak ditemukan.');
        }

        if ($this->terkunci($id)) {
            return redirect()->to(route_to('admin.angket.kelola', $id))->with('error', 'Aspek tidak dapat ditambah karena angket sudah memiliki responden.');
        }

        $data = [
            'angket_id'  => $id,
            'nama_aspek' => trim((string) $this->request->getPost('nama_aspek')),
            'deskripsi'  => trim((string) $this->request->getPost('deskripsi')),
            'urutan'     => max(1, (int) $this->request->getPost('urutan')),
            'is_demo'    => 0,
        ];

        if (! $this->validateData($data, $this->aspek->rules())) {
            return redirect()
                ->to(route_to('admin.angket.kelola', $id))
                ->withInput()
                ->with('error', $this->pesanValidasi());
        }

        $this->aspek->insert($data);

        return redirect()->to(route_to('admin.angket.kelola', $id))->with('success', 'Aspek berhasil ditambahkan.');
    }

    /**
     * Menyimpan perubahan aspek.
     */
    public function updateAspek(int $id, int $aspekId): ResponseInterface
    {
        if ($this->aspekMilikAngket($aspekId, $id) === null) {
            return redirect()->to(route_to('admin.angket.kelola', $id))->with('error', 'Aspek tidak ditemukan.');
        }

        if ($this->terkunci($id)) {
            return redirect()->to(route_to('admin.angket.kelola', $id))->with('error', 'Aspek tidak dapat diubah karena angket sudah memiliki responden.');
        }

        $data = [
            'angket_id'  => $id,
            'nama_aspek' => trim((string) $this->request->getPost('nama_aspek')),
            'deskripsi'  => trim((string) $this->request->getPost('deskripsi')),
            'urutan'     => max(1, (int) $this->request->getPost('urutan')),
        ];

        if (! $this->validateData($data, $this->aspek->rules($aspekId))) {
            return redirect()
                ->to(route_to('admin.angket.kelola', $id))
                ->withInput()
                ->with('error', $this->pesanValidasi());
        }

        $this->aspek->update($aspekId, $data);

        return redirect()->to(route_to('admin.angket.kelola', $id))->with('success', 'Aspek berhasil diperbarui.');
    }

    /**
     * Menghapus aspek beserta butirnya.
     */
    public function hapusAspek(int $id, int $aspekId): ResponseInterface
    {
        if ($this->aspekMilikAngket($aspekId, $id) === null) {
            return redirect()->to(route_to('admin.angket.kelola', $id))->with('error', 'Aspek tidak ditemukan.');
        }

        if ($this->terkunci($id)) {
            return redirect()->to(route_to('admin.angket.kelola', $id))->with('error', 'Aspek tidak dapat dihapus karena angket sudah memiliki responden.');
        }

        $this->aspek->delete($aspekId);

        return redirect()->to(route_to('admin.angket.kelola', $id))->with('success', 'Aspek beserta butirnya berhasil dihapus.');
    }

    /**
     * Menyimpan butir pernyataan baru.
     */
    public function simpanItem(int $id): ResponseInterface
    {
        if ($this->angket->find($id) === null) {
            return redirect()->to(route_to('admin.angket'))->with('error', 'Instrumen angket tidak ditemukan.');
        }

        if ($this->terkunci($id)) {
            return redirect()->to(route_to('admin.angket.kelola', $id))->with('error', 'Butir tidak dapat ditambah karena angket sudah memiliki responden.');
        }

        $data = $this->ambilDataItem($id);

        if (! $this->validateData($data, $this->item->rules())) {
            return redirect()
                ->to(route_to('admin.angket.kelola', $id))
                ->withInput()
                ->with('error', $this->pesanValidasi());
        }

        if ($this->aspekMilikAngket((int) $data['aspek_id'], $id) === null) {
            return redirect()->to(route_to('admin.angket.kelola', $id))->with('error', 'Aspek yang dipilih bukan bagian dari angket ini.');
        }

        $this->item->insert($data);

        return redirect()->to(route_to('admin.angket.kelola', $id))->with('success', 'Butir pernyataan berhasil ditambahkan.');
    }

    /**
     * Menyimpan perubahan butir pernyataan.
     */
    public function updateItem(int $id, int $itemId): ResponseInterface
    {
        if ($this->itemMilikAngket($itemId, $id) === null) {
            return redirect()->to(route_to('admin.angket.kelola', $id))->with('error', 'Butir pernyataan tidak ditemukan.');
        }

        if ($this->terkunci($id)) {
            return redirect()->to(route_to('admin.angket.kelola', $id))->with('error', 'Butir tidak dapat diubah karena angket sudah memiliki responden.');
        }

        $data = $this->ambilDataItem($id);

        if (! $this->validateData($data, $this->item->rules($itemId))) {
            return redirect()
                ->to(route_to('admin.angket.kelola', $id))
                ->withInput()
                ->with('error', $this->pesanValidasi());
        }

        if ($this->aspekMilikAngket((int) $data['aspek_id'], $id) === null) {
            return redirect()->to(route_to('admin.angket.kelola', $id))->with('error', 'Aspek yang dipilih bukan bagian dari angket ini.');
        }

        $this->item->update($itemId, $data);

        return redirect()->to(route_to('admin.angket.kelola', $id))->with('success', 'Butir pernyataan berhasil diperbarui.');
    }

    /**
     * Menghapus butir pernyataan.
     */
    public function hapusItem(int $id, int $itemId): ResponseInterface
    {
        if ($this->itemMilikAngket($itemId, $id) === null) {
            return redirect()->to(route_to('admin.angket.kelola', $id))->with('error', 'Butir pernyataan tidak ditemukan.');
        }

        if ($this->terkunci($id)) {
            return redirect()->to(route_to('admin.angket.kelola', $id))->with('error', 'Butir tidak dapat dihapus karena angket sudah memiliki responden.');
        }

        $this->item->delete($itemId);

        return redirect()->to(route_to('admin.angket.kelola', $id))->with('success', 'Butir pernyataan berhasil dihapus.');
    }

    /**
     * Rekap kelayakan sebuah angket.
     */
    public function rekap(int $id): ResponseInterface|string
    {
        $rekap = $this->kelayakan->rekap($id);

        if ($rekap['angket'] === null) {
            return redirect()->to(route_to('admin.angket'))->with('error', 'Instrumen angket tidak ditemukan.');
        }

        return $this->render('admin/angket/rekap', [
            'pageTitle' => 'Rekap Kelayakan Angket',
            'rekap'     => $rekap,
            'urlExcel'  => route_to('admin.angket.ekspor', $id),
            'urlPdf'    => route_to('admin.angket.pdf', $id),
        ]);
    }

    /**
     * Ekspor rekap kelayakan ke Excel.
     */
    public function ekspor(int $id): ResponseInterface
    {
        $rekap = $this->kelayakan->rekap($id);

        if ($rekap['angket'] === null) {
            return redirect()->to(route_to('admin.angket'))->with('error', 'Instrumen angket tidak ditemukan.');
        }

        $spreadsheet = (new EksporService())->eksporKelayakan($rekap, $rekap['baris']);

        return $this->responsExcel($spreadsheet, 'rekap-kelayakan-' . $this->namaBerkas($rekap['angket']['kode']));
    }

    /**
     * Ekspor rekap kelayakan ke PDF.
     */
    public function pdf(int $id): ResponseInterface
    {
        $rekap = $this->kelayakan->rekap($id);

        if ($rekap['angket'] === null) {
            return redirect()->to(route_to('admin.angket'))->with('error', 'Instrumen angket tidak ditemukan.');
        }

        $baris = [];

        foreach ($rekap['baris'] as $no => $item) {
            $baris[] = [
                (string) ($no + 1),
                (string) $item['nama_tampil'],
                (string) ($item['kelompok'] ?? '-'),
                (string) ($item['tanggal'] ?? '-'),
                number_format((float) $item['total_aktual'], 2, ',', '.'),
                number_format((float) $item['total_ideal'], 2, ',', '.'),
                number_format((float) $item['persentase'], 2, ',', '.') . '%',
                (string) ($item['kategori']['nama'] ?? '-'),
                (string) ($item['interpretasi']['teks'] ?? $item['kategori']['keterangan'] ?? '-'),
                (string) ($item['saran'] ?: '-'),
            ];
        }

        $pengaturan = (new PengaturanModel())->aktif();

        $isi = (new EksporService())->pdfDaftar(
            'Rekap Kelayakan Angket',
            ['No', 'Responden', 'Kelompok', 'Tanggal', 'Skor Aktual', 'Skor Ideal', 'Persentase', 'Kategori', 'Interpretasi', 'Saran'],
            $baris,
            [
                'sekolah'         => $pengaturan['nama_sekolah'] ?? 'E-Belajar SDK Bombo',
                'angket'          => $rekap['angket']['judul'],
                'kelompok'        => $rekap['label_kelompok'],
                'responden'       => (string) $rekap['jumlah_responden'],
                'persentase'      => number_format((float) $rekap['persentase'], 2, ',', '.') . '%',
                'kategori'        => (string) ($rekap['kategori']['nama'] ?? '-'),
            ]
        );

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="rekap-kelayakan-' . $this->namaBerkas($rekap['angket']['kode']) . '.pdf"')
            ->setHeader('Cache-Control', 'max-age=0')
            ->setBody($isi);
    }

    /**
     * Membaca data formulir angket.
     *
     * @return array<string, int|string>
     */
    private function ambilDataAngket(): array
    {
        return [
            'kode'               => trim((string) $this->request->getPost('kode')),
            'judul'              => trim((string) $this->request->getPost('judul')),
            'deskripsi'          => trim((string) $this->request->getPost('deskripsi')),
            'kelompok_responden' => (string) $this->request->getPost('kelompok_responden'),
            'status'             => (string) $this->request->getPost('status'),
            'is_demo'            => 0,
        ];
    }

    /**
     * Membaca data formulir butir.
     *
     * @return array<string, int|float|string>
     */
    private function ambilDataItem(int $angketId): array
    {
        return [
            'angket_id'  => $angketId,
            'aspek_id'   => (int) $this->request->getPost('aspek_id'),
            'pertanyaan' => trim((string) $this->request->getPost('pertanyaan')),
            'skala_min'  => max(1, (int) $this->request->getPost('skala_min')),
            'skala_max'  => min(5, max(1, (int) $this->request->getPost('skala_max'))),
            'bobot'      => (float) $this->request->getPost('bobot'),
            'urutan'     => max(1, (int) $this->request->getPost('urutan')),
            'is_demo'    => 0,
        ];
    }

    /**
     * Jumlah responden sebuah angket.
     */
    private function jumlahResponden(int $angketId): int
    {
        return $this->responden->where('angket_id', $angketId)->countAllResults();
    }

    /**
     * Apakah struktur angket sudah terkunci karena ada responden.
     */
    private function terkunci(int $angketId): bool
    {
        return $this->jumlahResponden($angketId) > 0;
    }

    /**
     * Apakah angket sudah memiliki butir.
     */
    private function punyaButir(int $angketId): bool
    {
        return $this->item->where('angket_id', $angketId)->countAllResults() > 0;
    }

    /**
     * Mencari aspek yang menjadi bagian sebuah angket.
     *
     * @return array<string, mixed>|null
     */
    private function aspekMilikAngket(int $aspekId, int $angketId): ?array
    {
        return $this->aspek
            ->where('id', $aspekId)
            ->where('angket_id', $angketId)
            ->first();
    }

    /**
     * Mencari butir yang menjadi bagian sebuah angket.
     *
     * @return array<string, mixed>|null
     */
    private function itemMilikAngket(int $itemId, int $angketId): ?array
    {
        return $this->item
            ->where('id', $itemId)
            ->where('angket_id', $angketId)
            ->first();
    }

    /**
     * Nama berkas aman dari kode angket.
     */
    private function namaBerkas(string $kode): string
    {
        $bersih = preg_replace('/[^A-Za-z0-9_-]+/', '-', $kode) ?? 'angket';

        return trim($bersih, '-') === '' ? 'angket' : trim($bersih, '-');
    }
}
