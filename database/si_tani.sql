-- ============================================================================
-- Si-Tani: Sistem Informasi Pertanian Terpadu
-- Skema Basis Data Relasional Lengkap (MySQL / MariaDB)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `si-tani`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `si-tani`;

SET FOREIGN_KEY_CHECKS = 0;

DROP VIEW IF EXISTS `v_rekap_panen_poktan`;
DROP VIEW IF EXISTS `v_produktivitas_lahan`;

DROP TRIGGER IF EXISTS `trg_after_update_verifikasi`;
DROP TRIGGER IF EXISTS `trg_after_insert_pengguna`;
DROP TRIGGER IF EXISTS `trg_after_insert_panen`;
DROP TRIGGER IF EXISTS `trg_after_insert_penanaman`;

DROP TABLE IF EXISTS `riwayat_aktivitas`;
DROP TABLE IF EXISTS `notifikasi`;
DROP TABLE IF EXISTS `panen`;
DROP TABLE IF EXISTS `penanaman`;
DROP TABLE IF EXISTS `lahan`;
DROP TABLE IF EXISTS `pengguna`;
DROP TABLE IF EXISTS `kelompok_tani`;

-- ============================================================================
-- 1. TABEL kelompok_tani
-- ============================================================================
CREATE TABLE `kelompok_tani` (
    `id_kelompok` INT NOT NULL AUTO_INCREMENT,
    `nama_kelompok` VARCHAR(150) NOT NULL,
    `id_ketua` INT NULL,
    `no_telepon_kontak` VARCHAR(20) NOT NULL,
    `tahun_berdiri` YEAR NOT NULL,
    `alamat_lengkap` TEXT NOT NULL,
    PRIMARY KEY (`id_kelompok`),
    KEY `idx_kelompok_ketua` (`id_ketua`),
    CONSTRAINT `fk_kelompok_ketua`
        FOREIGN KEY (`id_ketua`) REFERENCES `pengguna` (`id_pengguna`)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 2. TABEL pengguna
-- ============================================================================
CREATE TABLE `pengguna` (
    `id_pengguna` INT NOT NULL AUTO_INCREMENT,
    `nama_lengkap` VARCHAR(150) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `no_telepon` VARCHAR(20) NOT NULL,
    `peran` ENUM('petani', 'ketua_poktan') NOT NULL DEFAULT 'petani',
    `id_kelompok` INT NULL,
    `alamat_lengkap` TEXT NOT NULL,
    `status_verifikasi` ENUM('belum_diajukan', 'menunggu_verifikasi', 'terverifikasi', 'ditolak') NOT NULL DEFAULT 'menunggu_verifikasi',
    `tanggal_verifikasi` DATE NULL,
    `diverifikasi_oleh` INT NULL,
    `alasan_penolakan` TEXT NULL,
    `tanggal_bergabung` DATE NOT NULL,
    PRIMARY KEY (`id_pengguna`),
    UNIQUE KEY `uq_pengguna_email` (`email`),
    KEY `idx_pengguna_kelompok` (`id_kelompok`),
    KEY `idx_pengguna_verifikator` (`diverifikasi_oleh`),
    KEY `idx_pengguna_peran_status` (`peran`, `status_verifikasi`),
    CONSTRAINT `fk_pengguna_kelompok`
        FOREIGN KEY (`id_kelompok`) REFERENCES `kelompok_tani` (`id_kelompok`)
        ON DELETE SET NULL
        ON UPDATE CASCADE,
    CONSTRAINT `fk_pengguna_verifikator`
        FOREIGN KEY (`diverifikasi_oleh`) REFERENCES `pengguna` (`id_pengguna`)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 3. TABEL lahan
-- ============================================================================
CREATE TABLE `lahan` (
    `id_lahan` INT NOT NULL AUTO_INCREMENT,
    `id_petani` INT NOT NULL,
    `kode_lahan` VARCHAR(30) NOT NULL,
    `nama_lahan` VARCHAR(150) NOT NULL,
    `lokasi` VARCHAR(255) NOT NULL,
    `luas_lahan` DECIMAL(12,2) NOT NULL,
    `status_kepemilikan` ENUM('Milik Sendiri', 'Sewa', 'Bagi Hasil') NOT NULL DEFAULT 'Milik Sendiri',
    `status_aktif` TINYINT(1) NOT NULL DEFAULT 1,
    `catatan_lahan` TEXT NULL,
    PRIMARY KEY (`id_lahan`),
    KEY `idx_lahan_petani` (`id_petani`),
    KEY `idx_lahan_aktif` (`status_aktif`),
    CONSTRAINT `fk_lahan_petani`
        FOREIGN KEY (`id_petani`) REFERENCES `pengguna` (`id_pengguna`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 4. TABEL penanaman
-- ============================================================================
CREATE TABLE `penanaman` (
    `id_penanaman` INT NOT NULL AUTO_INCREMENT,
    `id_lahan` INT NOT NULL,
    `id_petani` INT NOT NULL,
    `komoditas` VARCHAR(100) NOT NULL,
    `varietas` VARCHAR(100) NOT NULL,
    `tanggal_tanam` DATE NOT NULL,
    `estimasi_tanggal_panen` DATE NULL,
    `status_penanaman` ENUM('belum_dimulai', 'sedang_berjalan', 'dipanen', 'selesai') NOT NULL DEFAULT 'sedang_berjalan',
    `jumlah_benih_kg` DECIMAL(10,2) DEFAULT 0.00,
    `catatan_penanaman` TEXT NULL,
    PRIMARY KEY (`id_penanaman`),
    KEY `idx_penanaman_lahan` (`id_lahan`),
    KEY `idx_penanaman_petani` (`id_petani`),
    KEY `idx_penanaman_status` (`status_penanaman`),
    CONSTRAINT `fk_penanaman_lahan`
        FOREIGN KEY (`id_lahan`) REFERENCES `lahan` (`id_lahan`)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT `fk_penanaman_petani`
        FOREIGN KEY (`id_petani`) REFERENCES `pengguna` (`id_pengguna`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 5. TABEL panen
-- ============================================================================
CREATE TABLE `panen` (
    `id_panen` INT NOT NULL AUTO_INCREMENT,
    `id_penanaman` INT NOT NULL,
    `id_lahan` INT NOT NULL,
    `id_petani` INT NOT NULL,
    `tanggal_panen` DATE NOT NULL,
    `hasil_panen` DECIMAL(12,2) NOT NULL,
    `kualitas_panen` VARCHAR(50) NOT NULL DEFAULT 'Grade A (Super)',
    `catatan_panen` TEXT NULL,
    PRIMARY KEY (`id_panen`),
    KEY `idx_panen_penanaman` (`id_penanaman`),
    KEY `idx_panen_lahan` (`id_lahan`),
    KEY `idx_panen_petani` (`id_petani`),
    KEY `idx_panen_tanggal` (`tanggal_panen`),
    CONSTRAINT `fk_panen_penanaman`
        FOREIGN KEY (`id_penanaman`) REFERENCES `penanaman` (`id_penanaman`)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT `fk_panen_lahan`
        FOREIGN KEY (`id_lahan`) REFERENCES `lahan` (`id_lahan`)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT `fk_panen_petani`
        FOREIGN KEY (`id_petani`) REFERENCES `pengguna` (`id_pengguna`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 6. TABEL notifikasi
-- ============================================================================
CREATE TABLE `notifikasi` (
    `id_notifikasi` INT NOT NULL AUTO_INCREMENT,
    `id_pengguna` INT NOT NULL,
    `judul` VARCHAR(150) NOT NULL,
    `pesan` TEXT NOT NULL,
    `kategori` VARCHAR(50) NOT NULL DEFAULT 'sistem',
    `status_dibaca` TINYINT(1) NOT NULL DEFAULT 0,
    `waktu_dibuat` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_notifikasi`),
    KEY `idx_notifikasi_pengguna` (`id_pengguna`, `status_dibaca`),
    CONSTRAINT `fk_notifikasi_pengguna`
        FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 7. TABEL riwayat_aktivitas
-- ============================================================================
CREATE TABLE `riwayat_aktivitas` (
    `id_riwayat` INT NOT NULL AUTO_INCREMENT,
    `id_pelaku` INT NOT NULL,
    `nama_pelaku` VARCHAR(150) NOT NULL,
    `peran_pelaku` VARCHAR(50) NOT NULL,
    `aksi` VARCHAR(100) NOT NULL,
    `target_aksi` VARCHAR(150) NOT NULL,
    `detail_aktivitas` TEXT NOT NULL,
    `waktu_aktivitas` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_riwayat`),
    KEY `idx_riwayat_pelaku` (`id_pelaku`),
    KEY `idx_riwayat_waktu` (`waktu_aktivitas`),
    CONSTRAINT `fk_riwayat_pelaku`
        FOREIGN KEY (`id_pelaku`) REFERENCES `pengguna` (`id_pengguna`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 4 MYSQL TRIGGERS (NULL-SAFE DENGAN COALESCE)
-- ============================================================================
DELIMITER //

CREATE TRIGGER `trg_after_insert_penanaman`
AFTER INSERT ON `penanaman`
FOR EACH ROW
BEGIN
    DECLARE v_nama_petani VARCHAR(150) DEFAULT '';
    DECLARE v_peran_petani VARCHAR(50) DEFAULT 'petani';
    DECLARE v_nama_lahan VARCHAR(150) DEFAULT '';

    SELECT COALESCE(`nama_lengkap`, ''), COALESCE(`peran`, 'petani')
    INTO v_nama_petani, v_peran_petani
    FROM `pengguna`
    WHERE `id_pengguna` = NEW.`id_petani`
    LIMIT 1;

    SELECT COALESCE(`nama_lahan`, '')
    INTO v_nama_lahan
    FROM `lahan`
    WHERE `id_lahan` = NEW.`id_lahan`
    LIMIT 1;

    INSERT INTO `riwayat_aktivitas` (
        `id_pelaku`,
        `nama_pelaku`,
        `peran_pelaku`,
        `aksi`,
        `target_aksi`,
        `detail_aktivitas`
    ) VALUES (
        NEW.`id_petani`,
        COALESCE(v_nama_petani, 'Petani'),
        COALESCE(v_peran_petani, 'petani'),
        'Mencatat Penanaman',
        CONCAT(COALESCE(NEW.`komoditas`, ''), ' - ', COALESCE(v_nama_lahan, '')),
        CONCAT(
            'Memulai siklus tanam ',
            COALESCE(NEW.`komoditas`, ''),
            ' (',
            COALESCE(NEW.`varietas`, ''),
            ') pada lahan ',
            COALESCE(v_nama_lahan, ''),
            ' tanggal ',
            COALESCE(DATE_FORMAT(NEW.`tanggal_tanam`, '%d-%m-%Y'), '-')
        )
    );
END //

CREATE TRIGGER `trg_after_insert_panen`
AFTER INSERT ON `panen`
FOR EACH ROW
BEGIN
    DECLARE v_nama_petani VARCHAR(150) DEFAULT '';
    DECLARE v_peran_petani VARCHAR(50) DEFAULT 'petani';
    DECLARE v_komoditas VARCHAR(100) DEFAULT '';
    DECLARE v_nama_lahan VARCHAR(150) DEFAULT '';

    SELECT COALESCE(`nama_lengkap`, ''), COALESCE(`peran`, 'petani')
    INTO v_nama_petani, v_peran_petani
    FROM `pengguna`
    WHERE `id_pengguna` = NEW.`id_petani`
    LIMIT 1;

    SELECT COALESCE(`komoditas`, '')
    INTO v_komoditas
    FROM `penanaman`
    WHERE `id_penanaman` = NEW.`id_penanaman`
    LIMIT 1;

    SELECT COALESCE(`nama_lahan`, '')
    INTO v_nama_lahan
    FROM `lahan`
    WHERE `id_lahan` = NEW.`id_lahan`
    LIMIT 1;

    INSERT INTO `riwayat_aktivitas` (
        `id_pelaku`,
        `nama_pelaku`,
        `peran_pelaku`,
        `aksi`,
        `target_aksi`,
        `detail_aktivitas`
    ) VALUES (
        NEW.`id_petani`,
        COALESCE(v_nama_petani, 'Petani'),
        COALESCE(v_peran_petani, 'petani'),
        'Mencatat Hasil Panen',
        CONCAT(COALESCE(v_komoditas, ''), ' - ', COALESCE(v_nama_lahan, '')),
        CONCAT(
            'Mencatat hasil panen ',
            COALESCE(v_komoditas, ''),
            ' sebesar ',
            COALESCE(CAST(NEW.`hasil_panen` AS CHAR), '0'),
            ' kg (',
            COALESCE(NEW.`kualitas_panen`, ''),
            ') pada ',
            COALESCE(DATE_FORMAT(NEW.`tanggal_panen`, '%d-%m-%Y'), '-')
        )
    );
END //

CREATE TRIGGER `trg_after_insert_pengguna`
AFTER INSERT ON `pengguna`
FOR EACH ROW
BEGIN
    DECLARE v_id_ketua INT DEFAULT NULL;
    DECLARE v_nama_kelompok VARCHAR(150) DEFAULT '';

    IF NEW.`peran` = 'petani' AND NEW.`id_kelompok` IS NOT NULL THEN
        SELECT `id_ketua`, COALESCE(`nama_kelompok`, '')
        INTO v_id_ketua, v_nama_kelompok
        FROM `kelompok_tani`
        WHERE `id_kelompok` = NEW.`id_kelompok`
        LIMIT 1;

        IF v_id_ketua IS NOT NULL THEN
            INSERT INTO `notifikasi` (
                `id_pengguna`,
                `judul`,
                `pesan`,
                `kategori`
            ) VALUES (
                v_id_ketua,
                'Permohonan Anggota Baru',
                CONCAT(
                    COALESCE(NEW.`nama_lengkap`, 'Calon anggota'),
                    ' mengajukan diri bergabung ke ',
                    COALESCE(v_nama_kelompok, 'kelompok tani'),
                    '. Silakan periksa dan cocokkan dengan arsip ERDKK kelompok.'
                ),
                'verifikasi'
            );
        END IF;
    END IF;
END //

CREATE TRIGGER `trg_after_update_verifikasi`
AFTER UPDATE ON `pengguna`
FOR EACH ROW
BEGIN
    DECLARE v_id_ketua INT DEFAULT NULL;

    IF OLD.`status_verifikasi` <> NEW.`status_verifikasi` THEN
        IF NEW.`status_verifikasi` = 'terverifikasi' THEN
            INSERT INTO `notifikasi` (
                `id_pengguna`,
                `judul`,
                `pesan`,
                `kategori`
            ) VALUES (
                NEW.`id_pengguna`,
                'Keanggotaan Disetujui',
                'Selamat! Permohonan keanggotaan kelompok tani Anda telah disetujui oleh Ketua Kelompok. Data Anda kini masuk dalam rekap resmi kelompok.',
                'verifikasi'
            );
        ELSEIF NEW.`status_verifikasi` = 'ditolak' THEN
            INSERT INTO `notifikasi` (
                `id_pengguna`,
                `judul`,
                `pesan`,
                `kategori`
            ) VALUES (
                NEW.`id_pengguna`,
                'Permohonan Verifikasi Ditolak',
                CONCAT(
                    'Permohonan keanggotaan Anda belum dapat disetujui. Alasan: ',
                    COALESCE(NEW.`alasan_penolakan`, '-')
                ),
                'verifikasi'
            );
        ELSEIF NEW.`status_verifikasi` = 'menunggu_verifikasi' AND OLD.`status_verifikasi` = 'ditolak' AND NEW.`id_kelompok` IS NOT NULL THEN
            SELECT `id_ketua`
            INTO v_id_ketua
            FROM `kelompok_tani`
            WHERE `id_kelompok` = NEW.`id_kelompok`
            LIMIT 1;

            IF v_id_ketua IS NOT NULL THEN
                INSERT INTO `notifikasi` (
                    `id_pengguna`,
                    `judul`,
                    `pesan`,
                    `kategori`
                ) VALUES (
                    v_id_ketua,
                    'Pengajuan Ulang Verifikasi Anggota',
                    CONCAT(
                        COALESCE(NEW.`nama_lengkap`, 'Petani'),
                        ' telah memperbarui data dan mengajukan ulang verifikasi keanggotaan.'
                    ),
                    'verifikasi'
                );
            END IF;
        END IF;
    END IF;
END //

DELIMITER ;

-- ============================================================================
-- 2 MYSQL VIEWS (KOMPATIBEL ONLY_FULL_GROUP_BY)
-- ============================================================================
CREATE VIEW `v_produktivitas_lahan` AS
SELECT
    `l`.`id_lahan`,
    `l`.`kode_lahan`,
    `l`.`nama_lahan`,
    `l`.`id_petani`,
    `u`.`nama_lengkap`,
    `l`.`luas_lahan`,
    `l`.`status_aktif`,
    COALESCE(SUM(`pn`.`hasil_panen`), 0) AS `total_panen_kg`,
    CASE
        WHEN `l`.`luas_lahan` > 0 THEN ROUND((COALESCE(SUM(`pn`.`hasil_panen`), 0) / (`l`.`luas_lahan` / 10000)), 2)
        ELSE 0
    END AS `produktivitas_kg_per_ha`
FROM `lahan` `l`
INNER JOIN `pengguna` `u` ON `l`.`id_petani` = `u`.`id_pengguna`
LEFT JOIN `panen` `pn` ON `l`.`id_lahan` = `pn`.`id_lahan`
GROUP BY
    `l`.`id_lahan`,
    `l`.`kode_lahan`,
    `l`.`nama_lahan`,
    `l`.`id_petani`,
    `u`.`nama_lengkap`,
    `l`.`luas_lahan`,
    `l`.`status_aktif`;

CREATE VIEW `v_rekap_panen_poktan` AS
SELECT
    `k`.`id_kelompok`,
    `k`.`nama_kelompok`,
    `t`.`komoditas`,
    COUNT(DISTINCT `u`.`id_pengguna`) AS `jumlah_petani`,
    COUNT(DISTINCT `pn`.`id_panen`) AS `jumlah_panen`,
    COALESCE(SUM(`pn`.`hasil_panen`), 0) AS `total_hasil_kg`
FROM `kelompok_tani` `k`
INNER JOIN `pengguna` `u`
    ON `u`.`id_kelompok` = `k`.`id_kelompok`
    AND `u`.`peran` = 'petani'
    AND `u`.`status_verifikasi` = 'terverifikasi'
INNER JOIN `penanaman` `t`
    ON `t`.`id_petani` = `u`.`id_pengguna`
INNER JOIN `panen` `pn`
    ON `pn`.`id_penanaman` = `t`.`id_penanaman`
GROUP BY
    `k`.`id_kelompok`,
    `k`.`nama_kelompok`,
    `t`.`komoditas`;

-- ============================================================================
-- DATA AWAL (SEED DATA) REALISTIS & SALING TERHUBUNG
-- Kata sandi seluruh akun uji coba: password123
-- ============================================================================

INSERT INTO `kelompok_tani` (
    `id_kelompok`,
    `nama_kelompok`,
    `id_ketua`,
    `no_telepon_kontak`,
    `tahun_berdiri`,
    `alamat_lengkap`
) VALUES (
    1,
    'Poktan Makmur Tani Sejahtera',
    NULL,
    '081234567800',
    2018,
    'Jl. Raya Puncak Km. 14, Desa Sukamaju, Kec. Megamendung, Kab. Bogor, Jawa Barat'
);

-- Ketua Kelompok Tani
INSERT INTO `pengguna` (
    `id_pengguna`,
    `nama_lengkap`,
    `email`,
    `password`,
    `no_telepon`,
    `peran`,
    `id_kelompok`,
    `alamat_lengkap`,
    `status_verifikasi`,
    `tanggal_verifikasi`,
    `diverifikasi_oleh`,
    `alasan_penolakan`,
    `tanggal_bergabung`
) VALUES (
    1,
    'Bpk. H. Joko Santoso',
    'ketua@sitani.id',
    '$2y$12$hByWFLQhB0qH8K91wlQeJ.fhfzmtEYXrxFaTOsyVgjw8Km/KRXReq',
    '081234567801',
    'ketua_poktan',
    1,
    'Kp. Sukamaju RT 01/RW 02, Desa Sukamaju, Kec. Megamendung, Kab. Bogor',
    'terverifikasi',
    '2025-01-10',
    NULL,
    NULL,
    '2018-03-15'
);

-- Tetapkan id_ketua pada Poktan Makmur Tani Sejahtera
UPDATE `kelompok_tani`
SET `id_ketua` = 1
WHERE `id_kelompok` = 1;

-- Petani 1 (Terverifikasi): Pak Suparman
INSERT INTO `pengguna` (
    `id_pengguna`,
    `nama_lengkap`,
    `email`,
    `password`,
    `no_telepon`,
    `peran`,
    `id_kelompok`,
    `alamat_lengkap`,
    `status_verifikasi`,
    `tanggal_verifikasi`,
    `diverifikasi_oleh`,
    `alasan_penolakan`,
    `tanggal_bergabung`
) VALUES (
    2,
    'Pak Suparman',
    'petani@sitani.id',
    '$2y$12$hByWFLQhB0qH8K91wlQeJ.fhfzmtEYXrxFaTOsyVgjw8Km/KRXReq',
    '081234567802',
    'petani',
    1,
    'Kp. Pasir Angin RT 03/RW 01, Desa Sukamaju, Kec. Megamendung, Kab. Bogor',
    'terverifikasi',
    '2025-02-01',
    1,
    NULL,
    '2025-01-28'
);

-- Petani 2 (Menunggu Verifikasi): Ibu Siti Rohmah
INSERT INTO `pengguna` (
    `id_pengguna`,
    `nama_lengkap`,
    `email`,
    `password`,
    `no_telepon`,
    `peran`,
    `id_kelompok`,
    `alamat_lengkap`,
    `status_verifikasi`,
    `tanggal_verifikasi`,
    `diverifikasi_oleh`,
    `alasan_penolakan`,
    `tanggal_bergabung`
) VALUES (
    3,
    'Ibu Siti Rohmah',
    'siti@sitani.id',
    '$2y$12$hByWFLQhB0qH8K91wlQeJ.fhfzmtEYXrxFaTOsyVgjw8Km/KRXReq',
    '081234567803',
    'petani',
    1,
    'Kp. Cipayung RT 04/RW 03, Desa Sukamaju, Kec. Megamendung, Kab. Bogor',
    'menunggu_verifikasi',
    NULL,
    NULL,
    NULL,
    '2026-11-28'
);

-- Petani 3 (Ditolak): Pak Dedi Kurniawan
INSERT INTO `pengguna` (
    `id_pengguna`,
    `nama_lengkap`,
    `email`,
    `password`,
    `no_telepon`,
    `peran`,
    `id_kelompok`,
    `alamat_lengkap`,
    `status_verifikasi`,
    `tanggal_verifikasi`,
    `diverifikasi_oleh`,
    `alasan_penolakan`,
    `tanggal_bergabung`
) VALUES (
    4,
    'Pak Dedi Kurniawan',
    'dedi@sitani.id',
    '$2y$12$hByWFLQhB0qH8K91wlQeJ.fhfzmtEYXrxFaTOsyVgjw8Km/KRXReq',
    '081234567804',
    'petani',
    1,
    'Kp. Gadog Hilir RT 02/RW 04, Desa Sukamaju, Kec. Megamendung, Kab. Bogor',
    'ditolak',
    '2026-11-20',
    1,
    'Identitas dan lokasi garapan belum tercocokkan dengan arsip fisik ERDKK kelompok.',
    '2026-11-18'
);

-- Data Lahan
INSERT INTO `lahan` (
    `id_lahan`,
    `id_petani`,
    `kode_lahan`,
    `nama_lahan`,
    `lokasi`,
    `luas_lahan`,
    `status_kepemilikan`,
    `status_aktif`,
    `catatan_lahan`
) VALUES
(1, 2, 'LHN-001', 'Sawah Blok Timur', 'Blok Timur, Desa Sukamaju', 5000.00, 'Milik Sendiri', 1, 'Irigasi teknis lancar sepanjang tahun, cocok untuk padi dan palawija.'),
(2, 2, 'LHN-002', 'Lahan Blok Lebak', 'Blok Lebak, Desa Sukamaju', 3500.00, 'Sewa', 1, 'Tanah subur dekat aliran sungai kecil.'),
(3, 3, 'LHN-003', 'Lahan Kebun Pasir', 'Blok Kebun Pasir, Desa Sukamaju', 2500.00, 'Milik Sendiri', 1, 'Lahan kering tadah hujan untuk sayuran dan jagung.');

-- Data Siklus Penanaman (Pak Suparman)
INSERT INTO `penanaman` (
    `id_penanaman`,
    `id_lahan`,
    `id_petani`,
    `komoditas`,
    `varietas`,
    `tanggal_tanam`,
    `estimasi_tanggal_panen`,
    `status_penanaman`,
    `jumlah_benih_kg`,
    `catatan_penanaman`
) VALUES
(1, 1, 2, 'Padi Sawah', 'IR64', '2026-01-10', '2026-04-20', 'selesai', 25.00, 'Musim tanam rendeng dengan pemupukan berimbang.'),
(2, 2, 2, 'Padi Sawah', 'Ciherang', '2026-05-05', '2026-08-18', 'selesai', 18.00, 'Pengendalian hama wereng berjalan baik.'),
(3, 1, 2, 'Jagung Manis', 'Bonanza F1', '2026-10-15', '2027-01-10', 'sedang_berjalan', 10.00, 'Rotasi tanaman palawija setelah dua kali panen padi.');

-- Data Panen (Pak Suparman)
INSERT INTO `panen` (
    `id_panen`,
    `id_penanaman`,
    `id_lahan`,
    `id_petani`,
    `tanggal_panen`,
    `hasil_panen`,
    `kualitas_panen`,
    `catatan_panen`
) VALUES
(1, 1, 1, 2, '2026-04-22', 2850.00, 'Grade A (Super)', 'Gabah kering panen bersih dan bernas.'),
(2, 2, 2, 2, '2026-08-20', 3100.00, 'Grade A (Super)', 'Produktivitas tinggi berkat pengairan teratur.');

-- Notifikasi awal untuk akun uji coba
-- Tandai notifikasi historis (Suparman & Dedi) sebagai sudah dibaca agar badge Ketua hanya menampilkan 1 permohonan aktif (Ibu Siti Rohmah)
UPDATE `notifikasi`
SET `status_dibaca` = 1
WHERE `id_pengguna` = 1 AND `pesan` NOT LIKE '%Ibu Siti Rohmah%';

INSERT INTO `notifikasi` (`id_pengguna`, `judul`, `pesan`, `kategori`, `status_dibaca`) VALUES
(2, 'Keanggotaan Disetujui', 'Selamat! Akun Anda telah terverifikasi sebagai anggota resmi Poktan Makmur Tani Sejahtera.', 'verifikasi', 1),
(4, 'Permohonan Verifikasi Ditolak', 'Permohonan keanggotaan Anda belum dapat disetujui. Alasan: Identitas dan lokasi garapan belum tercocokkan dengan arsip fisik ERDKK kelompok.', 'verifikasi', 0);

-- Riwayat aktivitas verifikasi awal oleh Ketua Poktan
INSERT INTO `riwayat_aktivitas` (`id_pelaku`, `nama_pelaku`, `peran_pelaku`, `aksi`, `target_aksi`, `detail_aktivitas`) VALUES
(1, 'Bpk. H. Joko Santoso', 'ketua_poktan', 'Menyetujui Anggota', 'Pak Suparman', 'Menyetujui keanggotaan Pak Suparman setelah dicocokkan dengan arsip fisik ERDKK Poktan Makmur Tani Sejahtera.'),
(1, 'Bpk. H. Joko Santoso', 'ketua_poktan', 'Menolak Anggota', 'Pak Dedi Kurniawan', 'Menolak permohonan Pak Dedi Kurniawan. Alasan: Identitas dan lokasi garapan belum tercocokkan dengan arsip fisik ERDKK kelompok.');

SET FOREIGN_KEY_CHECKS = 1;
