<?php

namespace App\Services;

use App\Models\DbBackupModel;
use CodeIgniter\Database\ConnectionInterface;

/**
 * Ringkasan data untuk dasbor akhir administrator (Modul H).
 *
 * Seluruh angka dihitung real-time dari tabel yang ada; tidak ada tabel
 * cache. Data yang ditampilkan mencakup jumlah pengguna, materi, kuis,
 * percobaan, aktivitas belajar, distribusi nilai, serta rekap kelayakan.
 */
class DasborService
{
    /**
     * Status percobaan yang dianggap final (nilainya sudah dapat dihitung).
     *
     * @var list<string>
     */
    public const STATUS_FINAL = ['selesai', 'habis_waktu', 'dinilai'];

    /**
     * Label jenis aktivitas siswa.
     *
     * @var array<string, string>
     */
    public const LABEL_AKTIVITAS = [
        'login'           => 'Masuk aplikasi',
        'logout'          => 'Keluar aplikasi',
        'materi'          => 'Membuka materi',
        'materi_dibaca'   => 'Membaca materi',
        'materi_selesai'  => 'Menyelesaikan materi',
        'kuis'            => 'Mengerjakan kuis',
    ];

    protected ConnectionInterface $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * Ringkasan angka utama dasbor.
     *
     * @return array<string, int|float>
     */
    public function ringkasan(): array
    {
        $final = self::STATUS_FINAL;

        $nilai = $this->db->table('percobaan')
            ->selectAvg('nilai', 'rata')
            ->selectMax('nilai', 'tertinggi')
            ->whereIn('status', $final)
            ->get()
            ->getRowArray() ?? [];

        $aktivitasTujuhHari = $this->db->table('aktivitas_siswa')
            ->where('created_at >=', date('Y-m-d H:i:s', strtotime('-6 days')))
            ->countAllResults();

        return [
            'totalSiswa'          => $this->jumlah('siswa'),
            'totalGuru'           => $this->jumlah('guru'),
            'totalMapel'          => $this->jumlah('mata_pelajaran'),
            'totalKelas'          => $this->jumlah('kelas'),
            'totalAkun'           => $this->jumlah('users'),
            'totalPenilai'        => $this->db->table('users')->where('role', 'penilai')->countAllResults(),
            'totalAdmin'          => $this->db->table('users')->where('role', 'admin')->countAllResults(),
            'totalMateri'         => $this->jumlah('materi'),
            'materiTerbit'        => $this->db->table('materi')->where('status', 'terbit')->countAllResults(),
            'totalKuis'           => $this->jumlah('kuis'),
            'kuisTerbit'          => $this->db->table('kuis')->where('status', 'dipublikasikan')->countAllResults(),
            'totalSoal'           => $this->jumlah('soal'),
            'totalPercobaan'      => $this->jumlah('percobaan'),
            'percobaanFinal'      => $this->db->table('percobaan')->whereIn('status', $final)->countAllResults(),
            'totalAktivitas'      => $this->jumlah('aktivitas_siswa'),
            'aktivitasTujuhHari'  => $aktivitasTujuhHari,
            'totalAngket'         => $this->jumlah('angket'),
            'angketAktif'         => $this->db->table('angket')->where('status', 'aktif')->countAllResults(),
            'totalResponden'      => $this->jumlah('angket_responden'),
            'totalBackup'         => $this->jumlah('db_backup'),
            'rataNilai'           => round((float) ($nilai['rata'] ?? 0), 2),
            'nilaiTertinggi'      => round((float) ($nilai['tertinggi'] ?? 0), 2),
        ];
    }

    /**
     * Jumlah aktivitas belajar per hari untuk sejumlah hari terakhir.
     *
     * @return array{labels: list<string>, values: list<int>, total: int}
     */
    public function aktivitasHarian(int $hari = 14): array
    {
        $hari = max(1, $hari);
        $mulai = date('Y-m-d', strtotime('-' . ($hari - 1) . ' days'));

        $baris = $this->db->table('aktivitas_siswa')
            ->select('DATE(created_at) AS tanggal, COUNT(*) AS jumlah', false)
            ->where('created_at >=', $mulai . ' 00:00:00')
            ->groupBy('DATE(created_at)', false)
            ->orderBy('tanggal', 'ASC')
            ->get()
            ->getResultArray();

        $peta = [];

        foreach ($baris as $item) {
            $peta[(string) $item['tanggal']] = (int) $item['jumlah'];
        }

        $labels = [];
        $values = [];

        for ($i = 0; $i < $hari; $i++) {
            $tanggal  = date('Y-m-d', strtotime('-' . ($hari - 1 - $i) . ' days'));
            $labels[] = date('d/m', strtotime($tanggal));
            $values[] = $peta[$tanggal] ?? 0;
        }

        return [
            'labels' => $labels,
            'values' => $values,
            'total'  => array_sum($values),
        ];
    }

