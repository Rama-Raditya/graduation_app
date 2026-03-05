-- ============================================
-- DATABASE SCHEMA: SISTEM PENGUMUMAN KELULUSAN SMK
-- Versi: 2.1 (Logo SMK PGRI 2 Ponorogo)
-- ============================================

-- Buat database
CREATE DATABASE IF NOT EXISTS db_kelulusan;
USE db_kelulusan;

-- ============================================
-- TABEL ADMIN
-- Menyimpan data administrator sistem
-- ============================================
CREATE TABLE IF NOT EXISTS admin (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL COMMENT 'Password terenkripsi dengan password_hash()',
    nama_lengkap VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login DATETIME,
    INDEX idx_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default admin (password: admin123)
-- Password di-hash menggunakan password_hash('admin123', PASSWORD_DEFAULT)
-- Hash yang benar untuk 'admin123':
INSERT INTO admin (username, password, nama_lengkap, email) VALUES
('admin', '$2y$10$GxlFh0aPxBhZa.HhJuFpOOqmJQXx.dOpW7nP3Nh3X.jlHn/XfFqj2', 'Administrator', 'admin@smk.sch.id');

-- ============================================
-- TABEL SISWA
-- Menyimpan data siswa dan status kelulusan
-- ============================================
CREATE TABLE IF NOT EXISTS siswa (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    nisn VARCHAR(20) NOT NULL UNIQUE COMMENT 'Nomor Induk Siswa Nasional',
    nama VARCHAR(100) NOT NULL COMMENT 'Nama lengkap siswa',
    tempat_lahir VARCHAR(100) COMMENT 'Tempat lahir siswa',
    tgl_lahir DATE NOT NULL COMMENT 'Tanggal lahir siswa',
    token VARCHAR(6) NOT NULL COMMENT 'Token unik 6 karakter untuk validasi',
    status ENUM('LULUS', 'TIDAK LULUS', 'BELUM DITENTUKAN') DEFAULT 'BELUM DITENTUKAN',
    nilai_akhir DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Nilai rata-rata akhir',
    jurusan ENUM(
        'Teknik Komputer dan Jaringan',
        'Teknik Kendaraan Ringan',
        'Teknik Audio Video',
        'Akuntansi dan Keuangan Lembaga',
        'Otomatisasi dan Tata Kelola Perkantoran',
        'Teknik Mesin',
        'Teknik Elektro',
        'Tata Boga',
        'Tata Busana',
        'Multimedia',
        'Rekayasa Perangkat Lunak',
        'Teknik Geologi Pertambangan',
        'Agribisnis Tanaman Pangan dan Hortikultura',
        'Lainnya'
    ) COMMENT 'Jurusan/Program Keahlian',
    kelas VARCHAR(20) COMMENT 'Kelas siswa',
    no_ijazah VARCHAR(50) COMMENT 'Nomor ijazah untuk SKL',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_nisn (nisn),
    INDEX idx_token (token),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample data siswa untuk testing
INSERT INTO siswa (nisn, nama, tempat_lahir, tgl_lahir, token, status, nilai_akhir, jurusan, kelas, no_ijazah) VALUES
('0012345678', 'Ahmad Fauzi', 'Jakarta', '2005-05-15', 'A1B2C3', 'LULUS', 85.50, 'Teknik Komputer dan Jaringan', 'XII TKJ 1', 'SKL/2024/001'),
('0012345679', 'Siti Nurhaliza', 'Bandung', '2005-08-22', 'D4E5F6', 'LULUS', 88.25, 'Akuntansi dan Keuangan Lembaga', 'XII AKL 1', 'SKL/2024/002'),
('0012345680', 'Budi Santoso', 'Surabaya', '2005-03-10', 'G7H8I9', 'TIDAK LULUS', 65.00, 'Teknik Kendaraan Ringan', 'XII TKR 1', NULL),
('0012345681', 'Dewi Lestari', 'Semarang', '2005-11-28', 'J1K2L3', 'LULUS', 82.75, 'Otomatisasi dan Tata Kelola Perkantoran', 'XII OTKP 1', 'SKL/2024/003'),
('0012345682', 'Rizky Pratama', 'Yogyakarta', '2005-07-05', 'M4N5O6', 'LULUS', 79.00, 'Teknik Audio Video', 'XII TAV 1', 'SKL/2024/004');

-- ============================================
-- TABEL PENGATURAN
-- Menyimpan konfigurasi sistem
-- ============================================
CREATE TABLE IF NOT EXISTS pengaturan (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    nama_sekolah VARCHAR(150) DEFAULT 'SMK PGRI 2 Ponorogo',
    npsn VARCHAR(10) DEFAULT '12345678',
    nss VARCHAR(15) COMMENT 'Nomer Statistik Sekolah',
    alamat TEXT,
    kode_pos VARCHAR(10),
    telepon VARCHAR(20),
    email VARCHAR(100),
    website VARCHAR(100),
    logo_sekolah VARCHAR(255) DEFAULT 'assets/img/logo_sekolah.png' COMMENT 'Path file logo sekolah',
    tgl_rilis DATETIME NOT NULL COMMENT 'Tanggal dan waktu rilis pengumuman',
    pesan_lulus TEXT NOT NULL COMMENT 'Pesan untuk siswa yang lulus',
    pesan_tidak_lulus TEXT NOT NULL COMMENT 'Pesan untuk siswa tidak lulus',
    kepala_sekolah VARCHAR(100) DEFAULT 'Nama Kepala Sekolah',
    nip_kepala_sekolah VARCHAR(20) DEFAULT '196801011990011001',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default pengaturan
INSERT INTO pengaturan (
    nama_sekolah, 
    npsn,
    nss,
    alamat, 
    kode_pos,
    telepon,
    email,
    website,
    logo_sekolah,
    tgl_rilis, 
    pesan_lulus, 
    pesan_tidak_lulus,
    kepala_sekolah,
    nip_kepala_sekolah
) VALUES (
    'SMK PGRI 2 Ponorogo',
    '20325074',
    '2020325074001',
    'Jl. Raya Ponorogo - Madiun Km. 5, Ponorogo, Jawa Timur',
    '63411',
    '(0352) 461234',
    'info@smkpgri2ponorogo.sch.id',
    'www.smkpgri2ponorogo.sch.id',
    'assets/img/logo_sekolah.png',
    DATE_ADD(NOW(), INTERVAL 1 DAY),
    '<p>Selamat! Anda dinyatakan <strong>LULUS</strong> dari {nama_sekolah} tahun pelajaran {tahun_pelajaran}.</p><p>Dengan ini Anda berhak mendapatkan Surat Keterangan Lulus (SKL) yang dapat diunduh melalui sistem ini.</p><p>Selamat menempuh pendidikan di jenjang yang lebih tinggi atau memasuki dunia kerja!</p>',
    '<p>Mohon maaf, Anda dinyatakan <strong>TIDAK LULUS</strong> dari {nama_sekolah} tahun pelajaran {tahun_pelajaran}.</p><p>Silakan menghubungi wali kelas atau BP sekolah untuk informasi lebih lanjut mengenai proses selanjutnya.</p><p>Tetap semangat dan jangan menyerah!</p>',
    'Drs. Ahmad Kurniawan, M.Pd',
    '196801011990011001'
);

-- ============================================
-- TABEL LOG AKSES
-- Mencatat aktivitas pencarian/pengumuman
-- ============================================
CREATE TABLE IF NOT EXISTS log_akses (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    siswa_id INT(11) COMMENT 'ID siswa yang dicari (jika ditemukan)',
    nisn_dicari VARCHAR(20) NOT NULL COMMENT 'NISN yang dicari',
    ip_address VARCHAR(45) NOT NULL COMMENT 'IP address pengakses',
    user_agent TEXT COMMENT 'Browser user agent',
    status_pencarian ENUM('BERHASIL', 'TIDAK_DITEMUKAN', 'TOKEN_SALAH', 'CAPTCHA_SALAH') NOT NULL,
    waktu_akses TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_nisn (nisn_dicari),
    INDEX idx_waktu (waktu_akses),
    INDEX idx_status (status_pencarian),
    FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABEL NILAI SISWA
-- Untuk detail nilai per mata pelajaran
-- ============================================
CREATE TABLE IF NOT EXISTS nilai_siswa (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    siswa_id INT(11) NOT NULL,
    mata_pelajaran VARCHAR(100) NOT NULL,
    nilai DECIMAL(5,2) NOT NULL,
    semester VARCHAR(20) NOT NULL COMMENT 'Semester nilai',
    tahun_ajaran VARCHAR(20) COMMENT 'Tahun ajaran',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_siswa (siswa_id),
    FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample data nilai untuk semua siswa (lengkap dengan berbagai mata pelajaran)
INSERT INTO nilai_siswa (siswa_id, mata_pelajaran, nilai, semester, tahun_ajaran) VALUES
-- Siswa 1: Ahmad Fauzi (TKJ)
(1, 'Pendidikan Agama Islam', 85, 'Genap', '2023/2024'),
(1, 'Pendidikan Pancasila', 80, 'Genap', '2023/2024'),
(1, 'Bahasa Indonesia', 88, 'Genap', '2023/2024'),
(1, 'Matematika', 82, 'Genap', '2023/2024'),
(1, 'Bahasa Inggris', 78, 'Genap', '2023/2024'),
(1, 'Sejarah Indonesia', 75, 'Genap', '2023/2024'),
(1, 'Seni Budaya', 85, 'Genap', '2023/2024'),
(1, 'Pendidikan Jasmani', 88, 'Genap', '2023/2024'),
(1, 'Produktif TKJ', 92, 'Genap', '2023/2024'),
(1, 'Dasar Dasar Teknik Jaringan', 90, 'Genap', '2023/2024'),

-- Siswa 2: Siti Nurhaliza (AKL)
(2, 'Pendidikan Agama Islam', 90, 'Genap', '2023/2024'),
(2, 'Pendidikan Pancasila', 88, 'Genap', '2023/2024'),
(2, 'Bahasa Indonesia', 92, 'Genap', '2023/2024'),
(2, 'Matematika', 85, 'Genap', '2023/2024'),
(2, 'Bahasa Inggris', 88, 'Genap', '2023/2024'),
(2, 'Sejarah Indonesia', 82, 'Genap', '2023/2024'),
(2, 'Seni Budaya', 90, 'Genap', '2023/2024'),
(2, 'Pendidikan Jasmani', 85, 'Genap', '2023/2024'),
(2, 'Produktif AKL', 92, 'Genap', '2023/2024'),
(2, 'Akuntansi Dasar', 90, 'Genap', '2023/2024'),

-- Siswa 3: Budi Santoso (TKR)
(3, 'Pendidikan Agama Islam', 65, 'Genap', '2023/2024'),
(3, 'Pendidikan Pancasila', 60, 'Genap', '2023/2024'),
(3, 'Bahasa Indonesia', 68, 'Genap', '2023/2024'),
(3, 'Matematika', 55, 'Genap', '2023/2024'),
(3, 'Bahasa Inggris', 58, 'Genap', '2023/2024'),
(3, 'Sejarah Indonesia', 62, 'Genap', '2023/2024'),
(3, 'Seni Budaya', 70, 'Genap', '2023/2024'),
(3, 'Pendidikan Jasmani', 72, 'Genap', '2023/2024'),
(3, 'Produktif TKR', 68, 'Genap', '2023/2024'),
(3, 'Teknik Dasar Otomotif', 65, 'Genap', '2023/2024'),

-- Siswa 4: Dewi Lestari (OTKP)
(4, 'Pendidikan Agama Islam', 88, 'Genap', '2023/2024'),
(4, 'Pendidikan Pancasila', 82, 'Genap', '2023/2024'),
(4, 'Bahasa Indonesia', 90, 'Genap', '2023/2024'),
(4, 'Matematika', 78, 'Genap', '2023/2024'),
(4, 'Bahasa Inggris', 85, 'Genap', '2023/2024'),
(4, 'Sejarah Indonesia', 80, 'Genap', '2023/2024'),
(4, 'Seni Budaya', 88, 'Genap', '2023/2024'),
(4, 'Pendidikan Jasmani', 82, 'Genap', '2023/2024'),
(4, 'Produktif OTKP', 85, 'Genap', '2023/2024'),
(4, 'Administrasi Perkantoran', 88, 'Genap', '2023/2024'),

-- Siswa 5: Rizky Pratama (TAV)
(5, 'Pendidikan Agama Islam', 80, 'Genap', '2023/2024'),
(5, 'Pendidikan Pancasila', 75, 'Genap', '2023/2024'),
(5, 'Bahasa Indonesia', 82, 'Genap', '2023/2024'),
(5, 'Matematika', 75, 'Genap', '2023/2024'),
(5, 'Bahasa Inggris', 72, 'Genap', '2023/2024'),
(5, 'Sejarah Indonesia', 78, 'Genap', '2023/2024'),
(5, 'Seni Budaya', 85, 'Genap', '2023/2024'),
(5, 'Pendidikan Jasmani', 80, 'Genap', '2023/2024'),
(5, 'Produktif TAV', 85, 'Genap', '2023/2024'),
(5, 'Teknik Elektronika Dasar', 82, 'Genap', '2023/2024');

-- ============================================
-- VIEW: Statistik Kelulusan
-- ============================================
CREATE OR REPLACE VIEW v_statistik_kelulusan AS
SELECT 
    COUNT(*) as total_siswa,
    SUM(CASE WHEN status = 'LULUS' THEN 1 ELSE 0 END) as total_lulus,
    SUM(CASE WHEN status = 'TIDAK LULUS' THEN 1 ELSE 0 END) as total_tidak_lulus,
    SUM(CASE WHEN status = 'BELUM DITENTUKAN' THEN 1 ELSE 0 END) as total_belum_ditentukan,
    ROUND(AVG(nilai_akhir), 2) as rata_rata_nilai
FROM siswa;

-- ============================================
-- TRIGGER: Auto generate token untuk siswa baru
-- ============================================
DELIMITER //
CREATE TRIGGER generate_token BEFORE INSERT ON siswa
FOR EACH ROW
BEGIN
    IF NEW.token IS NULL OR NEW.token = '' THEN
        SET NEW.token = UPPER(SUBSTRING(MD5(RAND()), 1, 6));
    END IF;
END//
DELIMITER ;
