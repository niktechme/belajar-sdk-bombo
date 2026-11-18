<?php

namespace App\Database\Seeds;

use App\Models\PengaturanModel;
use CodeIgniter\Database\Seeder;

/**
 * Seeder data awal: profil sekolah dan konfigurasi aplikasi.
 *
 * Identitas sekolah mengikuti profil Dapodik SD Katolik Bombo. Nilai ini
 * menjadi sumber tunggal untuk landing page, halaman masuk, dan meta
 * halaman. Operator tetap dapat mengubahnya melalui menu Pengaturan.
 */
class PengaturanSeeder extends Seeder
{
    /**
     * Identitas sekolah yang dipakai pada instalasi baru.
     *
     * @var array<string, string>
     */
    private array $identitas = [
        'nama_sekolah' => 'SD Katolik Bombo',
        'npsn'         => '50304281',
        'alamat'       => 'Bombo RT 2/RW 2, Kel. Limbu Kembe, Kec. Kodi Utara, '
            . 'Kab. Sumba Barat Daya, Nusa Tenggara Timur 87464',
        'telepon'      => '082334858667',
        'email'        => 'sdkatolikbombo2020@gmail.com',
        'website'      => '',
    ];

    public function run()
    {
        $model = new PengaturanModel();
        $lama  = $model->find(1);

        if ($lama !== null) {
            $this->perbaikiPlaceholder($model, $lama);

            return;
        }

        $model->insert(array_merge([
            'id'                  => 1,
            'logo'                => '',
            'nama_kepala_sekolah' => '',
            'nip_kepala_sekolah'  => '',
            'pilih_nilai_pre'     => 'pertama',
            'pilih_nilai_post'    => 'tertinggi',
        ], $this->identitas));
    }

    /**
     * Mengganti identitas contoh bawaan lama tanpa menimpa profil yang
     * sudah disunting operator. Hanya baris yang masih memuat penanda
     * contoh (NPSN lama, email example, atau alamat lama) yang diperbaiki.
     *
     * @param array<string, mixed> $lama
     */
    private function perbaikiPlaceholder(PengaturanModel $model, array $lama): void
    {
        $npsn   = (string) ($lama['npsn'] ?? '');
        $email  = (string) ($lama['email'] ?? '');
        $alamat = (string) ($lama['alamat'] ?? '');

        $masihContoh = in_array($npsn, ['', '69900123'], true)
            || str_contains($email, 'example.')
            || str_contains($alamat, 'Waimakoli');

        if (! $masihContoh) {
            return;
        }

        $perbaikan = $this->identitas;

        if (($lama['nama_kepala_sekolah'] ?? '') === 'Petrus Roga, S.Pd') {
            $perbaikan['nama_kepala_sekolah'] = '';
        }

        if (($lama['nip_kepala_sekolah'] ?? '') === '123456789012345678') {
            $perbaikan['nip_kepala_sekolah'] = '';
        }

        $model->update(1, $perbaikan);
    }
}
