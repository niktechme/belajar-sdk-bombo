<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

//---------------------------------------------------------------------
// RUTE PUBLIK
//---------------------------------------------------------------------
$routes->get('/', 'HomeController::index', ['as' => 'home']);

// Sitemap hanya didaftarkan setelah app.baseURL menunjuk alamat sekolah
// yang sebenarnya. Selama masih placeholder (localhost/127.0.0.1/<...>),
// rute ini tidak tersedia sehingga tidak ada sitemap berisi alamat uji.
if (\App\Libraries\AlamatPublik::baseUrlFinal()) {
    $routes->get('sitemap.xml', 'SitemapController::index', ['as' => 'sitemap']);
}

// Halaman pemeriksaan tampilan (khusus lingkungan pengembangan dan
// pengujian) dipakai oleh pengujian otomatis berbasis peramban
// (tests/uji-browser.php). Rute ini tidak pernah tersedia di produksi.
if (in_array(ENVIRONMENT, ['development', 'testing'], true)) {
    $routes->get('uji-halaman', 'HomeController::ujiHalaman', ['as' => 'uji.halaman']);
    $routes->get('uji-toggle-sandi', 'HomeController::ujiToggleSandi', ['as' => 'uji.toggleSandi']);
    $routes->get('uji-login-perilaku', 'HomeController::ujiLoginPerilaku', ['as' => 'uji.loginPerilaku']);
    $routes->get('uji-lingkungan', 'HomeController::ujiLingkungan', ['as' => 'uji.lingkungan']);
}

//---------------------------------------------------------------------
// AUTENTIKASI
// Proses keluar (logout) hanya dapat dilakukan melalui metode POST
// untuk mencegah serangan CSRF dan pembatalan paksa.
//---------------------------------------------------------------------
$routes->get('login', 'Auth\AuthController::showLogin', ['as' => 'auth.login']);
$routes->post('login', 'Auth\AuthController::login', ['as' => 'auth.login.submit']);
$routes->post('logout', 'Auth\AuthController::logout', ['as' => 'auth.logout']);
$routes->get('logout', 'HomeController::logoutInfo', ['as' => 'auth.logout.info']);

// Ganti kata sandi (wajib bagi akun dengan flag must_change_password)
$routes->get('ganti-password', 'Auth\AuthController::showGantiPassword', ['as' => 'auth.gantiPassword']);
$routes->post('ganti-password', 'Auth\AuthController::gantiPassword', ['as' => 'auth.gantiPassword.submit']);

// Token CSRF terbaru untuk permintaan AJAX
$routes->get('csrf-token', 'Auth\AuthController::token', ['as' => 'auth.token']);

