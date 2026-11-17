<?php

namespace Config;

use CodeIgniter\Database\Config;

/**
 * Konfigurasi basis data.
 *
 * Nilai koneksi dibaca dari berkas `.env` agar mudah disesuaikan antara
 * lingkungan pengembangan (XAMPP/Laragon) dan hosting shared.
 */
class Database extends Config
{
    /**
     * Direktori yang menyimpan migration dan seeder.
     */
    public string $filesPath = APPPATH . 'Database' . DIRECTORY_SEPARATOR;

    /**
     * Grup koneksi bawaan.
     */
    public string $defaultGroup = 'default';

    /**
     * Koneksi basis data utama.
     *
     * @var array<string, mixed>
     */
    public array $default = [
        'DSN'          => '',
        'hostname'     => '127.0.0.1',
        'username'     => 'root',
        'password'     => '',
        'database'     => 'ebelajar_sdk_bombo',
        'DBDriver'     => 'MySQLi',
        'DBPrefix'     => '',
        'pConnect'     => false,
        'DBDebug'      => true,
        'charset'      => 'utf8mb4',
        'DBCollat'     => 'utf8mb4_general_ci',
        'swapPre'      => '',
        'encrypt'      => false,
        'compress'     => false,
        'strictOn'     => false,
        'failover'     => [],
        'port'         => 3306,
        'numberNative' => false,
        'foundRows'    => false,
        'dateFormat'   => [
            'date'     => 'Y-m-d',
            'datetime' => 'Y-m-d H:i:s',
            'time'     => 'H:i:s',
        ],
    ];

    /**
     * Koneksi basis data untuk pengujian otomatis (PHPUnit).
     *
     * @var array<string, mixed>
     */
    public array $tests = [
        'DSN'         => '',
        'hostname'    => '127.0.0.1',
        'username'    => 'root',
        'password'    => '',
        'database'    => 'ebelajar_sdk_bombo_test',
        'DBDriver'    => 'MySQLi',
        'DBPrefix'    => '',
        'pConnect'    => false,
        'DBDebug'     => true,
        'charset'     => 'utf8mb4',
        'DBCollat'    => 'utf8mb4_general_ci',
        'swapPre'     => '',
        'encrypt'     => false,
        'compress'    => false,
        'strictOn'    => true,
        'failover'    => [],
        'port'        => 3306,
        'foreignKeys' => true,
        'busyTimeout' => 1000,
        'synchronous' => null,
        'dateFormat'  => [
            'date'     => 'Y-m-d',
            'datetime' => 'Y-m-d H:i:s',
            'time'     => 'H:i:s',
        ],
    ];

    /**
     * Membaca konfigurasi koneksi dari environment variable.
     */
    public function __construct()
    {
        parent::__construct();

        $this->default['hostname'] = env('database.default.hostname', '127.0.0.1');
        $this->default['username'] = env('database.default.username', 'root');
        $this->default['password'] = env('database.default.password', '');
        $this->default['database'] = env('database.default.database', 'ebelajar_sdk_bombo');
        $this->default['DBDriver'] = env('database.default.DBDriver', 'MySQLi');
        $this->default['DBPrefix'] = env('database.default.DBPrefix', '');
        $this->default['charset']  = env('database.default.charset', 'utf8mb4');
        $this->default['DBCollat'] = env('database.default.DBCollat', 'utf8mb4_general_ci');
        $this->default['port']     = (int) env('database.default.port', 3306);
        $this->default['DBDebug']  = (ENVIRONMENT !== 'production');

        $this->tests['hostname'] = env('database.tests.hostname', '127.0.0.1');
        $this->tests['username'] = env('database.tests.username', 'root');
        $this->tests['password'] = env('database.tests.password', '');
        $this->tests['database'] = env('database.tests.database', 'ebelajar_sdk_bombo_test');
        $this->tests['DBDriver'] = env('database.tests.DBDriver', 'MySQLi');
        $this->tests['DBPrefix'] = env('database.tests.DBPrefix', '');
        $this->tests['charset']  = env('database.tests.charset', 'utf8mb4');
        $this->tests['DBCollat'] = env('database.tests.DBCollat', 'utf8mb4_general_ci');
        $this->tests['port']     = (int) env('database.tests.port', 3306);

        // Saat pengujian otomatis berjalan, seluruh koneksi diarahkan ke grup `tests`
        // agar basis data pengembangan tidak ikut tersentuh.
        if (ENVIRONMENT === 'testing') {
            $this->defaultGroup = 'tests';
        }
    }
}
