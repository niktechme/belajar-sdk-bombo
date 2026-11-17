<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseEfektivitasController;

/**
 * Laporan efektivitas belajar untuk administrator (seluruh data).
 */
class EfektivitasController extends BaseEfektivitasController
{
    protected function scopeGuruId(): ?int
    {
        return null;
    }

    protected function tampilan(): string
    {
        return 'admin/efektivitas/index';
    }

    protected function ruteIndex(): string
    {
        return 'admin.efektivitas';
    }

    protected function judulLaporan(): string
    {
        return 'Efektivitas Belajar';
    }
}
