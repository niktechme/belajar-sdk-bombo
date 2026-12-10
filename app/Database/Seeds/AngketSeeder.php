<?php

namespace App\Database\Seeds;

use App\Models\AngketAspekModel;
use App\Models\AngketItemModel;
use App\Models\AngketJawabanModel;
use App\Models\AngketModel;
use App\Models\AngketRespondenModel;
use App\Models\UsersModel;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;
use RuntimeException;
use Throwable;

/**
 * Seeder instrumen angket kelayakan untuk empat kelompok responden
 * (ahli materi, ahli media, guru, dan siswa).
 *
 * Instrumen (angket, aspek, dan butir) adalah data produksi yang harus
 * selalu tersedia sehingga dibuat pada semua lingkungan dengan
 * is_demo = 0 dan dapat dijalankan pada lingkungan produksi.
 *
 * Contoh responden beserta jawabannya hanya dibuat pada lingkungan
 * development/testing (data demo, is_demo = 1) bila akun penilai demo
 * tersedia, agar data validasi pada produksi tidak tercemar jawaban
 * contoh.
 *
 * Idempoten per kode angket: instrumen yang sudah ada dilewati.
 *
 * Perintah menjalankan:
 *     php spark db:seed AngketSeeder
 */
class AngketSeeder extends Seeder
{
    public function run()
    {
        $angket    = new AngketModel();
        $aspek     = new AngketAspekModel();
        $item      = new AngketItemModel();
        $users     = new UsersModel();
        $responden = new AngketRespondenModel();
        $jawaban   = new AngketJawabanModel();

        $instrumen = self::instrumen();

        $dibuat       = 0;
        $dilewati     = 0;
        $respondenBaru = 0;

        $db = db_connect();
        $db->transBegin();

        try {
            $idAngket = [];

            foreach ($instrumen as $data) {
                $sudahAda = $angket->where('kode', $data['kode'])->first();

                if ($sudahAda !== null) {
                    $idAngket[$data['kelompok']] = (int) $sudahAda['id'];
                    $dilewati++;
                    continue;
                }

                $tersimpan = $angket->insert([
                    'kode'               => $data['kode'],
                    'judul'              => $data['judul'],
                    'deskripsi'          => $data['deskripsi'],
                    'kelompok_responden' => $data['kelompok'],
                    'status'             => 'aktif',
                    'is_demo'            => 0,
                ]);

                if (! $tersimpan) {
                    throw new RuntimeException(
                        'Angket ' . $data['kode'] . ' gagal disimpan: ' . implode(', ', $angket->errors())
                    );
                }

                $angketId                     = (int) $angket->insertID();
                $idAngket[$data['kelompok']]  = $angketId;
                $dibuat++;

                $urutanAspek = 1;

                foreach ($data['aspek'] as $dataAspek) {
                    $aspek->insert([
                        'angket_id'   => $angketId,
                        'nama_aspek'  => $dataAspek['nama'],
                        'deskripsi'   => $dataAspek['deskripsi'],
                        'urutan'      => $urutanAspek,
                        'is_demo'     => 0,
                    ]);

                    $aspekId = (int) $aspek->insertID();
                    $urutan  = 1;

                    foreach ($dataAspek['items'] as $pertanyaan) {
                        $item->insert([
                            'angket_id'   => $angketId,
                            'aspek_id'    => $aspekId,
                            'pertanyaan'  => $pertanyaan,
                            'skala_min'   => 1,
                            'skala_max'   => 5,
                            'bobot'       => 1,
                            'urutan'      => $urutan,
                            'is_demo'     => 0,
                        ]);

                        $urutan++;
                    }

                    $urutanAspek++;
                }
            }

            // Contoh responden hanya untuk lingkungan pengembangan/pengujian.
            if (in_array(ENVIRONMENT, ['development', 'testing'], true)) {
                $ahliMateri = $users->where('username', 'penilai1')->first();
                $ahliMedia  = $users->where('username', 'penilai2')->first();

                if ($ahliMateri !== null
                    && $this->buatResponden($responden, $jawaban, $item, $idAngket['ahli_materi'], $ahliMateri, 'ahli_materi', 4, 'Materi sudah sesuai dengan tujuan pembelajaran. Penyesuaian tambahan dapat ditambahkan pada materi IPA.')) {
                    $respondenBaru++;
                }

                if ($ahliMedia !== null
                    && $this->buatResponden($responden, $jawaban, $item, $idAngket['ahli_media'], $ahliMedia, 'ahli_media', 5, 'Tampilan aplikasi sangat baik dan mudah digunakan oleh siswa.')) {
                    $respondenBaru++;
                }
            }

            if (! $db->transCommit()) {
                throw new RuntimeException('Transaksi seeder angket gagal diselesaikan.');
            }
        } catch (Throwable $e) {
            $db->transRollback();

            throw $e;
        }

        CLI::write(
            'Seeder angket selesai: ' . $dibuat . ' instrumen dibuat, ' . $dilewati
            . ' dilewati (sudah ada), ' . $respondenBaru . ' responden contoh dibuat.'
        );
    }

