<?php

namespace App\Controllers\Admin;

use App\Controllers\Guru\AktivitasController as LaporanAktivitasGuru;
use App\Models\KelasModel;
use App\Models\SiswaModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Modul E: laporan aktivitas belajar untuk administrator.
 *
 * Lingkup laporan mencakup seluruh kelas, berlawanan dengan laporan
 * guru yang hanya meliputi kelas yang diampu guru tersebut.
 */
class AktivitasController extends LaporanAktivitasGuru
{
    /**
     * Seluruh kelas berada dalam lingkup laporan administrator.
     *
     * @return list<int>
     */
    protected function scopeKelasId(): array
    {
        $ids = [];

        foreach ((new KelasModel())->findAll() as $kelas) {
            $ids[] = (int) $kelas['id'];
        }

        return $ids;
    }

    /**
     * Daftar kelas pada filter.
     *
     * @return list<array<string, mixed>>
     */
    protected function daftarKelas(): array
    {
        return (new KelasModel())->orderBy('nama', 'ASC')->findAll();
    }

    /**
     * Daftar siswa pada filter.
     *
     * @param list<int> $kelasIds
     *
     * @return list<array<string, mixed>>
     */
    protected function daftarSiswa(array $kelasIds): array
    {
        return (new SiswaModel())->select('siswa.id, siswa.nisn, siswa.nama_lengkap, kelas.nama AS kelas_nama')
            ->join('kelas', 'kelas.id = siswa.kelas_id')
            ->orderBy('kelas.nama', 'ASC')
            ->orderBy('siswa.nama_lengkap', 'ASC')
            ->findAll();
    }
}
