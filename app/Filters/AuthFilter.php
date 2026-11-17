<?php

namespace App\Filters;

use App\Models\UsersModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Filter autentikasi.
 *
 * Dipakai pada seluruh rute area aplikasi (admin, guru, siswa, penilai).
 * Pengguna yang belum login akan diarahkan ke halaman masuk.
 *
 * Sesi tidak dipercaya begitu saja: pada setiap permintaan, akun pada sesi
 * dicocokkan kembali dengan tabel `users`. Sesi diakhiri bila akun sudah
 * dihapus, dinonaktifkan, perannya berubah, kata sandinya diganti, atau
 * basis data baru saja di-seed ulang. Dengan begitu `php spark
 * migrate:refresh` + `db:seed` otomatis mengeluarkan seluruh pengguna.
 */
class AuthFilter implements FilterInterface
{
    /**
     * Menjalankan filter sebelum controller.
     *
     * @param array|null $arguments
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = current_user();

        if ($user !== null && $this->sesiMasihSah($user)) {
            return null;
        }

        // Ada data login di sesi, tetapi akunnya sudah tidak sah. Hapus data
        // login lalu ganti ID sesi agar pengguna benar-benar keluar.
        // `destroy()` tidak dipakai karena pesan flash tidak akan tersimpan
        // setelah sesi dihancurkan.
        if ($user !== null) {
            $sesi = session();
            $sesi->remove(['auth_user', 'must_change_password', 'redirect_after_login']);
            $sesi->regenerate(true);

            return redirect()
                ->to(route_to('auth.login'))
                ->with('error', 'Sesi Anda sudah berakhir. Silakan masuk kembali.');
        }

        // Simpan tujuan halaman agar pengguna kembali ke halaman tersebut setelah login.
        if (! session()->get('redirect_after_login')) {
            session()->set('redirect_after_login', current_url());
        }

        return redirect()
            ->to(route_to('auth.login'))
            ->with('error', 'Silakan masuk terlebih dahulu untuk mengakses halaman tersebut.');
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
     * Memeriksa apakah sesi login masih sesuai dengan data akun di basis data.
     *
     * @param array<string, mixed> $sesi Data `auth_user` pada sesi.
     */
    private function sesiMasihSah(array $sesi): bool
    {
        $id = (int) ($sesi['id'] ?? 0);

        if ($id < 1) {
            return false;
        }

        $akun = (new UsersModel())
            ->select('id, username, nama_lengkap, role, is_active, password_hash, must_change_password')
            ->find($id);

        if ($akun === null || (int) $akun['is_active'] !== 1) {
            return false;
        }

        if ((string) $akun['role'] !== (string) ($sesi['role'] ?? '')) {
            return false;
        }

        $sidikJari = auth_fingerprint($akun['password_hash']);

        if (! hash_equals($sidikJari, (string) ($sesi['sandi_fingerprint'] ?? ''))) {
            return false;
        }

        // Segarkan data tampilan bila berubah (mis. nama diperbarui admin)
        // dan samakan flag wajib ganti kata sandi dengan basis data.
        $terbaru = [
            'id'                => (int) $akun['id'],
            'username'          => (string) $akun['username'],
            'nama_lengkap'      => (string) $akun['nama_lengkap'],
            'role'              => (string) $akun['role'],
            'sandi_fingerprint' => $sidikJari,
        ];

        foreach ($terbaru as $kunci => $nilai) {
            if (($sesi[$kunci] ?? null) !== $nilai) {
                session()->set('auth_user', $terbaru);
                break;
            }
        }

        $wajibGanti = (int) ($akun['must_change_password'] ?? 0) === 1;

        if ((bool) session()->get('must_change_password') !== $wajibGanti) {
            session()->set('must_change_password', $wajibGanti);
        }

        return true;
    }
}
