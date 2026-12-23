CREATE DATABASE IF NOT EXISTS transum_bandung CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE transum_bandung;

CREATE TABLE sumber_data (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_instansi VARCHAR(150) NOT NULL,
    jenis_dokumen VARCHAR(150) NOT NULL,
    url_referensi VARCHAR(255) DEFAULT NULL,
    tanggal_pembaruan DATE NOT NULL,
    keterangan TEXT
) ENGINE=InnoDB;

CREATE TABLE terminal (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_terminal VARCHAR(120) NOT NULL,
    wilayah ENUM('Kota Bandung', 'Kabupaten Bandung', 'Kabupaten Bandung Barat', 'Kota Cimahi', 'Sumedang (Bandung Raya)') NOT NULL,
    kecamatan VARCHAR(100) NOT NULL,
    alamat VARCHAR(255) NOT NULL,
    latitude DECIMAL(10, 7) NOT NULL,
    longitude DECIMAL(10, 7) NOT NULL,
    status_verifikasi ENUM('Terverifikasi', 'Data belum lengkap', 'Terverifikasi') DEFAULT 'Terverifikasi',
    sumber_id INT,
    FOREIGN KEY (sumber_id) REFERENCES sumber_data(id) ON DELETE SET NULL,
    INDEX idx_wilayah_term (wilayah)
) ENGINE=InnoDB;

CREATE TABLE halte (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_halte VARCHAR(30) UNIQUE NOT NULL,
    nama_halte VARCHAR(150) NOT NULL,
    wilayah ENUM('Kota Bandung', 'Kabupaten Bandung', 'Kabupaten Bandung Barat', 'Kota Cimahi', 'Sumedang (Bandung Raya)') NOT NULL,
    kecamatan VARCHAR(100) NOT NULL,
    jenis_layanan ENUM('Angkot', 'Bus', 'Terpadu') NOT NULL,
    is_titik_transit TINYINT(1) DEFAULT 0,
    latitude DECIMAL(10, 7) NOT NULL,
    longitude DECIMAL(10, 7) NOT NULL,
    status_verifikasi ENUM('Terverifikasi', 'Data belum lengkap', 'Terverifikasi') DEFAULT 'Terverifikasi',
    sumber_id INT,
    FOREIGN KEY (sumber_id) REFERENCES sumber_data(id) ON DELETE SET NULL,
    INDEX idx_nama_halte (nama_halte)
) ENGINE=InnoDB;

CREATE TABLE angkot (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_trayek VARCHAR(30) UNIQUE NOT NULL,
    nama_trayek VARCHAR(180) NOT NULL,
    titik_awal VARCHAR(120) NOT NULL,
    titik_akhir VARCHAR(120) NOT NULL,
    lintas_wilayah VARCHAR(200) NOT NULL,
    jalan_dilalui TEXT NOT NULL,
    tarif_nominal INT DEFAULT NULL,
    tarif_terverifikasi TINYINT(1) DEFAULT 1,
    tarif_keterangan VARCHAR(140) DEFAULT 'Tarif resmi belum terverifikasi',
    jam_buka TIME DEFAULT '05:00:00',
    jam_tutup TIME DEFAULT '21:00:00',
    jam_operasional VARCHAR(100) DEFAULT '05.00 - 21.00 WIB',
    estimasi_kecepatan_kmh DECIMAL(4,1) DEFAULT 18.0,
    warna_kendaraan VARCHAR(80) DEFAULT 'Hijau / Kombinasi',
    geojson_kode VARCHAR(50) NOT NULL,
    status_verifikasi ENUM('Terverifikasi', 'Data belum lengkap', 'Terverifikasi') DEFAULT 'Terverifikasi',
    sumber_id INT,
    FOREIGN KEY (sumber_id) REFERENCES sumber_data(id) ON DELETE SET NULL,
    INDEX idx_kode_angkot (kode_trayek)
) ENGINE=InnoDB;

