<?php

/**
 * Helper autentikasi sederhana.
 *
 * Menyediakan akses mudah terhadap data pengguna yang sedang login
 * melalui session. Digunakan oleh layout, sidebar, dan filter role.
 */

if (! function_exists('auth_fingerprint')) {
    /**
     * Membuat sidik jari sesi dari hash kata sandi akun.
     *
     * Nilai ini disimpan pada sesi saat masuk dan dicocokkan kembali dengan
     * basis data pada setiap permintaan. Karena `password_hash` berubah
     * ketika kata sandi diganti (atau ketika basis data di-seed ulang),
     * sesi lama otomatis tidak berlaku lagi.
     */
    function auth_fingerprint(?string $passwordHash): string
    {
        return hash('sha256', (string) $passwordHash);
    }
}

if (! function_exists('current_user')) {
    /**
     * Mengambil data pengguna yang sedang login.
     *
     * @return array<string, mixed>|null
     */
    function current_user(): ?array
    {
        /** @var \CodeIgniter\Session\Session $session */
        $session = service('session');
        $user    = $session->get('auth_user');

        return is_array($user) ? $user : null;
    }
}

if (! function_exists('is_logged_in')) {
    /**
     * Memeriksa apakah pengguna sudah login.
     */
    function is_logged_in(): bool
    {
        return current_user() !== null;
    }
}

if (! function_exists('current_role')) {
    /**
     * Mengambil peran (role) pengguna yang sedang login.
     */
    function current_role(): string
    {
        $user = current_user();

        return (string) ($user['role'] ?? 'tamu');
    }
}

if (! function_exists('current_user_id')) {
    /**
     * Mengambil ID pengguna yang sedang login.
     */
    function current_user_id(): ?int
    {
        $user = current_user();

        return isset($user['id']) ? (int) $user['id'] : null;
    }
}

if (! function_exists('user_display_name')) {
    /**
     * Mengambil nama lengkap pengguna yang sedang login.
     */
    function user_display_name(): string
    {
        $user = current_user();

        return (string) ($user['nama_lengkap'] ?? $user['username'] ?? 'Pengguna');
    }
}

if (! function_exists('role_label')) {
    /**
     * Mengubah kode role menjadi label yang ditampilkan ke pengguna.
     */
    function role_label(?string $role): string
    {
        return [
            'admin'   => 'Administrator',
            'guru'    => 'Guru',
            'siswa'   => 'Siswa',
            'penilai' => 'Penilai',
        ][$role] ?? 'Tamu';
    }
}

if (! function_exists('dashboard_route')) {
    /**
     * Mengembalikan nama rute dashboard sesuai peran pengguna.
     */
    function dashboard_route(?string $role = null): string
    {
        $role = $role ?? current_role();

        return [
            'admin'   => 'admin.dashboard',
            'guru'    => 'guru.dashboard',
            'siswa'   => 'siswa.dashboard',
            'penilai' => 'penilai.dashboard',
        ][$role] ?? 'home';
    }
}