    /**
     * Definisi instrumen angket untuk setiap kelompok responden.
     *
     * @return list<array{kode: string, judul: string, deskripsi: string, kelompok: string, aspek: list<array{nama: string, deskripsi: string, items: list<string>}>}>
     */
    private static function instrumen(): array
    {
        return [
            [
                'kode'    => 'AM-01',
                'judul'   => 'Angket Validasi Ahli Materi',
                'deskripsi' => 'Penilaian kesesuaian isi materi pembelajaran dengan tujuan pembelajaran dan Kurikulum Merdeka.',
                'kelompok' => 'ahli_materi',
                'aspek'   => [
                    [
                        'nama'      => 'Kesesuaian Materi dengan Tujuan Pembelajaran',
                        'deskripsi' => 'Kesesuaian isi materi terhadap tujuan pembelajaran yang dirumuskan.',
                        'items'     => [
                            'Materi yang disajikan sesuai dengan tujuan pembelajaran pada setiap kegiatan belajar.',
                            'Tujuan pembelajaran ditulis dengan jelas dan dapat diukur.',
                        ],
                    ],
                    [
                        'nama'      => 'Kesesuaian Materi dengan Kurikulum',
                        'deskripsi' => 'Kesesuaian materi terhadap Kurikulum Merdeka yang berlaku.',
                        'items'     => [
                            'Materi sesuai dengan capaian pembelajaran Tahap I Kurikulum Merdeka.',
                            'Urutan dan struktur materi sudah logis serta mudah dipahami siswa.',
                        ],
                    ],
                ],
            ],
            [
                'kode'    => 'AM-02',
                'judul'   => 'Angket Validasi Ahli Media',
                'deskripsi' => 'Penilaian kelayakan tampilan, navigasi, dan kemudahan penggunaan aplikasi.',
                'kelompok' => 'ahli_media',
                'aspek'   => [
                    [
                        'nama'      => 'Tampilan dan Navigasi',
                        'deskripsi' => 'Kesesuaian tampilan antarmuka dan alur navigasi aplikasi.',
                        'items'     => [
                            'Tampilan aplikasi rapi, berwarna jelas, dan mudah dipahami.',
                            'Menu dan tombol pada aplikasi mudah ditemukan serta digunakan.',
                        ],
                    ],
                    [
                        'nama'      => 'Kemudahan Penggunaan',
                        'deskripsi' => 'Kemudahan penggunaan aplikasi oleh siswa sekolah dasar.',
                        'items'     => [
                            'Huruf dan ikon pada aplikasi berukuran jelas sehingga mudah dibaca anak.',
                            'Aplikasi dapat digunakan secara mandiri oleh siswa tanpa bantuan guru.',
                        ],
                    ],
                ],
            ],
            [
                'kode'    => 'AM-03',
                'judul'   => 'Angket Validasi Guru',
                'deskripsi' => 'Penilaian guru terhadap kemudahan penggunaan materi, soal, dan kuis pada aplikasi.',
                'kelompok' => 'guru',
                'aspek'   => [
                    [
                        'nama'      => 'Kesesuaian dengan Pembelajaran',
                        'deskripsi' => 'Kesesuaian materi dan soal terhadap kebutuhan pembelajaran di kelas.',
                        'items'     => [
                            'Materi yang tersedia dapat langsung digunakan pada kegiatan belajar di kelas.',
                            'Soal latihan sesuai dengan materi dan tujuan pembelajaran.',
                        ],
                    ],
                    [
                        'nama'      => 'Dampak terhadap Aktivitas Belajar',
                        'deskripsi' => 'Dampak aplikasi terhadap aktivitas belajar siswa.',
                        'items'     => [
                            'Aplikasi membantu siswa belajar secara mandiri di kelas.',
                            'Data hasil belajar siswa membantu guru melakukan penilaian.',
                        ],
                    ],
                ],
            ],
            [
                'kode'    => 'AM-04',
                'judul'   => 'Angket Validasi Siswa',
                'deskripsi' => 'Penilaian siswa terhadap kesukaan dan kemudahan penggunaan aplikasi.',
                'kelompok' => 'siswa',
                'aspek'   => [
                    [
                        'nama'      => 'Kemudahan Belajar',
                        'deskripsi' => 'Kemudahan siswa menggunakan aplikasi dalam belajar.',
                        'items'     => [
                            'Saya mudah memahami cara memakai aplikasi belajar ini.',
                            'Materi dalam aplikasi mudah saya pahami sendiri.',
                        ],
                    ],
                    [
                        'nama'      => 'Minat Belajar',
                        'deskripsi' => 'Minat siswa terhadap materi dan aktivitas belajar pada aplikasi.',
                        'items'     => [
                            'Saya senang belajar menggunakan aplikasi ini.',
                            'Soal latihan dalam aplikasi menantang dan membuat saya ingin mencoba lagi.',
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Membuat beserta jawaban seorang responden contoh.
     *
     * @return bool True bila responden baru dibuat, false bila sudah ada.
     */
    private function buatResponden(
        AngketRespondenModel $responden,
        AngketJawabanModel $jawaban,
        AngketItemModel $item,
        int $angketId,
        array $pengguna,
        string $kelompok,
        int $skor,
        string $saran
    ): bool {
        $sudahAda = $responden->where('angket_id', $angketId)
            ->where('user_id', (int) $pengguna['id'])
            ->first();

        if ($sudahAda !== null) {
            return false;
        }

        $responden->insert([
            'angket_id'       => $angketId,
            'user_id'         => $pengguna['id'],
            'kelompok'        => $kelompok,
            'nama_responden'  => $pengguna['nama_lengkap'],
            'is_anonim'       => 0,
            'saran'           => $saran,
            'tanggal_mengisi' => date('Y-m-d H:i:s'),
            'is_demo'         => 1,
        ]);

        $respondenId = (int) $responden->insertID();

        $daftarItem = $item->where('angket_id', $angketId)->findAll();

        foreach ($daftarItem as $baris) {
            $jawaban->insert([
                'responden_id' => $respondenId,
                'item_id'      => $baris['id'],
                'skor'         => $skor,
                'is_demo'      => 1,
            ]);
        }

        return true;
    }
}
