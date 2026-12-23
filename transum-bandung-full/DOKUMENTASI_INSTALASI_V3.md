# DOKUMENTASI INSTALASI & FITUR TRANSUM BANDUNG (ADDENDUM V3)

## 1. Struktur Folder Proyek
Letakkan folder `transum-bandung` di dalam `C:\xampp\htdocs\transum-bandung\`.
- `api/rekomendasi-rute.php` : Mesin algoritma Dijkstra berbasis graf topologi halte, simpul transit resmi, validasi jadwal, dan pencatatan log.
- `assets/js/gps-routing.js` : Integrasi JavaScript Geolocation API (`getCurrentPosition` & `watchPosition`), pemilihan tujuan via peta Leaflet, serta rendering 3 kategori rekomendasi (Angkot, Bus, Kombinasi).
- `assets/images/logo-manajemen-logistik.png` : Logo resmi Program Studi Manajemen Logistik pada footer kelompok.
- `assets/images/{angkot,bus,halte,terminal}/` : Direktori dokumentasi foto transportasi lengkap dengan placeholder terlabel.
- `data/batas-bandung-raya.geojson` & `data/kecamatan-bandung-raya.geojson` : Poligon batas Kota Bandung, Kota Cimahi, Kab. Bandung, Kab. Bandung Barat, dan Sumedang.

## 2. Pembaruan Database MySQL
1. Buka phpMyAdmin (`http://localhost/phpmyadmin`).
2. Hapus database `transum_bandung` versi lama (Drop) atau buat database baru bernama `transum_bandung`.
3. Impor file `database/transum_bandung.sql` (mencakup tabel baru: `titik_transit`, `foto_transportasi`, `log_validasi_rute`, serta kolom kecamatan dan batas wilayah).

## 3. Menjalankan Aplikasi
Buka browser dan kunjungi `http://localhost/transum-bandung/index.php` (atau `http://localhost:8080/transum-bandung/index.php` jika Apache menggunakan port 8080).
