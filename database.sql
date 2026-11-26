CREATE DATABASE IF NOT EXISTS peduli_sekolah
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE peduli_sekolah;

CREATE TABLE IF NOT EXISTS laporan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_pelapor VARCHAR(100) NOT NULL,
    kategori VARCHAR(50) NOT NULL,
    lokasi VARCHAR(150) NOT NULL,
    deskripsi TEXT NOT NULL,
    status ENUM('Menunggu', 'Diproses', 'Selesai') NOT NULL DEFAULT 'Menunggu',
    tanggal_dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
