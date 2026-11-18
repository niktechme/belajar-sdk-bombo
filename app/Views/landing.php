<?php
/**
 * Landing page (halaman publik sebelum masuk).
 *
 * Seluruh identitas sekolah diambil dari tabel pengaturan melalui helper.
 * Bagian kontak hanya dirender bila sedikitnya satu kontak terisi.
 *
 * @var string $pageTitle
 */

$profil    = profil_sekolah();
$alamat    = alamat_sekolah();
$kontak    = kontak_sekolah();
?>
<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<header class="publik-header">
    <div class="wadah">
        <a class="merek" href="<?= base_url('/') ?>">
            <span class="merek-ikon">
                <?= view('components/logo') ?>
            </span>
            <span class="merek-teks">
                <strong><?= esc(nama_sekolah()) ?></strong>
                <small>E-Belajar SDK Bombo</small>
            </span>
        </a>
        <a class="tombol tombol-utama" href="<?= route_to('auth.login') ?>">
            <svg class="tombol-ikon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <path d="M10 17v-3H3v-4h7V7l7 5-7 5Z" fill="currentColor"/>
                <path d="M14 4h5a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-5v-2h5V6h-5V4Z" fill="currentColor" opacity=".85"/>
            </svg>
            Masuk
        </a>
    </div>
</header>

