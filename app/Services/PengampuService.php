<?php

namespace App\Services;

use App\Models\PengampuModel;

/**
 * Layanan data pengampu (guru - mata pelajaran - kelas).
 *
 * Pemeriksaan dilakukan di sisi server sehingga guru hanya dapat
 * mengelola materi pada mata pelajaran dan kelas yang diampunya.
 */
class PengampuService
{
    private PengampuModel $model;

    public function __construct()
    {
        $this->model = new PengampuModel();
    }

    /**
     * Daftar kombinasi mata pelajaran dan kelas yang diampu guru.
     *
     * @return list<array{mapel_id: int, kelas_id: int, mapel_nama: string, kelas_nama: string}>
     */
    public function mapelKelasGuru(int $guruId): array
    {
        if ($guruId <= 0) {
            return [];
        }

        $baris = $this->model->select('pengampu.mapel_id, pengampu.kelas_id, mata_pelajaran.nama AS mapel_nama, kelas.nama AS kelas_nama')
            ->join('mata_pelajaran', 'mata_pelajaran.id = pengampu.mapel_id')
            ->join('kelas', 'kelas.id = pengampu.kelas_id')
            ->where('pengampu.guru_id', $guruId)
            ->groupBy('pengampu.mapel_id, pengampu.kelas_id')
            ->orderBy('mata_pelajaran.nama', 'ASC')
            ->orderBy('kelas.nama', 'ASC')
            ->findAll();

        $hasil = [];

        foreach ($baris as $item) {
            $hasil[] = [
                'mapel_id'   => (int) $item['mapel_id'],
                'kelas_id'   => (int) $item['kelas_id'],
                'mapel_nama' => (string) $item['mapel_nama'],
                'kelas_nama' => (string) $item['kelas_nama'],
            ];
        }

        return $hasil;
    }

    /**
     * Memeriksa apakah guru mengampu kombinasi mata pelajaran dan kelas.
     */
    public function diajar(int $guruId, int $mapelId, int $kelasId): bool
    {
        if ($guruId <= 0 || $mapelId <= 0 || $kelasId <= 0) {
            return false;
        }

        return $this->model->where('guru_id', $guruId)
            ->where('mapel_id', $mapelId)
            ->where('kelas_id', $kelasId)
            ->countAllResults() > 0;
    }

    /**
     * Daftar id kelas yang diampu guru.
     *
     * @return list<int>
     */
    public function kelasIds(int $guruId): array
    {
        $ids = [];

        foreach ($this->mapelKelasGuru($guruId) as $item) {
            $ids[] = $item['kelas_id'];
        }

        return array_values(array_unique($ids));
    }
}
