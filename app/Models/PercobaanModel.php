<?php

namespace App\Models;

use CodeIgniter\Model;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Model percobaan pengerjaan kuis oleh siswa.
 *
 * ATURAN TENGGAT:
 * - Tenggat percobaan adalah waktu yang **lebih awal** antara
 *   (`started_at` + `kuis.durasi_menit`) dan `kuis.tanggal_selesai`.
 * - Tenggat yang berlaku saat percobaan dimulai disimpan pada kolom
 *   `batas_waktu` sehingga tetap konsisten walaupun data kuis berubah.
 * - Seluruh perhitungan tenggat dilakukan di PHP memakai zona waktu aplikasi,
 *   tidak memakai `NOW()` MySQL.
 *
 * ATURAN NILAI:
 * - Nilai akhir = (poin diperoleh / total poin) x 100, 2 desimal.
 * - Bila seorang siswa melakukan beberapa percobaan, nilai yang dipakai adalah
 *   nilai tertinggi.
 * - Percobaan yang masih menunggu penilaian esai tidak ikut dihitung dalam
 *   perbandingan pre-test/post-test.
 */
class PercobaanModel extends Model
{
    protected $table          = 'percobaan';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $allowedFields = [
        'is_demo',
        'kuis_id',
        'siswa_id',
        'nomor_percobaan',
        'started_at',
        'finished_at',
        'durasi_detik',
        'jumlah_soal',
        'total_benar',
        'total_salah',
        'nilai',
        'status',
        'batas_waktu',
    ];

    /**
     * Toleransi keterlambatan penyimpanan jawaban (detik).
     */
    public const TOLERANSI_DETIK = 10;

    public function rules(?int $id = null): array
    {
        return [
            'kuis_id'         => 'required|is_natural_no_zero|exists[kuis.id]',
            'siswa_id'        => 'required|is_natural_no_zero|exists[siswa.id]',
            'nomor_percobaan' => 'required|is_natural_no_zero|greater_than_equal_to[1]',
            'status'          => 'required|in_list[berjalan,selesai,habis_waktu,menunggu_penilaian,dinilai]',
        ];
    }

    /**
     * Relasi ke kuis.
     */
    public function kuis()
    {
        return $this->belongsTo('KuisModel', 'kuis_id');
    }

    /**
     * Relasi ke siswa.
     */
    public function siswa()
    {
        return $this->belongsTo('SiswaModel', 'siswa_id');
    }

    /**
     * Relasi ke jawaban yang diberikan siswa.
     */
    public function jawaban()
    {
        return $this->hasMany('PercobaanJawabanModel', 'percobaan_id');
    }

    /**
     * Percobaan yang sudah selesai.
     */
    public function selesai()
    {
        return $this->whereIn('status', ['selesai', 'habis_waktu', 'dinilai']);
    }

    /**
     * Percobaan yang masih berjalan.
     */
    public function berjalan()
    {
        return $this->where('status', 'berjalan');
    }

    /**
     * Zona waktu aplikasi.
     */
    public static function zonaWaktu(): DateTimeZone
    {
        $konfigurasi = config('App');
        $nama        = $konfigurasi === null ? '' : (string) ($konfigurasi->appTimezone ?? '');

        return new DateTimeZone($nama === '' ? 'UTC' : $nama);
    }

    /**
     * Waktu sekarang dalam zona waktu aplikasi.
     */
    public static function sekarang(): string
    {
        return (new DateTimeImmutable('now', self::zonaWaktu()))->format('Y-m-d H:i:s');
    }

    /**
     * Menghitung tenggat percobaan.
     *
     * Tenggat adalah waktu lebih awal antara (`awal` + durasi menit) dan
     * `tanggalSelesai` kuis. Bila keduanya kosong, tidak ada batas waktu.
     */
    public static function hitungBatasWaktu(string $awal, int $durasiMenit, ?string $tanggalSelesai): ?string
    {
        $zona  = self::zonaWaktu();
        $mulai = new DateTimeImmutable($awal, $zona);

        $batas = null;

        if ($durasiMenit > 0) {
            $batas = $mulai->modify('+' . $durasiMenit . ' minutes');
        }

        if ($tanggalSelesai !== null && $tanggalSelesai !== '') {
            $selesai = new DateTimeImmutable($tanggalSelesai, $zona);

            $batas = $batas === null ? $selesai : ($selesai < $batas ? $selesai : $batas);
        }

        return $batas?->format('Y-m-d H:i:s');
    }

    /**
     * Sisa waktu pengerjaan sebuah percobaan (detik).
     *
     * Mengembalikan null bila percobaan tidak memiliki tenggat.
     */
    public static function sisaDetik(array $percobaan): ?int
    {
        $batas = $percobaan['batas_waktu'] ?? null;

        if ($batas === null || $batas === '') {
            return null;
        }

        $zona       = self::zonaWaktu();
        $batasWaktu = new DateTimeImmutable((string) $batas, $zona);
        $sekarang   = new DateTimeImmutable(self::sekarang(), $zona);

        return max(0, $batasWaktu->getTimestamp() - $sekarang->getTimestamp());
    }

    /**
     * Memeriksa apakah waktu pengerjaan sebuah percobaan telah habis.
     *
     * @param array<string, mixed> $percobaan       Baris percobaan.
     * @param int                  $toleransiDetik  Toleransi keterlambatan (detik).
     */
    public static function lewatBatas(array $percobaan, int $toleransiDetik = 0): bool
    {
        $batas = $percobaan['batas_waktu'] ?? null;

        if ($batas === null || $batas === '') {
            return false;
        }

        $zona     = self::zonaWaktu();
        $batasWaktu = new DateTimeImmutable((string) $batas, $zona);
        $sekarang   = new DateTimeImmutable(self::sekarang(), $zona);

        if ($toleransiDetik > 0) {
            $batasWaktu = $batasWaktu->modify('+' . $toleransiDetik . ' seconds');
        }

        return $sekarang > $batasWaktu;
    }

    /**
     * Memilih nilai pre-test sesuai aturan: percobaan pertama atau nilai tertinggi.
     *
     * Percobaan berstatus `menunggu_penilaian` tidak ikut dipilih karena
     nilainya belum final.
     *
     * @return array<string, mixed>|null
     */
    public function nilaiTerpilih(int $kuisId, int $siswaId, string $aturan): ?array
    {
        $builder = $this->select('percobaan.*, kuis.jenis, kuis.mapel_id, kuis.kelas_id')
            ->join('kuis', 'kuis.id = percobaan.kuis_id')
            ->where('percobaan.kuis_id', $kuisId)
            ->where('percobaan.siswa_id', $siswaId)
            ->whereIn('percobaan.status', ['selesai', 'habis_waktu', 'dinilai']);

        if ($aturan === 'tertinggi') {
            $builder->orderBy('percobaan.nilai', 'DESC')->orderBy('percobaan.id', 'ASC');
        } else {
            $builder->orderBy('percobaan.nomor_percobaan', 'ASC')->orderBy('percobaan.id', 'ASC');
        }

        return $builder->first();
    }

    /**
     * Nilai tertinggi dari seluruh percobaan seorang siswa pada sebuah kuis.
     *
     * @return float|null
     */
    public function nilaiTertinggi(int $kuisId, int $siswaId): ?float
    {
        $baris = $this->selectMax('nilai')
            ->where('kuis_id', $kuisId)
            ->where('siswa_id', $siswaId)
            ->whereIn('status', ['selesai', 'habis_waktu', 'dinilai'])
            ->first();

        if ($baris === null || $baris['nilai'] === null) {
            return null;
        }

        return (float) $baris['nilai'];
    }
}
