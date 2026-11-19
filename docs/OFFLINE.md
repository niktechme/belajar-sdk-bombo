# Mode Offline (Jaringan Lokal Sekolah)

Aplikasi E-Belajar SDK Bombo dirancang agar seluruh aset publik, konfigurasi,
dan data aplikasi dapat dipakai tanpa koneksi internet yang stabil. Semua
perangkat lunak (library) berjalan dari server lokal; tidak ada permintaan
ke domain luar yang wajib diselesaikan pada alur inti.

## Prinsip

- Seluruh CSS, JavaScript, font, gambar, dan audio/visual lokal berada pada
  `public/assets/`.
- Tidak ada tag `<script src>`, `<link href>`, `@import`, atau `url()` pada
  domain CDN/fonts yang direferensikan pada tampilan publik.
- Font Awesome, Bootstrap, AdminLTE, Summernote, SweetAlert2, DataTables,
  Select2, dan Chart.js dipetakan ke berkas lokal pada `public/assets/`.
- Sumber peta referensi (`sourceMappingURL`) tidak lagi ditulis pada berkas
  vendor, sehingga tidak ada permintaan ke folder sumber.
- Pemutar materi video memakai skrip YouTube yang diinjeksikan dari
  `https://www.youtube-nocookie.com/embed/{id}?rel=0&modestbranding=1`; bila
  video tidak tersedia atau permintaan pembacaan gagal, halaman tetap dapat
  menampilkan pesan pembelajaran.

## Daftar aset lokal

| Kebutuhan | Berkas lokal | Versi |
|---|---|---|
| Base / grid / komponen | `public/assets/adminlte/css/adminlte.min.css` | AdminLTE v3.2.0 |
| Widget admin / overlay / menu | `public/assets/adminlte/js/adminlte.min.js` | AdminLTE v3.2.0 |
| Alert, modal AdminLTE, dropdown | (terangkum) `public/assets/plugins/bootstrap4/bootstrap.bundle.min.js` | Bootstrap v4.6.2 |
| Chart grafik | `public/assets/plugins/chartjs/chart.umd.min.js` | Chart.js v4.4.1 |
| Font besar | `public/assets/plugins/fontawesome/css/all.min.css` + `public/assets/plugins/fontawesome/webfonts/*.woff2` | Font Awesome Free 5.15.4 |
| Edit ortal | `public/assets/plugins/summernote/css/summernote.min.css`, `public/assets/plugins/summernote/js/summernote*.min.js`, font pada `public/assets/plugins/summernote/css/font/` | Summernote v0.8.20 |
| Konfirmasi notifikasi | `public/assets/plugins/sweetalert2/sweetalert2.all.min.js` | SweetAlert2 v11.10.1 |
| Tabel | `public/assets/plugins/datatables/js/dataTables*.min.js`, css | DataTables 2.3.8 |
| Dropdown pilihan | `public/assets/plugins/select2/js/select2.min.js`, css | Select2 |
| Ikon kecil/keluarga | `public/assets/plugins/fontawesome/webfonts/fa-brands-400.woff2` | Font Awesome Free 5.15.4 |
| Logo default | `public/assets/img/logo.png` | aset internal |
| Logo favicon | `public/assets/img/favicon.svg` | aset internal |
| Gaya aplikasi | `public/assets/css/app.css`, `public/assets/css/student.css`, `public/assets/css/publik.css`, `public/assets/js/app.js`, `public/assets/js/publik.js` | internal |

Catatan: hanya format `woff2` yang disediakan untuk Font Awesome; browser
modern akan memilihnya secara otomatis. File `eot`/`woff`/`ttf` hanya dibutuhkan
oleh browser lama dan tidak dipakai pada perangkat sekolah.

## Cara memperbarui aset vendor

1. Unduh berkas dari sumber resmi versi yang sama, misalnya:
   ```bash
   curl -L -o public/assets/plugins/bootstrap4/bootstrap.bundle.min.js \
     https://getbootstrap.com/releases/download/v4.6.2/js/bootstrap.bundle.min.js
   curl -L -o public/assets/plugins/bootstrap4/css/bootstrap.min.css \
     https://getbootstrap.com/releases/download/v4.6.2/css/bootstrap.min.css
   curl -L -o public/assets/plugins/fontawesome/css/all.min.css \
     https://use.fontawesome.com/releases/v5.15.4/css/all.min.css
   curl -L -o public/assets/plugins/fontawesome/webfonts/fa-solid-900.woff2 \
     https://use.fontawesome.com/releases/v5.15.4/webfonts/fa-solid-900.woff2
   curl -L -o public/assets/plugins/fontawesome/webfonts/fa-regular-400.woff2 \
     https://use.fontawesome.com/releases/v5.15.4/webfonts/fa-regular-400.woff2
   curl -L -o public/assets/plugins/fontawesome/webfonts/fa-brands-400.woff2 \
     https://use.fontawesome.com/releases/v5.15.4/webfonts/fa-brands-400.woff2
   curl -L -o public/assets/plugins/chartjs/chart.umd.min.js \
     https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js
   ```
2. Jika `bootstrap.min.css` ditambahkan sebagai berkas baru, pastikan layout
   memuatnya melalui `base_url('assets/...')`.
3. Buka halaman ulang (hard refresh) setelah mengganti berkas.

## Menjalankan di jaringan lokal

1. Set `app.baseURL` pada `.env` ke alamat IP/hostname server, misalnya:
   ```env
   app.baseURL = 'http://192.168.1.50:8080/'
   ```
2. Jalankan server pengembangan:
   ```bash
   php spark serve --host 0.0.0.0 --port 8080
   ```
3. Atau gunakan server web ringan:
   ```bash
   php spark serve --host 0.0.0.0
   ```
4. Akses dari komputer lain di LAN menggunakan alamat IP server, misalnya:
   `http://192.168.1.50:8080/`.
5. Pastikan firewall (Windows Defender / iptables) membuka port 8080 atau
   sesuai web server (Apache/Nginx) yang dipakai.

## Verifikasi offline

1. Colokkan mode offline pada browser atau matikan WiFi.
2. Hard refresh (Ctrl+F5) lalu muat halaman login, dashboard, pengaturan,
   data guru/siswa, dan halaman laporan.
3. Pastikan ikon, font, tabel, chart, editor, dan alert tidak rusak.
4. Pada tab Network pastikan tidak ada request ke domain selain host aplikasi.
