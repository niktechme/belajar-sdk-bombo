<?php

namespace App\Services;

use App\Models\PengaturanModel;
use App\Models\UsersModel;
use RuntimeException;
use Throwable;

/**
 * Layanan pengelolaan akun pengguna.
 *
 * Dipakai oleh modul master data untuk membuat akun secara otomatis
 * (siswa dan guru) serta mengatur ulang kata sandi.
 *
 * Catatan keamanan: kata sandi asli (plaintext) TIDAK PERNAH disimpan
 * pada tabel mana pun. Nilai ini hanya dibuat di memori, di-hash dengan
 * PASSWORD_DEFAULT, lalu dikembalikan ke pemanggil agar ditampilkan
 * satu kali pada sesi berjalan.
 */
class AkunService
{
    private UsersModel $users;
    private PengaturanModel $pengaturan;

    public function __construct()
    {
        $this->users      = new UsersModel();
        $this->pengaturan = new PengaturanModel();
    }

    /**
     * Huruf yang dipakai pada kata sandi siswa.
     *
     * Huruf dan angka yang mudah diketik oleh anak sekolah dasar,
     * tanpa karakter yang mudah tertukar (0/O, 1/l/I).
     *
     * @var list<string>
     */
    private const HURUF_MUDAH = ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'j', 'k', 'm', 'n', 'p', 'r', 's', 't', 'u', 'v', 'w', 'y', 'z'];

    /**
     * Angka yang dipakai pada kata sandi siswa.
     *
     * @var list<string>
     */
    private const ANGKA_MUDAH = ['2', '3', '4', '5', '6', '7', '8', '9'];

    /**
     * Membuat kata sandi acak sepanjang 8 karakter (umum).
     */
    public function kataSandiAcak(): string
    {
        $huruf = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $angka = '23456789';
        $sandi = '';

        for ($i = 0; $i < 4; $i++) {
            $sandi .= $huruf[random_int(0, strlen($huruf) - 1)];
        }

        for ($i = 0; $i < 4; $i++) {
            $sandi .= $angka[random_int(0, strlen($angka) - 1)];
        }

        return $sandi;
    }

    /**
     * Membuat kata sandi awal siswa yang mudah diketik.
     *
     * Berisi 6 karakter: 4 huruf kecil + 2 angka, tanpa karakter
     * yang mudah tertukar (0, O, 1, l, I).
     */
    public function kataSandiSiswa(): string
    {
        $sandi = '';

        for ($i = 0; $i < 4; $i++) {
            $sandi .= self::HURUF_MUDAH[random_int(0, count(self::HURUF_MUDAH) - 1)];
        }

        for ($i = 0; $i < 2; $i++) {
            $sandi .= self::ANGKA_MUDAH[random_int(0, count(self::ANGKA_MUDAH) - 1)];
        }

        return $sandi;
    }

    /**
     * Membuat akun untuk seorang siswa.
     *
     * Nama pengguna menggunakan NISN siswa. Kata sandi awal dibuat
     * mudah diketik dan tidak mewajibkan penggantian kata sandi
     * (bila pengaturan peran siswa mengizinkan).
     *
     * @return array{user_id: int, username: string, password: string, wajib_ganti: bool}
     */
    public function buatAkunSiswa(string $nisn, string $namaLengkap): array
    {
        $username = $this->namaPenggunaUnik($nisn);
        $sandi    = $this->kataSandiSiswa();
        $wajib    = $this->pengaturan->wajibGantiSandi('siswa');

        $this->users->insert([
            'username'             => $username,
            'email'                => null,
            'password_hash'        => password_hash($sandi, PASSWORD_DEFAULT),
            'nama_lengkap'         => $namaLengkap,
            'role'                 => 'siswa',
            'is_active'            => 1,
            'must_change_password' => $wajib ? 1 : 0,
        ]);

        return [
            'user_id'     => (int) $this->users->insertID(),
            'username'    => $username,
            'password'    => $sandi,
            'wajib_ganti' => $wajib,
        ];
    }

    /**
     * Membuat akun untuk seorang guru.
     *
     * Urutan penentuan nama pengguna:
     * 1. NIP bila tersedia
     * 2. NUPTK bila tersedia
     * 3. NIK bila tersedia
     * 4. Kode otomatis (guru001, guru002, dan seterusnya)
     *
     * @return array{user_id: int, username: string, password: string, wajib_ganti: bool}
     */
    public function buatAkunGuru(string $nip, string $namaLengkap, string $nuptk = '', string $nik = ''): array
    {
        $username = $this->namaPenggunaGuru($nip, $nuptk, $nik);
        $sandi    = $this->kataSandiAcak();
        $wajib    = $this->pengaturan->wajibGantiSandi('guru');

        $this->users->insert([
            'username'             => $username,
            'email'                => null,
            'password_hash'        => password_hash($sandi, PASSWORD_DEFAULT),
            'nama_lengkap'         => $namaLengkap,
            'role'                 => 'guru',
            'is_active'            => 1,
            'must_change_password' => $wajib ? 1 : 0,
        ]);

        return [
            'user_id'     => (int) $this->users->insertID(),
            'username'    => $username,
            'password'    => $sandi,
            'wajib_ganti' => $wajib,
        ];
    }

    /**
     * Menentukan nama pengguna akun guru.
     */
    private function namaPenggunaGuru(string $nip, string $nuptk, string $nik): string
    {
        foreach ([$nip, $nuptk, $nik] as $kandidat) {
            $kandidat = trim($kandidat);

            if ($kandidat !== '') {
                return $this->namaPenggunaUnik($kandidat);
            }
        }

        return $this->namaPenggunaOtomatis('guru');
    }

    /**
     * Membuat nama pengguna otomatis, contoh: guru001, guru002.
     */
    private function namaPenggunaOtomatis(string $awalan): string
    {
        $urutan = 1;

        do {
            $kode = $awalan . str_pad((string) $urutan, 3, '0', STR_PAD_LEFT);
            $urutan++;
        } while ($this->users->where('username', $kode)->countAllResults() > 0);

        return $kode;
    }

    /**
     * Mengatur ulang kata sandi seorang pengguna.
     *
     * Pengguna diminta mengganti kata sandi pada login berikutnya
     * bila pengaturan perannya mewajibkan.
     *
     * @return array{password: string, wajib_ganti: bool}
     */
    public function resetPassword(int $userId): array
    {
        $akun = $this->users->find($userId);

        if ($akun === null) {
            return ['password' => '', 'wajib_ganti' => false];
        }

        $sandi = $akun['role'] === 'siswa' ? $this->kataSandiSiswa() : $this->kataSandiAcak();
        $wajib = $this->pengaturan->wajibGantiSandi((string) $akun['role']);

        $this->users->update($userId, [
            'password_hash'         => password_hash($sandi, PASSWORD_DEFAULT),
            'must_change_password'  => $wajib ? 1 : 0,
        ]);

        return ['password' => $sandi, 'wajib_ganti' => $wajib];
    }

    /**
     * Menghapus akun siswa berdasarkan kelas.
     *
     * Hanya akun ber-role siswa yang terhubung ke data siswa pada kelas
     * tersebut yang dapat dihapus; ID lain diabaikan. Bila $userIds null,
     * seluruh akun siswa pada kelas dihapus. Data siswa tidak ikut
     * terhapus (siswa.user_id menjadi null melalui foreign key).
     * Penghapusan dilakukan dalam satu transaksi.
     *
     * @param list<int>|null $userIds ID akun yang dipilih; null berarti semua akun pada kelas.
     *
     * @return int Jumlah akun yang berhasil dihapus.
     */
    public function hapusAkunKelas(int $kelasId, ?array $userIds): int
    {
        $db      = db_connect();
        $builder = $this->users->builder()
            ->select('users.id')
            ->join('siswa', 'siswa.user_id = users.id')
            ->where('users.role', 'siswa')
            ->where('siswa.kelas_id', $kelasId);

        if ($userIds !== null) {
            $ids = array_values(array_unique(array_filter(
                array_map(static fn ($nilai): int => (int) $nilai, $userIds),
                static fn (int $nilai): bool => $nilai > 0
            )));

            if ($ids === []) {
                return 0;
            }

            $builder->whereIn('users.id', $ids);
        }

        $target = array_map(
            static fn (array $baris): int => (int) $baris['id'],
            $builder->get()->getResultArray()
        );

        if ($target === []) {
            return 0;
        }

        $db->transBegin();

        try {
            foreach ($target as $userId) {
                if ($this->users->delete($userId) === false) {
                    throw new RuntimeException('Akun pengguna gagal dihapus.');
                }
            }

            if (! $db->transCommit()) {
                throw new RuntimeException('Transaksi penghapusan akun gagal diselesaikan.');
            }
        } catch (Throwable $e) {
            $db->transRollback();

            throw $e;
        }

        return count($target);
    }

    /**
     * Membuat nama pengguna yang belum dipakai.
     */
    private function namaPenggunaUnik(string $dasar): string
    {
        $dasar = preg_replace('/[^A-Za-z0-9._-]/', '', $dasar);

        if ($dasar === '') {
            $dasar = 'pengguna';
        }

        $username = $dasar;
        $urutan  = 1;

        while ($this->users->where('username', $username)->countAllResults() > 0) {
            $urutan++;
            $username = $dasar . $urutan;
        }

        return $username;
    }
}
