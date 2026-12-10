<?php

namespace App\Database\Seeds;

use App\Models\GuruModel;
use App\Models\MataPelajaranModel;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;
use Throwable;

/**
 * Seeder guru pengampu mata pelajaran SD Katolik Bombo.
 *
 * Langkah:
 * 1. Memastikan mata pelajaran yang dipakai ada di tabel `mata_pelajaran`
 *    (dicari berdasarkan `kode`, dibuat bila belum ada, yang sudah ada tidak diubah).
 * 2. Mengisi tabel `pengampu` (guru_id, mapel_id, kelas_id, tahun_ajaran_id)
 *    untuk tahun ajaran yang aktif (`tahun_ajaran.is_active = 1`).
 *
 * Prasyarat: data guru sudah diimpor (ImportSeeder) dan tabel `kelas` sudah terisi.
 * Guru dicocokkan berdasarkan nama lengkap tanpa gelar; guru yang tidak ditemukan
 * dilaporkan dan dilewati.
 *
 * Pembagian kelas: bila `kelas` pada PENGAMPU bernilai null, guru mengampu mapel itu
 * di SEMUA kelas yang ada. Isi dengan daftar nama kelas (mis. ['1', '2', '3A', '3B'])
 * untuk membatasi.
 *
 * Idempoten: dijalankan ulang tidak membuat data ganda. Seluruh proses satu transaksi.
 */
class GuruMapelSeeder extends Seeder
{
    /**
     * Mata pelajaran yang dipakai, berdasarkan kode.
     * Kode BIN, MAT, dan PAK sama dengan KelasMapelSeeder.
     *
     * @var array<string, array{nama: string, deskripsi: string}>
     */
    private const MAPEL = [
        'BIN'  => [
            'nama'      => 'Bahasa Indonesia',
            'deskripsi' => 'Pembelajaran membaca, menulis, dan berbicara pada Kurikulum Merdeka.',
        ],
        'PKN'  => [
            'nama'      => 'Pendidikan Pancasila',
            'deskripsi' => 'Pembelajaran nilai Pancasila, kewarganegaraan, dan kehidupan bermasyarakat.',
        ],
        'IPAS' => [
            'nama'      => 'Ilmu Pengetahuan Alam dan Sosial',
            'deskripsi' => 'Pembelajaran terpadu ilmu alam dan ilmu sosial pada Kurikulum Merdeka.',
        ],
        'PJOK' => [
            'nama'      => 'Pendidikan Jasmani, Olahraga, dan Kesehatan',
            'deskripsi' => 'Pembelajaran aktivitas jasmani, olahraga, dan pola hidup sehat.',
        ],
    ];

    /**
     * Pengampu: nama guru (tanpa gelar), kode mapel, dan daftar nama kelas
     * (null = semua kelas).
     *
     * @var list<array{nama: string, kode: string, kelas: list<string>|null}>
     */
    private const PENGAMPU = [
        ['nama' => 'Anastasia Ambu Tenggo', 'kode' => 'BIN',  'kelas' => null],
        ['nama' => 'Regina Radu Pala',      'kode' => 'PKN',  'kelas' => null],
        ['nama' => 'Yohanes Yanto Mone',    'kode' => 'PKN',  'kelas' => null],
        ['nama' => 'Kristina Dengi Walu',   'kode' => 'IPAS', 'kelas' => null],
        ['nama' => 'Margareta Bali Mema',   'kode' => 'BIN',  'kelas' => null],
        ['nama' => 'Yakobus Kaka',          'kode' => 'PJOK', 'kelas' => null],
    ];

    /**
     * Titik masuk `php spark db:seed GuruMapelSeeder`.
     */
    public function run()
    {
        $tahun = $this->db->table('tahun_ajaran')->where('is_active', 1)->get()->getRowArray();

        if ($tahun === null) {
            CLI::error('Tidak ada tahun ajaran aktif (tahun_ajaran.is_active = 1).');

            return;
        }

        $petaKelas = [];
        foreach ($this->db->table('kelas')->select('id, nama')->get()->getResultArray() as $k) {
            $petaKelas[(string) $k['nama']] = (int) $k['id'];
        }

        if ($petaKelas === []) {
            CLI::error('Tabel kelas masih kosong.');

            return;
        }

        $mapelModel = new MataPelajaranModel();
        $guruModel  = new GuruModel();

        $mapelBaru  = 0;
        $dibuat     = 0;
        $sudahAda   = 0;
        $dilewati   = [];

        $this->db->transBegin();

        try {
            // 1. Mata pelajaran
            $idMapel = [];

            foreach (self::MAPEL as $kode => $data) {
                $ada = $mapelModel->where('kode', $kode)->first();

                if ($ada !== null) {
                    $idMapel[$kode] = (int) $ada['id'];
                    continue;
                }

                if (! $mapelModel->insert(['kode' => $kode] + $data)) {
                    throw new \RuntimeException(
                        'Mapel ' . $kode . ' gagal disimpan: ' . implode(', ', $mapelModel->errors())
                    );
                }

                $idMapel[$kode] = (int) $mapelModel->getInsertID();
                $mapelBaru++;
            }

            // 2. Pengampu
            foreach (self::PENGAMPU as $p) {
                $guru = $guruModel->where('nama_lengkap', $p['nama'])->first();

                if ($guru === null) {
                    $dilewati[] = $p['nama'] . ' (' . $p['kode'] . '): guru belum ada, jalankan ImportSeeder terlebih dahulu.';
                    continue;
                }

                $daftarKelas = $p['kelas'] ?? array_keys($petaKelas);

                foreach ($daftarKelas as $namaKelas) {
                    $namaKelas = (string) $namaKelas;

                    if (! isset($petaKelas[$namaKelas])) {
                        $dilewati[] = $p['nama'] . ' (' . $p['kode'] . '): kelas "' . $namaKelas . '" tidak ada di tabel kelas.';
                        continue;
                    }

                    $kunci = [
                        'guru_id'         => (int) $guru['id'],
                        'mapel_id'        => $idMapel[$p['kode']],
                        'kelas_id'        => $petaKelas[$namaKelas],
                        'tahun_ajaran_id' => (int) $tahun['id'],
                    ];

                    if ($this->db->table('pengampu')->where($kunci)->countAllResults() > 0) {
                        $sudahAda++;
                        continue;
                    }

                    $this->db->table('pengampu')->insert($kunci + [
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s'),
                        'is_demo'    => 0,
                    ]);
                    $dibuat++;
                }
            }

            if (! $this->db->transCommit()) {
                throw new \RuntimeException('Transaksi gagal di-commit.');
            }
        } catch (Throwable $e) {
            $this->db->transRollback();
            CLI::error('Seeder guru mapel dibatalkan: ' . $e->getMessage());

            return;
        }

        CLI::write('Seeder guru mapel selesai (tahun ajaran ' . $tahun['tahun'] . ' semester ' . $tahun['semester'] . ').', 'green');
        CLI::write('  Mapel baru      : ' . $mapelBaru);
        CLI::write('  Pengampu baru   : ' . $dibuat);
        CLI::write('  Sudah ada       : ' . $sudahAda);
        CLI::write('  Dilewati        : ' . count($dilewati));

        foreach ($dilewati as $pesan) {
            CLI::write('    - ' . $pesan, 'yellow');
        }
    }
}