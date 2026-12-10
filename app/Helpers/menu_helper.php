<?php

/**
 * Helper menu navigasi (sidebar).
 *
 * Menu disusun per peran agar setiap pengguna hanya melihat menu
 * yang memang menjadi haknya.
 */

if (! function_exists('menu_items')) {
    /**
     * Mengembalikan struktur menu sidebar untuk sebuah peran.
     *
     * Struktur:
     *   [
     *       ['header' => 'Judul Grup', 'items' => [
     *           ['label' => 'Kelas', 'url' => '/admin/kelas', 'icon' => 'fas fa-school', 'key' => 'kelas'],
     *       ]],
     *   ]
     *
     * @return list<array{header: string, items: list<array{label: string, url: string, icon: string, key: string}>}>
     */
    function menu_items(?string $role = null): array
    {
        $role = $role ?? current_role();

        $menu = [];

        switch ($role) {
            case 'admin':
                $menu = [
                    [
                        'header' => 'Utama',
                        'items'  => [
                            [
                                'label' => 'Dasbor',
                                'url'   => route_to('admin.dashboard'),
                                'icon'  => 'fas fa-tachometer-alt',
                                'key'   => 'admin.dashboard',
                            ],
                        ],
                    ],
                    [
                        'header' => 'Master Data',
                        'items'  => [
                            [
                                'label' => 'Tahun Ajaran',
                                'url'   => route_to('admin.tahun_ajaran'),
                                'icon'  => 'fas fa-calendar-alt',
                                'key'   => 'admin.tahun_ajaran',
                            ],
                            [
                                'label' => 'Kelas',
                                'url'   => route_to('admin.kelas'),
                                'icon'  => 'fas fa-school',
                                'key'   => 'admin.kelas',
                            ],
                            [
                                'label' => 'Mata Pelajaran',
                                'url'   => route_to('admin.mata_pelajaran'),
                                'icon'  => 'fas fa-book',
                                'key'   => 'admin.mata_pelajaran',
                            ],
                            [
                                'label' => 'Data Guru',
                                'url'   => route_to('admin.guru'),
                                'icon'  => 'fas fa-chalkboard-teacher',
                                'key'   => 'admin.guru',
                            ],
                            [
                                'label' => 'Data Siswa',
                                'url'   => route_to('admin.siswa'),
                                'icon'  => 'fas fa-user-graduate',
                                'key'   => 'admin.siswa',
                            ],
                            [
                                'label' => 'Pengampu Guru',
                                'url'   => route_to('admin.pengampu'),
                                'icon'  => 'fas fa-user-tie',
                                'key'   => 'admin.pengampu',
                            ],
                            [
                                'label' => 'KKTP dan Ketuntasan',
                                'url'   => route_to('admin.kktp'),
                                'icon'  => 'fas fa-bullseye',
                                'key'   => 'admin.kktp',
                            ],
                            [
                                'label' => 'Angket Kelayakan',
                                'url'   => route_to('admin.angket'),
                                'icon'  => 'fas fa-clipboard-check',
                                'key'   => 'admin.angket',
                            ],
                            [
                                'label' => 'Akun Pengguna',
                                'url'   => route_to('admin.akun'),
                                'icon'  => 'fas fa-user-cog',
                                'key'   => 'admin.akun',
                            ],
                        ],
                    ],
                    [
                        'header' => 'Laporan',
                        'items'  => [
                            [
                                'label' => 'Laporan Aktivitas Belajar',
                                'url'   => route_to('admin.aktivitas'),
                                'icon'  => 'fas fa-chart-line',
                                'key'   => 'admin.aktivitas',
                            ],
                            [
                                'label' => 'Efektivitas Belajar',
                                'url'   => route_to('admin.efektivitas'),
                                'icon'  => 'fas fa-chart-bar',
                                'key'   => 'admin.efektivitas',
                            ],
                        ],
                    ],
                    [
                        'header' => 'Sistem',
                        'items'  => [
                            [
                                'label' => 'Pengaturan',
                                'url'   => route_to('admin.pengaturan'),
                                'icon'  => 'fas fa-cog',
                                'key'   => 'admin.pengaturan',
                            ],
                            [
                                'label' => 'Cadangan Basis Data',
                                'url'   => route_to('admin.backup'),
                                'icon'  => 'fas fa-database',
                                'key'   => 'admin.backup',
                            ],
                        ],
                    ],
                ];
                break;

            case 'guru':
                $menu = [
                    [
                        'header' => 'Utama',
                        'items'  => [
                            [
                                'label' => 'Dasbor',
                                'url'   => route_to('guru.dashboard'),
                                'icon'  => 'fas fa-tachometer-alt',
                                'key'   => 'guru.dashboard',
                            ],
                        ],
                    ],
                    [
                        'header' => 'Pembelajaran',
                        'items'  => [
                            [
                                'label' => 'Materi Pembelajaran',
                                'url'   => route_to('guru.materi'),
                                'icon'  => 'fas fa-book-open',
                                'key'   => 'guru.materi',
                            ],
                            [
                                'label' => 'Bank Soal',
                                'url'   => route_to('guru.soal'),
                                'icon'  => 'fas fa-question-circle',
                                'key'   => 'guru.soal',
                            ],
                            [
                                'label' => 'Kuis & Asesmen',
                                'url'   => route_to('guru.kuis'),
                                'icon'  => 'fas fa-clipboard-list',
                                'key'   => 'guru.kuis',
                            ],
                        ],
                    ],
                    [
                        'header' => 'Evaluasi',
                        'items'  => [
                            [
                                'label' => 'Hasil Kuis',
                                'url'   => route_to('guru.hasil'),
                                'icon'  => 'fas fa-poll',
                                'key'   => 'guru.hasil',
                            ],
                            [
                                'label' => 'Laporan Aktivitas Belajar',
                                'url'   => route_to('guru.aktivitas'),
                                'icon'  => 'fas fa-chart-line',
                                'key'   => 'guru.aktivitas',
                            ],
                            [
                                'label' => 'Efektivitas Belajar',
                                'url'   => route_to('guru.efektivitas'),
                                'icon'  => 'fas fa-chart-bar',
                                'key'   => 'guru.efektivitas',
                            ],
                            [
                                'label' => 'Angket Kelayakan',
                                'url'   => route_to('guru.angket'),
                                'icon'  => 'fas fa-clipboard-check',
                                'key'   => 'guru.angket',
                            ],
                        ],
                    ],
                ];
                break;

            case 'siswa':
                $menu = [
                    [
                        'header' => 'Utama',
                        'items'  => [
                            [
                                'label' => 'Beranda Belajar',
                                'url'   => route_to('siswa.dashboard'),
                                'icon'  => 'fas fa-home',
                                'key'   => 'siswa.dashboard',
                            ],
                        ],
                    ],
                    [
                        'header' => 'Belajar',
                        'items'  => [
                            [
                                'label' => 'Materi Belajar',
                                'url'   => route_to('siswa.materi'),
                                'icon'  => 'fas fa-book-open',
                                'key'   => 'siswa.materi',
                            ],
                            [
                                'label' => 'Latihan & Ujian',
                                'url'   => route_to('siswa.kuis'),
                                'icon'  => 'fas fa-pen-alt',
                                'key'   => 'siswa.kuis',
                            ],
                            [
                                'label' => 'Angket Kelayakan',
                                'url'   => route_to('siswa.angket'),
                                'icon'  => 'fas fa-clipboard-check',
                                'key'   => 'siswa.angket',
                            ],
                        ],
                    ],
                ];
                break;

            case 'penilai':
                $menu = [
                    [
                        'header' => 'Utama',
                        'items'  => [
                            [
                                'label' => 'Dasbor',
                                'url'   => route_to('penilai.dashboard'),
                                'icon'  => 'fas fa-tachometer-alt',
                                'key'   => 'penilai.dashboard',
                            ],
                        ],
                    ],
                    [
                        'header' => 'Validasi',
                        'items'  => [
                            [
                                'label' => 'Angket Kelayakan',
                                'url'   => route_to('penilai.angket'),
                                'icon'  => 'fas fa-clipboard-check',
                                'key'   => 'penilai.angket',
                            ],
                        ],
                    ],
                ];
                break;

            default:
                $menu = [];
        }

        return $menu;
    }
}

