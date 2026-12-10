<?php

namespace App\Controllers\Siswa;

use App\Controllers\Penilai\AngketController as AngketPenggunaController;

/**
 * Pengisian angket kelayakan kelompok siswa (AM-04) di area siswa.
 *
 * Seluruh perilaku memakai controller angket pengguna yang sama;
 * hanya nama rute dasar yang berbeda. Area siswa juga tunduk pada
 * filter batasan tingkat kelas yang berlaku.
 */
class AngketController extends AngketPenggunaController
{
    protected function dasarRoute(): string
    {
        return 'siswa.angket';
    }
}
