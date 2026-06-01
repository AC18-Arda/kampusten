<?php

declare(strict_types=1);
//kullanıcıların hesap işlemlerini yaptığı yer burası
require_once __DIR__ . '/../inc/functions.php';
require_once __DIR__ . '/../inc/csrf.php';
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';

sadece_post();
csrf_dogrula();
admin_zorunlu();

$eylem = post('eylem', '');
$admin = aktif_id();
$ip = istemci_ip();

function adm_log(int $admin, string $islem, string $tip, int $hid, string $ip): void
{
    try {
        Db::spCalistir('sp_AdminLog_Ekle', [$admin, $islem, $tip, $hid, $ip]);
    } catch (Throwable) {
    }
}

switch ($eylem) {

    case 'ilan-onay': {
        $id = post_int('id', 0);
        $durum = (string) post('durum', '');
        if (!in_array($durum, ['onaylandi', 'reddedildi'], true))
            hata('Geçersiz durum.');
        Db::spCalistir('sp_Ilan_Onayla', [$id, $durum]);
        adm_log($admin, 'Ilan ' . $durum, 'ilan', $id, $ip);
        basari(null, $durum === 'onaylandi' ? 'İlan onaylandı.' : 'İlan reddedildi.');
        break;
    }

    case 'kullanici-durum': {
        $id = post_int('id', 0);
        $durum = (string) post('durum', '');
        if (!in_array($durum, ['aktif', 'pasif', 'engelli', 'onay_bekliyor'], true))
            hata('Geçersiz durum.');
        if ($id === $admin)
            hata('Kendi hesabinizin durumunu degistiremezsiniz.');
        Db::spCalistir('sp_Kullanici_DurumGuncelle', [$id, $durum]);
        adm_log($admin, 'Kullanici durum: ' . $durum, 'kullanici', $id, $ip);
        basari(null, 'Durum güncellendi.');
        break;
    }

    case 'kullanici-rol': {
        $id = post_int('id', 0);
        $rol = (string) post('rol', '');
        if (!in_array($rol, ['ogrenci', 'akademisyen', 'admin'], true))
            hata('Geçersiz rol.');
        if ($id === $admin && $rol !== 'admin')
            hata('Kendi admin yetkinizi kaldıramazsınız.');
        Db::spCalistir('sp_Kullanici_RolGuncelle', [$id, $rol]);
        adm_log($admin, 'Rol değiştirildi: ' . $rol, 'kullanici', $id, $ip);
        basari(null, 'Rol güncellendi.');
        break;
    }

    case 'kategori-ekle': {
        $ad = trim((string) post('ad', ''));
        $ikon = trim((string) post('ikon', 'tag'));
        $sira = post_int('sira', 0);
        if ($ad === '')
            hata('Kategori adı zorunlu.');
        $slug = slug_uret($ad);
        try {
            $r = Db::spTek('sp_Kategori_Ekle', [$ad, $slug, $ikon, $sira]);
        } catch (PDOException $e) {
            hata('Bu slug zaten kullaniliyor olabilir.');
        }
        adm_log($admin, 'Kategori eklendi: ' . $ad, 'kategori', (int) ($r['id'] ?? 0), $ip);
        basari(null, 'Kategori eklendi.');
        break;
    }

    case 'kategori-guncelle': {
        $id = post_int('id', 0);
        $ad = trim((string) post('ad', ''));
        $ikon = trim((string) post('ikon', 'tag'));
        $sira = post_int('sira', 0);
        $aktif = post_int('aktif', 1);
        if ($id <= 0 || $ad === '')
            hata('Eksik alan.');
        Db::spCalistir('sp_Kategori_Guncelle', [$id, $ad, $ikon, $sira, $aktif]);
        adm_log($admin, 'Kategori guncellendi: ' . $ad, 'kategori', $id, $ip);
        basari(null, 'Kategori güncellendi.');
        break;
    }

    case 'kategori-sil': {
        $id = post_int('id', 0);
        try {
            Db::spCalistir('sp_Kategori_Sil', [$id]);
        } catch (PDOException $e) {
            hata($e->getMessage(), 409);
        }
        adm_log($admin, 'Kategori silindi', 'kategori', $id, $ip);
        basari(null, 'Kategori silindi.');
        break;
    }

    case 'sikayet-durum': {
        $id = post_int('id', 0);
        $durum = (string) post('durum', '');
        $not = (string) post('not', '');
        if (!in_array($durum, ['yeni', 'inceleniyor', 'sonuclandi', 'reddedildi'], true))
            hata('Geçersiz durum.');
        Db::spCalistir('sp_Sikayet_DurumGuncelle', [$id, $durum, $not !== '' ? $not : null]);
        adm_log($admin, 'Sikayet ' . $durum, 'sikayet', $id, $ip);
        basari(null, 'Şikayet güncellendi.');
        break;
    }

    default:
        hata('Geçersiz eylem.');
}