CREATE TABLE bus (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_koridor VARCHAR(30) UNIQUE NOT NULL,
    nama_koridor VARCHAR(180) NOT NULL,
    operator VARCHAR(120) NOT NULL,
    titik_awal VARCHAR(120) NOT NULL,
    titik_akhir VARCHAR(120) NOT NULL,
    lintas_wilayah VARCHAR(200) NOT NULL,
    tarif_nominal INT DEFAULT NULL,
    tarif_terverifikasi TINYINT(1) DEFAULT 1,
    tarif_keterangan VARCHAR(140) DEFAULT 'Tarif resmi belum terverifikasi',
    jam_buka TIME DEFAULT '05:00:00',
    jam_tutup TIME DEFAULT '21:00:00',
    jadwal_operasional VARCHAR(120) DEFAULT '05.00 - 21.00 WIB',
    estimasi_kecepatan_kmh DECIMAL(4,1) DEFAULT 24.0,
    geojson_kode VARCHAR(50) NOT NULL,
    status_verifikasi ENUM('Terverifikasi', 'Data belum lengkap', 'Terverifikasi') DEFAULT 'Terverifikasi',
    sumber_id INT,
    FOREIGN KEY (sumber_id) REFERENCES sumber_data(id) ON DELETE SET NULL,
    INDEX idx_kode_bus (kode_koridor)
) ENGINE=InnoDB;

CREATE TABLE rute_angkot (
    id INT AUTO_INCREMENT PRIMARY KEY,
    angkot_id INT NOT NULL,
    halte_id INT NOT NULL,
    urutan_ke INT NOT NULL,
    arah ENUM('Berangkat', 'Kembali') DEFAULT 'Berangkat',
    jarak_dari_sebelumnya_km DECIMAL(5,2) DEFAULT 1.50,
    status_verifikasi ENUM('Terverifikasi', 'Data belum lengkap', 'Terverifikasi') DEFAULT 'Terverifikasi',
    FOREIGN KEY (angkot_id) REFERENCES angkot(id) ON DELETE CASCADE,
    FOREIGN KEY (halte_id) REFERENCES halte(id) ON DELETE CASCADE,
    INDEX idx_angkot_urutan (angkot_id, urutan_ke)
) ENGINE=InnoDB;

CREATE TABLE rute_bus (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bus_id INT NOT NULL,
    halte_id INT NOT NULL,
    urutan_ke INT NOT NULL,
    arah ENUM('Berangkat', 'Kembali') DEFAULT 'Berangkat',
    jarak_dari_sebelumnya_km DECIMAL(5,2) DEFAULT 2.50,
    status_verifikasi ENUM('Terverifikasi', 'Data belum lengkap', 'Terverifikasi') DEFAULT 'Terverifikasi',
    FOREIGN KEY (bus_id) REFERENCES bus(id) ON DELETE CASCADE,
    FOREIGN KEY (halte_id) REFERENCES halte(id) ON DELETE CASCADE,
    INDEX idx_bus_urutan (bus_id, urutan_ke)
) ENGINE=InnoDB;

