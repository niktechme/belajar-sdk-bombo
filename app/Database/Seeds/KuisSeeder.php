<?php

namespace App\Database\Seeds;

use App\Models\GuruModel;
use App\Models\KelasModel;
use App\Models\KuisModel;
use App\Models\KuisSoalModel;
use App\Models\MataPelajaranModel;
use App\Models\MapelKktpModel;
use App\Models\SoalModel;
use App\Models\TahunAjaranModel;
use CodeIgniter\Database\Seeder;

/**
 * Seeder data awal: kuis (latihan, pre-test, post-test berpasangan),
 * komposisi soal, serta KKTP dan nilai ketuntasan.
 */
class KuisSeeder extends Seeder
{
    use DemoSeederTrait;

    public function run()
    {
        if ($this->stopJikaLingkunganProduksi()) {
            return;
        }

        $kuis = new KuisModel();

        // Hanya lewati bila data demo kuis sudah tersedia.
        if ($kuis->where('is_demo', 1)->countAllResults() > 0) {
            return;
        }

        $guru  = new GuruModel();
        $kelas = new KelasModel();
        $mapel = new MataPelajaranModel();
        $soal  = new SoalModel();
        $tahun = new TahunAjaranModel();

        $guru1      = $guru->where('nip', '198704122011011002')->first();
        $kelasSatu  = $kelas->where('nama', '1')->first();
        $matematika = $mapel->where('kode', 'MAT')->first();
        $tahunAktif = $tahun->active() ?? $tahun->orderBy('id', 'ASC')->first();

        if ($guru1 === null || $kelasSatu === null || $matematika === null || $tahunAktif === null) {
            return;
        }

        $daftarSoal = $soal->where('mapel_id', $matematika['id'])
            ->where('kelas_id', $kelasSatu['id'])
            ->findAll();

        if ($daftarSoal === []) {
            return;
        }

        //-----------------------------------------------------------------
        // Kuis latihan
        //-----------------------------------------------------------------
        $kuis->insert([
            'judul'           => 'Latihan Bilangan Bulat dan Pecahan',
            'mapel_id'        => $matematika['id'],
            'kelas_id'        => $kelasSatu['id'],
            'guru_id'         => $guru1['id'],
            'jenis'           => 'latihan',
            'pasangan_id'     => null,
            'deskripsi'       => 'Latihan pilihan ganda untuk topik bilangan bulat dan pecahan.',
            'durasi_menit'    => 15,
            'acak_soal'       => 1,
            'jumlah_soal'     => count($daftarSoal),
            'batas_percobaan' => 3,
            'skor_per_soal'   => 25,
            'status'          => 'dipublikasikan',
            'tahun_ajaran_id' => $tahunAktif['id'],
            'is_demo' => 1,
        ]);

        $idLatihan = (int) $kuis->insertID();

        //-----------------------------------------------------------------
        // Kuis pre-test
        //-----------------------------------------------------------------
        $kuis->insert([
            'judul'           => 'Pre-Test Matematika Kelas 1',
            'mapel_id'        => $matematika['id'],
            'kelas_id'        => $kelasSatu['id'],
            'guru_id'         => $guru1['id'],
            'jenis'           => 'pre_test',
            'pasangan_id'     => null,
            'deskripsi'       => 'Pre-test untuk mengukur kemampuan awal siswa.',
            'durasi_menit'    => 20,
            'acak_soal'       => 1,
            'jumlah_soal'     => count($daftarSoal),
            'batas_percobaan' => 1,
            'skor_per_soal'   => 25,
            'status'          => 'dipublikasikan',
            'tahun_ajaran_id' => $tahunAktif['id'],
            'is_demo' => 1,
        ]);

        $idPreTest = (int) $kuis->insertID();

        //-----------------------------------------------------------------
        // Kuis post-test (berpasangan dengan pre-test)
        //-----------------------------------------------------------------
        $kuis->insert([
            'judul'           => 'Post-Test Matematika Kelas 1',
            'mapel_id'        => $matematika['id'],
            'kelas_id'        => $kelasSatu['id'],
            'guru_id'         => $guru1['id'],
            'jenis'           => 'post_test',
            'pasangan_id'     => $idPreTest,
            'deskripsi'       => 'Post-test untuk mengukur peningkatan hasil belajar siswa.',
            'durasi_menit'    => 20,
            'acak_soal'       => 1,
            'jumlah_soal'     => count($daftarSoal),
            'batas_percobaan' => 1,
            'skor_per_soal'   => 25,
            'status'          => 'dipublikasikan',
            'tahun_ajaran_id' => $tahunAktif['id'],
            'is_demo' => 1,
        ]);

        $idPostTest = (int) $kuis->insertID();

        //-----------------------------------------------------------------
        // Komposisi soal untuk ketiga kuis
        //-----------------------------------------------------------------
        $kuisSoal = new KuisSoalModel();
        $urutan   = 1;

        foreach ([$idLatihan, $idPreTest, $idPostTest] as $idKuis) {
            $urutan = 1;

            foreach ($daftarSoal as $soal) {
                $kuisSoal->insert([
                    'kuis_id' => $idKuis,
                    'soal_id' => $soal['id'],
                    'urutan'  => $urutan,
                    'skor'    => 25,
                    'is_demo' => 1,
                ]);

                $urutan++;
            }
        }

        //-----------------------------------------------------------------
        // KKTP dan nilai ketuntasan (KKM) untuk Matematika kelas 1
        //-----------------------------------------------------------------
        $kktp = new MapelKktpModel();

        $kktp->insert([
            'mapel_id'        => $matematika['id'],
            'kelas_id'        => $kelasSatu['id'],
            'tahun_ajaran_id' => $tahunAktif['id'],
            'kode'            => 'KKTP-01',
            'deskripsi'       => 'Siswa dapat mengenal bilangan bulat sampai 100 dengan tepat.',
            'skor_maks'       => 100,
            'bobot'           => 1,
            'nilai_kkm'       => 75,
            'is_demo' => 1,
        ]);

        $kktp->insert([
            'mapel_id'        => $matematika['id'],
            'kelas_id'        => $kelasSatu['id'],
            'tahun_ajaran_id' => $tahunAktif['id'],
            'kode'            => 'KKTP-02',
            'deskripsi'       => 'Siswa dapat membandingkan bilangan bulat dan pecahan sederhana.',
            'skor_maks'       => 100,
            'bobot'           => 1,
            'nilai_kkm'       => 75,
            'is_demo' => 1,
        ]);
    }
}
