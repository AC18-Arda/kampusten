<?php
//Burada doğrulama yapılır

declare(strict_types=1);

require_once __DIR__ . '/../inc/functions.php';
require_once __DIR__ . '/../inc/csrf.php';
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';

sadece_post();
csrf_dogrula();

$eylem = post('eylem', '');

switch ($eylem) {

    // kayıt yeri
    case 'kayit': {
        $ad = mb_substr((string) post('ad', ''), 0, 80);
        $soyad = mb_substr((string) post('soyad', ''), 0, 80);
        $eposta = strtolower((string) post('eposta', ''));
        $sifre = (string) post('sifre', '');
        $sifre2 = (string) post('sifre2', '');
        $telefon = (string) post('telefon', '');
        $bolum = (string) post('bolum', '');
        $rol = (string) post('rol', 'ogrenci');

        if ($ad === '' || $soyad === '' || $eposta === '' || $sifre === '') {
            hata('Lütfen zorunlu alanları doldurun.');
        }
        if (mb_strlen($ad) < 2 || mb_strlen($soyad) < 2) {
            hata('Ad ve soyad en az 2 karakter olmalıdır.');
        }
        if (!edutr_eposta_mi($eposta)) {
            hata('Yalnızca .edu.tr uzantılı e-posta ile kayıt olabilirsiniz.');
        }
        if (strlen($sifre) < 8) {
            hata('Şifre en az 8 karakter olmalıdır.');
        }
        if (!preg_match('/[A-Za-z]/', $sifre) || !preg_match('/[0-9]/', $sifre)) {
            hata('Şifreniz hem harf hem rakam içermelidir.');
        }
        if ($sifre !== $sifre2) {
            hata('Şifreler eşleşmiyor.');
        }
        if (!in_array($rol, ['ogrenci', 'akademisyen'], true)) {
            $rol = 'ogrenci';
        }
        if ($telefon !== '' && !preg_match('/^[0-9 +()-]{7,20}$/', $telefon)) {
            hata('Telefon numarası geçersiz.');
        }

        // Üniversite eşleştirme sistemi
        $domain = eposta_domain($eposta);
        $univ = Db::spTek('sp_Universite_DomaindenBul', [$domain]);
        if (!$univ) {
            // mail adresinde hata varsa düzeltir
            $parcalar = explode('.', $domain);
            while (count($parcalar) > 3) {
                array_shift($parcalar);
                $deneme = implode('.', $parcalar);
                $univ = Db::spTek('sp_Universite_DomaindenBul', [$deneme]);
                if ($univ)
                    break;
            }
        }
        // Tanımlı değilse üniversitenin geçici olarak kayıt etmesine izin ver.
        $univId = $univ ? (int) $univ['id'] : null;

        try {
            $sonuc = Db::spTek('sp_Kullanici_Kayit', [
                $ad,
                $soyad,
                $eposta,
                password_hash($sifre, PASSWORD_BCRYPT),
                $telefon !== '' ? $telefon : null,
                $univId,
                $bolum !== '' ? $bolum : null,
                $rol,
            ]);
        } catch (PDOException $e) {
            $msg = $e->getMessage();
            if (str_contains($msg, 'zaten kayitli')) {
                hata('Bu e-posta zaten kayıtlı. Giriş yapmayı deneyin.');
            }
            hata('Kayıt sırasında bir hata oluştu.');
        }

        $kul = Db::spTek('sp_Kullanici_GirisBilgi', [$eposta]);
        if ($kul)
            oturum_ac($kul);

        basari(['id' => (int) ($sonuc['id'] ?? 0)], "Hoş geldiniz, {$ad}!");
        break;
    }

    // giriş sekmesi
    case 'giris': {
        $eposta = strtolower((string) post('eposta', ''));
        $sifre = (string) post('sifre', '');

        if ($eposta === '' || $sifre === '') {
            hata('E-posta ve şifre zorunlu.');
        }

        $kul = Db::spTek('sp_Kullanici_GirisBilgi', [$eposta]);
        if (!$kul) {
            // Zamanlama saldırısına karşı yine de hash değerini kontrol et
            password_verify($sifre, '$2y$10$invalidinvalidinvalidinvalidinv.invalidinvalidinvalidinvalidi');
            hata('E-posta veya şifre hatalı.');
        }
        if (!password_verify($sifre, (string) $kul['sifre_hash'])) {
            hata('E-posta veya şifre hatalı.');
        }
        if ($kul['durum'] === 'engelli') {
            hata('Hesabınız engellenmiş. Lütfen yönetimle iletişime geçin.', 403);
        }
        if ($kul['durum'] === 'pasif') {
            hata('Hesabınız pasif durumda.', 403);
        }

        oturum_ac($kul);
        basari(['rol' => $kul['rol']], 'Giriş başarılı.');
        break;
    }

    // çıkış
    case 'cikis': {
        oturum_kapat();
        basari(null, 'Çıkış Yapıldı.');
        break;
    }

    default:
        hata('Geçersiz eylem.');
}
