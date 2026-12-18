-- Database Schema KasKita (Mini Project PBO)
CREATE DATABASE IF NOT EXISTS db_kaskita_pbo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_kaskita_pbo;

DROP TABLE IF EXISTS pembayaran;
DROP TABLE IF EXISTS tagihan_kas;
DROP TABLE IF EXISTS mahasiswa;

CREATE TABLE mahasiswa (
    id_mahasiswa INT AUTO_INCREMENT PRIMARY KEY,
    nim VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    kelas VARCHAR(20) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE tagihan_kas (
    id_tagihan INT AUTO_INCREMENT PRIMARY KEY,
    judul_tagihan VARCHAR(100) NOT NULL,
    nominal DECIMAL(12,2) NOT NULL,
    jatuh_tempo DATE NOT NULL
) ENGINE=InnoDB;

CREATE TABLE pembayaran (
    id_bayar INT AUTO_INCREMENT PRIMARY KEY,
    id_mahasiswa INT NOT NULL,
    id_tagihan INT NOT NULL,
    tanggal_bayar DATE NOT NULL,
    jumlah_bayar DECIMAL(12,2) NOT NULL,
    status ENUM('belum_lunas', 'lunas') NOT NULL DEFAULT 'belum_lunas',
    keterangan VARCHAR(255) DEFAULT NULL,
    CONSTRAINT fk_pembayaran_mahasiswa FOREIGN KEY (id_mahasiswa) REFERENCES mahasiswa(id_mahasiswa) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_pembayaran_tagihan FOREIGN KEY (id_tagihan) REFERENCES tagihan_kas(id_tagihan) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Data Awal (Dummy Data)
INSERT INTO mahasiswa (id_mahasiswa, nim, nama, kelas) VALUES
(1, '2530521008', 'Ahmad Gabriel Omar S.A.', '3A'),
(2, '2530521009', 'Raihannisa Fadhilah', '3A'),
(3, '2530521012', 'Wirayudhabuana Putra M.', '3A'),
(4, '2530521024', 'Muhammad Farell Pahlepy', '3A');

INSERT INTO tagihan_kas (id_tagihan, judul_tagihan, nominal, jatuh_tempo) VALUES
(1, 'Kas Bulan Oktober 2026', 50000.00, '2026-10-31'),
(2, 'Kas Bulan November 2026', 50000.00, '2026-11-30'),
(3, 'Kas Bulan Desember 2026', 50000.00, '2026-12-31');

INSERT INTO pembayaran (id_mahasiswa, id_tagihan, tanggal_bayar, jumlah_bayar, status, keterangan) VALUES
(1, 1, '2026-10-12', 50000.00, 'lunas', 'Lunas tunai'),
(2, 1, '2026-10-14', 50000.00, 'lunas', 'Transfer bank'),
(3, 1, '2026-10-15', 25000.00, 'belum_lunas', 'Cicilan pertama'),
(4, 1, '2026-10-18', 50000.00, 'lunas', 'Lunas tunai');
