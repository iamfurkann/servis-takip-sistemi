CREATE DATABASE IF NOT EXISTS servis_takip
    CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;

USE servis_takip;

CREATE TABLE IF NOT EXISTS yoneticiler (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kullanici_adi VARCHAR(50) NOT NULL UNIQUE,
    ad_soyad VARCHAR(100) NOT NULL,
    sifre VARCHAR(255) NOT NULL,
    kayit_tarihi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS okullar (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    okul_adi VARCHAR(150) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS veliler (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ad_soyad VARCHAR(100) NOT NULL,
    telefon VARCHAR(11) NOT NULL,
    eposta VARCHAR(150) NULL,
    adres VARCHAR(500) NULL,
    kayit_tarihi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS ogrenciler (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ad_soyad VARCHAR(100) NOT NULL,
    okul_id INT UNSIGNED NOT NULL,
    ogrenci_no VARCHAR(20) NOT NULL,
    sinif VARCHAR(20) NOT NULL,
    veli_id INT UNSIGNED NOT NULL,
    kayit_tarihi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT benzersiz_okul_numara UNIQUE (okul_id, ogrenci_no),
    CONSTRAINT ogrenci_okulu FOREIGN KEY (okul_id) REFERENCES okullar(id) ON DELETE RESTRICT,
    CONSTRAINT ogrenci_velisi FOREIGN KEY (veli_id) REFERENCES veliler(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Mevcut dört tablo ve içindeki kayıtlar değiştirilmez.
CREATE TABLE IF NOT EXISTS islem_kilidi (id INT PRIMARY KEY) ENGINE=InnoDB;
INSERT IGNORE INTO islem_kilidi (id) VALUES (1);

CREATE TABLE IF NOT EXISTS araclar (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    plaka VARCHAR(15) NOT NULL UNIQUE,
    kapasite SMALLINT UNSIGNED NOT NULL,
    marka_model VARCHAR(100) NOT NULL,
    aktif TINYINT NOT NULL DEFAULT 1,
    CHECK (kapasite BETWEEN 1 AND 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS soforler (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ad_soyad VARCHAR(100) NOT NULL,
    telefon VARCHAR(11) NOT NULL,
    aktif TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS guzergahlar (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    guzergah_adi VARCHAR(150) NOT NULL UNIQUE,
    baslangic_noktasi VARCHAR(150) NOT NULL,
    bitis_noktasi VARCHAR(150) NOT NULL,
    aktif TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS duraklar (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    durak_adi VARCHAR(150) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS guzergah_duraklari (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    guzergah_id INT UNSIGNED NOT NULL,
    durak_id INT UNSIGNED NOT NULL,
    sira SMALLINT UNSIGNED NOT NULL,
    UNIQUE (guzergah_id, durak_id),
    UNIQUE (guzergah_id, sira),
    CHECK (sira > 0),
    FOREIGN KEY (guzergah_id) REFERENCES guzergahlar(id),
    FOREIGN KEY (durak_id) REFERENCES duraklar(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS seferler (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    arac_id INT UNSIGNED NOT NULL,
    sofor_id INT UNSIGNED NOT NULL,
    guzergah_id INT UNSIGNED NOT NULL,
    yon ENUM('gidis','donus') NOT NULL,
    baslangic_saati TIME NOT NULL,
    bitis_saati TIME NOT NULL,
    baslangic DATE NOT NULL,
    bitis DATE NOT NULL,
    aktif TINYINT NOT NULL DEFAULT 1,
    CHECK (bitis >= baslangic),
    CHECK (bitis_saati > baslangic_saati),
    FOREIGN KEY (arac_id) REFERENCES araclar(id),
    FOREIGN KEY (sofor_id) REFERENCES soforler(id),
    FOREIGN KEY (guzergah_id) REFERENCES guzergahlar(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS tarifeler (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    guzergah_id INT UNSIGNED NOT NULL,
    hizmet_turu ENUM('gidis','donus','gidis_donus') NOT NULL,
    ucret DECIMAL(10,2) NOT NULL,
    baslangic DATE NOT NULL,
    bitis DATE NOT NULL,
    son_odeme_gunu TINYINT UNSIGNED NOT NULL,
    CHECK (ucret > 0),
    CHECK (bitis >= baslangic),
    CHECK (son_odeme_gunu BETWEEN 1 AND 31),
    FOREIGN KEY (guzergah_id) REFERENCES guzergahlar(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS hizmetler (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ogrenci_id INT UNSIGNED NOT NULL,
    tarife_id INT UNSIGNED NOT NULL,
    baslangic DATE NOT NULL,
    bitis DATE NOT NULL,
    aktif TINYINT NOT NULL DEFAULT 1,
    CHECK (bitis >= baslangic),
    FOREIGN KEY (ogrenci_id) REFERENCES ogrenciler(id),
    FOREIGN KEY (tarife_id) REFERENCES tarifeler(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS atamalar (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    hizmet_id INT UNSIGNED NOT NULL,
    sefer_id INT UNSIGNED NOT NULL,
    guzergah_durak_id INT UNSIGNED NOT NULL,
    baslangic DATE NOT NULL,
    bitis DATE NOT NULL,
    CHECK (bitis >= baslangic),
    FOREIGN KEY (hizmet_id) REFERENCES hizmetler(id),
    FOREIGN KEY (sefer_id) REFERENCES seferler(id),
    FOREIGN KEY (guzergah_durak_id) REFERENCES guzergah_duraklari(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS borclar (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ogrenci_id INT UNSIGNED NOT NULL,
    yil SMALLINT UNSIGNED NOT NULL,
    ay TINYINT UNSIGNED NOT NULL,
    tutar DECIMAL(10,2) NOT NULL,
    son_odeme DATE NOT NULL,
    hesaplama VARCHAR(1000) NOT NULL,
    kayit_tarihi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (ogrenci_id, yil, ay),
    CHECK (ay BETWEEN 1 AND 12),
    CHECK (tutar >= 0),
    FOREIGN KEY (ogrenci_id) REFERENCES ogrenciler(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS odemeler (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    borc_id INT UNSIGNED NOT NULL,
    tutar DECIMAL(10,2) NOT NULL,
    tarih DATE NOT NULL,
    odeme_turu ENUM('nakit','havale','kart') NOT NULL,
    yonetici_id INT UNSIGNED NOT NULL,
    islem_no CHAR(64) NOT NULL UNIQUE,
    iptal_gerekcesi VARCHAR(500) NULL,
    iptal_yonetici_id INT UNSIGNED NULL,
    iptal_tarihi DATETIME NULL,
    kayit_tarihi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK (tutar > 0),
    FOREIGN KEY (borc_id) REFERENCES borclar(id),
    FOREIGN KEY (yonetici_id) REFERENCES yoneticiler(id),
    FOREIGN KEY (iptal_yonetici_id) REFERENCES yoneticiler(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS borc_duzeltmeleri (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    borc_id INT UNSIGNED NOT NULL,
    eski_tutar DECIMAL(10,2) NOT NULL,
    yeni_tutar DECIMAL(10,2) NOT NULL,
    gerekce VARCHAR(500) NOT NULL,
    yonetici_id INT UNSIGNED NOT NULL,
    tarih DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (borc_id) REFERENCES borclar(id),
    FOREIGN KEY (yonetici_id) REFERENCES yoneticiler(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS veli_hesaplari (
    veli_id INT UNSIGNED PRIMARY KEY,
    kullanici_adi VARCHAR(50) NOT NULL UNIQUE,
    sifre VARCHAR(255) NOT NULL,
    aktif TINYINT NOT NULL DEFAULT 1,
    oturum_surumu INT UNSIGNED NOT NULL DEFAULT 1,
    FOREIGN KEY (veli_id) REFERENCES veliler(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS basvurular (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ad_soyad VARCHAR(100) NOT NULL,
    telefon VARCHAR(11) NOT NULL,
    okul VARCHAR(150) NOT NULL,
    mahalle VARCHAR(120) NOT NULL,
    notu VARCHAR(500) NULL,
    durum ENUM('Yeni','Görüşüldü','Tamamlandı') NOT NULL DEFAULT 'Yeni',
    kayit_tarihi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
