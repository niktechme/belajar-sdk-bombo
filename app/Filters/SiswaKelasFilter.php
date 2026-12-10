<?php

namespace App\Filters;

use App\Services\AksesSiswaKelasService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Filter akses area siswa berdasarkan tingkat kelas.
 *
 * Hanya siswa pada tingkat kelas yang diizinkan di Pengaturan yang boleh
 * berada di area siswa (akun demo dikecualikan). Pemeriksaan dilakukan
 * pada setiap permintaan, sehingga
 * sesi siswa yang kelasnya berubah menjadi di luar izin ikut berakhir.
 */
class SiswaKelasFilter implements FilterInterface
{
    /**
     * Menjalankan filter sebelum controller.
     *
     * @param array|null $arguments
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        if (current_role() !== 'siswa') {
            return null;
        }

        $aksesSiswa = new AksesSiswaKelasService();

        if ($aksesSiswa->bolehAkses((int) current_user_id())) {
            return null;
        }

        $sesi = session();
        $sesi->remove(['auth_user', 'must_change_password', 'redirect_after_login']);
        $sesi->regenerate(true);

        return redirect()
            ->to(route_to('auth.login'))
            ->with('error', $aksesSiswa->pesanDitolak());
    }

    /**
     * Menjalankan filter setelah controller.
     *
     * @param array|null $arguments
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return $response;
    }
}