//---------------------------------------------------------------------
// AREA ADMIN
// Modul A (master data) dibuat pada Fase 3. Modul laporan dan
// pengaturan akan ditambahkan pada Fase 6, Fase 7, dan Fase 8.
//---------------------------------------------------------------------
$routes->group('admin', [
    'namespace' => 'App\Controllers\Admin',
    'filter'    => ['auth', 'role:admin', 'wajibganti'],
], static function ($routes) {
    $routes->get('/', 'DashboardController::index', ['as' => 'admin.dashboard']);
    $routes->get('dashboard', 'DashboardController::index', ['as' => 'admin.dashboard.index']);

    //-----------------------------------------------------------------
    // Tahun ajaran
    //-----------------------------------------------------------------
    $routes->get('tahun-ajaran', 'TahunAjaranController::index', ['as' => 'admin.tahun_ajaran']);
    $routes->get('tahun-ajaran/tambah', 'TahunAjaranController::create', ['as' => 'admin.tahun_ajaran.create']);
    $routes->post('tahun-ajaran', 'TahunAjaranController::save', ['as' => 'admin.tahun_ajaran.save']);
    $routes->get('tahun-ajaran/ubah/(:num)', 'TahunAjaranController::edit/$1', ['as' => 'admin.tahun_ajaran.edit']);
    $routes->post('tahun-ajaran/ubah/(:num)', 'TahunAjaranController::update/$1', ['as' => 'admin.tahun_ajaran.update']);
    $routes->post('tahun-ajaran/hapus/(:num)', 'TahunAjaranController::delete/$1', ['as' => 'admin.tahun_ajaran.delete']);

    //-----------------------------------------------------------------
    // Kelas
    //-----------------------------------------------------------------
    $routes->get('kelas', 'KelasController::index', ['as' => 'admin.kelas']);
    $routes->get('kelas/tambah', 'KelasController::create', ['as' => 'admin.kelas.create']);
    $routes->post('kelas', 'KelasController::save', ['as' => 'admin.kelas.save']);
    $routes->get('kelas/ubah/(:num)', 'KelasController::edit/$1', ['as' => 'admin.kelas.edit']);
    $routes->post('kelas/ubah/(:num)', 'KelasController::update/$1', ['as' => 'admin.kelas.update']);
    $routes->post('kelas/hapus/(:num)', 'KelasController::delete/$1', ['as' => 'admin.kelas.delete']);

    //-----------------------------------------------------------------
    // Mata pelajaran
    //-----------------------------------------------------------------
    $routes->get('mata-pelajaran', 'MataPelajaranController::index', ['as' => 'admin.mata_pelajaran']);
    $routes->get('mata-pelajaran/tambah', 'MataPelajaranController::create', ['as' => 'admin.mata_pelajaran.create']);
    $routes->post('mata-pelajaran', 'MataPelajaranController::save', ['as' => 'admin.mata_pelajaran.save']);
    $routes->get('mata-pelajaran/ubah/(:num)', 'MataPelajaranController::edit/$1', ['as' => 'admin.mata_pelajaran.edit']);
    $routes->post('mata-pelajaran/ubah/(:num)', 'MataPelajaranController::update/$1', ['as' => 'admin.mata_pelajaran.update']);
    $routes->post('mata-pelajaran/hapus/(:num)', 'MataPelajaranController::delete/$1', ['as' => 'admin.mata_pelajaran.delete']);

    //-----------------------------------------------------------------
    // Guru (CRUD, impor Excel, ekspor, atur ulang kata sandi)
    //-----------------------------------------------------------------
    $routes->get('guru', 'GuruController::index', ['as' => 'admin.guru']);
    $routes->get('guru/tambah', 'GuruController::create', ['as' => 'admin.guru.create']);
    $routes->post('guru', 'GuruController::save', ['as' => 'admin.guru.save']);
    $routes->get('guru/impor', 'GuruController::import', ['as' => 'admin.guru.import']);
    $routes->post('guru/impor', 'GuruController::prosesImport', ['as' => 'admin.guru.prosesImport']);
    $routes->get('guru/templat', 'GuruController::template', ['as' => 'admin.guru.template']);
    $routes->get('guru/ekspor', 'GuruController::ekspor', ['as' => 'admin.guru.ekspor']);
    $routes->get('guru/ubah/(:num)', 'GuruController::edit/$1', ['as' => 'admin.guru.edit']);
    $routes->post('guru/ubah/(:num)', 'GuruController::update/$1', ['as' => 'admin.guru.update']);
    $routes->post('guru/hapus/(:num)', 'GuruController::delete/$1', ['as' => 'admin.guru.delete']);
    $routes->post('guru/atur-ulang-sandi/(:num)', 'GuruController::resetPassword/$1', ['as' => 'admin.guru.resetPassword']);

    //-----------------------------------------------------------------
    // Siswa (CRUD, impor Excel, ekspor, atur ulang kata sandi)
    //-----------------------------------------------------------------
    $routes->get('siswa', 'SiswaController::index', ['as' => 'admin.siswa']);
    $routes->get('siswa/tambah', 'SiswaController::create', ['as' => 'admin.siswa.create']);
    $routes->post('siswa', 'SiswaController::save', ['as' => 'admin.siswa.save']);
    $routes->get('siswa/impor', 'SiswaController::import', ['as' => 'admin.siswa.import']);
    $routes->post('siswa/impor', 'SiswaController::prosesImport', ['as' => 'admin.siswa.prosesImport']);
    $routes->get('siswa/templat', 'SiswaController::template', ['as' => 'admin.siswa.template']);
    $routes->get('siswa/ekspor', 'SiswaController::ekspor', ['as' => 'admin.siswa.ekspor']);
    $routes->get('siswa/ubah/(:num)', 'SiswaController::edit/$1', ['as' => 'admin.siswa.edit']);
    $routes->post('siswa/ubah/(:num)', 'SiswaController::update/$1', ['as' => 'admin.siswa.update']);
    $routes->post('siswa/hapus/(:num)', 'SiswaController::delete/$1', ['as' => 'admin.siswa.delete']);
    $routes->post('siswa/atur-ulang-sandi/(:num)', 'SiswaController::resetPassword/$1', ['as' => 'admin.siswa.resetPassword']);

    //-----------------------------------------------------------------
    // Pengampu guru
    //-----------------------------------------------------------------
    $routes->get('pengampu', 'PengampuController::index', ['as' => 'admin.pengampu']);
    $routes->get('pengampu/tambah', 'PengampuController::create', ['as' => 'admin.pengampu.create']);
    $routes->post('pengampu', 'PengampuController::save', ['as' => 'admin.pengampu.save']);
    $routes->get('pengampu/ubah/(:num)', 'PengampuController::edit/$1', ['as' => 'admin.pengampu.edit']);
    $routes->post('pengampu/ubah/(:num)', 'PengampuController::update/$1', ['as' => 'admin.pengampu.update']);
    $routes->post('pengampu/hapus/(:num)', 'PengampuController::delete/$1', ['as' => 'admin.pengampu.delete']);

    //-----------------------------------------------------------------
    // KKTP dan nilai ketuntasan (KKM)
    //-----------------------------------------------------------------
    $routes->get('kktp', 'KktpController::index', ['as' => 'admin.kktp']);
    $routes->get('kktp/tambah', 'KktpController::create', ['as' => 'admin.kktp.create']);
    $routes->post('kktp', 'KktpController::save', ['as' => 'admin.kktp.save']);
    $routes->get('kktp/ubah/(:num)', 'KktpController::edit/$1', ['as' => 'admin.kktp.edit']);
    $routes->post('kktp/ubah/(:num)', 'KktpController::update/$1', ['as' => 'admin.kktp.update']);
    $routes->post('kktp/hapus/(:num)', 'KktpController::delete/$1', ['as' => 'admin.kktp.delete']);

    //-----------------------------------------------------------------
    // Akun pengguna
    //-----------------------------------------------------------------
    $routes->get('akun', 'AkunController::index', ['as' => 'admin.akun']);
    $routes->get('akun/tambah', 'AkunController::create', ['as' => 'admin.akun.create']);
    $routes->post('akun', 'AkunController::save', ['as' => 'admin.akun.save']);
    $routes->get('akun/tambah-siswa', 'AkunController::tambahSiswa', ['as' => 'admin.akun.tambahSiswa']);
    $routes->post('akun/tambah-siswa', 'AkunController::simpanAkunSiswa', ['as' => 'admin.akun.simpanSiswa']);
    $routes->get('akun/tambah-guru', 'AkunController::tambahGuru', ['as' => 'admin.akun.tambahGuru']);
    $routes->post('akun/tambah-guru', 'AkunController::simpanAkunGuru', ['as' => 'admin.akun.simpanGuru']);
    $routes->get('akun/daftar-kelas', 'AkunController::daftarKelas', ['as' => 'admin.akun.daftarKelas']);
    $routes->get('akun/daftar-kelas/(:num)', 'AkunController::daftarAkun/$1', ['as' => 'admin.akun.daftarAkun']);
    $routes->post('akun/daftar-kelas/(:num)/hapus', 'AkunController::hapusKelas/$1', ['as' => 'admin.akun.hapusKelas']);
    $routes->get('akun/ubah/(:num)', 'AkunController::edit/$1', ['as' => 'admin.akun.edit']);
    $routes->post('akun/ubah/(:num)', 'AkunController::update/$1', ['as' => 'admin.akun.update']);
    $routes->post('akun/hapus/(:num)', 'AkunController::delete/$1', ['as' => 'admin.akun.delete']);
    $routes->post('akun/atur-ulang-sandi/(:num)', 'AkunController::resetPassword/$1', ['as' => 'admin.akun.resetPassword']);

    //-----------------------------------------------------------------
    // Kredensial sekali tampil dan kartu login (PDF)
    //-----------------------------------------------------------------
    $routes->post('kredensial/pdf', 'KredensialController::pdf', ['as' => 'admin.kredensial.pdf']);
    $routes->get('kredensial/(:segment)', 'KredensialController::tampil/$1', ['as' => 'admin.kredensial']);

    //-----------------------------------------------------------------
    // Laporan aktivitas belajar (Modul E)
    //-----------------------------------------------------------------
    $routes->get('aktivitas', 'AktivitasController::index', ['as' => 'admin.aktivitas']);
    $routes->get('aktivitas/ekspor', 'AktivitasController::ekspor', ['as' => 'admin.aktivitas.ekspor']);

    //-----------------------------------------------------------------
    // Laporan efektivitas belajar (Modul F)
    //-----------------------------------------------------------------
    $routes->get('efektivitas', 'EfektivitasController::index', ['as' => 'admin.efektivitas']);
    $routes->get('efektivitas/ekspor', 'EfektivitasController::ekspor', ['as' => 'admin.efektivitas.ekspor']);
    $routes->get('efektivitas/pdf', 'EfektivitasController::pdf', ['as' => 'admin.efektivitas.pdf']);

    //-----------------------------------------------------------------
    // Angket kelayakan (Modul G)
    //-----------------------------------------------------------------
    $routes->get('angket', 'AngketController::index', ['as' => 'admin.angket']);
    $routes->get('angket/tambah', 'AngketController::create', ['as' => 'admin.angket.create']);
    $routes->post('angket', 'AngketController::save', ['as' => 'admin.angket.save']);
    $routes->get('angket/ubah/(:num)', 'AngketController::edit/$1', ['as' => 'admin.angket.edit']);
    $routes->post('angket/ubah/(:num)', 'AngketController::update/$1', ['as' => 'admin.angket.update']);
    $routes->post('angket/hapus/(:num)', 'AngketController::delete/$1', ['as' => 'admin.angket.delete']);
    $routes->post('angket/status/(:num)', 'AngketController::ubahStatus/$1', ['as' => 'admin.angket.ubahStatus']);
    $routes->get('angket/kelola/(:num)', 'AngketController::kelola/$1', ['as' => 'admin.angket.kelola']);
    $routes->post('angket/kelola/(:num)/aspek', 'AngketController::simpanAspek/$1', ['as' => 'admin.angket.aspek.save']);
    $routes->post('angket/kelola/(:num)/aspek/ubah/(:num)', 'AngketController::updateAspek/$1/$2', ['as' => 'admin.angket.aspek.update']);
    $routes->post('angket/kelola/(:num)/aspek/hapus/(:num)', 'AngketController::hapusAspek/$1/$2', ['as' => 'admin.angket.aspek.delete']);
    $routes->post('angket/kelola/(:num)/butir', 'AngketController::simpanItem/$1', ['as' => 'admin.angket.butir.save']);
    $routes->post('angket/kelola/(:num)/butir/ubah/(:num)', 'AngketController::updateItem/$1/$2', ['as' => 'admin.angket.butir.update']);
    $routes->post('angket/kelola/(:num)/butir/hapus/(:num)', 'AngketController::hapusItem/$1/$2', ['as' => 'admin.angket.butir.delete']);
    $routes->get('angket/rekap/(:num)', 'AngketController::rekap/$1', ['as' => 'admin.angket.rekap']);
    $routes->get('angket/rekap/(:num)/ekspor', 'AngketController::ekspor/$1', ['as' => 'admin.angket.ekspor']);
    $routes->get('angket/rekap/(:num)/pdf', 'AngketController::pdf/$1', ['as' => 'admin.angket.pdf']);

    //-----------------------------------------------------------------
    // Pengaturan aplikasi (Modul I)
    //-----------------------------------------------------------------
    $routes->get('pengaturan', 'PengaturanController::index', ['as' => 'admin.pengaturan']);
    $routes->post('pengaturan/profil', 'PengaturanController::simpanProfil', ['as' => 'admin.pengaturan.profil']);
    $routes->post('pengaturan/nilai', 'PengaturanController::simpanNilai', ['as' => 'admin.pengaturan.nilai']);
    $routes->post('pengaturan/kategori', 'PengaturanController::simpanKategori', ['as' => 'admin.pengaturan.kategori.save']);
    $routes->post('pengaturan/kategori/ubah/(:num)', 'PengaturanController::updateKategori/$1', ['as' => 'admin.pengaturan.kategori.update']);
    $routes->post('pengaturan/kategori/hapus/(:num)', 'PengaturanController::hapusKategori/$1', ['as' => 'admin.pengaturan.kategori.delete']);

    //-----------------------------------------------------------------
    // Cadangan basis data (Modul I)
    //-----------------------------------------------------------------
    $routes->get('backup', 'BackupController::index', ['as' => 'admin.backup']);
    $routes->post('backup', 'BackupController::buat', ['as' => 'admin.backup.buat']);
    $routes->get('backup/unduh/(:num)', 'BackupController::unduh/$1', ['as' => 'admin.backup.unduh']);
    $routes->post('backup/hapus/(:num)', 'BackupController::hapus/$1', ['as' => 'admin.backup.hapus']);

    $routes->setAutoRoute(false);
});

