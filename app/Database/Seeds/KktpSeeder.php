<?php

namespace App\Database\Seeds;

use App\Models\KelasModel;
use App\Models\MapelKktpModel;
use App\Models\MataPelajaranModel;
use App\Models\TahunAjaranModel;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;
use RuntimeException;

/**
 * Seeder KKTP (Kriteria Ketercapaian Tujuan Pembelajaran) dan nilai
 * ketuntasan (KKM) per mata pelajaran dan kelas pada tahun ajaran aktif.
 *
 * Untuk setiap kombinasi mata pelajaran x kelas yang ada dibuat satu
 * KKTP dengan kode "{KODEMAPEL}-{TINGKAT}" (mis. MAT-5 untuk rombel
 * 5A maupun 5B), skor maks 100, bobot 1, dan KKM bawaan 75.
 * Deskripsi adalah tujuan pembelajaran umum per tingkat yang dapat
 * disesuaikan kembali melalui menu KKTP.
 *
 * Idempoten: baris yang sudah ada (mapel, kelas, tahun ajaran, kode)
 * dilewati sehingga menjalankan seeder berulang tidak menggandakan data.
 *
 * Perintah menjalankan:
 *     php spark db:seed KktpSeeder
 */
class KktpSeeder extends Seeder
{
    /**
     * Nilai ketuntasan bawaan untuk seluruh KKTP yang dibuat seeder ini.
     */
    private const NILAI_KKM = 75;

    /**
     * Tujuan pembelajaran umum per mata pelajaran dan tingkat kelas.
     *
     * @var array<string, array<int, string>>
     */
    private const TUJUAN = [
        'MAT' => [
            1 => 'Siswa dapat mengenal bilangan bulat sampai 100 dengan tepat.',
            2 => 'Siswa dapat melakukan penjumlahan dan pengurangan bilangan sampai 500 dengan tepat.',
            3 => 'Siswa dapat melakukan perkalian dan pembagian bilangan dasar dengan tepat.',
            4 => 'Siswa dapat mengenal pecahan sederhana dan satuan pengukuran panjang dan berat.',
            5 => 'Siswa dapat mengolah pecahan, desimal, dan bangun datar dengan tepat.',
            6 => 'Siswa dapat melakukan operasi hitung campuran dan mengenal bangun ruang.',
        ],
        'BIN' => [
            1 => 'Siswa dapat mengenal huruf dan kata serta membaca kalimat sederhana dengan lancar.',
            2 => 'Siswa dapat membaca teks pendek dan menjawab pertanyaan tentang isinya.',
            3 => 'Siswa dapat memahami isi teks narasi dan informasi sederhana.',
            4 => 'Siswa dapat menemukan gagasan pokok dari sebuah paragraf.',
            5 => 'Siswa dapat menyimpulkan isi teks informasi dan narasi.',
            6 => 'Siswa dapat menganalisis isi teks dan menyajikan tanggapan secara lisan dan tertulis.',
        ],
        'PAK' => [
            1 => 'Siswa dapat mensyukuri ciptaan Tuhan dan membiasakan diri berdoa.',
            2 => 'Siswa dapat hidup rukun dan menolong sesama dalam keluarga dan sekolah.',
            3 => 'Siswa dapat meneladani sikap Yesus dalam kehidupan sehari-hari.',
            4 => 'Siswa dapat menunjukkan sikap tanggung jawab dan kejujuran.',
            5 => 'Siswa dapat menunjukkan iman dan pelayanan dalam komunitas.',
            6 => 'Siswa dapat menunjukkan iman yang dewasa dan mengenal panggilan hidup.',
        ],
    ];

