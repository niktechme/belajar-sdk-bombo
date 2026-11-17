<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Filter hak akses berdasarkan peran pengguna.
 *
 * Contoh pemakaian pada rute:
 *
 *     $routes->get('admin', 'Admin\DashboardController::index', ['filter' => ['auth', 'role:admin']]);
 */
class RoleFilter implements FilterInterface
{
    /**
     * Menjalankan filter sebelum controller.
     *
     * @param array|null $arguments Daftar peran yang diizinkan (contoh: admin,guru).
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        $peranDiizinkan = $this->ambilPeran($arguments);

        if ($peranDiizinkan === []) {
            return null;
        }

        if (! is_logged_in()) {
            return redirect()
                ->to(route_to('auth.login'))
                ->with('error', 'Silakan masuk terlebih dahulu untuk mengakses halaman tersebut.');
        }

        if (! in_array(current_role(), $peranDiizinkan, true)) {
            return service('response')
                ->setStatusCode(403)
                ->setBody(view('errors/http/error_403', [
                    'pageTitle' => 'Akses Ditolak',
                    'peran'     => current_role(),
                ]));
        }

        return null;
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

    /**
     * Mengubah argumen filter menjadi daftar peran yang diizinkan.
     *
     * @param array|string|null $arguments
     *
     * @return list<string>
     */
    private function ambilPeran($arguments): array
    {
        if ($arguments === null || $arguments === '') {
            return [];
        }

        if (! is_array($arguments)) {
            $arguments = explode(',', (string) $arguments);
        }

        $peran = [];

        foreach ($arguments as $argument) {
            $argument = strtolower(trim((string) $argument));

            if ($argument !== '') {
                $peran[] = $argument;
            }
        }

        return $peran;
    }
}
