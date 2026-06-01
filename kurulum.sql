
CREATE DATABASE IF NOT EXISTS kampusten
    DEFAULT CHARACTER SET utf8mb4
    DEFAULT COLLATE utf8mb4_unicode_ci;

USE kampusten;

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS admin_log;
DROP TABLE IF EXISTS ai_sohbet;
DROP TABLE IF EXISTS bildirimler;
DROP TABLE IF EXISTS sikayetler;
DROP TABLE IF EXISTS favoriler;
DROP TABLE IF EXISTS mesajlar;
DROP TABLE IF EXISTS ilan_resimleri;
DROP TABLE IF EXISTS ilanlar;
DROP TABLE IF EXISTS kategoriler;
DROP TABLE IF EXISTS oturumlar;
DROP TABLE IF EXISTS kullanicilar;
DROP TABLE IF EXISTS universiteler;

SET FOREIGN_KEY_CHECKS = 1;


CREATE TABLE universiteler (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    ad          VARCHAR(180) NOT NULL,
    domain      VARCHAR(120) NOT NULL UNIQUE,
    sehir       VARCHAR(80)  NULL,
    tip         ENUM('devlet','vakif','askeri') NOT NULL DEFAULT 'devlet',
    aktif       TINYINT(1)   NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE kullanicilar (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    ad              VARCHAR(80)  NOT NULL,
    soyad           VARCHAR(80)  NOT NULL,
    eposta          VARCHAR(160) NOT NULL UNIQUE,
    sifre_hash      VARCHAR(255) NOT NULL,
    telefon         VARCHAR(20)  NULL,
    universite_id   INT          NULL,
    bolum           VARCHAR(120) NULL,
    rol             ENUM('ogrenci','akademisyen','admin') NOT NULL DEFAULT 'ogrenci',
    durum           ENUM('aktif','pasif','engelli','onay_bekliyor') NOT NULL DEFAULT 'aktif',
    avatar          VARCHAR(255) NULL,
    hakkinda        TEXT         NULL,
    son_giris       DATETIME     NULL,
    kayit_tarih     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_kul_univ FOREIGN KEY (universite_id) REFERENCES universiteler(id) ON DELETE SET NULL,
    INDEX idx_kul_durum (durum),
    INDEX idx_kul_rol (rol)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE kategoriler (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    ad          VARCHAR(120) NOT NULL,
    slug        VARCHAR(140) NOT NULL UNIQUE,
    ust_id      INT NULL,
    ikon        VARCHAR(60) NULL,
    sira        INT NOT NULL DEFAULT 0,
    aktif       TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT fk_kat_ust FOREIGN KEY (ust_id) REFERENCES kategoriler(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ilanlar (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    kullanici_id    INT NOT NULL,
    kategori_id     INT NOT NULL,
    baslik          VARCHAR(180) NOT NULL,
    aciklama        TEXT         NOT NULL,
    fiyat           DECIMAL(12,2) NOT NULL DEFAULT 0,
    para_birim      VARCHAR(8) NOT NULL DEFAULT 'TL',
    durum_tipi      ENUM('sifir','ikinci_el','az_kullanilmis') NOT NULL DEFAULT 'ikinci_el',
    sehir           VARCHAR(80) NULL,
    iletisim_tip    ENUM('mesaj','telefon','her_ikisi') NOT NULL DEFAULT 'mesaj',
    goruntulenme    INT NOT NULL DEFAULT 0,
    onay_durum      ENUM('beklemede','onaylandi','reddedildi') NOT NULL DEFAULT 'beklemede',
    aktif           TINYINT(1) NOT NULL DEFAULT 1,
    satildi         TINYINT(1) NOT NULL DEFAULT 0,
    olusturma_tarih DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    guncelleme_tarih DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_ilan_kul FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE,
    CONSTRAINT fk_ilan_kat FOREIGN KEY (kategori_id) REFERENCES kategoriler(id),
    INDEX idx_ilan_onay (onay_durum, aktif),
    INDEX idx_ilan_kat (kategori_id),
    FULLTEXT KEY ft_ilan (baslik, aciklama)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ilan_resimleri (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    ilan_id     INT NOT NULL,
    dosya_yolu  VARCHAR(255) NOT NULL,
    sira        INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_resim_ilan FOREIGN KEY (ilan_id) REFERENCES ilanlar(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE mesajlar (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    gonderen_id INT NOT NULL,
    alici_id    INT NOT NULL,
    ilan_id     INT NULL,
    icerik      TEXT NOT NULL,
    okundu      TINYINT(1) NOT NULL DEFAULT 0,
    tarih       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_msj_gon FOREIGN KEY (gonderen_id) REFERENCES kullanicilar(id) ON DELETE CASCADE,
    CONSTRAINT fk_msj_ali FOREIGN KEY (alici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE,
    CONSTRAINT fk_msj_ilan FOREIGN KEY (ilan_id) REFERENCES ilanlar(id) ON DELETE SET NULL,
    INDEX idx_msj_alici (alici_id, okundu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE favoriler (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    kullanici_id  INT NOT NULL,
    ilan_id       INT NOT NULL,
    tarih         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_fav (kullanici_id, ilan_id),
    CONSTRAINT fk_fav_kul FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE,
    CONSTRAINT fk_fav_ilan FOREIGN KEY (ilan_id) REFERENCES ilanlar(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sikayetler (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    sikayet_eden_id INT NOT NULL,
    ilan_id         INT NULL,
    hedef_kul_id    INT NULL,
    sebep           VARCHAR(120) NOT NULL,
    aciklama        TEXT NULL,
    durum           ENUM('yeni','inceleniyor','sonuclandi','reddedildi') NOT NULL DEFAULT 'yeni',
    cozum_notu      TEXT NULL,
    tarih           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_sik_eden FOREIGN KEY (sikayet_eden_id) REFERENCES kullanicilar(id) ON DELETE CASCADE,
    CONSTRAINT fk_sik_ilan FOREIGN KEY (ilan_id) REFERENCES ilanlar(id) ON DELETE SET NULL,
    CONSTRAINT fk_sik_hedef FOREIGN KEY (hedef_kul_id) REFERENCES kullanicilar(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bildirimler (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    kullanici_id INT NOT NULL,
    baslik      VARCHAR(160) NOT NULL,
    icerik      TEXT NULL,
    link        VARCHAR(255) NULL,
    okundu      TINYINT(1) NOT NULL DEFAULT 0,
    tarih       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bil_kul FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ai_sohbet (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    kullanici_id INT NULL,
    soru        TEXT NOT NULL,
    cevap       TEXT NULL,
    model       VARCHAR(80) NULL,
    sure_ms     INT NULL,
    tarih       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ai_kul FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE admin_log (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    admin_id    INT NOT NULL,
    islem       VARCHAR(160) NOT NULL,
    hedef_tip   VARCHAR(60) NULL,
    hedef_id    INT NULL,
    ip          VARCHAR(45) NULL,
    tarih       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_log_adm FOREIGN KEY (admin_id) REFERENCES kullanicilar(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


INSERT INTO universiteler (ad, domain, sehir, tip) VALUES
('İstanbul Üniversitesi', 'istanbul.edu.tr', 'İstanbul', 'devlet'),
('İstanbul Üniversitesi-Cerrahpaşa', 'iuc.edu.tr', 'İstanbul', 'devlet'),
('Boğaziçi Üniversitesi', 'boun.edu.tr', 'İstanbul', 'devlet'),
('İstanbul Teknik Üniversitesi', 'itu.edu.tr', 'İstanbul', 'devlet'),
('Yıldız Teknik Üniversitesi', 'yildiz.edu.tr', 'İstanbul', 'devlet'),
('Marmara Üniversitesi', 'marmara.edu.tr', 'İstanbul', 'devlet'),
('Mimar Sinan Güzel Sanatlar Üniversitesi', 'msgsu.edu.tr', 'İstanbul', 'devlet'),
('Galatasaray Üniversitesi', 'gsu.edu.tr', 'İstanbul', 'devlet'),
('İstanbul Medeniyet Üniversitesi', 'medeniyet.edu.tr', 'İstanbul', 'devlet'),
('Türk-Alman Üniversitesi', 'tau.edu.tr', 'İstanbul', 'devlet'),
('Sağlık Bilimleri Üniversitesi', 'sbu.edu.tr', 'İstanbul', 'devlet'),
('Milli Savunma Üniversitesi', 'msu.edu.tr', 'İstanbul', 'askeri'),

('Ankara Üniversitesi', 'ankara.edu.tr', 'Ankara', 'devlet'),
('Hacettepe Üniversitesi', 'hacettepe.edu.tr', 'Ankara', 'devlet'),
('Orta Doğu Teknik Üniversitesi', 'metu.edu.tr', 'Ankara', 'devlet'),
('Gazi Üniversitesi', 'gazi.edu.tr', 'Ankara', 'devlet'),
('Ankara Yıldırım Beyazıt Üniversitesi', 'ybu.edu.tr', 'Ankara', 'devlet'),
('Ankara Hacı Bayram Veli Üniversitesi', 'hbv.edu.tr', 'Ankara', 'devlet'),
('Ankara Müzik ve Güzel Sanatlar Üniversitesi', 'mgu.edu.tr', 'Ankara', 'devlet'),

('Ege Üniversitesi', 'ege.edu.tr', 'İzmir', 'devlet'),
('Dokuz Eylül Üniversitesi', 'deu.edu.tr', 'İzmir', 'devlet'),
('İzmir Yüksek Teknoloji Enstitüsü', 'iyte.edu.tr', 'İzmir', 'devlet'),
('İzmir Bakırçay Üniversitesi', 'bakircay.edu.tr', 'İzmir', 'devlet'),
('İzmir Demokrasi Üniversitesi', 'idu.edu.tr', 'İzmir', 'devlet'),

('Bursa Uludağ Üniversitesi', 'uludag.edu.tr', 'Bursa', 'devlet'),
('Bursa Teknik Üniversitesi', 'btu.edu.tr', 'Bursa', 'devlet'),

('Kocaeli Üniversitesi', 'kocaeli.edu.tr', 'Kocaeli', 'devlet'),
('Gebze Teknik Üniversitesi', 'gtu.edu.tr', 'Kocaeli', 'devlet'),

('Sakarya Üniversitesi', 'sakarya.edu.tr', 'Sakarya', 'devlet'),
('Sakarya Uygulamalı Bilimler Üniversitesi', 'subu.edu.tr', 'Sakarya', 'devlet'),

('Düzce Üniversitesi', 'duzce.edu.tr', 'Düzce', 'devlet'),
('Bolu Abant İzzet Baysal Üniversitesi', 'ibu.edu.tr', 'Bolu', 'devlet'),
('Bilecik Şeyh Edebali Üniversitesi', 'bilecik.edu.tr', 'Bilecik', 'devlet'),
('Yalova Üniversitesi', 'yalova.edu.tr', 'Yalova', 'devlet'),
('Tekirdağ Namık Kemal Üniversitesi', 'nku.edu.tr', 'Tekirdağ', 'devlet'),
('Kırklareli Üniversitesi', 'klu.edu.tr', 'Kırklareli', 'devlet'),
('Trakya Üniversitesi', 'trakya.edu.tr', 'Edirne', 'devlet'),
('Çanakkale Onsekiz Mart Üniversitesi', 'comu.edu.tr', 'Çanakkale', 'devlet'),
('Balıkesir Üniversitesi', 'balikesir.edu.tr', 'Balıkesir', 'devlet'),
('Bandırma Onyedi Eylül Üniversitesi', 'bandirma.edu.tr', 'Balıkesir', 'devlet'),

('Anadolu Üniversitesi', 'anadolu.edu.tr', 'Eskişehir', 'devlet'),
('Eskişehir Osmangazi Üniversitesi', 'ogu.edu.tr', 'Eskişehir', 'devlet'),
('Eskişehir Teknik Üniversitesi', 'eskisehir.edu.tr', 'Eskişehir', 'devlet'),

('Kütahya Dumlupınar Üniversitesi', 'dpu.edu.tr', 'Kütahya', 'devlet'),
('Kütahya Sağlık Bilimleri Üniversitesi', 'ksbu.edu.tr', 'Kütahya', 'devlet'),
('Afyon Kocatepe Üniversitesi', 'aku.edu.tr', 'Afyonkarahisar', 'devlet'),
('Afyonkarahisar Sağlık Bilimleri Üniversitesi', 'afsu.edu.tr', 'Afyonkarahisar', 'devlet'),
('Uşak Üniversitesi', 'usak.edu.tr', 'Uşak', 'devlet'),
('Manisa Celal Bayar Üniversitesi', 'mcbu.edu.tr', 'Manisa', 'devlet'),
('Aydın Adnan Menderes Üniversitesi', 'adu.edu.tr', 'Aydın', 'devlet'),
('Muğla Sıtkı Koçman Üniversitesi', 'mu.edu.tr', 'Muğla', 'devlet'),
('Pamukkale Üniversitesi', 'pau.edu.tr', 'Denizli', 'devlet'),
('Akdeniz Üniversitesi', 'akdeniz.edu.tr', 'Antalya', 'devlet'),
('Süleyman Demirel Üniversitesi', 'sdu.edu.tr', 'Isparta', 'devlet'),
('Isparta Uygulamalı Bilimler Üniversitesi', 'isparta.edu.tr', 'Isparta', 'devlet'),
('Burdur Mehmet Akif Ersoy Üniversitesi', 'mehmetakif.edu.tr', 'Burdur', 'devlet'),

('Selçuk Üniversitesi', 'selcuk.edu.tr', 'Konya', 'devlet'),
('Necmettin Erbakan Üniversitesi', 'erbakan.edu.tr', 'Konya', 'devlet'),
('Konya Teknik Üniversitesi', 'ktun.edu.tr', 'Konya', 'devlet'),
('Karamanoğlu Mehmetbey Üniversitesi', 'kmu.edu.tr', 'Karaman', 'devlet'),
('Aksaray Üniversitesi', 'aksaray.edu.tr', 'Aksaray', 'devlet'),
('Niğde Ömer Halisdemir Üniversitesi', 'ohu.edu.tr', 'Niğde', 'devlet'),
('Nevşehir Hacı Bektaş Veli Üniversitesi', 'nevsehir.edu.tr', 'Nevşehir', 'devlet'),
('Kırşehir Ahi Evran Üniversitesi', 'ahievran.edu.tr', 'Kırşehir', 'devlet'),
('Kırıkkale Üniversitesi', 'kku.edu.tr', 'Kırıkkale', 'devlet'),

('Erciyes Üniversitesi', 'erciyes.edu.tr', 'Kayseri', 'devlet'),
('Kayseri Üniversitesi', 'kayseri.edu.tr', 'Kayseri', 'devlet'),

('Çukurova Üniversitesi', 'cu.edu.tr', 'Adana', 'devlet'),
('Adana Alparslan Türkeş Bilim ve Teknoloji Üniversitesi', 'atu.edu.tr', 'Adana', 'devlet'),
('Mersin Üniversitesi', 'mersin.edu.tr', 'Mersin', 'devlet'),
('Hatay Mustafa Kemal Üniversitesi', 'mku.edu.tr', 'Hatay', 'devlet'),
('İskenderun Teknik Üniversitesi', 'iste.edu.tr', 'Hatay', 'devlet'),
('Osmaniye Korkut Ata Üniversitesi', 'osmaniye.edu.tr', 'Osmaniye', 'devlet'),
('Kahramanmaraş Sütçü İmam Üniversitesi', 'ksu.edu.tr', 'Kahramanmaraş', 'devlet'),
('Kahramanmaraş İstiklal Üniversitesi', 'istiklal.edu.tr', 'Kahramanmaraş', 'devlet'),

('Gaziantep Üniversitesi', 'gantep.edu.tr', 'Gaziantep', 'devlet'),
('Gaziantep İslam Bilim ve Teknoloji Üniversitesi', 'gibtu.edu.tr', 'Gaziantep', 'devlet'),
('Kilis 7 Aralık Üniversitesi', 'kilis.edu.tr', 'Kilis', 'devlet'),
('Harran Üniversitesi', 'harran.edu.tr', 'Şanlıurfa', 'devlet'),
('Adıyaman Üniversitesi', 'adiyaman.edu.tr', 'Adıyaman', 'devlet'),
('Mardin Artuklu Üniversitesi', 'artuklu.edu.tr', 'Mardin', 'devlet'),
('Şırnak Üniversitesi', 'sirnak.edu.tr', 'Şırnak', 'devlet'),
('Siirt Üniversitesi', 'siirt.edu.tr', 'Siirt', 'devlet'),
('Batman Üniversitesi', 'batman.edu.tr', 'Batman', 'devlet'),
('Dicle Üniversitesi', 'dicle.edu.tr', 'Diyarbakır', 'devlet'),
('Bingöl Üniversitesi', 'bingol.edu.tr', 'Bingöl', 'devlet'),
('Bitlis Eren Üniversitesi', 'beu.edu.tr', 'Bitlis', 'devlet'),
('Muş Alparslan Üniversitesi', 'alparslan.edu.tr', 'Muş', 'devlet'),
('Hakkari Üniversitesi', 'hakkari.edu.tr', 'Hakkâri', 'devlet'),
('Van Yüzüncü Yıl Üniversitesi', 'yyu.edu.tr', 'Van', 'devlet'),
('Ağrı İbrahim Çeçen Üniversitesi', 'agri.edu.tr', 'Ağrı', 'devlet'),
('Iğdır Üniversitesi', 'igdir.edu.tr', 'Iğdır', 'devlet'),
('Ardahan Üniversitesi', 'ardahan.edu.tr', 'Ardahan', 'devlet'),
('Kafkas Üniversitesi', 'kafkas.edu.tr', 'Kars', 'devlet'),

('Atatürk Üniversitesi', 'atauni.edu.tr', 'Erzurum', 'devlet'),
('Erzurum Teknik Üniversitesi', 'erzurum.edu.tr', 'Erzurum', 'devlet'),
('Erzincan Binali Yıldırım Üniversitesi', 'erzincan.edu.tr', 'Erzincan', 'devlet'),
('Munzur Üniversitesi', 'munzur.edu.tr', 'Tunceli', 'devlet'),
('Fırat Üniversitesi', 'firat.edu.tr', 'Elazığ', 'devlet'),
('İnönü Üniversitesi', 'inonu.edu.tr', 'Malatya', 'devlet'),
('Malatya Turgut Özal Üniversitesi', 'ozal.edu.tr', 'Malatya', 'devlet'),

('Karadeniz Teknik Üniversitesi', 'ktu.edu.tr', 'Trabzon', 'devlet'),
('Trabzon Üniversitesi', 'trabzon.edu.tr', 'Trabzon', 'devlet'),
('Recep Tayyip Erdoğan Üniversitesi', 'erdogan.edu.tr', 'Rize', 'devlet'),
('Artvin Çoruh Üniversitesi', 'artvin.edu.tr', 'Artvin', 'devlet'),
('Gümüşhane Üniversitesi', 'gumushane.edu.tr', 'Gümüşhane', 'devlet'),
('Bayburt Üniversitesi', 'bayburt.edu.tr', 'Bayburt', 'devlet'),
('Giresun Üniversitesi', 'giresun.edu.tr', 'Giresun', 'devlet'),
('Ordu Üniversitesi', 'odu.edu.tr', 'Ordu', 'devlet'),
('Ondokuz Mayıs Üniversitesi', 'omu.edu.tr', 'Samsun', 'devlet'),
('Samsun Üniversitesi', 'samsun.edu.tr', 'Samsun', 'devlet'),
('Amasya Üniversitesi', 'amasya.edu.tr', 'Amasya', 'devlet'),
('Tokat Gaziosmanpaşa Üniversitesi', 'gop.edu.tr', 'Tokat', 'devlet'),
('Sivas Cumhuriyet Üniversitesi', 'cumhuriyet.edu.tr', 'Sivas', 'devlet'),
('Sivas Bilim ve Teknoloji Üniversitesi', 'sivas.edu.tr', 'Sivas', 'devlet'),
('Yozgat Bozok Üniversitesi', 'bozok.edu.tr', 'Yozgat', 'devlet'),
('Çankırı Karatekin Üniversitesi', 'karatekin.edu.tr', 'Çankırı', 'devlet'),
('Hitit Üniversitesi', 'hitit.edu.tr', 'Çorum', 'devlet'),
('Kastamonu Üniversitesi', 'kastamonu.edu.tr', 'Kastamonu', 'devlet'),
('Sinop Üniversitesi', 'sinop.edu.tr', 'Sinop', 'devlet'),
('Bartın Üniversitesi', 'bartin.edu.tr', 'Bartın', 'devlet'),
('Karabük Üniversitesi', 'karabuk.edu.tr', 'Karabük', 'devlet'),
('Zonguldak Bülent Ecevit Üniversitesi', 'beun.edu.tr', 'Zonguldak', 'devlet'),

('TOBB Ekonomi ve Teknoloji Üniversitesi', 'etu.edu.tr', 'Ankara', 'vakif'),
('İhsan Doğramacı Bilkent Üniversitesi', 'bilkent.edu.tr', 'Ankara', 'vakif'),
('Başkent Üniversitesi', 'baskent.edu.tr', 'Ankara', 'vakif'),
('Çankaya Üniversitesi', 'cankaya.edu.tr', 'Ankara', 'vakif'),
('Atılım Üniversitesi', 'atilim.edu.tr', 'Ankara', 'vakif'),
('Ufuk Üniversitesi', 'ufuk.edu.tr', 'Ankara', 'vakif'),
('TED Üniversitesi', 'tedu.edu.tr', 'Ankara', 'vakif'),
('Ankara Bilim Üniversitesi', 'ankarabilim.edu.tr', 'Ankara', 'vakif'),
('Ankara Medipol Üniversitesi', 'ankaramedipol.edu.tr', 'Ankara', 'vakif'),
('Lokman Hekim Üniversitesi', 'lokmanhekim.edu.tr', 'Ankara', 'vakif'),
('OSTİM Teknik Üniversitesi', 'ostimteknik.edu.tr', 'Ankara', 'vakif'),

('Koç Üniversitesi', 'ku.edu.tr', 'İstanbul', 'vakif'),
('Sabancı Üniversitesi', 'sabanciuniv.edu.tr', 'İstanbul', 'vakif'),
('Özyeğin Üniversitesi', 'ozyegin.edu.tr', 'İstanbul', 'vakif'),
('Bahçeşehir Üniversitesi', 'bahcesehir.edu.tr', 'İstanbul', 'vakif'),
('İstanbul Bilgi Üniversitesi', 'bilgi.edu.tr', 'İstanbul', 'vakif'),
('Yeditepe Üniversitesi', 'yeditepe.edu.tr', 'İstanbul', 'vakif'),
('Kadir Has Üniversitesi', 'khas.edu.tr', 'İstanbul', 'vakif'),
('İstanbul Kültür Üniversitesi', 'iku.edu.tr', 'İstanbul', 'vakif'),
('Maltepe Üniversitesi', 'maltepe.edu.tr', 'İstanbul', 'vakif'),
('İstanbul Okan Üniversitesi', 'okan.edu.tr', 'İstanbul', 'vakif'),
('Beykent Üniversitesi', 'beykent.edu.tr', 'İstanbul', 'vakif'),
('Işık Üniversitesi', 'isikun.edu.tr', 'İstanbul', 'vakif'),
('Doğuş Üniversitesi', 'dogus.edu.tr', 'İstanbul', 'vakif'),
('Acıbadem Mehmet Ali Aydınlar Üniversitesi', 'acibadem.edu.tr', 'İstanbul', 'vakif'),
('İstinye Üniversitesi', 'istinye.edu.tr', 'İstanbul', 'vakif'),
('Üsküdar Üniversitesi', 'uskudar.edu.tr', 'İstanbul', 'vakif'),
('İstanbul Medipol Üniversitesi', 'medipol.edu.tr', 'İstanbul', 'vakif'),
('İstanbul Aydın Üniversitesi', 'aydin.edu.tr', 'İstanbul', 'vakif'),
('İstanbul Esenyurt Üniversitesi', 'esenyurt.edu.tr', 'İstanbul', 'vakif'),
('İstanbul Gelişim Üniversitesi', 'gelisim.edu.tr', 'İstanbul', 'vakif'),
('İstanbul Sabahattin Zaim Üniversitesi', 'izu.edu.tr', 'İstanbul', 'vakif'),
('İstanbul Ticaret Üniversitesi', 'ticaret.edu.tr', 'İstanbul', 'vakif'),
('İstanbul Yeni Yüzyıl Üniversitesi', 'yeniyuzyil.edu.tr', 'İstanbul', 'vakif'),
('Nişantaşı Üniversitesi', 'nisantasi.edu.tr', 'İstanbul', 'vakif'),
('Haliç Üniversitesi', 'halic.edu.tr', 'İstanbul', 'vakif'),
('İstanbul Arel Üniversitesi', 'arel.edu.tr', 'İstanbul', 'vakif'),
('Altınbaş Üniversitesi', 'altinbas.edu.tr', 'İstanbul', 'vakif'),
('Beykoz Üniversitesi', 'beykoz.edu.tr', 'İstanbul', 'vakif'),
('Demiroğlu Bilim Üniversitesi', 'demiroglu.edu.tr', 'İstanbul', 'vakif'),
('Fenerbahçe Üniversitesi', 'fbu.edu.tr', 'İstanbul', 'vakif'),
('Biruni Üniversitesi', 'biruni.edu.tr', 'İstanbul', 'vakif'),
('MEF Üniversitesi', 'mef.edu.tr', 'İstanbul', 'vakif'),
('İstanbul 29 Mayıs Üniversitesi', '29mayis.edu.tr', 'İstanbul', 'vakif'),
('Piri Reis Üniversitesi', 'pirireis.edu.tr', 'İstanbul', 'vakif'),
('İstanbul Atlas Üniversitesi', 'atlas.edu.tr', 'İstanbul', 'vakif'),
('İstanbul Galata Üniversitesi', 'galata.edu.tr', 'İstanbul', 'vakif'),
('İstanbul Rumeli Üniversitesi', 'rumeli.edu.tr', 'İstanbul', 'vakif'),
('İstanbul Topkapı Üniversitesi', 'topkapi.edu.tr', 'İstanbul', 'vakif'),
('İstanbul Ayvansaray Üniversitesi', 'ayvansaray.edu.tr', 'İstanbul', 'vakif'),
('İbn Haldun Üniversitesi', 'ihu.edu.tr', 'İstanbul', 'vakif'),
('Bezmialem Vakıf Üniversitesi', 'bezmialem.edu.tr', 'İstanbul', 'vakif'),

('Yaşar Üniversitesi', 'yasar.edu.tr', 'İzmir', 'vakif'),
('İzmir Ekonomi Üniversitesi', 'ieu.edu.tr', 'İzmir', 'vakif'),
('İzmir Tınaztepe Üniversitesi', 'tinaztepe.edu.tr', 'İzmir', 'vakif'),
('Yüksek İhtisas Üniversitesi', 'yiu.edu.tr', 'Ankara', 'vakif'),

('Antalya Bilim Üniversitesi', 'antalya.edu.tr', 'Antalya', 'vakif'),
('Toros Üniversitesi', 'toros.edu.tr', 'Mersin', 'vakif'),
('Çağ Üniversitesi', 'cag.edu.tr', 'Mersin', 'vakif'),
('Tarsus Üniversitesi', 'tarsus.edu.tr', 'Mersin', 'devlet'),
('Konya Gıda ve Tarım Üniversitesi', 'gidatarim.edu.tr', 'Konya', 'vakif'),
('KTO Karatay Üniversitesi', 'karatay.edu.tr', 'Konya', 'vakif'),
('SANKO Üniversitesi', 'sanko.edu.tr', 'Gaziantep', 'vakif'),
('Hasan Kalyoncu Üniversitesi', 'hku.edu.tr', 'Gaziantep', 'vakif'),
('Avrasya Üniversitesi', 'avrasya.edu.tr', 'Trabzon', 'vakif'),
('Kapadokya Üniversitesi', 'kapadokya.edu.tr', 'Nevşehir', 'vakif'),
('Alanya Üniversitesi', 'alanyauniversity.edu.tr', 'Antalya', 'vakif');


INSERT INTO kategoriler (ad, slug, ikon, sira) VALUES
('Ders Kitapları', 'ders-kitaplari', 'book', 1),
('Elektronik', 'elektronik', 'cpu', 2),
('Laptop & Tablet', 'laptop-tablet', 'laptop', 3),
('Hesap Makinesi', 'hesap-makinesi', 'calculator', 4),
('Notlar & Dökümanlar', 'notlar', 'journal-text', 5),
('Spor Malzemeleri', 'spor', 'bicycle', 6),
('Giyim & Aksesuar', 'giyim', 'bag', 7),
('Mobilya & Ev Eşyası', 'mobilya', 'house', 8),
('Bisiklet & Scooter', 'bisiklet-scooter', 'bicycle', 9),
('Müzik Aletleri', 'muzik', 'music-note-beamed', 10),
('Yurt & Konaklama', 'yurt-konaklama', 'building', 11),
('Özel Ders', 'ozel-ders', 'mortarboard', 12),
('Diğer', 'diger', 'three-dots', 99);

INSERT INTO kullanicilar (ad, soyad, eposta, sifre_hash, rol, durum)
VALUES ('Sistem', 'Yöneticisi', 'admin@kampusten.local',
        '$2y$10$wZpQGmA0bX2L4o3pkqL2j.0WmCY1Ezl0vH9JZQv8VfBgK7N5d2Vqu',
        'admin', 'aktif');


DELIMITER $$


DROP PROCEDURE IF EXISTS sp_Kullanici_Kayit $$
CREATE PROCEDURE sp_Kullanici_Kayit(
    IN p_ad VARCHAR(80),
    IN p_soyad VARCHAR(80),
    IN p_eposta VARCHAR(160),
    IN p_sifre_hash VARCHAR(255),
    IN p_telefon VARCHAR(20),
    IN p_universite_id INT,
    IN p_bolum VARCHAR(120),
    IN p_rol VARCHAR(20)
)
BEGIN
    DECLARE v_sayac INT DEFAULT 0;

    SELECT COUNT(*) INTO v_sayac FROM kullanicilar WHERE eposta = p_eposta;
    IF v_sayac > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Bu e-posta zaten kayıtlı.';
    END IF;

    INSERT INTO kullanicilar (ad, soyad, eposta, sifre_hash, telefon, universite_id, bolum, rol, durum)
    VALUES (p_ad, p_soyad, p_eposta, p_sifre_hash, p_telefon, p_universite_id, p_bolum,
            IFNULL(p_rol,'ogrenci'), 'aktif');

    SELECT LAST_INSERT_ID() AS id;
END $$

DROP PROCEDURE IF EXISTS sp_Kullanici_GirisBilgi $$
CREATE PROCEDURE sp_Kullanici_GirisBilgi(IN p_eposta VARCHAR(160))
BEGIN
    SELECT k.id, k.ad, k.soyad, k.eposta, k.sifre_hash, k.rol, k.durum,
           k.universite_id, u.ad AS universite_ad
    FROM kullanicilar k
    LEFT JOIN universiteler u ON u.id = k.universite_id
    WHERE k.eposta = p_eposta
    LIMIT 1;
END $$

DROP PROCEDURE IF EXISTS sp_Kullanici_SonGiris $$
CREATE PROCEDURE sp_Kullanici_SonGiris(IN p_id INT)
BEGIN
    UPDATE kullanicilar SET son_giris = NOW() WHERE id = p_id;
END $$

DROP PROCEDURE IF EXISTS sp_Kullanici_Getir $$
CREATE PROCEDURE sp_Kullanici_Getir(IN p_id INT)
BEGIN
    SELECT k.id, k.ad, k.soyad, k.eposta, k.telefon, k.rol, k.durum,
           k.avatar, k.hakkinda, k.bolum, k.son_giris, k.kayit_tarih,
           k.universite_id, u.ad AS universite_ad
    FROM kullanicilar k
    LEFT JOIN universiteler u ON u.id = k.universite_id
    WHERE k.id = p_id;
END $$

DROP PROCEDURE IF EXISTS sp_Kullanici_Guncelle $$
CREATE PROCEDURE sp_Kullanici_Guncelle(
    IN p_id INT,
    IN p_ad VARCHAR(80),
    IN p_soyad VARCHAR(80),
    IN p_telefon VARCHAR(20),
    IN p_bolum VARCHAR(120),
    IN p_hakkinda TEXT
)
BEGIN
    UPDATE kullanicilar
    SET ad = p_ad, soyad = p_soyad, telefon = p_telefon,
        bolum = p_bolum, hakkinda = p_hakkinda
    WHERE id = p_id;
    SELECT ROW_COUNT() AS etkilenen;
END $$

DROP PROCEDURE IF EXISTS sp_Kullanici_SifreGuncelle $$
CREATE PROCEDURE sp_Kullanici_SifreGuncelle(IN p_id INT, IN p_yeni_hash VARCHAR(255))
BEGIN
    UPDATE kullanicilar SET sifre_hash = p_yeni_hash WHERE id = p_id;
    SELECT ROW_COUNT() AS etkilenen;
END $$

DROP PROCEDURE IF EXISTS sp_Kullanici_Listele $$
CREATE PROCEDURE sp_Kullanici_Listele(
    IN p_arama VARCHAR(160),
    IN p_rol VARCHAR(20),
    IN p_durum VARCHAR(20),
    IN p_limit INT,
    IN p_offset INT
)
BEGIN
    SELECT k.id, k.ad, k.soyad, k.eposta, k.rol, k.durum,
           k.son_giris, k.kayit_tarih, u.ad AS universite_ad,
           (SELECT COUNT(*) FROM ilanlar i WHERE i.kullanici_id = k.id) AS ilan_sayi
    FROM kullanicilar k
    LEFT JOIN universiteler u ON u.id = k.universite_id
    WHERE (p_arama IS NULL OR p_arama = ''
           OR k.ad LIKE CONCAT('%',p_arama,'%')
           OR k.soyad LIKE CONCAT('%',p_arama,'%')
           OR k.eposta LIKE CONCAT('%',p_arama,'%'))
      AND (p_rol   IS NULL OR p_rol   = '' OR k.rol   = p_rol)
      AND (p_durum IS NULL OR p_durum = '' OR k.durum = p_durum)
    ORDER BY k.kayit_tarih DESC
    LIMIT p_limit OFFSET p_offset;
END $$

DROP PROCEDURE IF EXISTS sp_Kullanici_DurumGuncelle $$
CREATE PROCEDURE sp_Kullanici_DurumGuncelle(IN p_id INT, IN p_durum VARCHAR(20))
BEGIN
    UPDATE kullanicilar SET durum = p_durum WHERE id = p_id;
    SELECT ROW_COUNT() AS etkilenen;
END $$

DROP PROCEDURE IF EXISTS sp_Kullanici_RolGuncelle $$
CREATE PROCEDURE sp_Kullanici_RolGuncelle(IN p_id INT, IN p_rol VARCHAR(20))
BEGIN
    UPDATE kullanicilar SET rol = p_rol WHERE id = p_id;
    SELECT ROW_COUNT() AS etkilenen;
END $$


DROP PROCEDURE IF EXISTS sp_Universite_DomaindenBul $$
CREATE PROCEDURE sp_Universite_DomaindenBul(IN p_domain VARCHAR(120))
BEGIN
    SELECT id, ad, domain, sehir, tip FROM universiteler
    WHERE aktif = 1 AND domain = p_domain LIMIT 1;
END $$

DROP PROCEDURE IF EXISTS sp_Universite_Listele $$
CREATE PROCEDURE sp_Universite_Listele()
BEGIN
    SELECT id, ad, domain, sehir, tip FROM universiteler WHERE aktif = 1 ORDER BY ad;
END $$


DROP PROCEDURE IF EXISTS sp_Kategori_Listele $$
CREATE PROCEDURE sp_Kategori_Listele()
BEGIN
    SELECT k.id, k.ad, k.slug, k.ikon, k.sira, k.aktif,
           (SELECT COUNT(*) FROM ilanlar i WHERE i.kategori_id = k.id AND i.aktif=1 AND i.onay_durum='onaylandi') AS ilan_sayi
    FROM kategoriler k
    ORDER BY k.sira, k.ad;
END $$

DROP PROCEDURE IF EXISTS sp_Kategori_Ekle $$
CREATE PROCEDURE sp_Kategori_Ekle(IN p_ad VARCHAR(120), IN p_slug VARCHAR(140), IN p_ikon VARCHAR(60), IN p_sira INT)
BEGIN
    INSERT INTO kategoriler (ad, slug, ikon, sira) VALUES (p_ad, p_slug, p_ikon, IFNULL(p_sira,0));
    SELECT LAST_INSERT_ID() AS id;
END $$

DROP PROCEDURE IF EXISTS sp_Kategori_Guncelle $$
CREATE PROCEDURE sp_Kategori_Guncelle(IN p_id INT, IN p_ad VARCHAR(120), IN p_ikon VARCHAR(60), IN p_sira INT, IN p_aktif TINYINT)
BEGIN
    UPDATE kategoriler SET ad=p_ad, ikon=p_ikon, sira=p_sira, aktif=p_aktif WHERE id=p_id;
    SELECT ROW_COUNT() AS etkilenen;
END $$

DROP PROCEDURE IF EXISTS sp_Kategori_Sil $$
CREATE PROCEDURE sp_Kategori_Sil(IN p_id INT)
BEGIN
    DECLARE v_sayac INT DEFAULT 0;
    SELECT COUNT(*) INTO v_sayac FROM ilanlar WHERE kategori_id = p_id;
    IF v_sayac > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Bu kategoride ilan olduğu için silinemez.';
    END IF;
    DELETE FROM kategoriler WHERE id = p_id;
    SELECT ROW_COUNT() AS etkilenen;
END $$


DROP PROCEDURE IF EXISTS sp_Ilan_Ekle $$
CREATE PROCEDURE sp_Ilan_Ekle(
    IN p_kullanici_id INT,
    IN p_kategori_id INT,
    IN p_baslik VARCHAR(180),
    IN p_aciklama TEXT,
    IN p_fiyat DECIMAL(12,2),
    IN p_durum_tipi VARCHAR(20),
    IN p_sehir VARCHAR(80),
    IN p_iletisim_tip VARCHAR(20)
)
BEGIN
    INSERT INTO ilanlar (kullanici_id, kategori_id, baslik, aciklama, fiyat,
                         durum_tipi, sehir, iletisim_tip, onay_durum, aktif)
    VALUES (p_kullanici_id, p_kategori_id, p_baslik, p_aciklama, p_fiyat,
            IFNULL(p_durum_tipi,'ikinci_el'), p_sehir,
            IFNULL(p_iletisim_tip,'mesaj'), 'beklemede', 1);
    SELECT LAST_INSERT_ID() AS id;
END $$

DROP PROCEDURE IF EXISTS sp_Ilan_Resim_Ekle $$
CREATE PROCEDURE sp_Ilan_Resim_Ekle(IN p_ilan_id INT, IN p_yol VARCHAR(255), IN p_sira INT)
BEGIN
    INSERT INTO ilan_resimleri (ilan_id, dosya_yolu, sira) VALUES (p_ilan_id, p_yol, IFNULL(p_sira,0));
    SELECT LAST_INSERT_ID() AS id;
END $$

DROP PROCEDURE IF EXISTS sp_Ilan_Listele $$
CREATE PROCEDURE sp_Ilan_Listele(
    IN p_arama VARCHAR(180),
    IN p_kategori INT,
    IN p_sehir VARCHAR(80),
    IN p_min_fiyat DECIMAL(12,2),
    IN p_max_fiyat DECIMAL(12,2),
    IN p_sirala VARCHAR(20),
    IN p_limit INT,
    IN p_offset INT
)
BEGIN
    SET @sql = CONCAT(
        'SELECT i.id, i.baslik, i.fiyat, i.para_birim, i.sehir, i.durum_tipi, ',
        '       i.olusturma_tarih, i.goruntulenme, ',
        '       k.ad AS kategori_ad, ',
        '       CONCAT(u.ad, '' '', u.soyad) AS satici_ad, u.id AS satici_id, ',
        '       (SELECT dosya_yolu FROM ilan_resimleri r WHERE r.ilan_id = i.id ORDER BY r.sira LIMIT 1) AS kapak ',
        'FROM ilanlar i ',
        'INNER JOIN kategoriler k ON k.id = i.kategori_id ',
        'INNER JOIN kullanicilar u ON u.id = i.kullanici_id ',
        'WHERE i.aktif = 1 AND i.satildi = 0 AND i.onay_durum = ''onaylandi'' '
    );

    IF p_arama IS NOT NULL AND p_arama <> '' THEN
        SET @sql = CONCAT(@sql, ' AND (i.baslik LIKE ''%',REPLACE(p_arama,'''',''''''),'%'' OR i.aciklama LIKE ''%',REPLACE(p_arama,'''',''''''),'%'')');
    END IF;
    IF p_kategori IS NOT NULL AND p_kategori > 0 THEN
        SET @sql = CONCAT(@sql, ' AND i.kategori_id = ', p_kategori);
    END IF;
    IF p_sehir IS NOT NULL AND p_sehir <> '' THEN
        SET @sql = CONCAT(@sql, ' AND i.sehir = ''', REPLACE(p_sehir,'''',''''''), '''');
    END IF;
    IF p_min_fiyat IS NOT NULL THEN
        SET @sql = CONCAT(@sql, ' AND i.fiyat >= ', p_min_fiyat);
    END IF;
    IF p_max_fiyat IS NOT NULL AND p_max_fiyat > 0 THEN
        SET @sql = CONCAT(@sql, ' AND i.fiyat <= ', p_max_fiyat);
    END IF;

    IF p_sirala = 'fiyat_artan' THEN
        SET @sql = CONCAT(@sql, ' ORDER BY i.fiyat ASC');
    ELSEIF p_sirala = 'fiyat_azalan' THEN
        SET @sql = CONCAT(@sql, ' ORDER BY i.fiyat DESC');
    ELSEIF p_sirala = 'populer' THEN
        SET @sql = CONCAT(@sql, ' ORDER BY i.goruntulenme DESC');
    ELSE
        SET @sql = CONCAT(@sql, ' ORDER BY i.olusturma_tarih DESC');
    END IF;

    SET @sql = CONCAT(@sql, ' LIMIT ', IFNULL(p_limit,20), ' OFFSET ', IFNULL(p_offset,0));

    PREPARE stmt FROM @sql;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;
END $$

DROP PROCEDURE IF EXISTS sp_Ilan_Detay $$
CREATE PROCEDURE sp_Ilan_Detay(IN p_id INT)
BEGIN
    UPDATE ilanlar SET goruntulenme = goruntulenme + 1 WHERE id = p_id;

    SELECT i.id, i.baslik, i.aciklama, i.fiyat, i.para_birim, i.durum_tipi,
           i.sehir, i.iletisim_tip, i.goruntulenme, i.olusturma_tarih,
           i.onay_durum, i.aktif, i.satildi,
           k.id AS kategori_id, k.ad AS kategori_ad, k.slug AS kategori_slug,
           u.id AS satici_id, CONCAT(u.ad,' ',u.soyad) AS satici_ad,
           u.telefon AS satici_telefon, u.eposta AS satici_eposta,
           uni.ad AS satici_universite, u.bolum AS satici_bolum, u.rol AS satici_rol
    FROM ilanlar i
    INNER JOIN kategoriler k ON k.id = i.kategori_id
    INNER JOIN kullanicilar u ON u.id = i.kullanici_id
    LEFT JOIN universiteler uni ON uni.id = u.universite_id
    WHERE i.id = p_id;
END $$

DROP PROCEDURE IF EXISTS sp_Ilan_Resimleri $$
CREATE PROCEDURE sp_Ilan_Resimleri(IN p_ilan_id INT)
BEGIN
    SELECT id, dosya_yolu, sira FROM ilan_resimleri
    WHERE ilan_id = p_ilan_id ORDER BY sira ASC, id ASC;
END $$

DROP PROCEDURE IF EXISTS sp_Ilan_Guncelle $$
CREATE PROCEDURE sp_Ilan_Guncelle(
    IN p_id INT, IN p_kullanici_id INT,
    IN p_kategori_id INT, IN p_baslik VARCHAR(180), IN p_aciklama TEXT,
    IN p_fiyat DECIMAL(12,2), IN p_durum_tipi VARCHAR(20),
    IN p_sehir VARCHAR(80), IN p_iletisim_tip VARCHAR(20)
)
BEGIN
    DECLARE v_sahip INT DEFAULT 0;
    SELECT kullanici_id INTO v_sahip FROM ilanlar WHERE id = p_id;
    IF v_sahip <> p_kullanici_id THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Bu ilanı düzenleme yetkiniz yok.';
    END IF;

    UPDATE ilanlar
    SET kategori_id = p_kategori_id, baslik = p_baslik, aciklama = p_aciklama,
        fiyat = p_fiyat, durum_tipi = p_durum_tipi, sehir = p_sehir,
        iletisim_tip = p_iletisim_tip,
        onay_durum = 'beklemede'
    WHERE id = p_id;
    SELECT ROW_COUNT() AS etkilenen;
END $$

DROP PROCEDURE IF EXISTS sp_Ilan_Sil $$
CREATE PROCEDURE sp_Ilan_Sil(IN p_id INT, IN p_kullanici_id INT, IN p_admin_mi TINYINT)
BEGIN
    DECLARE v_sahip INT DEFAULT 0;
    SELECT kullanici_id INTO v_sahip FROM ilanlar WHERE id = p_id;
    IF p_admin_mi = 0 AND v_sahip <> p_kullanici_id THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yetkiniz yok.';
    END IF;
    DELETE FROM ilanlar WHERE id = p_id;
    SELECT ROW_COUNT() AS etkilenen;
END $$

DROP PROCEDURE IF EXISTS sp_Ilan_Onayla $$
CREATE PROCEDURE sp_Ilan_Onayla(IN p_id INT, IN p_durum VARCHAR(20))
BEGIN
    UPDATE ilanlar SET onay_durum = p_durum WHERE id = p_id;
    SELECT ROW_COUNT() AS etkilenen;
END $$

DROP PROCEDURE IF EXISTS sp_Ilan_Satildi $$
CREATE PROCEDURE sp_Ilan_Satildi(IN p_id INT, IN p_kullanici_id INT)
BEGIN
    DECLARE v_sahip INT DEFAULT 0;
    SELECT kullanici_id INTO v_sahip FROM ilanlar WHERE id = p_id;
    IF v_sahip <> p_kullanici_id THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yetkiniz yok.';
    END IF;
    UPDATE ilanlar SET satildi = 1, aktif = 0 WHERE id = p_id;
    SELECT ROW_COUNT() AS etkilenen;
END $$

DROP PROCEDURE IF EXISTS sp_Ilan_KullaniciIlanlari $$
CREATE PROCEDURE sp_Ilan_KullaniciIlanlari(IN p_kullanici_id INT)
BEGIN
    SELECT i.id, i.baslik, i.fiyat, i.para_birim, i.onay_durum, i.aktif, i.satildi,
           i.goruntulenme, i.olusturma_tarih, k.ad AS kategori_ad,
           (SELECT dosya_yolu FROM ilan_resimleri r WHERE r.ilan_id = i.id ORDER BY r.sira LIMIT 1) AS kapak
    FROM ilanlar i
    INNER JOIN kategoriler k ON k.id = i.kategori_id
    WHERE i.kullanici_id = p_kullanici_id
    ORDER BY i.olusturma_tarih DESC;
END $$

DROP PROCEDURE IF EXISTS sp_Ilan_OnayBekleyenler $$
CREATE PROCEDURE sp_Ilan_OnayBekleyenler()
BEGIN
    SELECT i.id, i.baslik, i.fiyat, i.olusturma_tarih, i.aciklama,
           k.ad AS kategori_ad, CONCAT(u.ad,' ',u.soyad) AS satici_ad, u.eposta,
           (SELECT dosya_yolu FROM ilan_resimleri r WHERE r.ilan_id = i.id ORDER BY r.sira LIMIT 1) AS kapak
    FROM ilanlar i
    INNER JOIN kategoriler k ON k.id = i.kategori_id
    INNER JOIN kullanicilar u ON u.id = i.kullanici_id
    WHERE i.onay_durum = 'beklemede'
    ORDER BY i.olusturma_tarih ASC;
END $$

DROP PROCEDURE IF EXISTS sp_Ilan_AdminListele $$
CREATE PROCEDURE sp_Ilan_AdminListele(
    IN p_arama VARCHAR(180),
    IN p_onay VARCHAR(20),
    IN p_limit INT, IN p_offset INT
)
BEGIN
    SELECT i.id, i.baslik, i.fiyat, i.onay_durum, i.aktif, i.satildi,
           i.olusturma_tarih, k.ad AS kategori_ad,
           CONCAT(u.ad,' ',u.soyad) AS satici_ad
    FROM ilanlar i
    INNER JOIN kategoriler k ON k.id = i.kategori_id
    INNER JOIN kullanicilar u ON u.id = i.kullanici_id
    WHERE (p_arama IS NULL OR p_arama = '' OR i.baslik LIKE CONCAT('%',p_arama,'%'))
      AND (p_onay IS NULL OR p_onay = '' OR i.onay_durum = p_onay)
    ORDER BY i.olusturma_tarih DESC
    LIMIT p_limit OFFSET p_offset;
END $$


DROP PROCEDURE IF EXISTS sp_Mesaj_Gonder $$
CREATE PROCEDURE sp_Mesaj_Gonder(IN p_gonderen INT, IN p_alici INT, IN p_ilan INT, IN p_icerik TEXT)
BEGIN
    IF p_gonderen = p_alici THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kendinize mesaj gönderemezsiniz.';
    END IF;
    INSERT INTO mesajlar (gonderen_id, alici_id, ilan_id, icerik)
    VALUES (p_gonderen, p_alici, NULLIF(p_ilan,0), p_icerik);
    SELECT LAST_INSERT_ID() AS id;
END $$

DROP PROCEDURE IF EXISTS sp_Mesaj_Konusmalar $$
CREATE PROCEDURE sp_Mesaj_Konusmalar(IN p_kullanici INT)
BEGIN
    SELECT t.diger_id, k.ad, k.soyad, k.avatar,
           (SELECT m2.icerik FROM mesajlar m2
              WHERE (m2.gonderen_id = p_kullanici AND m2.alici_id = t.diger_id)
                 OR (m2.alici_id = p_kullanici AND m2.gonderen_id = t.diger_id)
              ORDER BY m2.tarih DESC LIMIT 1) AS son_mesaj,
           (SELECT m2.tarih FROM mesajlar m2
              WHERE (m2.gonderen_id = p_kullanici AND m2.alici_id = t.diger_id)
                 OR (m2.alici_id = p_kullanici AND m2.gonderen_id = t.diger_id)
              ORDER BY m2.tarih DESC LIMIT 1) AS son_tarih,
           (SELECT COUNT(*) FROM mesajlar m3
              WHERE m3.alici_id = p_kullanici AND m3.gonderen_id = t.diger_id AND m3.okundu = 0) AS okunmamis
    FROM (
        SELECT DISTINCT CASE WHEN gonderen_id = p_kullanici THEN alici_id ELSE gonderen_id END AS diger_id
        FROM mesajlar
        WHERE gonderen_id = p_kullanici OR alici_id = p_kullanici
    ) t
    INNER JOIN kullanicilar k ON k.id = t.diger_id
    ORDER BY son_tarih DESC;
END $$

DROP PROCEDURE IF EXISTS sp_Mesaj_Konusma $$
CREATE PROCEDURE sp_Mesaj_Konusma(IN p_ben INT, IN p_diger INT)
BEGIN
    UPDATE mesajlar SET okundu = 1
    WHERE alici_id = p_ben AND gonderen_id = p_diger AND okundu = 0;

    SELECT m.id, m.gonderen_id, m.alici_id, m.icerik, m.tarih, m.ilan_id,
           i.baslik AS ilan_baslik
    FROM mesajlar m
    LEFT JOIN ilanlar i ON i.id = m.ilan_id
    WHERE (m.gonderen_id = p_ben AND m.alici_id = p_diger)
       OR (m.gonderen_id = p_diger AND m.alici_id = p_ben)
    ORDER BY m.tarih ASC;
END $$

DROP PROCEDURE IF EXISTS sp_Mesaj_OkunmamisSayisi $$
CREATE PROCEDURE sp_Mesaj_OkunmamisSayisi(IN p_kullanici INT)
BEGIN
    SELECT COUNT(*) AS sayi FROM mesajlar
    WHERE alici_id = p_kullanici AND okundu = 0;
END $$


DROP PROCEDURE IF EXISTS sp_Favori_Toggle $$
CREATE PROCEDURE sp_Favori_Toggle(IN p_kullanici INT, IN p_ilan INT)
BEGIN
    DECLARE v_var INT DEFAULT 0;
    SELECT COUNT(*) INTO v_var FROM favoriler WHERE kullanici_id = p_kullanici AND ilan_id = p_ilan;
    IF v_var > 0 THEN
        DELETE FROM favoriler WHERE kullanici_id = p_kullanici AND ilan_id = p_ilan;
        SELECT 'silindi' AS sonuc;
    ELSE
        INSERT INTO favoriler (kullanici_id, ilan_id) VALUES (p_kullanici, p_ilan);
        SELECT 'eklendi' AS sonuc;
    END IF;
END $$

DROP PROCEDURE IF EXISTS sp_Favori_Listele $$
CREATE PROCEDURE sp_Favori_Listele(IN p_kullanici INT)
BEGIN
    SELECT i.id, i.baslik, i.fiyat, i.para_birim, i.sehir, i.durum_tipi,
           k.ad AS kategori_ad,
           (SELECT dosya_yolu FROM ilan_resimleri r WHERE r.ilan_id = i.id ORDER BY r.sira LIMIT 1) AS kapak,
           f.tarih AS favori_tarih
    FROM favoriler f
    INNER JOIN ilanlar i ON i.id = f.ilan_id
    INNER JOIN kategoriler k ON k.id = i.kategori_id
    WHERE f.kullanici_id = p_kullanici
    ORDER BY f.tarih DESC;
END $$

DROP PROCEDURE IF EXISTS sp_Favori_KontrolEt $$
CREATE PROCEDURE sp_Favori_KontrolEt(IN p_kullanici INT, IN p_ilan INT)
BEGIN
    SELECT COUNT(*) AS var FROM favoriler WHERE kullanici_id = p_kullanici AND ilan_id = p_ilan;
END $$


DROP PROCEDURE IF EXISTS sp_Sikayet_Ekle $$
CREATE PROCEDURE sp_Sikayet_Ekle(IN p_eden INT, IN p_ilan INT, IN p_hedef INT, IN p_sebep VARCHAR(120), IN p_aciklama TEXT)
BEGIN
    INSERT INTO sikayetler (sikayet_eden_id, ilan_id, hedef_kul_id, sebep, aciklama)
    VALUES (p_eden, NULLIF(p_ilan,0), NULLIF(p_hedef,0), p_sebep, p_aciklama);
    SELECT LAST_INSERT_ID() AS id;
END $$

DROP PROCEDURE IF EXISTS sp_Sikayet_Listele $$
CREATE PROCEDURE sp_Sikayet_Listele(IN p_durum VARCHAR(20))
BEGIN
    SELECT s.id, s.sebep, s.aciklama, s.durum, s.tarih, s.cozum_notu,
           CONCAT(e.ad,' ',e.soyad) AS sikayet_eden,
           s.ilan_id, i.baslik AS ilan_baslik,
           s.hedef_kul_id, CONCAT(h.ad,' ',h.soyad) AS hedef_kullanici
    FROM sikayetler s
    INNER JOIN kullanicilar e ON e.id = s.sikayet_eden_id
    LEFT JOIN ilanlar i ON i.id = s.ilan_id
    LEFT JOIN kullanicilar h ON h.id = s.hedef_kul_id
    WHERE (p_durum IS NULL OR p_durum = '' OR s.durum = p_durum)
    ORDER BY s.tarih DESC;
END $$

DROP PROCEDURE IF EXISTS sp_Sikayet_DurumGuncelle $$
CREATE PROCEDURE sp_Sikayet_DurumGuncelle(IN p_id INT, IN p_durum VARCHAR(20), IN p_not TEXT)
BEGIN
    UPDATE sikayetler SET durum = p_durum, cozum_notu = p_not WHERE id = p_id;
    SELECT ROW_COUNT() AS etkilenen;
END $$


DROP PROCEDURE IF EXISTS sp_Bildirim_Ekle $$
CREATE PROCEDURE sp_Bildirim_Ekle(IN p_kul INT, IN p_baslik VARCHAR(160), IN p_icerik TEXT, IN p_link VARCHAR(255))
BEGIN
    INSERT INTO bildirimler (kullanici_id, baslik, icerik, link)
    VALUES (p_kul, p_baslik, p_icerik, p_link);
END $$

DROP PROCEDURE IF EXISTS sp_Bildirim_Listele $$
CREATE PROCEDURE sp_Bildirim_Listele(IN p_kul INT)
BEGIN
    SELECT id, baslik, icerik, link, okundu, tarih
    FROM bildirimler WHERE kullanici_id = p_kul
    ORDER BY tarih DESC LIMIT 30;
END $$

DROP PROCEDURE IF EXISTS sp_Bildirim_TumunuOku $$
CREATE PROCEDURE sp_Bildirim_TumunuOku(IN p_kul INT)
BEGIN
    UPDATE bildirimler SET okundu = 1 WHERE kullanici_id = p_kul AND okundu = 0;
END $$


DROP PROCEDURE IF EXISTS sp_AI_LogEkle $$
CREATE PROCEDURE sp_AI_LogEkle(IN p_kul INT, IN p_soru TEXT, IN p_cevap TEXT, IN p_model VARCHAR(80), IN p_sure INT)
BEGIN
    INSERT INTO ai_sohbet (kullanici_id, soru, cevap, model, sure_ms)
    VALUES (NULLIF(p_kul,0), p_soru, p_cevap, p_model, p_sure);
    SELECT LAST_INSERT_ID() AS id;
END $$

DROP PROCEDURE IF EXISTS sp_AI_Loglar $$
CREATE PROCEDURE sp_AI_Loglar(IN p_limit INT, IN p_offset INT)
BEGIN
    SELECT a.id, a.soru, a.cevap, a.model, a.sure_ms, a.tarih,
           CONCAT(k.ad,' ',k.soyad) AS kullanici_ad
    FROM ai_sohbet a
    LEFT JOIN kullanicilar k ON k.id = a.kullanici_id
    ORDER BY a.tarih DESC
    LIMIT p_limit OFFSET p_offset;
END $$

DROP PROCEDURE IF EXISTS sp_AI_KullaniciGecmis $$
CREATE PROCEDURE sp_AI_KullaniciGecmis(IN p_kul INT, IN p_limit INT)
BEGIN
    SELECT id, soru, cevap, tarih
    FROM ai_sohbet
    WHERE kullanici_id = p_kul
    ORDER BY tarih DESC LIMIT p_limit;
END $$


DROP PROCEDURE IF EXISTS sp_AdminLog_Ekle $$
CREATE PROCEDURE sp_AdminLog_Ekle(IN p_admin INT, IN p_islem VARCHAR(160), IN p_tip VARCHAR(60), IN p_hid INT, IN p_ip VARCHAR(45))
BEGIN
    INSERT INTO admin_log (admin_id, islem, hedef_tip, hedef_id, ip)
    VALUES (p_admin, p_islem, p_tip, p_hid, p_ip);
END $$

DROP PROCEDURE IF EXISTS sp_AdminLog_Listele $$
CREATE PROCEDURE sp_AdminLog_Listele(IN p_limit INT)
BEGIN
    SELECT l.id, l.islem, l.hedef_tip, l.hedef_id, l.ip, l.tarih,
           CONCAT(k.ad,' ',k.soyad) AS admin_ad
    FROM admin_log l INNER JOIN kullanicilar k ON k.id = l.admin_id
    ORDER BY l.tarih DESC LIMIT p_limit;
END $$

DROP PROCEDURE IF EXISTS sp_Dashboard_Ozet $$
CREATE PROCEDURE sp_Dashboard_Ozet()
BEGIN
    SELECT
        (SELECT COUNT(*) FROM kullanicilar WHERE durum='aktif') AS aktif_kullanici,
        (SELECT COUNT(*) FROM kullanicilar WHERE DATE(kayit_tarih) = CURDATE()) AS bugun_kayit,
        (SELECT COUNT(*) FROM ilanlar WHERE onay_durum='onaylandi' AND aktif=1 AND satildi=0) AS aktif_ilan,
        (SELECT COUNT(*) FROM ilanlar WHERE onay_durum='beklemede') AS bekleyen_ilan,
        (SELECT COUNT(*) FROM ilanlar WHERE satildi=1) AS satilan,
        (SELECT COUNT(*) FROM sikayetler WHERE durum IN ('yeni','inceleniyor')) AS acik_sikayet,
        (SELECT COUNT(*) FROM mesajlar WHERE DATE(tarih) = CURDATE()) AS bugun_mesaj,
        (SELECT COUNT(*) FROM ai_sohbet WHERE DATE(tarih) = CURDATE()) AS bugun_ai;
END $$

DROP PROCEDURE IF EXISTS sp_Dashboard_KayitTrendi $$
CREATE PROCEDURE sp_Dashboard_KayitTrendi()
BEGIN
    SELECT DATE(kayit_tarih) AS gun, COUNT(*) AS sayi
    FROM kullanicilar
    WHERE kayit_tarih >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
    GROUP BY DATE(kayit_tarih)
    ORDER BY gun ASC;
END $$

DROP PROCEDURE IF EXISTS sp_Dashboard_KategoriDagilim $$
CREATE PROCEDURE sp_Dashboard_KategoriDagilim()
BEGIN
    SELECT k.ad, COUNT(i.id) AS sayi
    FROM kategoriler k
    LEFT JOIN ilanlar i ON i.kategori_id = k.id AND i.onay_durum='onaylandi'
    GROUP BY k.id, k.ad
    ORDER BY sayi DESC LIMIT 10;
END $$

--Bu kısım ilanla ilgili logları tutar ve bunu ilan sayfasına yansıtır.
--İlan ne zaman yayınlanmış ne kadar izlenmiş hepsi görülür.
DROP FUNCTION IF EXISTS fn_Ilan_GunSayisi $$
CREATE FUNCTION fn_Ilan_GunSayisi(p_ilan_id INT)
RETURNS INT
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_tarih DATETIME;
    DECLARE v_gun INT DEFAULT 0;

    SELECT olusturma_tarih INTO v_tarih
    FROM ilanlar WHERE id = p_ilan_id LIMIT 1;

    IF v_tarih IS NULL THEN
        RETURN -1;
    END IF;

    SET v_gun = DATEDIFF(NOW(), v_tarih);
    RETURN v_gun;
END $$

--kullanıcının yayındaki ilan sayısı ve bilgileri burda gözükür.
DROP FUNCTION IF EXISTS fn_Kullanici_AktifIlanSayisi $$
CREATE FUNCTION fn_Kullanici_AktifIlanSayisi(p_kullanici_id INT)
RETURNS INT
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_sayi INT DEFAULT 0;

    SELECT COUNT(*) INTO v_sayi
    FROM ilanlar
    WHERE kullanici_id = p_kullanici_id
      AND onay_durum   = 'onaylandi'
      AND aktif        = 1
      AND satildi      = 0;

    RETURN v_sayi;
END $$

-- Mesaj için otomatik websiteyi yenileyen ve yeni mesaj gelmişse bildirim atan tetikleyici kod kısmı.

-- Yeni bir mesaj eklendiğinde, alıcıya otomatik olarak bildirim gönderir. Bu sayede kullanıcı mesaj geldiğinde haberdar olur ve bu sayede siteyi sürekli yenilemesine gerek kalmaz.

DROP TRIGGER IF EXISTS trg_Mesaj_BildirimEkle $$
CREATE TRIGGER trg_Mesaj_BildirimEkle
AFTER INSERT ON mesajlar FOR EACH ROW
BEGIN
    DECLARE v_gonderen VARCHAR(180);
    DECLARE v_onizleme VARCHAR(160);

    SELECT CONCAT(ad, ' ', soyad) INTO v_gonderen
    FROM kullanicilar WHERE id = NEW.gonderen_id LIMIT 1;

    SET v_onizleme = CONCAT(LEFT(NEW.icerik, 80),
                            IF(CHAR_LENGTH(NEW.icerik) > 80, '...', ''));

    INSERT INTO bildirimler (kullanici_id, baslik, icerik, link)
    VALUES (
        NEW.alici_id,
        CONCAT(v_gonderen, ' size mesaj gönderdi'),
        v_onizleme,
        CONCAT('/mesajlar.php#k', NEW.gonderen_id)
    );
END $$

-- 2) Yeni bir şikayet eklendiğinde, otomatik olarak admin log tablosuna bu şikayetin kaydını düşürür. Adminler hemen incelemeye başlayabilirler.
DROP TRIGGER IF EXISTS trg_Sikayet_AdminLog $$
CREATE TRIGGER trg_Sikayet_AdminLog
AFTER INSERT ON sikayetler FOR EACH ROW
BEGIN
    DECLARE v_admin INT DEFAULT 0;

    SELECT id INTO v_admin
    FROM kullanicilar WHERE rol = 'admin' AND durum = 'aktif'
    ORDER BY id ASC LIMIT 1;

    IF v_admin > 0 THEN
        INSERT INTO admin_log (admin_id, islem, hedef_tip, hedef_id, ip)
        VALUES (v_admin,
                CONCAT('Yeni şikayet düştü: ', NEW.sebep),
                'şikayet', NEW.id, 'tetikleyici');
    END IF;
END $$

DELIMITER ;

