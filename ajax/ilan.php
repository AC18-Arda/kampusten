<?php
//buradan kullanıcı ilanını yönetebilir

declare(strict_types=1);

require_once __DIR__ . '/../inc/functions.php';
require_once __DIR__ . '/../inc/csrf.php';
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';

sadece_post();
csrf_dogrula();
girisli_zorunlu();

$eylem = post('eylem', '');
$kid = aktif_id();

switch ($eylem) {

    case 'ekle': {
        $kategori = post_int('kategori_id', 0);
        $baslik = mb_substr((string) post('baslik', ''), 0, 180);
        $aciklama = (string) post('aciklama', '');
        $fiyat = (float) str_replace(',', '.', (string) post('fiyat', '0'));
        $dtipi = (string) post('durum_tipi', 'ikinci_el');
        $sehir = mb_substr((string) post('sehir', ''), 0, 80);
        $iletisim = (string) post('iletisim_tip', 'mesaj');

        if ($kategori <= 0 || $baslik === '' || $aciklama === '' || $fiyat < 0) {
            hata('Eksik veya geçersiz alanlar var.');
        }
        if (mb_strlen($baslik) < 4)
            hata('Başlık çok kısa.');
        if (mb_strlen($aciklama) < 10)
            hata('Açıklama en az 10 karakter olmalı.');
        if (!in_array($dtipi, ['sifir', 'ikinci_el', 'az_kullanilmis'], true))
            $dtipi = 'ikinci_el';
        if (!in_array($iletisim, ['mesaj', 'telefon', 'her_ikisi'], true))
            $iletisim = 'mesaj';

        $sonuc = Db::spTek('sp_Ilan_Ekle', [
            $kid,
            $kategori,
            $baslik,
            $aciklama,
            $fiyat,
            $dtipi,
            $sehir !== '' ? $sehir : null,
            $iletisim,
        ]);
        $ilanId = (int) ($sonuc['id'] ?? 0);
        if ($ilanId <= 0)
            hata('İlan kaydedilemedi.');

        // Resim yukleme (en fazla 6)
        if (!empty($_FILES['resimler']) && is_array($_FILES['resimler']['name'])) {
            $sayi = count($_FILES['resimler']['name']);
            $sayi = min($sayi, 6);
            $izinli = ['image/jpeg', 'image/png', 'image/webp'];
            $sira = 0;
            for ($i = 0; $i < $sayi; $i++) {
                if ($_FILES['resimler']['error'][$i] !== UPLOAD_ERR_OK)
                    continue;
                $tip = mime_content_type($_FILES['resimler']['tmp_name'][$i]) ?: '';
                if (!in_array($tip, $izinli, true))
                    continue;
                if ($_FILES['resimler']['size'][$i] > 5 * 1024 * 1024)
                    continue;
                $ext = match ($tip) {
                    'image/png' => 'png',
                    'image/webp' => 'webp',
                    default => 'jpg',
                };
                $klasor = UPLOAD_DIR . '/ilan_' . $ilanId;
                if (!is_dir($klasor))
                    @mkdir($klasor, 0775, true);
                $dosyaAd = 'r_' . bin2hex(random_bytes(6)) . '.' . $ext;
                $yol = $klasor . '/' . $dosyaAd;
                if (move_uploaded_file($_FILES['resimler']['tmp_name'][$i], $yol)) {
                    $rel = 'ilan_' . $ilanId . '/' . $dosyaAd;
                    Db::spCalistir('sp_Ilan_Resim_Ekle', [$ilanId, $rel, $sira++]);
                }
            }
        }

        basari(['id' => $ilanId], 'İlan oluşturuldu. Yönetici onayından sonra yayınlanacak.');
        break;
    }

    case 'guncelle': {
        $id = post_int('id', 0);
        $kategori = post_int('kategori_id', 0);
        $baslik = mb_substr((string) post('baslik', ''), 0, 180);
        $aciklama = (string) post('aciklama', '');
        $fiyat = (float) str_replace(',', '.', (string) post('fiyat', '0'));
        $dtipi = (string) post('durum_tipi', 'ikinci_el');
        $sehir = mb_substr((string) post('sehir', ''), 0, 80);
        $iletisim = (string) post('iletisim_tip', 'mesaj');

        if ($id <= 0 || $kategori <= 0 || $baslik === '' || $aciklama === '') {
            hata('Eksik alan.');
        }

        try {
            Db::spCalistir('sp_Ilan_Guncelle', [
                $id,
                $kid,
                $kategori,
                $baslik,
                $aciklama,
                $fiyat,
                $dtipi,
                $sehir !== '' ? $sehir : null,
                $iletisim,
            ]);
        } catch (PDOException $e) {
            hata($e->getMessage(), 403);
        }
        basari(null, 'İlan güncellendi. Yeniden onay sürecine alındı.');
        break;
    }

    case 'sil': {
        $id = post_int('id', 0);
        if ($id <= 0)
            hata('Geçersiz id.');
        try {
            Db::spCalistir('sp_Ilan_Sil', [$id, $kid, admin_mi() ? 1 : 0]);
        } catch (PDOException $e) {
            hata($e->getMessage(), 403);
        }
        basari(null, 'İlan silindi.');
        break;
    }

    case 'satildi': {
        $id = post_int('id', 0);
        if ($id <= 0)
            hata('Geçersiz id.');
        try {
            Db::spCalistir('sp_Ilan_Satildi', [$id, $kid]);
        } catch (PDOException $e) {
            hata($e->getMessage(), 403);
        }
        basari(null, 'İlan satıldı olarak işaretlendi.');
        break;
    }

    default:
        hata('Geçersiz eylem.');
}
