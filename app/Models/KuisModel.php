<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model kuis (latihan, pre-test, dan post-test).
 *
 * Kolom `pasangan_id` menghubungkan kuis post-test dengan kuis pre-test
 * pasangannya sehingga rekap N-Gain dapat dihitung secara akurat.
 *
 * ATURAN PASANGAN (ditegakkan oleh `validasiPasangan()`):
 * - `post_test` wajib memiliki `pasangan_id` yang menunjuk kuis `pre_test`
 *   dengan mapel, kelas, dan tahun ajaran yang sama.
 * - `pre_test` boleh menunjuk `post_test` pasangannya dengan syarat yang sama.
 * - `latihan` tidak boleh memiliki pasangan.
 *
 * ATURAN SKOR:
 * - Skor yang berlaku untuk sebuah soal pada kuis ini adalah `kuis_soal.skor`.
 * - `kuis.skor_per_soal` hanya nilai bawaan.
 */
class KuisModel extends Model
{
    protected $table          = 'kuis';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $allowedFields = [
        'is_demo',
        'judul',
        'mapel_id',
        'kelas_id',
        'guru_id',
        'jenis',
        'pasangan_id',
        'deskripsi',
        'durasi_menit',
        'acak_soal',
        'jumlah_soal',
        'batas_percobaan',
        'skor_per_soal',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
        'tahun_ajaran_id',
        'materi_id',
        'acak_opsi',
        'tampilkan_hasil',
    ];

    public function rules(?int $id = null): array
    {
        return [
            'judul'           => 'required|max_length[200]',
            'mapel_id'        => 'required|is_natural_no_zero|exists[mata_pelajaran.id]',
            'kelas_id'        => 'required|is_natural_no_zero|exists[kelas.id]',
            'guru_id'         => 'required|is_natural_no_zero|exists[guru.id]',
            'jenis'           => 'required|in_list[latihan,pre_test,post_test]',
            'pasangan_id'     => 'permit_empty|is_natural_no_zero|exists[kuis.id]',
            'deskripsi'       => 'permit_empty|max_length[1000]',
            'durasi_menit'    => 'required|is_natural|greater_than_equal_to[0]',
            'acak_soal'       => 'required|in_list[0,1]',
            'acak_opsi'       => 'required|in_list[0,1]',
            'jumlah_soal'     => 'required|is_natural|greater_than_equal_to[0]',
            'batas_percobaan' => 'required|is_natural_no_zero|greater_than_equal_to[1]',
            'skor_per_soal'   => 'permit_empty|numeric|greater_than_equal_to[0]',
            'tanggal_mulai'   => 'permit_empty|valid_date',
            'tanggal_selesai' => 'permit_empty|valid_date',
            'tahun_ajaran_id' => 'required|is_natural_no_zero|exists[tahun_ajaran.id]',
            'materi_id'       => 'permit_empty|is_natural_no_zero|exists[materi.id]',
            'tampilkan_hasil' => 'required|in_list[tidak,segera,setelah]',
            'status'          => 'required|in_list[draft,dipublikasikan,selesai]',
        ];
    }

    /**
     * Relasi ke kuis pasangan (post-test menuju pre-test).
     */
    public function pasangan()
    {
        return $this->belongsTo('KuisModel', 'pasangan_id');
    }

    /**
     * Relasi ke kuis yang memakai kuis ini sebagai pasangan.
     */
    public function pasanganPostTest()
    {
        return $this->hasMany('KuisModel', 'pasangan_id');
    }

    /**
     * Relasi ke soal pada kuis.
     */
    public function soal()
    {
        return $this->hasMany('KuisSoalModel', 'kuis_id');
    }

    /**
     * Relasi ke percobaan siswa.
     */
    public function percobaan()
    {
        return $this->hasMany('PercobaanModel', 'kuis_id');
    }

    /**
     * Relasi ke guru pembuat kuis.
     */
    public function guru()
    {
        return $this->belongsTo('GuruModel', 'guru_id');
    }

    /**
     * Relasi ke tahun ajaran kuis.
     */
    public function tahunAjaran()
    {
        return $this->belongsTo('TahunAjaranModel', 'tahun_ajaran_id');
    }

