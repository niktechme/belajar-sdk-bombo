<?php

namespace App\Database\Seeds;

use App\Models\KelasModel;
use App\Models\MataPelajaranModel;
use App\Models\MateriModel;
use App\Models\PengampuModel;
use App\Models\SoalModel;
use App\Models\SoalOpsiModel;
use App\Models\TahunAjaranModel;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;
use RuntimeException;
use Throwable;

/**
 * Seeder materi pembelajaran dan bank soal untuk tingkat kelas 5 dan 6.
 *
 * Untuk setiap mata pelajaran (MAT, BIN, PAK) dan setiap rombel tingkat
 * 5/6 dibuat satu materi terbit beserta lima soal pilihan ganda yang
 * tertaut kepadanya. Guru pemilik materi/soal diambil dari data
 * pengampu pada tahun ajaran aktif; kombinasi tanpa pengampu dilewati.
 *
 * Idempoten: materi yang sudah ada (mapel, kelas, guru, judul) dan soal
 * yang sudah ada (mapel, kelas, materi, pertanyaan) dilewati, sehingga
 * menjalankan seeder berulang tidak menggandakan data.
 *
 * Seeder ini tidak didaftarkan di ProduksiSeeder karena membutuhkan
 * guru dan pengampu terisi terlebih dahulu.
 *
 * Perintah menjalankan:
 *     php spark db:seed MateriSoalKelas56Seeder
 */
class MateriSoalKelas56Seeder extends Seeder
{
    /**
     * Tingkat kelas yang memperoleh materi dan bank soal dari seeder ini.
     *
     * @var list<int>
     */
    private const TINGKAT_IZIN = [5, 6];

