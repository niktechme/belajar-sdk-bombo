<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Session\Session;
use Psr\Log\LoggerInterface;

/**
 * BaseController menyediakan tempat untuk memuat komponen yang
 * dibutuhkan seluruh controller (session, helper, dan renderer).
 *
 * @property IncomingRequest $request
 */
abstract class BaseController extends Controller
{
    /**
     * Sesi aktif pengguna.
     */
    protected Session $session;

    /**
     * Helper yang selalu tersedia pada seluruh controller.
     *
     * @var list<string>
     */
    protected $helpers = ['url', 'form', 'file', 'text', 'array', 'date', 'pengaturan'];

    /**
     * Inisialisasi controller.
     *
     * @param CLIRequest|IncomingRequest $request
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->session = service('session');
    }

    /**
     * Merender halaman menggunakan layout AdminLTE.
     *
     * Tampilan halaman menggunakan pola extend/section milik CodeIgniter,
     * sehingga file view cukup menulis:
     *
     *     <?= $this->extend('layouts/main') ?>
     *     <?= $this->section('content') ?> ... <?= $this->endSection() ?>
     *
     * @param array<string, mixed> $data
     */
    protected function render(string $view, array $data = []): string
    {
        $data['pageTitle'] = $data['pageTitle'] ?? 'Beranda';

        return view($view, $data);
    }

    /**
     * Mengalihkan pengguna ke halaman dashboard sesuai perannya.
     */
    protected function redirectToDashboard(): ResponseInterface
    {
        return redirect()->to(route_to(dashboard_route()));
    }

    /**
     * Menggabungkan seluruh pesan galat validasi menjadi satu kalimat
     * berbahasa Indonesia untuk ditampilkan melalui flash message.
     */
    protected function pesanValidasi(string $cadangan = 'Data yang dimasukkan tidak valid.'): string
    {
        $errors = $this->validator->getErrors();

        return $errors === [] ? $cadangan : implode(' ', $errors);
    }

    /**
     * Menyusun respons unduhan berkas Excel.
     */
    protected function responsExcel(\PhpOffice\PhpSpreadsheet\Spreadsheet $spreadsheet, string $namaBerkas): ResponseInterface
    {
        $isi = (new \App\Services\EksporService())->buatBerkasExcel($spreadsheet);

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $namaBerkas . '.xlsx"')
            ->setHeader('Cache-Control', 'max-age=0')
            ->setBody($isi);
    }
}
