<?php

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use App\Models\UsersModel;
use App\Services\AksesSiswaKelasService;
use App\Services\AktivitasService;
use App\Services\KebijakanSandiService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Controller autentikasi (masuk, keluar, dan ganti kata sandi).
 */
class AuthController extends BaseController
{
    /**
     * Menampilkan halaman masuk.
     */
    public function showLogin(): ResponseInterface|string
    {
        if (is_logged_in()) {
            return $this->redirectToDashboard();
        }

        return view('auth/login', [
            'pageTitle' => 'Masuk ke Aplikasi',
        ]);
    }

    /**
     * Proses masuk.
     */
    public function login(): ResponseInterface
    {
        $rules = [
            'username' => ['label' => 'Nama Pengguna', 'rules' => 'required|max_length[50]'],
            'password' => ['label' => 'Kata Sandi', 'rules' => 'required|max_length[255]'],
        ];

        if (! $this->validate($rules)) {
            $errors = $this->validator->getErrors();
            $pesan  = $errors === [] ? 'Nama pengguna dan kata sandi wajib diisi.' : reset($errors);
            $kolom  = $errors === [] ? 'username' : (string) array_key_first($errors);

            return redirect()
                ->to(route_to('auth.login'))
                ->withInput(['username' => (string) $this->request->getPost('username')])
                ->with('error', $pesan)
                ->with('error_field', $kolom);
        }

        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');

        // Pembatasan percobaan masuk untuk melindungi dari serangan brute force.
        $throttler = service('throttler');
        $kunci     = md5('login|' . $username . '|' . $this->request->getIPAddress());

        if ($throttler->check($kunci, 10, MINUTE) === false) {
            return redirect()
                ->to(route_to('auth.login'))
                ->withInput(['username' => $username])
                ->with('error', 'Terlalu banyak percobaan masuk. Silakan coba kembali dalam satu menit.')
                ->with('error_field', 'username');
        }

        $user = (new UsersModel())->findActiveByUsername($username);

        if ($user === null || ! password_verify($password, $user['password_hash'])) {
            return redirect()
                ->to(route_to('auth.login'))
                ->withInput(['username' => $username])
                ->with('error', 'Nama pengguna atau kata sandi tidak sesuai. Periksa kembali kata sandi Anda.')
                ->with('error_field', 'password');
        }

        // Akun siswa dibatasi berdasarkan tingkat kelas dari Pengaturan
        // (akun demo dikecualikan di dalam layanan akses kelas).
        $aksesSiswa = new AksesSiswaKelasService();

        if ((string) $user['role'] === 'siswa' && ! $aksesSiswa->bolehAkses((int) $user['id'])) {
            return redirect()
                ->to(route_to('auth.login'))
                ->withInput(['username' => $username])
                ->with('error', $aksesSiswa->pesanDitolak())
                ->with('error_field', 'username');
        }

        // Login berhasil: bersihkan pembatas percobaan agar percobaan
        // yang berhasil tidak ikut mengurangi kuota.
        $throttler->remove($kunci);

        // Perbarui waktu masuk terakhir.
        (new UsersModel())->update($user['id'], [
            'last_login_at' => date('Y-m-d H:i:s'),
            'last_login_ip' => substr((string) $this->request->getIPAddress(), 0, 45),
        ]);

        // Buat sesi baru untuk mencegah fixation session.
        $this->session->regenerate(true);

        $this->session->set('auth_user', [
            'id'                => (int) $user['id'],
            'username'          => $user['username'],
            'nama_lengkap'      => $user['nama_lengkap'],
            'role'              => $user['role'],
            'sandi_fingerprint' => auth_fingerprint($user['password_hash']),
        ]);

        // Pengguna dengan flag ganti kata sandi wajib menggantinya lebih dahulu.
        $wajibGanti = (int) ($user['must_change_password'] ?? 0) === 1;
        $this->session->set('must_change_password', $wajibGanti);

        (new AktivitasService())->catat($this->session->get('auth_user'), 'login');

        if ($wajibGanti) {
            return redirect()
                ->to(route_to('auth.gantiPassword'))
                ->with('info', 'Kata sandi Anda harus diganti sebelum dapat menggunakan aplikasi.');
        }

        $tujuan = $this->session->get('redirect_after_login');
        $this->session->remove('redirect_after_login');

        if (! empty($tujuan) && str_starts_with((string) $tujuan, base_url())) {
            return redirect()->to($tujuan)->with('success', 'Berhasil masuk. Selamat datang kembali!');
        }

        return redirect()
            ->to(route_to(dashboard_route((string) $user['role'])))
            ->with('success', 'Berhasil masuk. Selamat datang, ' . $user['nama_lengkap'] . '!');
    }

