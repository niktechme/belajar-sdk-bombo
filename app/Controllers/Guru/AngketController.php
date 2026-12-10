<?php

namespace App\Controllers\Guru;

use App\Controllers\Penilai\AngketController as AngketPenggunaController;

/**
 * Pengisian angket kelayakan kelompok guru (AM-03) di area guru.
 *
 * Seluruh perilaku memakai controller angket pengguna yang sama;
 * hanya nama rute dasar yang berbeda.
 */
class AngketController extends AngketPenggunaController
{
    protected function dasarRoute(): string
    {
        return 'guru.angket';
    }
}
