<?php

namespace App\Database\Seeds;

use App\Models\AngketAspekModel;
use App\Models\AngketItemModel;
use App\Models\AngketJawabanModel;
use App\Models\AngketModel;
use App\Models\AngketRespondenModel;
use App\Models\UsersModel;
use CodeIgniter\Database\Seeder;

/**
 * Seeder data awal: instrumen angket kelayakan untuk empat kelompok
 * responden (ahli materi, ahli media, guru, dan siswa).
 */
class AngketSeeder extends Seeder
{
    use DemoSeederTrait;

    public function run()
    {
        if ($this->stopJikaLingkunganProduksi()) {
            return;
        }

        $angket = new AngketModel();

        // Hanya lewati bila data demo angket sudah tersedia.
        if ($angket->where('is_demo', 1)->countAllResults() > 0) {
            return;
        }

        $aspek   = new AngketAspekModel();
        $item    = new AngketItemModel();
        $users   = new UsersModel();
        $responden = new AngketRespondenModel();
        $jawaban = new AngketJawabanModel();

        //-----------------------------------------------------------------
        // Definisi instrumen untuk setiap kelompok responden
        //-----------------------------------------------------------------
        $instrumen = [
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
                'deskripsi' => 'Penilaian guru terhadap kemdigunaan materi, soal, dan kuis pada aplikasi.',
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
                            'Data hasil belajar siswa membantu guru melakukan 평가.',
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

        $idAngket = [];

        foreach ($instrumen as $data) {
            $angket->insert([
                'kode'               => $data['kode'],
                'judul'              => $data['judul'],
                'deskripsi'          => $data['deskripsi'],
                'kelompok_responden' => $data['kelompok'],
                'status'             => 'aktif',
                'is_demo' => 1,
            ]);

            $angketId = (int) $angket->insertID();
            $idAngket[$data['kelompok']] = $angketId;

            $urutanAspek = 1;

            foreach ($data['aspek'] as $dataAspek) {
                $aspek->insert([
                    'angket_id'   => $angketId,
                    'nama_aspek'  => $dataAspek['nama'],
                    'deskripsi'   => $dataAspek['deskripsi'],
                    'urutan'      => $urutanAspek,
                    'is_demo' => 1,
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
                        'is_demo' => 1,
                    ]);

                    $urutan++;
                }

                $urutanAspek++;
            }
        }

        //-----------------------------------------------------------------
        // Contoh data responden (ahli materi dan ahli media)
        //-----------------------------------------------------------------
        $ahliMateri = $users->where('username', 'penilai1')->first();
        $ahliMedia  = $users->where('username', 'penilai2')->first();

        if ($ahliMateri !== null) {
            $this->buatResponden($responden, $jawaban, $item, $idAngket['ahli_materi'], $ahliMateri, 'ahli_materi', 4, 'Materi sudah sesuai dengan tujuan pembelajaran. Penyesuaian tambahan dapat ditambahkan pada materi IPA.');
        }

        if ($ahliMedia !== null) {
            $this->buatResponden($responden, $jawaban, $item, $idAngket['ahli_media'], $ahliMedia, 'ahli_media', 5, 'Tampilan aplikasi sangat baik dan mudah digunakan oleh siswa.');
        }
    }

    /**
     * Membuat beserta jawaban seorang responden contoh.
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
    ): void {
        $responden->insert([
            'angket_id'       => $angketId,
            'user_id'         => $pengguna['id'],
            'kelompok'        => $kelompok,
            'nama_responden'  => $pengguna['nama_lengkap'],
            'is_anonim'       => 0,
            'saran'           => $saran,
            'tanggal_mengisi' => date('Y-m-d H:i:s'),
            'is_demo' => 1,
        ]);

        $respondenId = (int) $responden->insertID();

        $daftarItem = $item->where('angket_id', $angketId)->findAll();

        foreach ($daftarItem as $baris) {
            $jawaban->insert([
                'responden_id' => $respondenId,
                'item_id'      => $baris['id'],
                'skor'         => $skor,
                'is_demo' => 1,
            ]);
        }
    }
}