    public function run()
    {
        $tahunAktif = (new TahunAjaranModel())
            ->where('is_active', 1)
            ->orderBy('id', 'DESC')
            ->first();

        if ($tahunAktif === null) {
            // Dilewati tanpa menggagalkan seluruh rangkaian ProduksiSeeder
            // (produksi maupun instalasi baru). Jalankan kembali seeder ini
            // setelah tahun ajaran aktif ditetapkan; sifatnya idempoten.
            CLI::write(
                'Seeder KKTP dilewati: tahun ajaran aktif belum ditetapkan. '
                . 'Tetapkan tahun ajaran aktif melalui menu Tahun Ajaran, lalu jalankan '
                . '"php spark db:seed KktpSeeder" kembali.'
            );

            return;
        }

        $model  = new MapelKktpModel();
        $dibuat = 0;
        $dilewati = 0;

        foreach ((new MataPelajaranModel())->orderBy('id', 'ASC')->findAll() as $mapel) {
            foreach ((new KelasModel())->orderBy('id', 'ASC')->findAll() as $kelas) {
                $tingkat = self::tingkatDariKelas($kelas);

                if ($tingkat === null) {
                    $dilewati++;
                    continue;
                }

                $kodeMapel = strtoupper(trim((string) ($mapel['kode'] ?? '')));
                $kode      = $kodeMapel . '-' . $tingkat;

                $ada = $model->where('mapel_id', (int) $mapel['id'])
                    ->where('kelas_id', (int) $kelas['id'])
                    ->where('tahun_ajaran_id', (int) $tahunAktif['id'])
                    ->where('kode', $kode)
                    ->first();

                if ($ada !== null) {
                    $dilewati++;
                    continue;
                }

                $tersimpan = $model->insert([
                    'is_demo'         => 0,
                    'mapel_id'        => (int) $mapel['id'],
                    'kelas_id'        => (int) $kelas['id'],
                    'tahun_ajaran_id' => (int) $tahunAktif['id'],
                    'kode'            => $kode,
                    'deskripsi'       => self::deskripsi((string) ($mapel['kode'] ?? ''), (string) ($mapel['nama'] ?? ''), $tingkat),
                    'skor_maks'       => 100,
                    'bobot'           => 1,
                    'nilai_kkm'       => self::NILAI_KKM,
                ]);

                if (! $tersimpan) {
                    throw new RuntimeException(
                        'KKTP ' . $kode . ' untuk ' . ($mapel['nama'] ?? 'mata pelajaran')
                        . ' kelas ' . ($kelas['nama'] ?? '?') . ' gagal disimpan: '
                        . implode(', ', $model->errors())
                    );
                }

                $dibuat++;
            }
        }

        CLI::write(
            'Seeder KKTP selesai (tahun ajaran ' . $tahunAktif['tahun'] . ' semester ' . $tahunAktif['semester']
            . '): ' . $dibuat . ' dibuat, ' . $dilewati . ' dilewati (sudah ada).'
        );
    }

    /**
     * Tingkat kelas (1-6) dari kolom tingkat atau nama kelas.
     *
     * @param array<string, mixed> $kelas
     */
    private static function tingkatDariKelas(array $kelas): ?int
    {
        foreach (['tingkat', 'nama'] as $kolom) {
            $teks = trim((string) ($kelas[$kolom] ?? ''));

            if ($teks !== '' && preg_match('/(\d{1,2})/', $teks, $cocok) === 1) {
                $tingkat = (int) $cocok[1];

                if ($tingkat >= 1 && $tingkat <= 6) {
                    return $tingkat;
                }
            }
        }

        return null;
    }

    /**
     * Deskripsi tujuan pembelajaran untuk satu mata pelajaran dan tingkat.
     */
    private static function deskripsi(string $kodeMapel, string $namaMapel, int $tingkat): string
    {
        $kodeMapel = strtoupper(trim($kodeMapel));

        return self::TUJUAN[$kodeMapel][$tingkat]
            ?? 'Siswa dapat memahami dan menerapkan materi ' . ($namaMapel !== '' ? $namaMapel : 'mata pelajaran')
               . ' tingkat kelas ' . $tingkat . ' sesuai tujuan pembelajaran dengan tepat.';
    }
}