    /**
     * Kuis aktif yang dapat dikerjakan siswa.
     */
    public function aktif()
    {
        return $this->select('kuis.*, mata_pelajaran.nama AS mapel_nama, kelas.nama AS kelas_nama, guru.nama_lengkap AS guru_nama')
            ->join('mata_pelajaran', 'mata_pelajaran.id = kuis.mapel_id')
            ->join('kelas', 'kelas.id = kuis.kelas_id')
            ->join('guru', 'guru.id = kuis.guru_id')
            ->where('kuis.status', 'dipublikasikan')
            ->orderBy('kuis.id', 'DESC');
    }

    /**
     * Memeriksa apakah kuis sudah memiliki percobaan siswa.
     *
     * Bila sudah memiliki percobaan, komposisi soal kuis (kuis_soal) tidak
     * boleh diubah lagi.
     */
    public function terkunci(int $kuisId): bool
    {
        return $this->db->table('percobaan')->where('kuis_id', $kuisId)->countAllResults() > 0;
    }

    /**
     * Validasi aturan pasangan pre-test dan post-test.
     *
     * @param array<string, mixed> $data Data kuis yang akan disimpan.
     *
     * @return list<string> Daftar pesan galat berbahasa Indonesia.
     */
    public function validasiPasangan(array $data, ?int $id = null): array
    {
        $galat = [];

        $jenis       = (string) ($data['jenis'] ?? '');
        $pasanganId  = $data['pasangan_id'] ?? null;
        $pasanganId  = ($pasanganId === null || $pasanganId === '') ? null : (int) $pasanganId;

        if ($jenis === 'latihan') {
            if ($pasanganId !== null) {
                $galat[] = 'Kuis latihan tidak boleh memiliki pasangan pre-test/post-test.';
            }

            return $galat;
        }

        if ($jenis === 'post_test' && $pasanganId === null) {
            $galat[] = 'Kuis post-test wajib memiliki pasangan pre-test.';

            return $galat;
        }

        if ($pasanganId === null) {
            return $galat;
        }

        if ($id !== null && $pasanganId === $id) {
            $galat[] = 'Kuis tidak boleh menjadi pasangannya sendiri.';

            return $galat;
        }

        $pasangan = $this->find($pasanganId);

        if ($pasangan === null) {
            $galat[] = 'Kuis pasangan tidak ditemukan.';

            return $galat;
        }

        $jenisPasanganHarus = $jenis === 'post_test' ? 'pre_test' : 'post_test';

        if ((string) $pasangan['jenis'] !== $jenisPasanganHarus) {
            $galat[] = 'Pasangan kuis harus bertipe ' . $jenisPasanganHarus . '.';

            return $galat;
        }

        foreach (['mapel_id', 'kelas_id', 'tahun_ajaran_id'] as $bidang) {
            if ((int) $pasangan[$bidang] !== (int) ($data[$bidang] ?? 0)) {
                $galat[] = 'Kuis pasangan harus memiliki mapel, kelas, dan tahun ajaran yang sama.';

                return $galat;
            }
        }

        return $galat;
    }

    /**
     * Mencari kuis pre-test pasangan bagi kuis post-test.
     *
     * @return array<string, mixed>|null
     */
    public function cariPreTestPasangan(int $postTestId): ?array
    {
        $postTest = $this->find($postTestId);

        if ($postTest === null) {
            return null;
        }

        if (! empty($postTest['pasangan_id'])) {
            $pasangan = $this->find($postTest['pasangan_id']);

            if ($pasangan !== null && $pasangan['jenis'] === 'pre_test') {
                return $pasangan;
            }
        }

        // Tanpa pasangan eksplisit, cari pre-test pada mapel dan kelas yang sama.
        return $this->where('mapel_id', $postTest['mapel_id'])
            ->where('kelas_id', $postTest['kelas_id'])
            ->where('jenis', 'pre_test')
            ->where('status !=', 'draft')
            ->orderBy('id', 'DESC')
            ->first();
    }
}
