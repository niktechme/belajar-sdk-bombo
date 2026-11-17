<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model bank soal (empat tipe soal).
 *
 * ATURAN VALIDASI PER TIPE (ditegakkan oleh `validasiTipe()`):
 * - `pilihan_ganda` : 2 sampai 4 opsi, tepat satu opsi bertanda kunci.
 * - `benar_salah`   : tepat dua opsi, tepat satu opsi bertanda kunci.
 * - `isian`         : tanpa opsi, minimal satu kunci pada `soal_kunci`.
 * - `esai`          : tanpa opsi, dinilai guru (skor 0 sampai `bobot`).
 *
 * Kunci isian dinormalisasi oleh `SoalKunciModel::normalisasi()` (trim, huruf
 * kecil, spasi ganda dirapatkan).
 *
 * PEMBATASAN PERUBAHAN:
 * - Kunci dan opsi soal tidak boleh diubah apabila soal tersebut sudah dipakai
 *   pada kuis yang sudah memiliki percobaan siswa. Pemeriksaan tersedia
 *   melalui `terkunci()` dan ditegakkan oleh `App\Services\SoalService`.
 */
class SoalModel extends Model
{
    protected $table          = 'soal';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $allowedFields = [
        'is_demo',
        'mapel_id',
        'kelas_id',
        'materi_id',
        'guru_id',
        'jenis',
        'pertanyaan',
        'gambar',
        'pembahasan',
        'tingkat_kesukaran',
        'bobot',
    ];

    public function rules(?int $id = null): array
    {
        return [
            'mapel_id'          => 'required|is_natural_no_zero|exists[mata_pelajaran.id]',
            'kelas_id'          => 'permit_empty|is_natural_no_zero|exists[kelas.id]',
            'materi_id'         => 'permit_empty|is_natural_no_zero|exists[materi.id]',
            'guru_id'           => 'required|is_natural_no_zero|exists[guru.id]',
            'jenis'             => 'required|in_list[pilihan_ganda,benar_salah,isian,esai]',
            'pertanyaan'        => 'required|max_length[1000]',
            'pembahasan'        => 'permit_empty|max_length[2000]',
            'tingkat_kesukaran' => 'required|in_list[1,2,3]',
            'bobot'             => 'required|numeric|greater_than_equal_to[0]|less_than_equal_to[100]',
        ];
    }

    /**
     * Daftar tipe soal yang sah.
     *
     * @return list<string>
     */
    public static function tipeSoal(): array
    {
        return ['pilihan_ganda', 'benar_salah', 'isian', 'esai'];
    }

    /**
     * Memeriksa apakah suatu tipe memerlukan opsi jawaban.
     */
    public static function memakaiOpsi(string $jenis): bool
    {
        return in_array($jenis, ['pilihan_ganda', 'benar_salah'], true);
    }