    /**
     * Menampilkan halaman ganti kata sandi.
     */
    public function showGantiPassword(): ResponseInterface|string
    {
        if (! is_logged_in()) {
            return redirect()->to(route_to('auth.login'));
        }

        return view('auth/ganti_password', [
            'pageTitle' => 'Ganti Kata Sandi',
        ]);
    }

    /**
     * Menyimpan kata sandi baru.
     */
    public function gantiPassword(): ResponseInterface
    {
        if (! is_logged_in()) {
            return redirect()->to(route_to('auth.login'));
        }

        $rules = [
            'password_lama' => ['label' => 'Kata Sandi Lama', 'rules' => 'required|max_length[255]'],
            'password_baru' => ['label' => 'Kata Sandi Baru', 'rules' => 'required|min_length[8]|max_length[255]'],
            'password_konfirmasi' => ['label' => 'Konfirmasi Kata Sandi', 'rules' => 'required|matches[password_baru]'],
        ];

        if (! $this->validate($rules)) {
            $errors = $this->validator->getErrors();
            $pesan  = $errors === [] ? 'Kata sandi baru minimal 8 karakter.' : reset($errors);
            $kolom  = $errors === [] ? 'password_baru' : (string) array_key_first($errors);

            return redirect()
                ->to(route_to('auth.gantiPassword'))
                ->with('error', $pesan)
                ->with('error_field', $kolom);
        }

        $users = new UsersModel();
        $user  = $users->find((int) current_user_id());

        if ($user === null || ! password_verify((string) $this->request->getPost('password_lama'), $user['password_hash'])) {
            return redirect()
                ->to(route_to('auth.gantiPassword'))
                ->with('error', 'Kata sandi lama tidak sesuai.')
                ->with('error_field', 'password_lama');
        }

        $sandiBaru = (string) $this->request->getPost('password_baru');
        $kesalahan = (new KebijakanSandiService())->kesalahan($sandiBaru, (string) $user['role']);

        if ($kesalahan !== null) {
            return redirect()
                ->to(route_to('auth.gantiPassword'))
                ->with('error', $kesalahan)
                ->with('error_field', 'password_baru');
        }

        $hashBaru = password_hash($sandiBaru, PASSWORD_DEFAULT);

        $users->update($user['id'], [
            'password_hash'         => $hashBaru,
            'must_change_password'  => 0,
        ]);

        // Sidik jari sesi ikut diperbarui agar pengguna tidak langsung
        // dikeluarkan oleh AuthFilter setelah kata sandinya berubah.
        $sesi                      = current_user();
        $sesi['sandi_fingerprint'] = auth_fingerprint($hashBaru);
        $this->session->set('auth_user', $sesi);

        $this->session->set('must_change_password', false);

        return redirect()
            ->to(route_to(dashboard_route((string) $user['role'])))
            ->with('success', 'Kata sandi berhasil diperbarui.');
    }

    /**
     * Proses keluar (hanya melalui metode POST).
     */
    public function logout(): ResponseInterface
    {
        (new AktivitasService())->catat(current_user(), 'logout');

        // Hapus data login lalu ganti ID sesi. Cara ini menghapus sesi lama
        // dari penyimpanan sekaligus tetap memungkinkan pesan flash tersimpan.
        $this->session->remove(['auth_user', 'must_change_password', 'redirect_after_login']);
        $this->session->regenerate(true);

        return redirect()
            ->to(route_to('auth.login'))
            ->with('success', 'Anda telah keluar dari aplikasi.');
    }

    /**
     * Menyediakan token CSRF terbaru untuk permintaan AJAX.
     */
    public function token(): ResponseInterface
    {
        return $this->response
            ->setStatusCode(200)
            ->setJSON([
                'csrf_token_name' => csrf_token(),
                'csrf_hash'       => csrf_hash(),
            ]);
    }
}
