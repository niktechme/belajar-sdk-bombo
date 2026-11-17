<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model konfigurasi aplikasi dan profil sekolah (satu baris, id = 1).
 */
class PengaturanModel extends Model
{
    protected $table          = 'pengaturan';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $allowedFields = [
        'nama_sekolah',
        'npsn',
        'alamat',
        'telepon',
        'email',
        'website',
        'logo',
        'nama_kepala_sekolah',
        'nip_kepala_sekolah',
        'pilih_nilai_pre',
        'pilih_nilai_post',
        'wajib_ganti_sandi_admin',
        'wajib_ganti_sandi_guru',
        'wajib_ganti_sandi_siswa',
        'wajib_ganti_sandi_penilai',
    ];

    public function rules(?int $id = null): array
    {
        return [
            'nama_sekolah'        => 'required|max_length[150]',
            'npsn'                => 'permit_empty|max_length[20]',
            'telepon'             => 'permit_empty|max_length[30]',
            'email'               => 'permit_empty|valid_email|max_length[100]',
            'website'             => 'permit_empty|max_length[150]',
            'nama_kepala_sekolah' => 'permit_empty|max_length[100]',
            'nip_kepala_sekolah'  => 'permit_empty|max_length[30]',
            'pilih_nilai_pre'     => 'required|in_list[pertama,tertinggi]',
            'pilih_nilai_post'    => 'required|in_list[pertama,tertinggi]',
            'wajib_ganti_sandi_admin'   => 'required|in_list[0,1]',
            'wajib_ganti_sandi_guru'    => 'required|in_list[0,1]',
            'wajib_ganti_sandi_siswa'   => 'required|in_list[0,1]',
            'wajib_ganti_sandi_penilai' => 'required|in_list[0,1]',
        ];
    }

    /**
     * Mengambil baris konfigurasi utama.
     */
    public function aktif(): ?array
    {
        return $this->find(1);
    }

    /**
     * Aturan pemilihan nilai pre-test dan post-test.
     *
     * @return array{pre: string, post: string}
     */
    public function aturanNilai(): array
    {
        $baris = $this->aktif() ?? [];

        return [
            'pre'  => $baris['pilih_nilai_pre'] ?? 'pertama',
            'post' => $baris['pilih_nilai_post'] ?? 'tertinggi',
        ];
    }

    /**
     * Memeriksa apakah pengguna dengan peran tertentu diwajibkan
     * mengganti kata sandi pada login berikutnya.
     */
    public function wajibGantiSandi(string $role): bool
    {
        $baris = $this->aktif() ?? [];
        $kolom = 'wajib_ganti_sandi_' . $role;

        if (! array_key_exists($kolom, $baris)) {
            // Bawaan: wajib untuk admin, guru, dan penilai; tidak wajib untuk siswa.
            return in_array($role, ['admin', 'guru', 'penilai'], true);
        }

        return (int) $baris[$kolom] === 1;
    }

    /**
     * Mengubah pengaturan paksa ganti kata sandi untuk suatu peran.
     *
     * Bila pengaturan dinonaktifkan, tanda wajib ganti kata sandi pada
     * seluruh akun peran tersebut ikut dilepas.
     */
    public function setWajibGantiSandi(string $role, bool $wajib): bool
    {
        $kolom = 'wajib_ganti_sandi_' . $role;

        if (! in_array($role, ['admin', 'guru', 'siswa', 'penilai'], true)) {
            return false;
        }

        $this->update(1, [$kolom => $wajib ? 1 : 0]);

        if (! $wajib) {
            // Pembaruan massal memakai query builder (Model::update() menerima id, bukan data).
            (new UsersModel())->builder()
                ->where('role', $role)
                ->update(['must_change_password' => 0]);
        }

        return true;
    }
}
