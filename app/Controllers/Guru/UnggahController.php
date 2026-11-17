<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;
use App\Services\UnggahService;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;

/**
 * Endpoint unggah gambar dari editor Summernote.
 *
 * Berkas divalidasi lebih dahulu (jenis dan ukuran) sebelum disimpan,
 * dan alamat berkas dikembalikan dalam bentuk JSON.
 */
class UnggahController extends BaseController
{
    /**
     * Menyimpan gambar yang diunggah dari editor.
     */
    public function gambar(): ResponseInterface
    {
        $file = $this->request->getFile('gambar');

        if ($file === null || ! $file->isValid()) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON(['sukses' => false, 'pesan' => 'Berkas gambar gagal diunggah.']);
        }

        try {
            $path = (new UnggahService())->simpanGambarEditor($file);
        } catch (RuntimeException $e) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON(['sukses' => false, 'pesan' => $e->getMessage()]);
        }

        if ($path === null) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON(['sukses' => false, 'pesan' => 'Berkas gambar tidak dapat diproses.']);
        }

        return $this->response
            ->setStatusCode(200)
            ->setJSON([
                'sukses' => true,
                'url'    => base_url($path),
                'path'   => $path,
            ]);
    }
}
