<?php

namespace App\Services;

use App\Models\AktivitasSiswaModel;
use App\Models\SiswaModel;

/**
 * Layanan pencatatan aktivitas siswa.
 *
 * Seluruh aktivitas (login, logout, membuka materi, menandai dibaca,
 * menyelesaikan materi, dan mengerjakan kuis) dicatat pada satu tabel
 * `aktivitas_siswa` sebagai sumber data analisis Bab IV.
 */
class AktivitasService
{
    /**
     * Mencatat aktivitas pengguna.
     *
     * @param array<string, mixed>|null $pengguna Data pengguna dari session (`auth_user`).
     * @param string                   $jenis    login | logout | materi | materi_dibaca | materi_selesai | kuis
     * @param int|null                 $refId    Id acuan (materi atau kuis).
     * @param string|null              $deskripsi
     * @param int|null                 $durasiDetik
     */
    public function catat(
        ?array $pengguna,
        string $jenis,
        ?int $refId = null,
        ?string $deskripsi = null,
        ?int $durasiDetik = null
    ): bool {
        if ($pengguna === null) {
            return false;
        }

        $siswaId = $this->cariSiswaId((int) $pengguna['id'], (string) $pengguna['role']);

        $data = [
            'siswa_id'     => $siswaId,
            'jenis'        => $jenis,
            'ref_id'       => $refId,
            'deskripsi'    => $deskripsi,
            'durasi_detik' => $durasiDetik,
            'ip_address'   => $this->alamatIp(),
            'user_agent'   => substr((string) service('request')->getUserAgent()->getAgentString(), 0, 255),
            'is_demo'      => 0,
        ];

        return (new AktivitasSiswaModel())->insert($data);
    }

    /**
     * Mencatat bahwa siswa membuka materi.
     */
    public function catatMateriDibuka(?array $pengguna, int $materiId, string $judulMateri): bool
    {
        return $this->catat($pengguna, 'materi', $materiId, 'Membuka materi: ' . $judulMateri, 0);
    }

    /**
     * Mencatat bahwa siswa menandai materi sudah dibaca.
     */
    public function catatMateriDibaca(?array $pengguna, int $materiId, string $judulMateri): bool
    {
        return $this->catat($pengguna, 'materi_dibaca', $materiId, 'Sudah dibaca: ' . $judulMateri, null);
    }

    /**
     * Mencatat bahwa siswa menyatakan selesai belajar materi.
     */
    public function catatMateriSelesai(?array $pengguna, int $materiId, string $judulMateri, int $durasiDetik): bool
    {
        return $this->catat($pengguna, 'materi_selesai', $materiId, 'Selesai belajar: ' . $judulMateri, $durasiDetik);
    }

    /**
     * Memperbarui durasi belajar siswa pada materi (heartbeat).
     *
     * Nilai yang dikirim adalah total detik sejak materi dibuka. Nilai
     * disimpan bila lebih besar dari nilai sebelumnya sehingga durasi
     * tidak terhitung berkali-kali.
     */
    public function perbaruiDurasi(?array $pengguna, int $materiId, int $totalDetik): bool
    {
        $siswaId = $this->cariSiswaId((int) ($pengguna['id'] ?? 0), (string) ($pengguna['role'] ?? ''));

        if ($siswaId === null) {
            return false;
        }

        $model = new AktivitasSiswaModel();
        $terakhir = $model->terakhirDibuka($siswaId, $materiId);

        if ($terakhir === null) {
            return $this->catat($pengguna, 'materi', $materiId, 'Membuka materi', $totalDetik);
        }

        $durasiLama = (int) ($terakhir['durasi_detik'] ?? 0);

        if ($totalDetik <= $durasiLama) {
            return true;
        }

        $model->update($terakhir['id'], [
            'durasi_detik' => $totalDetik,
        ]);

        return true;
    }

    /**
     * Mencari id profil siswa berdasarkan akun pengguna.
     */
    private function cariSiswaId(int $userId, string $role): ?int
    {
        if ($role !== 'siswa' || $userId <= 0) {
            return null;
        }

        $siswa = (new SiswaModel())->where('user_id', $userId)->first();

        return $siswa === null ? null : (int) $siswa['id'];
    }

    /**
     * Alamat IP pengirim permintaan.
     */
    private function alamatIp(): ?string
    {
        $ip = service('request')->getIPAddress();

        return $ip === null ? null : substr($ip, 0, 45);
    }
}
