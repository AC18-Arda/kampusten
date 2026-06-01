<?php
//buradan kullanıcı profili güncellenir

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

    case 'guncelle': {
        $ad = mb_substr((string) post('ad', ''), 0, 80);
        $soyad = mb_substr((string) post('soyad', ''), 0, 80);
        $telefon = (string) post('telefon', '');
        $bolum = (string) post('bolum', '');
        $hakkimda = (string) post('hakkimda', '');

        if ($ad === '' || $soyad === '')
            hata('Ad ve soyad zorunludur.');
        if ($telefon !== '' && !preg_match('/^[0-9 +()-]{7,20}$/', $telefon))
            hata('Telefon geçersiz.');

        Db::spCalistir('sp_Kullanici_Guncelle', [
            $kid,
            $ad,
            $soyad,
            $telefon !== '' ? $telefon : null,
            $bolum !== '' ? $bolum : null,
            $hakkimda !== '' ? $hakkimda : null,
        ]);

        // Oturum bilgilerini yeniliyoruz
        $_SESSION['kullanici']['ad'] = $ad;
        $_SESSION['kullanici']['soyad'] = $soyad;

        basari(null, 'Profil güncellendi.');
        break;
    }

    case 'sifre': {
        $eski = (string) post('eski', '');
        $yeni = (string) post('yeni', '');
        $yeni2 = (string) post('yeni2', '');

        if ($eski === '' || $yeni === '' || $yeni2 === '')
            hata('Tüm alanlar zorunlu.');
        if (strlen($yeni) < 8)
            hata('Yeni şifre en az 8 karakter olmalıdır.');
        if ($yeni !== $yeni2)
            hata('Yeni şifreler eşleşmiyor.');

        $kul = Db::spTek('sp_Kullanici_Getir', [$kid]);
        if (!$kul)
            hata('Kullanıcı bulunamadı.', 404);

        $hash = Db::spTek('sp_Kullanici_GirisBilgi', [$kul['eposta']]);
        if (!$hash || !password_verify($eski, (string) $hash['sifre_hash'])) {
            hata('Mevcut şifre hatalı.');
        }
        Db::spCalistir('sp_Kullanici_SifreGuncelle', [
            $kid,
            password_hash($yeni, PASSWORD_BCRYPT)
        ]);
        basari(null, 'Şifre güncellendi.');
        break;
    }

    default:
        hata('Geçersiz eylem.');
}
