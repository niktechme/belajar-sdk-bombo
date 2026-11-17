<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseEfektivitasController;
use App\Models\GuruModel;

/**
 * Laporan efektivitas belajar untuk guru (kuis miliknya).
 */
class EfektivitasController extends BaseEfektivitasController
{
    protected function scopeGuruId(): ?int
    {
        $guru = (new GuruModel())->where('user_id', current_user_id())->first();

        return $guru === null ? 0 : (int) $guru['id'];
    }

    protected function tampilan(): string
    {
        return 'guru/efektivitas/index';
    }

    protected function ruteIndex(): string
    {
        return 'guru.efektivitas';
    }

    protected function judulLaporan(): string
    {
        return 'Efektivitas Belajar';
    }
}