    /**
     * Validasi aturan per tipe soal.
     *
     * @param list<array<string, mixed>> $opsi  Daftar opsi jawaban.
     * @param list<string>               $kunci Daftar kunci jawaban isian.
     *
     * @return list<string> Daftar pesan galat berbahasa Indonesia.
     */
    public function validasiTipe(string $jenis, array $opsi, array $kunci): array
    {
        $galat = [];

        $jumlahOpsi = count($opsi);
        $jumlahKunciOpsi = 0;

        foreach ($opsi as $opsiData) {
            if ((int) ($opsiData['is_kunci'] ?? 0) === 1) {
                $jumlahKunciOpsi++;
            }
        }

        $jumlahKunciIsian = count($kunci);

        switch ($jenis) {
            case 'pilihan_ganda':
                if ($jumlahOpsi < 2) {
                    $galat[] = 'Soal pilihan ganda minimal memiliki dua opsi jawaban.';
                }

                if ($jumlahOpsi > 4) {
                    $galat[] = 'Soal pilihan ganda maksimal memiliki empat opsi jawaban (A sampai D).';
                }

                if ($jumlahKunciOpsi !== 1) {
                    $galat[] = 'Soal pilihan ganda harus memiliki tepat satu opsi kunci jawaban.';
                }

                if ($jumlahKunciIsian > 0) {
                    $galat[] = 'Soal pilihan ganda tidak boleh memiliki kunci jawaban isian.';
                }

                break;

            case 'benar_salah':
                if ($jumlahOpsi !== 2) {
                    $galat[] = 'Soal benar salah harus memiliki tepat dua opsi jawaban.';
                }

                if ($jumlahKunciOpsi !== 1) {
                    $galat[] = 'Soal benar salah harus memiliki tepat satu opsi kunci jawaban.';
                }

                if ($jumlahKunciIsian > 0) {
                    $galat[] = 'Soal benar salah tidak boleh memiliki kunci jawaban isian.';
                }

                break;

            case 'isian':
                if ($jumlahOpsi > 0) {
                    $galat[] = 'Soal isian tidak boleh memiliki opsi jawaban.';
                }

                if ($jumlahKunciIsian < 1) {
                    $galat[] = 'Soal isian harus memiliki minimal satu kunci jawaban.';
                }

                break;

            case 'esai':
                if ($jumlahOpsi > 0) {
                    $galat[] = 'Soal esai tidak boleh memiliki opsi jawaban.';
                }

                if ($jumlahKunciIsian > 0) {
                    $galat[] = 'Soal esai tidak boleh memiliki kunci jawaban isian.';
                }

                break;

            default:
                $galat[] = 'Tipe soal tidak dikenal: ' . $jenis . '.';
        }

        return $galat;
    }

    /**
     * Relasi ke opsi jawaban.
     */
    public function opsi()
    {
        return $this->hasMany('SoalOpsiModel', 'soal_id');
    }

    /**
     * Relasi ke kunci jawaban isian.
     */
    public function kunci()
    {
        return $this->hasMany('SoalKunciModel', 'soal_id');
    }

    /**
     * Relasi ke materi asal soal.
     */
    public function materi()
    {
        return $this->belongsTo('MateriModel', 'materi_id');
    }

    /**
     * Relasi ke mata pelajaran.
     */
    public function mapel()
    {
        return $this->belongsTo('MataPelajaranModel', 'mapel_id');
    }

    /**
     * Relasi ke guru pembuat soal.
     */
    public function guru()
    {
        return $this->belongsTo('GuruModel', 'guru_id');
    }

    /**
     * Daftar soal beserta opsi dan kunci jawabannya.
     */
    public function withOpsi()
    {
        return $this->select('soal.*, mata_pelajaran.nama AS mapel_nama, kelas.nama AS kelas_nama')
            ->join('mata_pelajaran', 'mata_pelajaran.id = soal.mapel_id')
            ->join('kelas', 'kelas.id = soal.kelas_id', 'left')
            ->orderBy('soal.id', 'DESC');
    }

    /**
     * Memeriksa apakah soal sedang terkunci.
     *
     * Soal terkunci apabila soal tersebut dipakai pada kuis yang sudah
     * memiliki percobaan siswa. Dalam keadaan tersebut kunci jawaban, opsi
     * jawaban, dan jenis soal tidak boleh diubah, dan soal tidak boleh
     * dihapus.
     */
    public function terkunci(int $soalId): bool
    {
        $jumlah = $this->db->table('kuis_soal')
            ->select('kuis_soal.id')
            ->join('percobaan', 'percobaan.kuis_id = kuis_soal.kuis_id')
            ->where('kuis_soal.soal_id', $soalId)
            ->countAllResults();

        return $jumlah > 0;
    }

    /**
     * Daftar kuis yang memakai soal ini.
     *
     * @return list<array<string, mixed>>
     */
    public function kuisPemakai(int $soalId): array
    {
        return $this->db->table('kuis_soal')
            ->select('kuis_soal.*, kuis.judul AS kuis_judul')
            ->join('kuis', 'kuis.id = kuis_soal.kuis_id')
            ->where('kuis_soal.soal_id', $soalId)
            ->orderBy('kuis_soal.kuis_id', 'ASC')
            ->get()
            ->getResultArray();
    }
}
