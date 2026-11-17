<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\DbBackupModel;
use App\Services\BackupService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Modul I: pencadangan basis data.
 *
 * Antarmuka hanya menyediakan pembuatan, pengunduhan, dan penghapusan
 * berkas cadangan. Pemulihan dilakukan manual (phpMyAdmin/CLI) agar data
 * aktif tidak terhapus tanpa sengaja.
 */
class BackupController extends BaseController
{
    private BackupService $backup;

    public function __construct()
    {
        $this->backup = new BackupService();
    }

    /**
     * Daftar berkas cadangan.
     */
    public function index(): ResponseInterface|string
    {
        $daftar = $this->backup->daftar();

        return $this->render('admin/backup/index', [
            'pageTitle'   => 'Cadangan Basis Data',
            'daftar'      => $daftar,
            'totalUkuran' => $this->backup->totalUkuran(),
            'folder'      => $this->backup->folder(),
        ]);
    }

    /**
     * Membuat berkas cadangan baru.
     */
    public function buat(): ResponseInterface
    {
        $awalan = trim((string) $this->request->getPost('awalan'));
        $awalan = $awalan === '' ? 'backup' : $awalan;

        $pengguna = session('auth_user');
        $userId   = is_array($pengguna) ? (int) ($pengguna['id'] ?? 0) : 0;

        $hasil = $this->backup->buat($userId > 0 ? $userId : null, $awalan);

        return redirect()
            ->to(route_to('admin.backup'))
            ->with($hasil['berhasil'] ? 'success' : 'error', $hasil['pesan']);
    }

    /**
     * Mengunduh berkas cadangan.
     */
    public function unduh(int $id): ResponseInterface
    {
        $baris = (new DbBackupModel())->find($id);

        if ($baris === null) {
            return redirect()->to(route_to('admin.backup'))->with('error', 'Cadangan tidak ditemukan.');
        }

        $lokasi = $this->backup->lokasi($baris);

        if ($lokasi === null) {
            return redirect()->to(route_to('admin.backup'))->with('error', 'Berkas cadangan tidak ditemukan pada folder cadangan.');
        }

        $isi = @file_get_contents($lokasi);

        if ($isi === false) {
            return redirect()->to(route_to('admin.backup'))->with('error', 'Berkas cadangan gagal dibaca.');
        }

        return $this->response
            ->setHeader('Content-Type', 'application/sql')
            ->setHeader('Content-Disposition', 'attachment; filename="' . basename((string) $baris['nama_file']) . '"')
            ->setHeader('Content-Length', (string) strlen($isi))
            ->setHeader('Cache-Control', 'max-age=0')
            ->setBody($isi);
    }

    /**
     * Menghapus berkas dan catatan cadangan.
     */
    public function hapus(int $id): ResponseInterface
    {
        $hasil = $this->backup->hapus($id);

        return redirect()
            ->to(route_to('admin.backup'))
            ->with($hasil['berhasil'] ? 'success' : 'error', $hasil['pesan']);
    }
}
