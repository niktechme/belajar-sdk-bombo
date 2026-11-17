<?php

namespace App\Validation\Rules;

use CodeIgniter\Validation\StrictRules\Rules;

/**
 * Aturan validasi `exists`.
 *
 * Memastikan nilai yang dikirim benar-benar tersedia pada tabel yang dituju.
 * Contoh pemakaian pada aturan model:
 *
 *     'kelas_id' => 'required|is_natural_no_zero|exists[kelas.id]'
 */
class ExistsRule extends Rules
{
    /**
     * Memeriksa keberadaan data pada tabel acuan.
     *
     * @param mixed                $value Nilai yang sedang divalidasi.
     * @param string                $param Format `tabel.kolom`, contoh `kelas.id`.
     * @param array<string, mixed>  $data
     */
    public function exists($value, string $param, array $data): bool
    {
        if ($value === null || $value === '' || $param === '') {
            return false;
        }

        [$tabel, $kolom] = array_pad(explode('.', $param, 2), 2, 'id');

        if ($tabel === '') {
            return false;
        }

        return db_connect()
            ->table($tabel)
            ->where($kolom, $value)
            ->countAllResults() > 0;
    }
}
