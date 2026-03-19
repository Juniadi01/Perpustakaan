CREATE DATABASE IF NOT EXISTS db_perpustakaan
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_perpustakaan;

-- ── Tabel users ─────────────────────────────────────────────
DROP TABLE IF EXISTS peminjaman;
DROP TABLE IF EXISTS buku;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id_user     INT(11)      NOT NULL AUTO_INCREMENT,
    username    VARCHAR(50)  NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    nama        VARCHAR(100) NOT NULL,
    email       VARCHAR(100) DEFAULT NULL,
    role        ENUM('admin','pembaca') DEFAULT 'pembaca',
    foto_profil VARCHAR(100) DEFAULT NULL,
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_user)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Tabel buku ──────────────────────────────────────────────
CREATE TABLE buku (
    id_buku       INT(11)      NOT NULL AUTO_INCREMENT,
    kode_buku     VARCHAR(50)  NOT NULL UNIQUE,
    judul_buku    VARCHAR(150) NOT NULL,
    penulis       VARCHAR(150) NOT NULL,
    penerbit      VARCHAR(150) DEFAULT NULL,
    tahun_terbit  YEAR         DEFAULT NULL,
    kategori      VARCHAR(100) DEFAULT NULL,
    jumlah_buku   INT(11)      DEFAULT 0,
    stok_tersedia INT(11)      DEFAULT 0,
    tanggal_masuk DATE         DEFAULT NULL,
    deskripsi     TEXT         DEFAULT NULL,
    foto_sampul   VARCHAR(100) DEFAULT NULL,
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_buku)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Tabel peminjaman ────────────────────────────────────────
CREATE TABLE peminjaman (
    id_pinjam               INT(11)       NOT NULL AUTO_INCREMENT,
    id_user                 INT(11)       NOT NULL,
    id_buku                 INT(11)       NOT NULL,
    tanggal_pinjam          DATE          NOT NULL,
    tanggal_kembali_rencana DATE          NOT NULL,
    tanggal_kembali_aktual  DATE          DEFAULT NULL,
    status  ENUM('dipinjam','dikembalikan','terlambat') DEFAULT 'dipinjam',
    denda                   DECIMAL(10,2) DEFAULT 0.00,
    catatan                 TEXT          DEFAULT NULL,
    created_at              TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_pinjam),
    FOREIGN KEY (id_user) REFERENCES users(id_user)  ON DELETE CASCADE,
    FOREIGN KEY (id_buku) REFERENCES buku(id_buku)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Data buku contoh ────────────────────────────────────────
INSERT INTO buku (kode_buku,judul_buku,penulis,penerbit,tahun_terbit,kategori,jumlah_buku,stok_tersedia,tanggal_masuk,deskripsi) VALUES
('BK-001','Laskar Pelangi','Andrea Hirata','Bentang Pustaka',2005,'Fiksi',5,5,'2024-01-10','Novel perjuangan anak-anak miskin Belitung meraih pendidikan.'),
('BK-002','Bumi Manusia','Pramoedya Ananta Toer','Hasta Mitra',1980,'Sastra',3,3,'2024-01-15','Novel pertama Tetralogi Buru, kisah Minke di zaman kolonial.'),
('BK-003','Atomic Habits','James Clear','Avery',2018,'Pengembangan Diri',4,4,'2024-02-01','Panduan praktis membangun kebiasaan baik melalui perubahan kecil.'),
('BK-004','Sapiens','Yuval Noah Harari','KPG',2014,'Sejarah',2,2,'2024-02-10','Sejarah singkat umat manusia dari prasejarah hingga modern.'),
('BK-005','Clean Code','Robert C. Martin','Prentice Hall',2008,'Teknologi',3,3,'2024-03-05','Panduan menulis kode program yang bersih dan mudah dipelihara.');

-- ── Catatan: jalankan setup.php untuk membuat akun demo ─────
-- Demo: admin / admin123
-- Demo: pembaca / pembaca123

-- ── Tabel request_buku (permintaan buku oleh pembaca) ────────
CREATE TABLE IF NOT EXISTS request_buku (
    id_request  INT(11)      NOT NULL AUTO_INCREMENT,
    id_user     INT(11)      NOT NULL,
    judul_buku  VARCHAR(150) NOT NULL,
    penulis     VARCHAR(150) DEFAULT NULL,
    penerbit    VARCHAR(150) DEFAULT NULL,
    alasan      TEXT         DEFAULT NULL,
    status      ENUM('pending','disetujui','ditolak') DEFAULT 'pending',
    catatan_admin TEXT       DEFAULT NULL,
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_request),
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
