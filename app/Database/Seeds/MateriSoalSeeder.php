<?php

namespace App\Database\Seeds;

use App\Models\GuruModel;
use App\Models\KelasModel;
use App\Models\MataPelajaranModel;
use App\Models\MateriModel;
use App\Models\SoalModel;
use App\Models\SoalOpsiModel;
use CodeIgniter\Database\Seeder;

/**
 * Seeder data awal: materi pembelajaran, bank soal, dan opsi jawaban.
 */
class MateriSoalSeeder extends Seeder
{
    use DemoSeederTrait;

    public function run()
    {
        if ($this->stopJikaLingkunganProduksi()) {
            return;
        }

        $materi = new MateriModel();
        $soal   = new SoalModel();
        $opsi   = new SoalOpsiModel();

        // Hanya lewati bila data demo materi dan soal sudah tersedia.
        if ($materi->where('is_demo', 1)->countAllResults() > 0) {
            return;
        }

        $guru  = new GuruModel();
        $kelas = new KelasModel();
        $mapel = new MataPelajaranModel();

        $guru1 = $guru->where('nip', '198704122011011002')->first();
        $kelasSatu = $kelas->where('nama', '1')->first();
        $matematika = $mapel->where('kode', 'MAT')->first();
        $bahasa     = $mapel->where('kode', 'BIN')->first();

        if ($guru1 === null || $kelasSatu === null || $matematika === null || $bahasa === null) {
            return;
        }

        //-----------------------------------------------------------------
        // Materi contoh
        //-----------------------------------------------------------------
        $materi->insert([
            'mapel_id'            => $matematika['id'],
            'kelas_id'            => $kelasSatu['id'],
            'guru_id'             => $guru1['id'],
            'judul'               => 'Mengenal Bilangan Bulat dan Pecahan',
            'tujuan_pembelajaran' => 'Siswa dapat mengenal bilangan bulat dan pecahan sampai 100 serta membandingkannya.',
            'isi'                 => '<p>Bilangan bulat adalah bilangan yang tidak memiliki pecahan, misalnya <strong>1, 2, 3</strong>, dan seterusnya. '
                . 'Bilangan pecahan adalah bilangan yang memiliki bagian pecahan, misalnya <strong>1/2</strong> atau <strong>3/4</strong>.</p>'
                . '<p>Pada kegiatan belajar hari ini, siswa akan membandingkan nilai bilangan bulat dan pecahan menggunakan garis bilangan.</p>',
            'gambar'              => '',
            'tautan_video'        => 'https://www.youtube.com/watch?v=example',
            'durasi_menit'        => 30,
            'status'              => 'terbit',
            'is_demo' => 1,
        ]);

        $materi->insert([
            'mapel_id'            => $bahasa['id'],
            'kelas_id'            => $kelasSatu['id'],
            'guru_id'             => $guru1['id'],
            'judul'               => 'Membaca dan Menulis Huruf Sentence',
            'tujuan_pembelajaran' => 'Siswa dapat membaca dan menulis kalimat sederhana dengan huruf kapital dan huruf kecil.',
            'isi'                 => '<p>Huruf besar (kapital) dipakai pada awal kalimat dan nama orang. '
                . 'Contoh: <strong>Maria</strong> pergi ke sekolah.</p>'
                . '<p>Latihan siswa: bacalah kata-kata berikut dan tuliskan dalam buku tulis.</p>',
            'gambar'              => '',
            'tautan_video'        => '',
            'durasi_menit'        => 25,
            'status'              => 'terbit',
            'is_demo' => 1,
        ]);

        //-----------------------------------------------------------------
        // Bank soal contoh
        //-----------------------------------------------------------------
        $daftarSoal = [
            [
                'pertanyaan'        => 'Bilangan bulat yang paling besar dari 12, 25, dan 8 adalah...',
                'pembahasan'        => 'Bilangan bulat terbesar di antara 12, 25, dan 8 adalah 25.',
                'tingkat_kesukaran'  => 1,
                'opsi'              => [
                    ['label' => 'A', 'isi' => '12', 'is_kunci' => 0],
                    ['label' => 'B', 'isi' => '25', 'is_kunci' => 1],
                    ['label' => 'C', 'isi' => '8', 'is_kunci' => 0],
                    ['label' => 'D', 'isi' => '5', 'is_kunci' => 0],
                ],
            ],
            [
                'pertanyaan'        => 'Hasil dari 1/2 + 1/2 adalah...',
                'pembahasan'        => 'Setengah ditambah setengah sama dengan satu bagian utuh, yaitu 1.',
                'tingkat_kesukaran'  => 2,
                'opsi'              => [
                    ['label' => 'A', 'isi' => '1/4', 'is_kunci' => 0],
                    ['label' => 'B', 'isi' => '1', 'is_kunci' => 1],
                    ['label' => 'C', 'isi' => '2', 'is_kunci' => 0],
                    ['label' => 'D', 'isi' => '3/4', 'is_kunci' => 0],
                ],
            ],
            [
                'pertanyaan'        => 'Bilangan pecahan yang lebih besar dari 1/2 adalah...',
                'pembahasan'        => 'Nilai 3/4 lebih besar dari 1/2 karena pembilangnya lebih besar.',
                'tingkat_kesukaran'  => 2,
                'opsi'              => [
                    ['label' => 'A', 'isi' => '1/4', 'is_kunci' => 0],
                    ['label' => 'B', 'isi' => '2/4', 'is_kunci' => 0],
                    ['label' => 'C', 'isi' => '3/4', 'is_kunci' => 1],
                    ['label' => 'D', 'isi' => '1/3', 'is_kunci' => 0],
                ],
            ],
            [
                'pertanyaan'        => 'Nama orang harus ditulis dengan huruf...',
                'pembahasan'        => 'Nama orang ditulis dengan huruf awal kapital.',
                'tingkat_kesukaran'  => 1,
                'opsi'              => [
                    ['label' => 'A', 'isi' => 'kapital', 'is_kunci' => 1],
                    ['label' => 'B', 'isi' => 'kecil semua', 'is_kunci' => 0],
                    ['label' => 'C', 'isi' => 'angka', 'is_kunci' => 0],
                    ['label' => 'D', 'isi' => 'sepanjang hari', 'is_kunci' => 0],
                ],
            ],
        ];

        foreach ($daftarSoal as $data) {
            $opsiSoal = $data['opsi'];
            unset($data['opsi']);

            $soal->insert([
                'mapel_id'          => $matematika['id'],
                'kelas_id'          => $kelasSatu['id'],
                'materi_id'         => null,
                'guru_id'           => $guru1['id'],
                'jenis'             => 'pilihan_ganda',
                'pertanyaan'        => $data['pertanyaan'],
                'gambar'            => '',
                'pembahasan'        => $data['pembahasan'],
                'tingkat_kesukaran'  => $data['tingkat_kesukaran'],
                'bobot'             => 1,
                'is_demo' => 1,
            ]);

            $soalId = (int) $soal->insertID();

            $urutanOpsi = 1;

            foreach ($opsiSoal as $opsiData) {
                $opsi->insert([
                    'soal_id'  => $soalId,
                    'label'    => $opsiData['label'],
                    'isi'      => $opsiData['isi'],
                    'is_kunci' => $opsiData['is_kunci'],
                    'urutan'   => $urutanOpsi,
                    'is_demo' => 1,
                ]);

                $urutanOpsi++;
            }
        }
    }
}