//---------------------------------------------------------------------
// AREA GURU
// Modul materi (Fase 4) dan bank soal serta kuis (Fase 5) ditambahkan
// pada fase berikutnya.
//---------------------------------------------------------------------
$routes->group('guru', [
    'namespace' => 'App\Controllers\Guru',
    'filter'    => ['auth', 'role:guru', 'wajibganti'],
], static function ($routes) {
    $routes->get('/', 'DashboardController::index', ['as' => 'guru.dashboard']);
    $routes->get('dashboard', 'DashboardController::index', ['as' => 'guru.dashboard.index']);

    //-----------------------------------------------------------------
    // Modul B: materi pembelajaran
    //-----------------------------------------------------------------
    $routes->get('materi', 'MateriController::index', ['as' => 'guru.materi']);
    $routes->get('materi/tambah', 'MateriController::create', ['as' => 'guru.materi.create']);
    $routes->post('materi', 'MateriController::save', ['as' => 'guru.materi.save']);
    $routes->get('materi/ubah/(:num)', 'MateriController::edit/$1', ['as' => 'guru.materi.edit']);
    $routes->post('materi/ubah/(:num)', 'MateriController::update/$1', ['as' => 'guru.materi.update']);
    $routes->post('materi/hapus/(:num)', 'MateriController::delete/$1', ['as' => 'guru.materi.delete']);
    $routes->post('materi/status/(:num)', 'MateriController::ubahStatus/$1', ['as' => 'guru.materi.ubahStatus']);
    $routes->post('materi/lampiran/hapus/(:num)', 'MateriController::hapusLampiran/$1', ['as' => 'guru.materi.hapusLampiran']);

    //-----------------------------------------------------------------
    // Modul C: bank soal
    //-----------------------------------------------------------------
    $routes->get('soal', 'SoalController::index', ['as' => 'guru.soal']);
    $routes->get('soal/tambah', 'SoalController::create', ['as' => 'guru.soal.create']);
    $routes->post('soal', 'SoalController::save', ['as' => 'guru.soal.save']);
    $routes->get('soal/ubah/(:num)', 'SoalController::edit/$1', ['as' => 'guru.soal.edit']);
    $routes->post('soal/ubah/(:num)', 'SoalController::update/$1', ['as' => 'guru.soal.update']);
    $routes->post('soal/hapus/(:num)', 'SoalController::delete/$1', ['as' => 'guru.soal.delete']);

    //-----------------------------------------------------------------
    // Modul C: kuis dan asesmen
    //-----------------------------------------------------------------
    $routes->get('kuis', 'KuisController::index', ['as' => 'guru.kuis']);
    $routes->get('kuis/tambah', 'KuisController::create', ['as' => 'guru.kuis.create']);
    $routes->post('kuis', 'KuisController::save', ['as' => 'guru.kuis.save']);
    $routes->get('kuis/ubah/(:num)', 'KuisController::edit/$1', ['as' => 'guru.kuis.edit']);
    $routes->post('kuis/ubah/(:num)', 'KuisController::update/$1', ['as' => 'guru.kuis.update']);
    $routes->post('kuis/hapus/(:num)', 'KuisController::delete/$1', ['as' => 'guru.kuis.delete']);
    $routes->post('kuis/status/(:num)', 'KuisController::ubahStatus/$1', ['as' => 'guru.kuis.ubahStatus']);
    $routes->get('kuis/soal/(:num)', 'KuisController::soal/$1', ['as' => 'guru.kuis.soal']);
    $routes->post('kuis/soal/(:num)/tambah', 'KuisController::tambahSoal/$1', ['as' => 'guru.kuis.tambahSoal']);
    $routes->post('kuis/soal/(:num)/ubah/(:num)', 'KuisController::ubahSoal/$1/$2', ['as' => 'guru.kuis.ubahSoal']);
    $routes->post('kuis/soal/(:num)/hapus/(:num)', 'KuisController::hapusSoal/$1/$2', ['as' => 'guru.kuis.hapusSoal']);

    //-----------------------------------------------------------------
    // Modul C: hasil kuis dan penilaian esai
    //-----------------------------------------------------------------
    $routes->get('hasil', 'HasilController::index', ['as' => 'guru.hasil']);
    $routes->get('hasil/kuis/(:num)', 'HasilController::kuis/$1', ['as' => 'guru.hasil.kuis']);
    $routes->get('hasil/percobaan/(:num)', 'HasilController::percobaan/$1', ['as' => 'guru.hasil.percobaan']);
    $routes->post('hasil/percobaan/(:num)/nilai/(:num)', 'HasilController::nilai/$1/$2', ['as' => 'guru.hasil.nilai']);

    // Unggah gambar dari editor Summernote
    $routes->post('unggah-gambar', 'UnggahController::gambar', ['as' => 'guru.unggah.gambar']);

    //-----------------------------------------------------------------
    // Modul E: laporan aktivitas belajar
    //-----------------------------------------------------------------
    $routes->get('aktivitas', 'AktivitasController::index', ['as' => 'guru.aktivitas']);
    $routes->get('aktivitas/ekspor', 'AktivitasController::ekspor', ['as' => 'guru.aktivitas.ekspor']);

    //-----------------------------------------------------------------
    // Modul F: laporan efektivitas belajar
    //-----------------------------------------------------------------
    $routes->get('efektivitas', 'EfektivitasController::index', ['as' => 'guru.efektivitas']);
    $routes->get('efektivitas/ekspor', 'EfektivitasController::ekspor', ['as' => 'guru.efektivitas.ekspor']);
    $routes->get('efektivitas/pdf', 'EfektivitasController::pdf', ['as' => 'guru.efektivitas.pdf']);

    //-----------------------------------------------------------------
    // Modul G: pengisian angket kelayakan kelompok guru (AM-03)
    //-----------------------------------------------------------------
    $routes->get('angket', 'AngketController::index', ['as' => 'guru.angket']);
    $routes->get('angket/isi/(:num)', 'AngketController::isi/$1', ['as' => 'guru.angket.isi']);
    $routes->post('angket/isi/(:num)', 'AngketController::simpan/$1', ['as' => 'guru.angket.simpan']);
    $routes->get('angket/hasil/(:num)', 'AngketController::hasil/$1', ['as' => 'guru.angket.hasil']);

    $routes->setAutoRoute(false);
});

