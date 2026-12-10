<?php

namespace App\Database\Seeds;

use App\Models\GuruModel;
use App\Models\KelasModel;
use App\Models\MataPelajaranModel;
use App\Models\PengampuModel;
use App\Models\TahunAjaranModel;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;
use RuntimeException;
use Throwable;

/**
 * Seeder penugasan guru pengampu mata pelajaran.
 *
 * Bagian produksi (semua lingkungan): untuk setiap kelas yang sudah
 * memiliki wali kelas, dibuat penugasan wali tersebut sebagai pengampu
 * seluruh mata pelajaran pada tahun ajaran aktif (is_demo = 0).
 * Baris yang sudah ada dilewati sehingga seeder aman dijalankan ulang,
 * misalnya setelah wali kelas ditetapkan atau diimpor.
 *
 * Bagian demo (hanya development/testing): empat penugasan contoh guru
 * demo ke kelas 1-2 dengan is_demo = 1, seperti sebelumnya.
 *
 * Perintah menjalankan:
 *     php spark db:seed PengampuSeeder
 */
class PengampuSeeder extends Seeder
{
    public function run()
    {
        $model = new PengampuModel();
        $db    = db_connect();

        $dibuat          = 0;
        $dilewati        = 0;
        $demoDibuat      = 0;
        $tanpaWali       = 0;

        $db->transBegin();

        try {
            // -------------------------------------------------------------
            // Penugasan produksi: wali kelas mengampu semua mata pelajaran.
            // -------------------------------------------------------------
            $tahunAktif = (new TahunAjaranModel())
                ->where('is_active', 1)
                ->orderBy('id', 'DESC')
                ->first();

            if ($tahunAktif === null) {
                CLI::write(
                    'Seeder pengampu (produksi) dilewati: tahun ajaran aktif belum ditetapkan. '
                    . 'Tetapkan tahun ajaran aktif melalui menu Tahun Ajaran, lalu jalankan kembali.'
                );
            } else {
                $mapelList = (new MataPelajaranModel())->orderBy('id', 'ASC')->findAll();

                foreach ((new KelasModel())->orderBy('id', 'ASC')->findAll() as $kelas) {
                    $waliId = (int) ($kelas['wali_kelas_id'] ?? 0);

                    if ($waliId < 1) {
                        $tanpaWali++;
                        continue;
                    }

                    foreach ($mapelList as $mapel) {
                        $sudahAda = $model->where('guru_id', $waliId)
                            ->where('mapel_id', (int) $mapel['id'])
                            ->where('kelas_id', (int) $kelas['id'])
                            ->where('tahun_ajaran_id', (int) $tahunAktif['id'])
                            ->first();

                        if ($sudahAda !== null) {
                            $dilewati++;
                            continue;
                        }

                        $tersimpan = $model->insert([
                            'guru_id'         => $waliId,
                            'mapel_id'        => (int) $mapel['id'],
                            'kelas_id'        => (int) $kelas['id'],
                            'tahun_ajaran_id' => (int) $tahunAktif['id'],
                            'is_demo'         => 0,
                        ]);

                        if (! $tersimpan) {
                            throw new RuntimeException(
                                'Pengampu wali kelas ' . ($kelas['nama'] ?? '?') . ' mata pelajaran '
                                . ($mapel['nama'] ?? '?') . ' gagal disimpan: ' . implode(', ', $model->errors())
                            );
                        }

                        $dibuat++;
                    }
                }
            }

            // -------------------------------------------------------------
            // Penugasan demo (hanya development/testing).
            // -------------------------------------------------------------
            if (in_array(ENVIRONMENT, ['development', 'testing'], true)) {
                $demoDibuat = $this->seedDemo($model, $tahunAktif);
            }

            if (! $db->transCommit()) {
                throw new RuntimeException('Transaksi seeder pengampu gagal diselesaikan.');
            }
        } catch (Throwable $e) {
            $db->transRollback();

            throw $e;
        }

        CLI::write(
            'Seeder pengampu selesai: ' . $dibuat . ' penugasan dibuat, ' . $dilewati
            . ' dilewati (sudah ada), ' . $tanpaWali . ' kelas tanpa wali, '
            . $demoDibuat . ' penugasan demo dibuat.'
        );
    }

    /**
     * Membuat empat penugasan contoh guru demo (perilaku lama seeder ini).
     */
    private function seedDemo(PengampuModel $model, ?array $tahunAktif): int
    {
        $guru       = new GuruModel();
        $mapelModel = new MataPelajaranModel();
        $kelasModel = new KelasModel();
        $tahunModel = new TahunAjaranModel();

        $guru1 = $guru->where('nip', '198704122011011002')->first();
        $guru2 = $guru->where('nip', '198809152014011003')->first();

        $matematika = $mapelModel->where('kode', 'MAT')->first();
        $bahasa     = $mapelModel->where('kode', 'BIN')->first();
        $agama      = $mapelModel->where('kode', 'PAK')->first();

        $kelasSatu = $kelasModel->where('nama', '1')->first();
        $kelasDua  = $kelasModel->where('nama', '2')->first();

        $tahunAktif ??= $tahunModel->active() ?? $tahunModel->orderBy('id', 'ASC')->first();

        if ($guru1 === null || $guru2 === null || $tahunAktif === null) {
            return 0;
        }

        $data = [];

        foreach ([[$kelasSatu, $matematika], [$kelasDua, $matematika], [$kelasSatu, $bahasa]] as [$k, $m]) {
            if ($k !== null && $m !== null) {
                $data[] = [
                    'guru_id'         => (int) $guru1['id'],
                    'mapel_id'        => (int) $m['id'],
                    'kelas_id'        => (int) $k['id'],
                    'tahun_ajaran_id' => (int) $tahunAktif['id'],
                    'is_demo'         => 1,
                ];
            }
        }

        if ($kelasSatu !== null && $agama !== null) {
            $data[] = [
                'guru_id'         => (int) $guru2['id'],
                'mapel_id'        => (int) $agama['id'],
                'kelas_id'        => (int) $kelasSatu['id'],
                'tahun_ajaran_id' => (int) $tahunAktif['id'],
                'is_demo'         => 1,
            ];
        }

        $dibuat = 0;

        foreach ($data as $baris) {
            $sudahAda = $model->where('guru_id', $baris['guru_id'])
                ->where('mapel_id', $baris['mapel_id'])
                ->where('kelas_id', $baris['kelas_id'])
                ->where('tahun_ajaran_id', $baris['tahun_ajaran_id'])
                ->first();

            if ($sudahAda === null) {
                $model->insert($baris);
                $dibuat++;
            }
        }

        return $dibuat;
    }
}