if (! function_exists('menu_is_active')) {
    /**
     * Menentukan apakah sebuah item menu sedang aktif.
     *
     * @param array{key: string, url: string} $item
     */
    function menu_is_active(array $item): bool
    {
        $indexPage = trim((string) config('App')->indexPage, '/');

        $normalisasi = static function (string $path) use ($indexPage): string {
            $path = '/' . trim($path, '/');

            if ($indexPage !== '') {
                $awalan = '/' . $indexPage;

                if ($path === $awalan) {
                    $path = '/';
                } elseif (str_starts_with($path, $awalan . '/')) {
                    $path = substr($path, strlen($awalan));
                }
            }

            return $path === '' ? '/' : $path;
        };

        $currentPath = $normalisasi(service('uri')->getPath());

        $itemPath = $normalisasi((string) (parse_url($item['url'], PHP_URL_PATH) ?? '/'));

        if ($itemPath === '/') {
            return $currentPath === '/';
        }

        // Menu dasbor hanya aktif pada halaman dasbor, bukan pada seluruh
        // halaman yang berada di bawah prefiks area peran (mis. /guru/materi).
        if (str_ends_with((string) ($item['key'] ?? ''), '.dashboard')) {
            return $currentPath === $itemPath || $currentPath === $itemPath . '/dashboard';
        }

        return $currentPath === $itemPath || str_starts_with($currentPath, $itemPath . '/');
    }
}