//---------------------------------------------------------------------
// AREA SISWA
// Modul belajar materi (Fase 4) dan latihan/pre-test/post-test
// (Fase 5) ditambahkan pada fase berikutnya.
//---------------------------------------------------------------------
$routes->group('siswa', [
    'namespace' => 'App\Controllers\Siswa',
    'filter'    => ['auth', 'role:siswa', 'siswakelas', 'wajibganti'],
], static function ($routes) {
    $routes->get('/', 'DashboardController::index', ['as' => 'siswa.dashboard']);
    $routes->get('dashboard', 'DashboardController::index', ['as' => 'siswa.dashboard.index']);

    //-----------------------------------------------------------------
    // Modul B: materi pembelajaran
    //-----------------------------------------------------------------
    $routes->get('materi', 'MateriController::index', ['as' => 'siswa.materi']);
    $routes->get('materi/belajar/(:num)', 'MateriController::belajar/$1', ['as' => 'siswa.materi.belajar']);
    $routes->post('materi/dibaca/(:num)', 'MateriController::tandaiDibaca/$1', ['as' => 'siswa.materi.tandaiDibaca']);
    $routes->post('materi/selesai/(:num)', 'MateriController::tandaiSelesai/$1', ['as' => 'siswa.materi.tandaiSelesai']);
    $routes->post('materi/heartbeat', 'MateriController::heartbeat', ['as' => 'siswa.materi.heartbeat']);

    //-----------------------------------------------------------------
    // Modul C & D: latihan, pre-test, post-test, dan hasil
    //-----------------------------------------------------------------
    $routes->get('kuis', 'KuisController::index', ['as' => 'siswa.kuis']);
    $routes->get('kuis/detail/(:num)', 'KuisController::detail/$1', ['as' => 'siswa.kuis.detail']);
    $routes->post('kuis/mulai/(:num)', 'KuisController::mulai/$1', ['as' => 'siswa.kuis.mulai']);
    $routes->get('kuis/kerjakan/(:num)', 'KuisController::kerjakan/$1', ['as' => 'siswa.kuis.kerjakan']);
    $routes->post('kuis/jawab/(:num)', 'KuisController::jawab/$1', ['as' => 'siswa.kuis.jawab']);
    $routes->post('kuis/selesai/(:num)', 'KuisController::selesai/$1', ['as' => 'siswa.kuis.selesai']);
    $routes->get('kuis/hasil/(:num)', 'KuisController::hasil/$1', ['as' => 'siswa.kuis.hasil']);

    //-----------------------------------------------------------------
    // Modul G: pengisian angket kelayakan kelompok siswa (AM-04)
    //-----------------------------------------------------------------
    $routes->get('angket', 'AngketController::index', ['as' => 'siswa.angket']);
    $routes->get('angket/isi/(:num)', 'AngketController::isi/$1', ['as' => 'siswa.angket.isi']);
    $routes->post('angket/isi/(:num)', 'AngketController::simpan/$1', ['as' => 'siswa.angket.simpan']);
    $routes->get('angket/hasil/(:num)', 'AngketController::hasil/$1', ['as' => 'siswa.angket.hasil']);

    $routes->setAutoRoute(false);
});

//---------------------------------------------------------------------
// AREA PENILAI (Ahli Materi & Ahli Media)
// Modul angket kelayakan (Fase 7) dan fitur penilaian berikutnya.
//---------------------------------------------------------------------
$routes->group('penilai', [
    'namespace' => 'App\Controllers\Penilai',
    'filter'    => ['auth', 'role:penilai', 'wajibganti'],
], static function ($routes) {
    $routes->get('/', 'DashboardController::index', ['as' => 'penilai.dashboard']);
    $routes->get('dashboard', 'DashboardController::index', ['as' => 'penilai.dashboard.index']);

    //-----------------------------------------------------------------
    // Modul G: pengisian angket kelayakan
    //-----------------------------------------------------------------
    $routes->get('angket', 'AngketController::index', ['as' => 'penilai.angket']);
    $routes->get('angket/isi/(:num)', 'AngketController::isi/$1', ['as' => 'penilai.angket.isi']);
    $routes->post('angket/isi/(:num)', 'AngketController::simpan/$1', ['as' => 'penilai.angket.simpan']);
    $routes->get('angket/hasil/(:num)', 'AngketController::hasil/$1', ['as' => 'penilai.angket.hasil']);

    $routes->setAutoRoute(false);
});