    public function run()
    {
        $tahunAktif = (new TahunAjaranModel())
            ->where('is_active', 1)
            ->orderBy('id', 'DESC')
            ->first();

        if ($tahunAktif === null) {
            throw new RuntimeException(
                'Tahun ajaran aktif belum ditetapkan. Tetapkan tahun ajaran aktif melalui menu Tahun Ajaran sebelum menjalankan seeder materi/soal.'
            );
        }

        $materiModel = new MateriModel();
        $soalModel   = new SoalModel();
        $opsiModel   = new SoalOpsiModel();
        $pengampu    = new PengampuModel();

        $materiDibuat = $materiDilewati = $soalDibuat = $soalDilewati = $tanpaPengampu = 0;

        $db = db_connect();
        $db->transBegin();

        try {
            foreach ((new MataPelajaranModel())->orderBy('id', 'ASC')->findAll() as $mapel) {
                $kodeMapel = strtoupper(trim((string) ($mapel['kode'] ?? '')));
                $topikPerTingkat = self::TOPIK[$kodeMapel] ?? null;

                if ($topikPerTingkat === null) {
                    continue;
                }

                foreach ((new KelasModel())->orderBy('id', 'ASC')->findAll() as $kelas) {
                    $tingkat = self::tingkatDariKelas($kelas);

                    if ($tingkat === null || ! in_array($tingkat, self::TINGKAT_IZIN, true)) {
                        continue;
                    }

                    $guruPengampu = $pengampu
                        ->where('mapel_id', (int) $mapel['id'])
                        ->where('kelas_id', (int) $kelas['id'])
                        ->where('tahun_ajaran_id', (int) $tahunAktif['id'])
                        ->orderBy('id', 'ASC')
                        ->first();

                    if ($guruPengampu === null) {
                        $tanpaPengampu++;
                        continue;
                    }

                    $topik  = $topikPerTingkat[$tingkat];
                    $guruId = (int) $guruPengampu['guru_id'];

                    $materiAda = $materiModel
                        ->where('mapel_id', (int) $mapel['id'])
                        ->where('kelas_id', (int) $kelas['id'])
                        ->where('guru_id', $guruId)
                        ->where('judul', $topik['judul'])
                        ->first();

                    if ($materiAda !== null) {
                        $materiId = (int) $materiAda['id'];
                        $materiDilewati++;
                    } else {
                        $tersimpan = $materiModel->insert([
                            'is_demo'             => 0,
                            'mapel_id'            => (int) $mapel['id'],
                            'kelas_id'            => (int) $kelas['id'],
                            'guru_id'             => $guruId,
                            'judul'               => $topik['judul'],
                            'tujuan_pembelajaran' => $topik['tujuan'],
                            'isi'                 => $topik['isi'],
                            'gambar'              => '',
                            'tautan_video'        => '',
                            'durasi_menit'        => $topik['durasi'],
                            'urutan'              => $materiModel
                                ->where('mapel_id', (int) $mapel['id'])
                                ->where('kelas_id', (int) $kelas['id'])
                                ->countAllResults() + 1,
                            'status'              => 'terbit',
                        ]);

                        if (! $tersimpan) {
                            throw new RuntimeException(
                                'Materi "' . $topik['judul'] . '" gagal disimpan: ' . implode(', ', $materiModel->errors())
                            );
                        }

                        $materiId = (int) $materiModel->insertID();
                        $materiDibuat++;
                    }

                    foreach ($topik['soal'] as $soalData) {
                        $soalAda = $soalModel
                            ->where('mapel_id', (int) $mapel['id'])
                            ->where('kelas_id', (int) $kelas['id'])
                            ->where('materi_id', $materiId)
                            ->where('pertanyaan', $soalData['pertanyaan'])
                            ->first();

                        if ($soalAda !== null) {
                            $soalDilewati++;
                            continue;
                        }

                        $tersimpan = $soalModel->insert([
                            'is_demo'           => 0,
                            'mapel_id'          => (int) $mapel['id'],
                            'kelas_id'          => (int) $kelas['id'],
                            'materi_id'         => $materiId,
                            'guru_id'           => $guruId,
                            'jenis'             => 'pilihan_ganda',
                            'pertanyaan'        => $soalData['pertanyaan'],
                            'gambar'            => '',
                            'pembahasan'        => $soalData['pembahasan'],
                            'tingkat_kesukaran' => $soalData['kesukaran'],
                            'bobot'             => 1,
                        ]);

                        if (! $tersimpan) {
                            throw new RuntimeException(
                                'Soal "' . $soalData['pertanyaan'] . '" gagal disimpan: ' . implode(', ', $soalModel->errors())
                            );
                        }

                        $soalId = (int) $soalModel->insertID();
                        $soalDibuat++;

                        foreach ($soalData['opsi'] as $urutan => $opsi) {
                            $opsiModel->insert([
                                'is_demo'  => 0,
                                'soal_id'  => $soalId,
                                'label'    => $opsi['label'],
                                'isi'      => $opsi['isi'],
                                'is_kunci' => $opsi['is_kunci'],
                                'urutan'   => $urutan + 1,
                            ]);
                        }
                    }
                }
            }

            if (! $db->transCommit()) {
                throw new RuntimeException('Transaksi seeder materi/soal gagal diselesaikan.');
            }
        } catch (Throwable $e) {
            $db->transRollback();

            throw $e;
        }

        CLI::write(
            'Seeder materi/soal kelas 5-6 selesai: ' . $materiDibuat . ' materi dibuat, ' . $materiDilewati
            . ' materi dilewati, ' . $soalDibuat . ' soal dibuat, ' . $soalDilewati . ' soal dilewati, '
            . $tanpaPengampu . ' kombinasi dilewati (tanpa pengampu).'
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
     * Isi seeder per kode mata pelajaran dan tingkat kelas.
     *
     * @var array<string, array<int, array{judul: string, tujuan: string, isi: string, durasi: int, soal: list<array{pertanyaan: string, pembahasan: string, kesukaran: int, opsi: list<array{label: string, isi: string, is_kunci: int}>}>}>>
     */
    private const TOPIK = [
        'MAT' => [
            5 => [
                'judul'   => 'Pecahan Senilai dan Operasi Hitung Pecahan',
                'tujuan'  => 'Siswa dapat menentukan pecahan senilai serta melakukan penjumlahan dan pengurangan pecahan dengan tepat.',
                'isi'     => '<p>Pecahan senilai adalah pecahan yang nilainya sama walaupun pembilang dan penyebutnya berbeda. Pecahan senilai diperoleh dengan mengalikan atau membagi pembilang dan penyebut dengan bilangan yang sama. Contohnya, 1/2 senilai dengan 2/4 dan 3/6.</p>'
                    . '<p>Pada penjumlahan dan pengurangan pecahan berpenyebut sama, kita cukup menjumlahkan atau mengurangkan pembilangnya, sedangkan penyebutnya tetap. Contohnya, 2/3 + 1/3 = 3/3 = 1 dan 3/4 - 1/4 = 2/4 = 1/2.</p>'
                    . '<p>Perhatikan hasil pecahan yang masih dapat disederhanakan, misalnya 2/4 dapat disederhanakan menjadi 1/2 dengan membagi pembilang dan penyebutnya dengan 2.</p>',
                'durasi'  => 35,
                'soal'    => [
                    [
                        'pertanyaan' => 'Hasil dari 2/3 + 1/3 adalah...',
                        'pembahasan' => 'Penyebutnya sama, sehingga jumlahkan pembilangnya: 2 + 1 = 3, diperoleh 3/3 yang sama dengan 1.',
                        'kesukaran' => 1,
                        'opsi' => [
                            ['label' => 'A', 'isi' => '1/3', 'is_kunci' => 0],
                            ['label' => 'B', 'isi' => '1', 'is_kunci' => 1],
                            ['label' => 'C', 'isi' => '2/6', 'is_kunci' => 0],
                            ['label' => 'D', 'isi' => '3/6', 'is_kunci' => 0],
                        ],
                    ],
                    [
                        'pertanyaan' => 'Pecahan yang senilai dengan 1/2 adalah...',
                        'pembahasan' => 'Kalikan pembilang dan penyebut 1/2 dengan 2, diperoleh 2/4 yang nilainya sama dengan 1/2.',
                        'kesukaran' => 1,
                        'opsi' => [
                            ['label' => 'A', 'isi' => '2/3', 'is_kunci' => 0],
                            ['label' => 'B', 'isi' => '2/4', 'is_kunci' => 1],
                            ['label' => 'C', 'isi' => '3/5', 'is_kunci' => 0],
                            ['label' => 'D', 'isi' => '1/4', 'is_kunci' => 0],
                        ],
                    ],
                    [
                        'pertanyaan' => 'Hasil dari 3/4 - 1/4 adalah...',
                        'pembahasan' => 'Penyebutnya sama, kurangkan pembilangnya: 3 - 1 = 2, diperoleh 2/4 yang dapat disederhanakan menjadi 1/2.',
                        'kesukaran' => 2,
                        'opsi' => [
                            ['label' => 'A', 'isi' => '2/8', 'is_kunci' => 0],
                            ['label' => 'B', 'isi' => '1/2', 'is_kunci' => 1],
                            ['label' => 'C', 'isi' => '3/4', 'is_kunci' => 0],
                            ['label' => 'D', 'isi' => '1/4', 'is_kunci' => 0],
                        ],
                    ],
                    [
                        'pertanyaan' => 'Urutan pecahan 1/4, 1/2, dan 3/4 dari yang terkecil adalah...',
                        'pembahasan' => 'Dengan penyebut yang sama, nilainya adalah 1/4, lalu 2/4 (=1/2), lalu 3/4.',
                        'kesukaran' => 2,
                        'opsi' => [
                            ['label' => 'A', 'isi' => '1/2, 1/4, 3/4', 'is_kunci' => 0],
                            ['label' => 'B', 'isi' => '3/4, 1/2, 1/4', 'is_kunci' => 0],
                            ['label' => 'C', 'isi' => '1/4, 1/2, 3/4', 'is_kunci' => 1],
                            ['label' => 'D', 'isi' => '3/4, 1/4, 1/2', 'is_kunci' => 0],
                        ],
                    ],
                    [
                        'pertanyaan' => 'Ibu mempunyai gula 3/4 kg. Sebanyak 1/4 kg dipakai untuk membuat teh. Sisa gula Ibu sekarang adalah...',
                        'pembahasan' => 'Sisa gula adalah 3/4 - 1/4 = 2/4 kg = 1/2 kg.',
                        'kesukaran' => 3,
                        'opsi' => [
                            ['label' => 'A', 'isi' => '1/4 kg', 'is_kunci' => 0],
                            ['label' => 'B', 'isi' => '3/4 kg', 'is_kunci' => 0],
                            ['label' => 'C', 'isi' => '1 kg', 'is_kunci' => 0],
                            ['label' => 'D', 'isi' => '1/2 kg', 'is_kunci' => 1],
                        ],
                    ],
                ],
            ],
            6 => [
                'judul'   => 'Operasi Hitung Campuran dan Volume Bangun Ruang',
                'tujuan'  => 'Siswa dapat menyelesaikan operasi hitung campuran dengan urutan pengerjaan yang benar serta menghitung volume kubus dan balok.',
                'isi'     => '<p>Pada operasi hitung campuran, perkalian dan pembagian dikerjakan lebih dahulu daripada penjumlahan dan pengurangan. Tanda kurung dikerjakan paling awal. Contohnya, 120 + 30 x 4 sama dengan 120 + 120 = 240, bukan 600.</p>'
                    . '<p>Volume kubus adalah rusuk x rusuk x rusuk. Volume balok adalah panjang x lebar x tinggi. Satuannya adalah satuan kubik, misalnya cm3.</p>'
                    . '<p>Contohnya, kubus dengan rusuk 5 cm memiliki volume 5 x 5 x 5 = 125 cm3, sedangkan balok 10 cm x 5 cm x 4 cm memiliki volume 200 cm3.</p>',
                'durasi'  => 40,
                'soal'    => [
                    [
                        'pertanyaan' => 'Hasil dari 120 + 30 x 4 adalah...',
                        'pembahasan' => 'Perkalian dikerjakan lebih dahulu: 30 x 4 = 120, lalu 120 + 120 = 240.',
                        'kesukaran' => 2,
                        'opsi' => [
                            ['label' => 'A', 'isi' => '600', 'is_kunci' => 0],
                            ['label' => 'B', 'isi' => '180', 'is_kunci' => 0],
                            ['label' => 'C', 'isi' => '240', 'is_kunci' => 1],
                            ['label' => 'D', 'isi' => '300', 'is_kunci' => 0],
                        ],
                    ],
                    [
                        'pertanyaan' => 'Hasil dari (200 - 40) : 8 adalah...',
                        'pembahasan' => 'Di dalam tanda kurung dikerjakan lebih dahulu: 200 - 40 = 160, lalu 160 : 8 = 20.',
                        'kesukaran' => 2,
                        'opsi' => [
                            ['label' => 'A', 'isi' => '20', 'is_kunci' => 1],
                            ['label' => 'B', 'isi' => '25', 'is_kunci' => 0],
                            ['label' => 'C', 'isi' => '160', 'is_kunci' => 0],
                            ['label' => 'D', 'isi' => '10', 'is_kunci' => 0],
                        ],
                    ],
                    [
                        'pertanyaan' => 'Volume kubus yang rusuknya 5 cm adalah...',
                        'pembahasan' => 'Volume kubus = 5 x 5 x 5 = 125 cm3.',
                        'kesukaran' => 1,
                        'opsi' => [
                            ['label' => 'A', 'isi' => '25 cm3', 'is_kunci' => 0],
                            ['label' => 'B', 'isi' => '125 cm3', 'is_kunci' => 1],
                            ['label' => 'C', 'isi' => '75 cm3', 'is_kunci' => 0],
                            ['label' => 'D', 'isi' => '15 cm3', 'is_kunci' => 0],
                        ],
                    ],
                    [
                        'pertanyaan' => 'Volume balok dengan panjang 10 cm, lebar 5 cm, dan tinggi 4 cm adalah...',
                        'pembahasan' => 'Volume balok = 10 x 5 x 4 = 200 cm3.',
                        'kesukaran' => 2,
                        'opsi' => [
                            ['label' => 'A', 'isi' => '19 cm3', 'is_kunci' => 0],
                            ['label' => 'B', 'isi' => '40 cm3', 'is_kunci' => 0],
                            ['label' => 'C', 'isi' => '100 cm3', 'is_kunci' => 0],
                            ['label' => 'D', 'isi' => '200 cm3', 'is_kunci' => 1],
                        ],
                    ],
                    [
                        'pertanyaan' => 'Hasil dari 12 pangkat 2 adalah...',
                        'pembahasan' => '12 pangkat 2 berarti 12 x 12 = 144.',
                        'kesukaran' => 3,
                        'opsi' => [
                            ['label' => 'A', 'isi' => '24', 'is_kunci' => 0],
                            ['label' => 'B', 'isi' => '144', 'is_kunci' => 1],
                            ['label' => 'C', 'isi' => '48', 'is_kunci' => 0],
                            ['label' => 'D', 'isi' => '121', 'is_kunci' => 0],
                        ],
                    ],
                ],
            ],
        ],
        'BIN' => [
            5 => [
                'judul'   => 'Menemukan Gagasan Pokok dan Menyimpulkan Isi Teks',
                'tujuan'  => 'Siswa dapat menemukan gagasan pokok kalimat utama serta menyimpulkan isi teks dengan tepat.',
                'isi'     => '<p>Setiap paragraf mempunyai gagasan pokok, yaitu ide utama yang dibicarakan dalam paragraf itu. Gagasan pokok biasanya terdapat pada kalimat utama, yang sering terletak di awal paragraf dan didukung oleh kalimat-kalimat penjelas berikutnya.</p>'
                    . '<p>Contohnya, paragraf yang seluruh kalimat penjelasnya bercerita tentang kegiatan di perpustakaan mempunyai gagasan pokok tentang perpustakaan sebagai tempat siswa membaca dan meminjam buku.</p>'
                    . '<p>Kesimpulan dibuat dengan merangkum hal-hal penting dari teks menggunakan kata-kata sendiri, bukan menyalin seluruh teks.</p>',
                'durasi'  => 35,
                'soal'    => [
                    [
                        'pertanyaan' => 'Bacalah paragraf berikut. "Perpustakaan sekolah adalah tempat siswa membaca dan meminjam buku. Setiap pagi perpustakaan ramai dikunjungi siswa sebelum pelajaran dimulai. Petugas perpustakaan membantu siswa menemukan buku yang dicari." Gagasan pokok paragraf tersebut adalah...',
                        'pembahasan' => 'Seluruh kalimat penjelas bercerita tentang perpustakaan sebagai tempat siswa membaca dan meminjam buku.',
                        'kesukaran' => 2,
                        'opsi' => [
                            ['label' => 'A', 'isi' => 'Perpustakaan menjadi tempat siswa membaca dan meminjam buku', 'is_kunci' => 1],
                            ['label' => 'B', 'isi' => 'Siswa datang ke sekolah setiap pagi', 'is_kunci' => 0],
                            ['label' => 'C', 'isi' => 'Petugas perpustakaan sangat sibuk', 'is_kunci' => 0],
                            ['label' => 'D', 'isi' => 'Buku di perpustakaan sangat banyak', 'is_kunci' => 0],
                        ],
                    ],
                    [
                        'pertanyaan' => 'Kesimpulan yang tepat dari teks tentang gotong royong membersihkan lingkungan adalah...',
                        'pembahasan' => 'Kesimpulan harus merangkum isi teks: warga bergotong royong membuat lingkungan bersih dan pekerjaan cepat selesai.',
                        'kesukaran' => 2,
                        'opsi' => [
                            ['label' => 'A', 'isi' => 'Gotong royong membuat pekerjaan cepat selesai dan lingkungan menjadi bersih', 'is_kunci' => 1],
                            ['label' => 'B', 'isi' => 'Warga desa sangat rajin', 'is_kunci' => 0],
                            ['label' => 'C', 'isi' => 'Lingkungan harus dibersihkan setiap hari', 'is_kunci' => 0],
                            ['label' => 'D', 'isi' => 'Semua warga harus ikut gotong royong', 'is_kunci' => 0],
                        ],
                    ],
                    [
                        'pertanyaan' => 'Informasi yang tersurat pada kalimat "Upacara bendera dilaksanakan setiap hari Senin pukul tujuh pagi" adalah...',
                        'pembahasan' => 'Kalimat tersebut secara jelas menyatakan upacara dilaksanakan setiap hari Senin pukul tujuh pagi.',
                        'kesukaran' => 1,
                        'opsi' => [
                            ['label' => 'A', 'isi' => 'Upacara dilaksanakan setiap hari Senin pukul tujuh pagi', 'is_kunci' => 1],
                            ['label' => 'B', 'isi' => 'Upacara bendera sangat penting', 'is_kunci' => 0],
                            ['label' => 'C', 'isi' => 'Siswa harus tepat waktu', 'is_kunci' => 0],
                            ['label' => 'D', 'isi' => 'Bendera dikibarkan oleh petugas', 'is_kunci' => 0],
                        ],
                    ],
                    [
                        'pertanyaan' => 'Kalimat utama pada sebuah paragraf biasanya terletak pada...',
                        'pembahasan' => 'Kalimat utama berisi gagasan pokok dan paling sering terletak di awal paragraf, walaupun dapat pula berada di akhir.',
                        'kesukaran' => 3,
                        'opsi' => [
                            ['label' => 'A', 'isi' => 'Awal paragraf', 'is_kunci' => 1],
                            ['label' => 'B', 'isi' => 'Judul paragraf', 'is_kunci' => 0],
                            ['label' => 'C', 'isi' => 'Baris terakhir saja', 'is_kunci' => 0],
                            ['label' => 'D', 'isi' => 'Di luar paragraf', 'is_kunci' => 0],
                        ],
                    ],
                    [
                        'pertanyaan' => 'Antonim (lawan kata) dari kata "rajin" adalah...',
                        'pembahasan' => 'Rajin berarti suka bekerja dan belajar dengan sungguh-sungguh; lawan katanya adalah malas.',
                        'kesukaran' => 1,
                        'opsi' => [
                            ['label' => 'A', 'isi' => 'pintar', 'is_kunci' => 0],
                            ['label' => 'B', 'isi' => 'malas', 'is_kunci' => 1],
                            ['label' => 'C', 'isi' => 'cepat', 'is_kunci' => 0],
                            ['label' => 'D', 'isi' => 'kuat', 'is_kunci' => 0],
                        ],
                    ],
                ],
            ],
            6 => [
                'judul'   => 'Menganalisis Isi Teks dan Menyampaikan Tanggapan',
                'tujuan'  => 'Siswa dapat membedakan fakta dan opini dalam teks serta menyampaikan tanggapan secara sopan dan tepat.',
                'isi'     => '<p>Fakta adalah hal yang benar-benar terjadi dan dapat dibuktikan, misalnya jumlah, tanggal, dan tempat. Opini adalah pendapat atau perasaan seseorang, misalnya kata "sangat indah" atau "paling enak".</p>'
                    . '<p>Tanggapan yang baik disampaikan dengan sopan, berdasarkan isi teks, dan menggunakan kalimat yang jelas. Ringkasan dibuat dengan menulis kembali hal pokok teks menggunakan kata-kata sendiri secara lebih singkat.</p>'
                    . '<p>Perhatikan juga penggunaan kata baku dalam tanggapan tertulis, misalnya kata "apotek" adalah bentuk baku dari "apotik".</p>',
                'durasi'  => 40,
                'soal'    => [
                    [
                        'pertanyaan' => 'Kalimat berikut yang merupakan fakta adalah...',
                        'pembahasan' => 'Fakta dapat dibuktikan dengan angka dan data; kalimat tentang panjang sungai 11 km adalah fakta, sedangkan kalimat lain berisi pendapat.',
                        'kesukaran' => 2,
                        'opsi' => [
                            ['label' => 'A', 'isi' => 'Sungai di desa kami panjangnya 11 km', 'is_kunci' => 1],
                            ['label' => 'B', 'isi' => 'Sungai di desa kami sangat indah', 'is_kunci' => 0],
                            ['label' => 'C', 'isi' => 'Air sungai itu jernih sekali', 'is_kunci' => 0],
                            ['label' => 'D', 'isi' => 'Semua orang pasti menyukai sungai itu', 'is_kunci' => 0],
                        ],
                    ],
                    [
                        'pertanyaan' => 'Kalimat berikut yang merupakan opini adalah...',
                        'pembahasan' => 'Kata "sangat indah" adalah penilaian pribadi, sehingga kalimat tersebut merupakan opini.',
                        'kesukaran' => 1,
                        'opsi' => [
                            ['label' => 'A', 'isi' => 'Pantai itu sangat indah sekali', 'is_kunci' => 1],
                            ['label' => 'B', 'isi' => 'Pantai itu terletak di tepi desa', 'is_kunci' => 0],
                            ['label' => 'C', 'isi' => 'Pantai dikunjungi 200 orang setiap Minggu', 'is_kunci' => 0],
                            ['label' => 'D', 'isi' => 'Di pantai ada menara pengawas', 'is_kunci' => 0],
                        ],
                    ],
                    [
                        'pertanyaan' => 'Tanggapan sopan yang tepat terhadap pengumuman "Perpustakaan ditutup selama perbaikan pada hari Sabtu" adalah...',
                        'pembahasan' => 'Tanggapan sopan menerima informasi dan menyampaikan rencana: siswa akan meminjam buku pada hari lain.',
                        'kesukaran' => 2,
                        'opsi' => [
                            ['label' => 'A', 'isi' => 'Pengumumannya jelas, jadi saya akan meminjam buku pada hari Jumat', 'is_kunci' => 1],
                            ['label' => 'B', 'isi' => 'Pengumuman ini pasti salah', 'is_kunci' => 0],
                            ['label' => 'C', 'isi' => 'Saya tidak peduli dengan pengumuman itu', 'is_kunci' => 0],
                            ['label' => 'D', 'isi' => 'Perpustakaan seharusnya tidak pernah tutup', 'is_kunci' => 0],
                        ],
                    ],
                    [
                        'pertanyaan' => 'Ringkasan yang paling tepat untuk teks tentang manfaat membaca buku adalah...',
                        'pembahasan' => 'Ringkasan yang baik mencakup manfaat utama membaca bagi pengetahuan dan kosakata tanpa menambahkan hal baru.',
                        'kesukaran' => 3,
                        'opsi' => [
                            ['label' => 'A', 'isi' => 'Membaca buku menambah pengetahuan dan kosakata, sehingga siswa menjadi lebih pandai', 'is_kunci' => 1],
                            ['label' => 'B', 'isi' => 'Buku dijual di toko buku', 'is_kunci' => 0],
                            ['label' => 'C', 'isi' => 'Saya sangat suka membaca buku', 'is_kunci' => 0],
                            ['label' => 'D', 'isi' => 'Buku harus dibaca setiap hari', 'is_kunci' => 0],
                        ],
                    ],
                    [
                        'pertanyaan' => 'Bentuk baku dari kata "apotik" adalah...',
                        'pembahasan' => 'Menurut ejaan yang benar, kata bakunya adalah "apotek".',
                        'kesukaran' => 1,
                        'opsi' => [
                            ['label' => 'A', 'isi' => 'apotik', 'is_kunci' => 0],
                            ['label' => 'B', 'isi' => 'apotek', 'is_kunci' => 1],
                            ['label' => 'C', 'isi' => 'aputik', 'is_kunci' => 0],
                            ['label' => 'D', 'isi' => 'apotiek', 'is_kunci' => 0],
                        ],
                    ],
                ],
            ],
        ],
        'PAK' => [
            5 => [
                'judul'   => 'Iman dan Pelayanan dalam Komunitas',
                'tujuan'  => 'Siswa dapat menunjukkan sikap pelayanan dan kasih kepada sesama dalam keluarga, sekolah, dan lingkungan.',
                'isi'     => '<p>Yesus mengajarkan kita untuk mengasihi dan melayani sesama. Pelayanan dapat dilakukan dengan cara yang sederhana: menolong teman yang kesulitan, membantu orang tua di rumah, dan peduli kepada tetangga yang membutuhkan.</p>'
                    . '<p>Di sekolah, pelayanan ditunjukkan misalnya dengan membantu teman memahami pelajaran, menjaga kebersihan kelas bersama-sama, dan tidak mengejek teman yang berbeda.</p>'
                    . '<p>Dalam komunitas, kita juga dapat mendoakan tetangga yang sakit dan ikut menjaga kerukunan antarwarga.</p>',
                'durasi'  => 30,
                'soal'    => [
                    [
                        'pertanyaan' => 'Contoh pelayanan kepada tetangga di lingkungan tempat tinggal adalah...',
                        'pembahasan' => 'Membersihkan selokan bersama warga adalah bentuk pelayanan dan kepedulian kepada lingkungan.',
                        'kesukaran' => 1,
                        'opsi' => [
                            ['label' => 'A', 'isi' => 'Membersihkan selokan bersama warga', 'is_kunci' => 1],
                            ['label' => 'B', 'isi' => 'Menonton tetangga bekerja', 'is_kunci' => 0],
                            ['label' => 'C', 'isi' => 'Mengabaikan tetangga yang sakit', 'is_kunci' => 0],
                            ['label' => 'D', 'isi' => 'Membuang sampah di depan rumah tetangga', 'is_kunci' => 0],
                        ],
                    ],
                    [
                        'pertanyaan' => 'Yesus menunjukkan kasih-Nya kepada sesama dengan cara...',
                        'pembahasan' => 'Yesus mengasihi dan melayani semua orang, termasuk menyembuhkan orang sakit dan mengajar banyak orang.',
                        'kesukaran' => 2,
                        'opsi' => [
                            ['label' => 'A', 'isi' => 'Mengasihi dan melayani semua orang', 'is_kunci' => 1],
                            ['label' => 'B', 'isi' => 'Memilih teman yang kaya saja', 'is_kunci' => 0],
                            ['label' => 'C', 'isi' => 'Menghindari orang yang menderita', 'is_kunci' => 0],
                            ['label' => 'D', 'isi' => 'Melarang orang mendekati-Nya', 'is_kunci' => 0],
                        ],
                    ],
                    [
                        'pertanyaan' => 'Sikap pelayanan yang tepat di sekolah adalah...',
                        'pembahasan' => 'Menolong teman yang kesulitan belajar adalah pelayanan yang sesuai di sekolah.',
                        'kesukaran' => 1,
                        'opsi' => [
                            ['label' => 'A', 'isi' => 'Menolong teman yang kesulitan belajar', 'is_kunci' => 1],
                            ['label' => 'B', 'isi' => 'Mengejek teman yang lambat mengerti', 'is_kunci' => 0],
                            ['label' => 'C', 'isi' => 'Menyembunyikan buku teman', 'is_kunci' => 0],
                            ['label' => 'D', 'isi' => 'Tidak mau berbagi alat tulis', 'is_kunci' => 0],
                        ],
                    ],
                    [
                        'pertanyaan' => 'Bentuk berbagi dalam keluarga yang mencerminkan pelayanan adalah...',
                        'pembahasan' => 'Membantu orang tua dan membagi makanan kepada anggota keluarga adalah pelayanan sederhana di rumah.',
                        'kesukaran' => 2,
                        'opsi' => [
                            ['label' => 'A', 'isi' => 'Membantu orang tua dan berbagi makanan dengan saudara', 'is_kunci' => 1],
                            ['label' => 'B', 'isi' => 'Menunggu dilayani oleh orang tua', 'is_kunci' => 0],
                            ['label' => 'C', 'isi' => 'Mengambil makanan saudara diam-diam', 'is_kunci' => 0],
                            ['label' => 'D', 'isi' => 'Menolak membantu pekerjaan rumah', 'is_kunci' => 0],
                        ],
                    ],
                    [
                        'pertanyaan' => 'Cara kita peduli kepada tetangga yang sedang sakit adalah...',
                        'pembahasan' => 'Berkunjung, membantu seperlunya, dan mendoakan tetangga yang sakit adalah wujud kepedulian yang baik.',
                        'kesukaran' => 3,
                        'opsi' => [
                            ['label' => 'A', 'isi' => 'Mendoakan dan membantu tetangga yang sakit', 'is_kunci' => 1],
                            ['label' => 'B', 'isi' => 'Menghindarinya agar tidak tertular', 'is_kunci' => 0],
                            ['label' => 'C', 'isi' => 'Menceritakan penyakitnya kepada semua orang', 'is_kunci' => 0],
                            ['label' => 'D', 'isi' => 'Berisik di depan rumahnya', 'is_kunci' => 0],
                        ],
                    ],
                ],
            ],
            6 => [
                'judul'   => 'Iman yang Dewasa dan Panggilan Hidup',
                'tujuan'  => 'Siswa dapat menunjukkan iman yang dewasa melalui tanggung jawab, ketekunan berdoa, dan kesadaran akan panggilan hidup.',
                'isi'     => '<p>Iman yang dewasa ditunjukkan dengan mengambil keputusan yang baik, bertanggung jawab atas perbuatan, dan tetap bertekun dalam doa ketika menghadapi kesulitan.</p>'
                    . '<p>Setiap anak dipanggil Tuhan untuk mengasihi Tuhan dan sesama dengan cara masing-masing: melalui keluarga, pelayanan di gereja dan masyarakat, serta cita-cita yang diusahakan dengan sungguh-sungguh.</p>'
                    . '<p>Sebagai anak Tuhan, kita juga dipanggil menjaga ciptaan Tuhan, termasuk lingkungan di sekitar kita.</p>',
                'durasi'  => 30,
                'soal'    => [
                    [
                        'pertanyaan' => 'Iman yang dewasa ditunjukkan dengan...',
                        'pembahasan' => 'Orang beriman yang dewasa mengambil keputusan dengan bertanggung jawab dan tetap berdoa dalam kesulitan.',
                        'kesukaran' => 2,
                        'opsi' => [
                            ['label' => 'A', 'isi' => 'Mengambil keputusan dengan tanggung jawab dan tetap berdoa', 'is_kunci' => 1],
                            ['label' => 'B', 'isi' => 'Pasrah tanpa berusaha sama sekali', 'is_kunci' => 0],
                            ['label' => 'C', 'isi' => 'Selalu menyalahkan orang lain', 'is_kunci' => 0],
                            ['label' => 'D', 'isi' => 'Berhenti berdoa ketika sulit', 'is_kunci' => 0],
                        ],
                    ],
                    [
                        'pertanyaan' => 'Setiap orang dipanggil Tuhan untuk...',
                        'pembahasan' => 'Panggilan hidup setiap anak adalah mengasihi Tuhan dan sesama melalui keluarga, pelayanan, dan cita-cita yang diusahakan.',
                        'kesukaran' => 1,
                        'opsi' => [
                            ['label' => 'A', 'isi' => 'Mengasihi Tuhan dan sesama', 'is_kunci' => 1],
                            ['label' => 'B', 'isi' => 'Menjadi orang yang paling kaya', 'is_kunci' => 0],
                            ['label' => 'C', 'isi' => 'Menghindari semua pekerjaan', 'is_kunci' => 0],
                            ['label' => 'D', 'isi' => 'Mengatur kehidupan orang lain', 'is_kunci' => 0],
                        ],
                    ],
                    [
                        'pertanyaan' => 'Sebagai anak Tuhan, cara kita menjaga ciptaan Tuhan adalah...',
                        'pembahasan' => 'Menjaga lingkungan, tidak membuang sampah sembarangan, dan merawat tanaman adalah wujud menjaga ciptaan Tuhan.',
                        'kesukaran' => 1,
                        'opsi' => [
                            ['label' => 'A', 'isi' => 'Membuang sampah ke sungai', 'is_kunci' => 0],
                            ['label' => 'B', 'isi' => 'Memetik bunga di taman sekolah tanpa izin', 'is_kunci' => 0],
                            ['label' => 'C', 'isi' => 'Menjaga kebersihan lingkungan dan merawat tanaman', 'is_kunci' => 1],
                            ['label' => 'D', 'isi' => 'Mengabaikan lingkungan sekitar', 'is_kunci' => 0],
                        ],
                    ],
                    [
                        'pertanyaan' => 'Ketika menghadapi kesulitan, sikap beriman yang tepat adalah...',
                        'pembahasan' => 'Tetap berdoa dan berusaha dengan sungguh-sungguh adalah sikap iman yang dewasa.',
                        'kesukaran' => 2,
                        'opsi' => [
                            ['label' => 'A', 'isi' => 'Menyerah dan berhenti berusaha', 'is_kunci' => 0],
                            ['label' => 'B', 'isi' => 'Marah kepada Tuhan dan sesama', 'is_kunci' => 0],
                            ['label' => 'C', 'isi' => 'Tetap berdoa dan berusaha dengan sungguh-sungguh', 'is_kunci' => 1],
                            ['label' => 'D', 'isi' => 'Menyalahkan keadaan tanpa berbuat apa pun', 'is_kunci' => 0],
                        ],
                    ],
                    [
                        'pertanyaan' => 'Teladan iman Abraham ditunjukkan ketika ia...',
                        'pembahasan' => 'Abraham percaya dan mengikuti perintah Tuhan dengan iman, menjadi teladan percaya kepada Tuhan.',
                        'kesukaran' => 3,
                        'opsi' => [
                            ['label' => 'A', 'isi' => 'Ragu dan meninggalkan Tuhan', 'is_kunci' => 0],
                            ['label' => 'B', 'isi' => 'Percaya dan mengikuti perintah Tuhan', 'is_kunci' => 1],
                            ['label' => 'C', 'isi' => 'Mengandalkan kekuatannya sendiri saja', 'is_kunci' => 0],
                            ['label' => 'D', 'isi' => 'Tidak mau mendengarkan Tuhan', 'is_kunci' => 0],
                        ],
                    ],
                ],
            ],
        ],
    ];
}