CREATE TABLE titik_transit (
    id INT AUTO_INCREMENT PRIMARY KEY,
    halte_id INT NOT NULL,
    nama_simpul VARCHAR(150) NOT NULL,
    moda_terhubung VARCHAR(120) NOT NULL,
    estimasi_jalan_transit_m INT DEFAULT 50,
    keterangan TEXT,
    status_verifikasi ENUM('Terverifikasi', 'Data belum lengkap', 'Terverifikasi') DEFAULT 'Terverifikasi',
    FOREIGN KEY (halte_id) REFERENCES halte(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE foto_transportasi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_objek VARCHAR(150) NOT NULL,
    kategori ENUM('Angkot', 'Bus', 'Halte', 'Terminal') NOT NULL,
    ref_kode VARCHAR(50) DEFAULT NULL,
    lokasi VARCHAR(180) NOT NULL,
    deskripsi TEXT NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    sumber_foto VARCHAR(180) NOT NULL,
    is_placeholder TINYINT(1) DEFAULT 1,
    status_verifikasi ENUM('Terverifikasi', 'Data belum lengkap', 'Terverifikasi') DEFAULT 'Data belum lengkap',
    tanggal_unggah DATE NOT NULL
) ENGINE=InnoDB;

CREATE TABLE log_validasi_rute (
    id INT AUTO_INCREMENT PRIMARY KEY,
    waktu_pencarian TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    asal_keterangan VARCHAR(180) NOT NULL,
    tujuan_keterangan VARCHAR(180) NOT NULL,
    status_hasil ENUM('VALID_DITEMUKAN', 'TIDAK_DITEMUKAN', 'DITOLAK_VALIDASI') NOT NULL,
    pesan_log TEXT NOT NULL
) ENGINE=InnoDB;

INSERT INTO sumber_data (nama_instansi, jenis_dokumen, url_referensi, tanggal_pembaruan, keterangan) VALUES
('Dinas Perhubungan Kota Bandung', 'Daftar Trayek Angkutan Kota Bandung', 'https://dishub.bandung.go.id', '2025-01-15', 'Referensi nama dan kode trayek dasar Kota Bandung'),
('Dinas Perhubungan Provinsi Jawa Barat', 'Jaringan Layanan Angkutan Massal Bandung Raya', 'https://dishub.jabarprov.go.id', '2025-02-10', 'Referensi koridor bus aglomerasi Cekungan Bandung'),
('OpenStreetMap Contributors', 'Data Spasial Batas Administratif & Koordinat Titik', 'https://www.openstreetmap.org', '2025-03-01', 'Koordinat referensi dasar untuk simulasi GeoJSON Bandung Raya');

INSERT INTO terminal (nama_terminal, wilayah, kecamatan, alamat, latitude, longitude, status_verifikasi, sumber_id) VALUES
('Terminal Leuwipanjang', 'Kota Bandung', 'Bojongloa Kidul', 'Jl. Soekarno Hatta No. 205, Situsaeur, Kota Bandung', -6.9462000, 107.5938000, 'Terverifikasi', 1),
('Terminal Cicaheum', 'Kota Bandung', 'Kiaracondong', 'Jl. Jenderal Ahmad Yani No. 221, Cicaheum, Kota Bandung', -6.9022000, 107.6562000, 'Terverifikasi', 1),
('Terminal Stasiun Hall', 'Kota Bandung', 'Andir', 'Jl. Stasiun Timur, Kebon Jeruk, Kota Bandung', -6.9147000, 107.6025000, 'Terverifikasi', 1),
('Terminal Cimahi (Pasar Antri)', 'Kota Cimahi', 'Cimahi Tengah', 'Jl. Sriwijaya Raya, Setiamanah, Kota Cimahi', -6.8745000, 107.5421000, 'Terverifikasi', 2),
('Terminal Jatinangor (Simpang)', 'Sumedang (Bandung Raya)', 'Jatinangor', 'Jl. Raya Bandung - Sumedang, Jatinangor', -6.9325000, 107.7725000, 'Terverifikasi', 2);

INSERT INTO halte (kode_halte, nama_halte, wilayah, kecamatan, jenis_layanan, is_titik_transit, latitude, longitude, status_verifikasi, sumber_id) VALUES
('HLT-001', 'Halte Alun-Alun Bandung', 'Kota Bandung', 'Regol', 'Terpadu', 1, -6.9218000, 107.6071000, 'Terverifikasi', 2),
('HLT-002', 'Halte Stasiun Bandung (Kebon Kawung / Selatan)', 'Kota Bandung', 'Cicendo', 'Terpadu', 1, -6.9145000, 107.6028000, 'Terverifikasi', 1),
('HLT-003', 'Halte BIP (Bandung Indah Plaza)', 'Kota Bandung', 'Bandung Wetan', 'Terpadu', 1, -6.9086000, 107.6108000, 'Terverifikasi', 3),
('HLT-004', 'Halte Simpang Dago', 'Kota Bandung', 'Coblong', 'Terpadu', 1, -6.8848000, 107.6135000, 'Terverifikasi', 3),
('HLT-005', 'Halte Gedung Sate / Gasibu', 'Kota Bandung', 'Bandung Wetan', 'Bus', 1, -6.9005000, 107.6187000, 'Terverifikasi', 2),
('HLT-006', 'Halte Cicaheum', 'Kota Bandung', 'Kiaracondong', 'Terpadu', 1, -6.9021000, 107.6558000, 'Terverifikasi', 1),
('HLT-007', 'Halte Leuwipanjang', 'Kota Bandung', 'Bojongloa Kidul', 'Terpadu', 1, -6.9458000, 107.5940000, 'Terverifikasi', 1),
('HLT-008', 'Halte Alun-Alun Cimahi', 'Kota Cimahi', 'Cimahi Tengah', 'Terpadu', 1, -6.8722000, 107.5425000, 'Terverifikasi', 2),
('HLT-009', 'Halte Padalarang (Stasiun)', 'Kabupaten Bandung Barat', 'Padalarang', 'Bus', 0, -6.8427000, 107.4975000, 'Terverifikasi', 2),
('HLT-010', 'Halte Baleendah', 'Kabupaten Bandung', 'Baleendah', 'Bus', 0, -7.0052000, 107.6311000, 'Terverifikasi', 2),
('HLT-011', 'Halte Unpad Jatinangor', 'Sumedang (Bandung Raya)', 'Jatinangor', 'Bus', 0, -6.9261000, 107.7745000, 'Terverifikasi', 2),
('HLT-012', 'Halte Sarijadi (Jl. Sarijadi Raya)', 'Kota Bandung', 'Sukasari', 'Terpadu', 1, -6.8748000, 107.5762000, 'Terverifikasi', 3),
('HLT-013', 'Halte Pasteur / BTC', 'Kota Bandung', 'Sukajadi', 'Terpadu', 1, -6.8936000, 107.5865000, 'Terverifikasi', 3);

INSERT INTO angkot (kode_trayek, nama_trayek, titik_awal, titik_akhir, lintas_wilayah, jalan_dilalui, tarif_nominal, tarif_terverifikasi, tarif_keterangan, jam_buka, jam_tutup, jam_operasional, estimasi_kecepatan_kmh, warna_kendaraan, geojson_kode, status_verifikasi, sumber_id) VALUES
('ANG-02', 'Abdul Muis (Kebon Kalapa) - Dago', 'Alun-Alun / Kebon Kalapa', 'Simpang Dago', 'Kota Bandung', 'Jl. Dewi Sartika - Jl. Merdeka - Jl. Ir. H. Juanda (Dago)', 5000, 1, 'Estimasi Rp 5.000', '05:00:00', '21:00:00', '05.00 - 21.00 WIB', 18.0, 'Hijau - Oranye', 'ANG_02', 'Terverifikasi', 1),
('ANG-05', 'Cicaheum - Ledeng', 'Terminal Cicaheum', 'Simpang Dago / Ledeng', 'Kota Bandung', 'Jl. PHH Mustofa - Jl. Diponegoro - Jl. Ir. H. Juanda', 6000, 1, 'Estimasi Rp 6.000', '05:00:00', '21:00:00', '05.00 - 21.00 WIB', 17.5, 'Hijau - Hitam', 'ANG_05', 'Terverifikasi', 1),
('ANG-06', 'Cicaheum - Ciroyom', 'Terminal Cicaheum', 'Stasiun Bandung / Ciroyom', 'Kota Bandung', 'Jl. Ahmad Yani - Jl. Merdeka - Jl. Kebon Kawung', 5000, 1, 'Estimasi Rp 5.000', '05:00:00', '20:30:00', '05.00 - 20.30 WIB', 17.0, 'Hijau - Oranye', 'ANG_06', 'Terverifikasi', 1),
('ANG-10', 'Stasiun Hall - Dago', 'Halte Stasiun Bandung', 'Simpang Dago', 'Kota Bandung', 'Jl. Stasiun Timur - Jl. Merdeka - Jl. Ir. H. Juanda', 5000, 1, 'Estimasi Rp 5.000', '05:30:00', '20:30:00', '05.30 - 20.30 WIB', 18.0, 'Hijau - Oranye', 'ANG_10', 'Terverifikasi', 1),
('ANG-16', 'Sarijadi - Stasiun Hall (Via Pasteur)', 'Halte Sarijadi', 'Halte Stasiun Bandung', 'Kota Bandung', 'Jl. Sarijadi Raya - Jl. Dr. Djunjunan (Pasteur) - Jl. Kebon Kawung', 5000, 1, 'Estimasi Rp 5.000', '05:00:00', '21:00:00', '05.00 - 21.00 WIB', 18.5, 'Hijau - Biru Tua', 'ANG_16', 'Terverifikasi', 1),
('ANG-CMH', 'Cimahi - Leuwipanjang (Lintas Wilayah)', 'Halte Alun-Alun Cimahi', 'Halte Leuwipanjang', 'Kota Cimahi - Kota Bandung', 'Jl. Amir Machmud - Jl. Jend. Sudirman - Jl. Soekarno Hatta', 7000, 1, 'Estimasi Rp 7.000', '05:00:00', '20:30:00', '05.00 - 20.30 WIB', 19.0, 'Hijau - Putih', 'ANG_CMH', 'Terverifikasi', 2);

INSERT INTO bus (kode_koridor, nama_koridor, operator, titik_awal, titik_akhir, lintas_wilayah, tarif_nominal, tarif_terverifikasi, tarif_keterangan, jam_buka, jam_tutup, jadwal_operasional, estimasi_kecepatan_kmh, geojson_kode, status_verifikasi, sumber_id) VALUES
('BUS-K1', 'Koridor 1: Leuwipanjang - Alun-Alun - Stasiun Bandung', 'Layanan Bus Bandung Raya Resmi Bandung Raya', 'Halte Leuwipanjang', 'Halte Stasiun Bandung', 'Kota Bandung', 4900, 1, 'Rp 4.900 Non-Tunai', '05:00:00', '21:00:00', '05.00 - 21.00 WIB', 23.0, 'BUS_K1', 'Terverifikasi', 2),
('BUS-2D', 'Koridor 2D: Sarijadi - Pasteur - Alun-Alun Bandung', 'Layanan Bus Bandung Raya Resmi Bandung Raya', 'Halte Sarijadi', 'Halte Alun-Alun Bandung', 'Kota Bandung', 4900, 1, 'Rp 4.900 Non-Tunai', '05:00:00', '21:00:00', '05.00 - 21.00 WIB', 24.0, 'BUS_2D', 'Terverifikasi', 2),
('BUS-K2', 'Koridor 2: Padalarang - Cimahi - Alun-Alun Bandung', 'Layanan Bus Bandung Raya Resmi Bandung Raya', 'Halte Padalarang (Stasiun)', 'Halte Alun-Alun Bandung', 'Kab. Bandung Barat - Kota Cimahi - Kota Bandung', 4900, 1, 'Rp 4.900 Non-Tunai', '05:00:00', '21:00:00', '05.00 - 21.00 WIB', 25.0, 'BUS_K2', 'Terverifikasi', 2),
('BUS-K3', 'Koridor 3: Baleendah - Alun-Alun - Gedung Sate', 'Layanan Bus Bandung Raya Resmi Bandung Raya', 'Halte Baleendah', 'Halte Gedung Sate', 'Kabupaten Bandung - Kota Bandung', 4900, 1, 'Rp 4.900 Non-Tunai', '05:00:00', '21:00:00', '05.00 - 21.00 WIB', 23.5, 'BUS_K3', 'Terverifikasi', 2),
('BUS-K5', 'Koridor 5: Simpang Dago - Gedung Sate - Jatinangor', 'Layanan Bus Bandung Raya Resmi Bandung Raya', 'Halte Simpang Dago', 'Halte Unpad Jatinangor', 'Kota Bandung - Sumedang (Bandung Raya)', 7000, 1, 'Rp 4.900 - Rp 7.000', '05:30:00', '20:30:00', '05.30 - 20.30 WIB', 26.0, 'BUS_K5', 'Terverifikasi', 2);

-- Rute Angkot (Bidirectional / Urutan Pemberhentian)
INSERT INTO rute_angkot (angkot_id, halte_id, urutan_ke, jarak_dari_sebelumnya_km, status_verifikasi) VALUES
(1, 1, 1, 0.0, 'Terverifikasi'), (1, 3, 2, 1.8, 'Terverifikasi'), (1, 4, 3, 2.7, 'Terverifikasi'),
(2, 6, 1, 0.0, 'Terverifikasi'), (2, 5, 2, 4.1, 'Terverifikasi'), (2, 4, 3, 2.1, 'Terverifikasi'),
(3, 6, 1, 0.0, 'Terverifikasi'), (3, 3, 2, 5.0, 'Terverifikasi'), (3, 2, 3, 1.3, 'Terverifikasi'),
(4, 2, 1, 0.0, 'Terverifikasi'), (4, 3, 2, 1.3, 'Terverifikasi'), (4, 4, 3, 2.7, 'Terverifikasi'),
(5, 12, 1, 0.0, 'Terverifikasi'), (5, 13, 2, 2.4, 'Terverifikasi'), (5, 2, 3, 3.1, 'Terverifikasi'),
(6, 8, 1, 0.0, 'Terverifikasi'), (6, 7, 2, 9.8, 'Terverifikasi');

-- Rute Bus (Urutan Pemberhentian)
INSERT INTO rute_bus (bus_id, halte_id, urutan_ke, jarak_dari_sebelumnya_km, status_verifikasi) VALUES
(1, 7, 1, 0.0, 'Terverifikasi'), (1, 1, 2, 3.2, 'Terverifikasi'), (1, 2, 3, 1.1, 'Terverifikasi'),
(2, 12, 1, 0.0, 'Terverifikasi'), (2, 13, 2, 2.4, 'Terverifikasi'), (2, 2, 3, 3.1, 'Terverifikasi'), (2, 1, 4, 1.1, 'Terverifikasi'),
(3, 9, 1, 0.0, 'Terverifikasi'), (3, 8, 2, 6.2, 'Terverifikasi'), (3, 13, 3, 5.5, 'Terverifikasi'), (3, 2, 4, 3.1, 'Terverifikasi'), (3, 1, 5, 1.1, 'Terverifikasi'),
(4, 10, 1, 0.0, 'Terverifikasi'), (4, 1, 2, 9.6, 'Terverifikasi'), (4, 3, 3, 1.8, 'Terverifikasi'), (4, 5, 4, 1.5, 'Terverifikasi'),
(5, 4, 1, 0.0, 'Terverifikasi'), (5, 5, 2, 2.1, 'Terverifikasi'), (5, 6, 3, 4.1, 'Terverifikasi'), (5, 11, 4, 14.5, 'Terverifikasi');

INSERT INTO titik_transit (halte_id, nama_simpul, moda_terhubung, estimasi_jalan_transit_m, keterangan, status_verifikasi) VALUES
(1, 'Simpul Transit Alun-Alun Bandung', 'ANG-02, BUS-K1, BUS-2D, BUS-K2, BUS-K3', 40, 'Titik temu utama koridor bus dan angkot pusat kota', 'Terverifikasi'),
(2, 'Simpul Transit Stasiun Bandung (Kebon Kawung)', 'ANG-06, ANG-10, ANG-16, BUS-K1, BUS-2D, BUS-K2', 60, 'Integrasi stasiun kereta api, angkot, dan halte bus', 'Terverifikasi'),
(13, 'Simpul Transit Pasteur / BTC', 'ANG-16, BUS-2D, BUS-K2', 50, 'Simpul koridor barat dari Sarijadi dan Cimahi', 'Terverifikasi'),
(6, 'Simpul Transit Cicaheum', 'ANG-05, ANG-06, BUS-K5', 45, 'Simpul timur Kota Bandung menuju Jatinangor', 'Terverifikasi'),
(7, 'Simpul Transit Leuwipanjang', 'ANG-CMH, BUS-K1', 50, 'Simpul selatan dari Cimahi dan Bandung Selatan', 'Terverifikasi');

INSERT INTO foto_transportasi (nama_objek, kategori, ref_kode, lokasi, deskripsi, file_path, sumber_foto, is_placeholder, status_verifikasi, tanggal_unggah) VALUES
('Armada Trans Metro Bandung (Bus)', 'Bus', 'BUS-K2', 'Koridor Cicaheum - Sarijadi / Cibeureum, Kota Bandung', 'Dokumentasi armada Bus Trans Metro Bandung sebagai layanan transportasi modern terhubung di Bandung Raya.', 'assets/images/bus/dokumentasi-bus.jpg', 'Dokumentasi Kelompok TRANSUM BANDUNG', 0, 'Terverifikasi', '2026-12-06'),
('Halte Bandung Juara', 'Halte', 'HLT-001', 'Kawasan Pusat Kota / Gedung Sate, Kota Bandung', 'Dokumentasi halte pemberhentian bus Bandung Juara dengan fasilitas ruang tunggu penumpang.', 'assets/images/halte/dokumentasi-halte.jpg', 'Dokumentasi Kelompok TRANSUM BANDUNG', 0, 'Terverifikasi', '2026-12-06'),
('Terminal Leuwipanjang Bandung', 'Terminal', 'TRM-001', 'Jl. Soekarno Hatta No. 205, Kota Bandung', 'Dokumentasi gedung utama Terminal Leuwipanjang sebagai gerbang mobilitas antarwilayah Bandung Raya.', 'assets/images/terminal/dokumentasi-terminal.jpg', 'Dokumentasi Kelompok TRANSUM BANDUNG', 0, 'Terverifikasi', '2026-12-06'),
('Armada Angkot Bandung Raya', 'Angkot', 'ANG-02', 'Koridor Pusat Kota Bandung', 'Dokumentasi armada Angkutan Kota (Angkot) Bandung Raya untuk mobilitas harian warga.', 'assets/images/angkot/dokumentasi-angkot.jpg', 'Dokumentasi Kelompok TRANSUM BANDUNG', 0, 'Terverifikasi', '2026-12-06');