<main id="konten">
    <section class="hero">
        <div class="wadah">
            <div class="hero-isi">
                <span class="hero-label">Media pembelajaran digital</span>
                <h1>Belajar lebih teratur untuk guru dan siswa</h1>
                <p class="hero-ringkas">
                    Satu tempat untuk materi pelajaran, latihan, dan pemantauan hasil belajar
                    <?= esc(nama_sekolah()) ?>. Dapat dibuka melalui komputer, laptop, maupun
                    telepon genggam.
                </p>
                <div class="hero-aksi">
                    <a class="tombol tombol-utama tombol-besar" href="<?= route_to('auth.login') ?>">
                        <svg class="tombol-ikon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path d="M10 17v-3H3v-4h7V7l7 5-7 5Z" fill="currentColor"/>
                        </svg>
                        Masuk ke Aplikasi
                    </a>
                    <a class="tombol tombol-garis tombol-besar" href="#fitur">Lihat Kegunaan</a>
                </div>
                <p class="hero-catatan">
                    Akun pengguna diberikan oleh administrator sekolah. Hubungi wali kelas atau
                    operator sekolah bila belum memiliki akses.
                </p>
            </div>
        </div>
    </section>

    <section class="bagian bagian-putih" id="fitur">
        <div class="wadah">
            <h2 class="bagian-judul">Mendukung Kegiatan Belajar Mengajar</h2>
            <p class="bagian-ringkas">
                Aplikasi ini membantu guru menyiapkan bahan ajar dan membantu siswa belajar
                secara mandiri. Seluruh kegiatan tercatat rapi untuk memudahkan pemantauan.
            </p>

            <div class="fitur-grid">
                <article class="fitur-kartu">
                    <span class="fitur-ikon">
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5v-15Z" fill="none" stroke="currentColor" stroke-width="1.7"/>
                            <path d="M4 20.5A2.5 2.5 0 0 1 6.5 18H20v3H6.5A2.5 2.5 0 0 1 4 20.5Z" fill="currentColor" opacity=".18"/>
                            <path d="M8 7h8M8 11h6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                        </svg>
                    </span>
                    <h3>Untuk Siswa</h3>
                    <p>
                        Membaca materi sesuai kelas, mengerjakan latihan dan kuis, serta
                        melihat hasil belajar sendiri kapan saja.
                    </p>
                </article>

                <article class="fitur-kartu">
                    <span class="fitur-ikon">
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path d="M12 3 3 7l9 4 9-4-9-4Z" fill="none" stroke="currentColor" stroke-width="1.7"/>
                            <path d="M6 9.5V14c0 2.2 2.7 4 6 4s6-1.8 6-4V9.5" fill="none" stroke="currentColor" stroke-width="1.7"/>
                            <path d="M21 7v6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                        </svg>
                    </span>
                    <h3>Untuk Guru</h3>
                    <p>
                        Menyusun materi, bank soal, dan kuis, lalu memantau hasil serta
                        aktivitas belajar siswa di kelas.
                    </p>
                </article>

                <article class="fitur-kartu">
                    <span class="fitur-ikon">
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path d="M4 20V9l8-5 8 5v11" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                            <path d="M9 20v-6h6v6" fill="currentColor" opacity=".18"/>
                            <path d="M9 20v-6h6v6" fill="none" stroke="currentColor" stroke-width="1.7"/>
                        </svg>
                    </span>
                    <h3>Untuk Sekolah</h3>
                    <p>
                        Mengelola data guru, siswa, kelas, dan akun pengguna dalam satu
                        tempat yang tertata dan mudah diperiksa.
                    </p>
                </article>
            </div>
        </div>
    </section>

    <section class="bagian">
        <div class="wadah">
            <div class="identitas-grid">
                <div class="identitas-kartu">
                    <h3>Identitas Sekolah</h3>
                    <p><strong><?= esc(nama_sekolah()) ?></strong></p>
                    <?php if ($profil['npsn'] !== '') : ?>
                        <p>NPSN <?= esc($profil['npsn']) ?></p>
                    <?php endif; ?>
                    <?php if ($alamat !== '') : ?>
                        <p><?= esc($alamat) ?></p>
                    <?php endif; ?>
                </div>

                <div class="identitas-kartu">
                    <h3>Cara Memperoleh Akun</h3>
                    <p>
                        Akun dibuat oleh administrator sekolah untuk guru dan siswa. Kata sandi
                        awal disampaikan secara langsung oleh pihak sekolah dan wajib diganti
                        setelah masuk pertama kali.
                    </p>
                    <p>
                        Bila kata sandi terlupa, hubungi administrator sekolah untuk
                        mengatur ulang.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <?php if ($kontak !== []) : ?>
        <section class="bagian bagian-putih" id="kontak">
            <div class="wadah">
                <h2 class="bagian-judul">Kontak Sekolah</h2>
                <p class="bagian-ringkas">
                    Silakan hubungi sekolah melalui salah satu saluran berikut pada jam kerja.
                </p>

                <ul class="kontak-daftar">
                    <?php foreach ($kontak as $butir) : ?>
                        <li>
                            <a class="kontak-butir" href="<?= esc($butir['tautan'], 'attr') ?>">
                                <span class="kontak-ikon">
                                    <?php if ($butir['jenis'] === 'telepon') : ?>
                                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                            <path d="M6.6 3h2.2l1.6 4-2 1.3a12 12 0 0 0 5.3 5.3l1.3-2 4 1.6v2.2A2.6 2.6 0 0 1 16.4 18 13.4 13.4 0 0 1 3 4.6 2.6 2.6 0 0 1 6.6 3Z" fill="currentColor"/>
                                        </svg>
                                    <?php elseif ($butir['jenis'] === 'email') : ?>
                                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                            <path d="M3 6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6Z" fill="none" stroke="currentColor" stroke-width="1.7"/>
                                            <path d="m4 7 8 6 8-6" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                                        </svg>
                                    <?php else : ?>
                                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                            <circle cx="12" cy="12" r="8.5" fill="none" stroke="currentColor" stroke-width="1.7"/>
                                            <path d="M3.8 9h16.4M3.8 15h16.4M12 3.5c2.2 2.3 3.2 5.2 3.2 8.5S14.2 18.2 12 20.5M12 3.5C9.8 5.8 8.8 8.7 8.8 12s1 6.2 3.2 8.5" fill="none" stroke="currentColor" stroke-width="1.4"/>
                                        </svg>
                                    <?php endif; ?>
                                </span>
                                <span class="kontak-teks">
                                    <small><?= esc($butir['label']) ?></small>
                                    <?= esc($butir['nilai']) ?>
                                </span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>
    <?php endif; ?>
</main>

<footer class="publik-kaki">
    <div class="wadah">
        <span>&copy; <?= date('Y') ?> <?= esc(nama_sekolah()) ?>. Seluruh hak dilindungi.</span>
        <span>E-Belajar SDK Bombo</span>
    </div>
</footer>
<?= $this->endSection() ?>
