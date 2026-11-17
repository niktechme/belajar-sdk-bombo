<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Filter pemaksa ganti kata sandi.
 *
 * Digunakan pada seluruh rute area aplikasi. Pengguna yang masuk dengan
 * akun berflag `must_change_password` hanya dapat membuka halaman ganti
 * kata sandi sebelum FLAG tersebut dilepas.
 */
class MustChangePasswordFilter implements FilterInterface
{
    /**
     * @param array|null $arguments
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! is_logged_in()) {
            return null;
        }

        if (! session()->get('must_change_password')) {
            return null;
        }

        // Halaman ganti kata sandi dan halaman keluar tetap boleh dibuka.
        $uri = service('uri')->getPath();

        if (str_contains($uri, 'ganti-password') || str_contains($uri, 'logout')) {
            return null;
        }

        return redirect()
            ->to(route_to('auth.gantiPassword'))
            ->with('info', 'Kata sandi Anda harus diganti sebelum dapat menggunakan aplikasi.');
    }

    /**
     * @param array|null $arguments
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return $response;
    }
}
