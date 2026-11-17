<?php

namespace App\Database\Seeds;

use App\Models\GuruModel;
use App\Models\KelasModel;
use App\Models\MataPelajaranModel;
use App\Models\PengampuModel;
use App\Models\TahunAjaranModel;
use CodeIgniter\Database\Seeder;

/**
 * Seeder data awal: penugasan guru pengampu mata pelajaran.
 */
class PengampuSeeder extends Seeder
{
    use DemoSeederTrait;

    public function run()
    {
        if ($this->stopJikaLingkunganProduksi()) {
            return;
        }

        $model = new PengampuModel();

        // Hanya lewati bila data demo pengampu sudah tersedia.
        if ($model->where('is_demo', 1)->countAllResults() > 0) {
            return;
        }

        $guru     = new GuruModel();
        $mapel    = new MataPelajaranModel();
        $kelas    = new KelasModel();
        $tahun    = new TahunAjaranModel();

        $guru1 = $guru->where('nip', '198704122011011002')->first();
        $guru2 = $guru->where('nip', '198809152014011003')->first();

        $matematika = $mapel->where('kode', 'MAT')->first();
        $bahasa     = $mapel->where('kode', 'BIN')->first();
        $agama      = $mapel->where('kode', 'PAK')->first();

        $kelasSatu = $kelas->where('nama', '1')->first();
        $kelasDua  = $kelas->where('nama', '2')->first();

        $tahunAktif = $tahun->active() ?? $tahun->orderBy('id', 'ASC')->first();

        if ($guru1 === null || $guru2 === null || $tahunAktif === null) {
            return;
        }

        $data = [];

        foreach ([[$kelasSatu, $matematika], [$kelasDua, $matematika], [$kelasSatu, $bahasa]] as [$k, $m]) {
            if ($k === null || $m === null) {
                continue;
            }

            $data[] = [
                'guru_id'         => $guru1['id'],
                'mapel_id'        => $m['id'],
                'kelas_id'        => $k['id'],
                'tahun_ajaran_id' => $tahunAktif['id'],
                'is_demo'         => 1,
            ];
        }

        if ($kelasSatu !== null && $agama !== null) {
            $data[] = [
                'guru_id'         => $guru2['id'],
                'mapel_id'        => $agama['id'],
                'kelas_id'        => $kelasSatu['id'],
                'tahun_ajaran_id' => $tahunAktif['id'],
                'is_demo'         => 1,
            ];
        }

        if ($data !== []) {
            $model->insertBatch($data);
        }
    }
}
