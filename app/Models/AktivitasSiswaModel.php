<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model aktivitas siswa (login, logout, materi, dan kuis).
 *
 * Tabel ini menjadi satu-satunya sumber data aktivitas belajar siswa
 * (Bab IV - Analisis Data).
 */
class AktivitasSiswaModel extends Model
{
    protected $table          = 'aktivitas_siswa';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $allowedFields = [
        'is_demo',
        'siswa_id',
        'jenis',
        'ref_id',
        'deskripsi',
        'durasi_detik',
        'ip_address',
        'user_agent',
    ];

    public function rules(?int $id = null): array
    {
        return [
            'siswa_id'     => 'permit_empty|is_natural_no_zero|exists[siswa.id]',
            'jenis'        => 'required|in_list[login,logout,materi,materi_dibaca,materi_selesai,kuis]',
            'ref_id'       => 'permit_empty|is_natural_no_zero',
            'deskripsi'    => 'permit_empty|max_length[255]',
            'durasi_detik' => 'permit_empty|is_natural_no_zero|greater_than_equal_to[0]',
        ];
    }

    /**
     * Relasi ke siswa.
     */
    public function siswa()
    {
        return $this->belongsTo('SiswaModel', 'siswa_id');
    }

    /**
     * Aktivitas dengan jenis tertentu.
     *
     * @return list<array<string, mixed>>
     */
    public function byJenis(string $jenis, ?int $siswaId = null): array
    {
        $builder = $this->where('jenis', $jenis)->orderBy('created_at', 'DESC');

        if ($siswaId !== null) {
            $builder->where('siswa_id', $siswaId);
        }

        return $builder->findAll();
    }

    /**
     * Total durasi belajar (detik) siswa pada satu materi.
     */
    public function totalDurasiMateri(int $siswaId, int $materiId): int
    {
        $jumlah = $this->selectSum('durasi_detik', 'total')
            ->where('siswa_id', $siswaId)
            ->where('jenis', 'materi')
            ->where('ref_id', $materiId)
            ->first();

        return (int) ($jumlah['total'] ?? 0);
    }

    /**
     * Aktivitas terbaru siswa pada satu materi (jenis dibuka).
     */
    public function terakhirDibuka(int $siswaId, int $materiId): ?array
    {
        return $this->where('siswa_id', $siswaId)
            ->where('jenis', 'materi')
            ->where('ref_id', $materiId)
            ->orderBy('id', 'DESC')
            ->first();
    }

    /**
     * Memeriksa apakah siswa pernah menandai materi selesai.
     */
    public function sudahSelesai(int $siswaId, int $materiId): bool
    {
        return $this->where('siswa_id', $siswaId)
            ->where('jenis', 'materi_selesai')
            ->where('ref_id', $materiId)
            ->countAllResults() > 0;
    }

    /**
     * Memeriksa apakah siswa pernah menandai materi sudah dibaca.
     */
    public function sudahDibaca(int $siswaId, int $materiId): bool
    {
        return $this->where('siswa_id', $siswaId)
            ->where('jenis', 'materi_dibaca')
            ->where('ref_id', $materiId)
            ->countAllResults() > 0;
    }
}