    /**
     * Distribusi nilai percobaan final dalam lima rentang.
     *
     * @return array{labels: list<string>, values: list<int>, total: int}
     */
    public function distribusiNilai(): array
    {
        $label  = ['0-59', '60-69', '70-79', '80-89', '90-100'];
        $values = [0, 0, 0, 0, 0];

        $baris = $this->db->table('percobaan')
            ->select('nilai')
            ->whereIn('status', self::STATUS_FINAL)
            ->get()
            ->getResultArray();

        foreach ($baris as $item) {
            $nilai = (float) $item['nilai'];

            if ($nilai < 60) {
                $values[0]++;
            } elseif ($nilai < 70) {
                $values[1]++;
            } elseif ($nilai < 80) {
                $values[2]++;
            } elseif ($nilai < 90) {
                $values[3]++;
            } else {
                $values[4]++;
            }
        }

        return [
            'labels' => $label,
            'values' => $values,
            'total'  => array_sum($values),
        ];
    }

    /**
     * Komposisi akun pengguna berdasarkan peran.
     *
     * @return array{labels: list<string>, values: list<int>, total: int}
     */
    public function komposisiPengguna(): array
    {
        $baris = $this->db->table('users')
            ->select('role, COUNT(*) AS jumlah', false)
            ->groupBy('role')
            ->get()
            ->getResultArray();

        $peta = [];

        foreach ($baris as $item) {
            $peta[(string) $item['role']] = (int) $item['jumlah'];
        }

        $urutan = [
            'admin'   => 'Administrator',
            'guru'    => 'Guru',
            'siswa'   => 'Siswa',
            'penilai' => 'Penilai',
        ];

        $labels = [];
        $values = [];

        foreach ($urutan as $role => $nama) {
            $labels[] = $nama;
            $values[] = $peta[$role] ?? 0;
        }

        return [
            'labels' => $labels,
            'values' => $values,
            'total'  => array_sum($values),
        ];
    }

    /**
     * Rekap persentase kelayakan setiap angket yang sudah memiliki responden.
     *
     * @return array{labels: list<string>, values: list<float>, items: list<array<string, mixed>>}
     */
    public function kelayakanRingkas(int $batas = 6): array
    {
        $angket = $this->db->table('angket')
            ->select('id, kode, judul, kelompok_responden, status')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $kelayakan = new KelayakanService();
        $items     = [];

        foreach ($angket as $item) {
            $rekap = $kelayakan->rekap((int) $item['id']);

            if ((int) $rekap['jumlah_responden'] === 0) {
                continue;
            }

            $items[] = [
                'id'              => (int) $item['id'],
                'kode'            => (string) $item['kode'],
                'judul'           => (string) $item['judul'],
                'status'          => (string) $item['status'],
                'label_kelompok'  => $rekap['label_kelompok'],
                'jumlah_responden' => (int) $rekap['jumlah_responden'],
                'persentase'      => (float) $rekap['persentase'],
                'kategori'        => $rekap['kategori'],
                'fokus'           => (string) ($rekap['fokus'] ?? ''),
                'interpretasi'   => $rekap['interpretasi'] ?? null,
            ];

            if (count($items) >= max(1, $batas)) {
                break;
            }
        }

        $labels = [];
        $values = [];

        foreach ($items as $item) {
            $labels[] = $item['kode'] . ' (' . $item['label_kelompok'] . ')';
            $values[] = $item['persentase'];
        }

        return [
            'labels' => $labels,
            'values' => $values,
            'items'  => $items,
        ];
    }

    /**
     * Aktivitas siswa terbaru untuk tabel dasbor.
     *
     * @return list<array<string, mixed>>
     */
    public function aktivitasTerbaru(int $batas = 8): array
    {
        $baris = $this->db->table('aktivitas_siswa a')
            ->select('a.jenis, a.deskripsi, a.durasi_detik, a.created_at, u.nama_lengkap, s.nisn')
            ->join('siswa s', 's.id = a.siswa_id', 'left')
            ->join('users u', 'u.id = s.user_id', 'left')
            ->orderBy('a.created_at', 'DESC')
            ->orderBy('a.id', 'DESC')
            ->limit(max(1, $batas))
            ->get()
            ->getResultArray();

        foreach ($baris as &$item) {
            $item['label_jenis'] = self::LABEL_AKTIVITAS[$item['jenis']] ?? (string) $item['jenis'];
            $item['nama_siswa']  = (string) ($item['nama_lengkap'] ?? 'Siswa');
        }

        unset($item);

        return $baris;
    }

    /**
     * Informasi sistem yang ditampilkan pada dasbor.
     *
     * @return array<string, string|int|bool>
     */
    public function informasiSistem(): array
    {
        $backup = (new DbBackupModel())->orderBy('id', 'DESC')->first();

        return [
            'versiCi'      => \CodeIgniter\CodeIgniter::CI_VERSION,
            'versiPhp'     => PHP_VERSION,
            'driverDb'     => (string) ($this->db->DBDriver ?? '-'),
            'namaDb'       => (string) ($this->db->database ?? '-'),
            'zonaWaktu'    => app_timezone(),
            'jumlahTabel'  => count($this->db->listTables()),
            'writable'     => is_really_writable(WRITEPATH),
            'backupTerakhir' => $backup['created_at'] ?? '-',
            'namaBackupTerakhir' => $backup['nama_file'] ?? '-',
        ];
    }

    /**
     * Jumlah baris sebuah tabel (nama tabel berasal dari kode, bukan masukan pengguna).
     */
    protected function jumlah(string $tabel): int
    {
        return $this->db->table($tabel)->countAllResults();
    }
}
