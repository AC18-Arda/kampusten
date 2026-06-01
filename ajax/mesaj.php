<?php
//burası mesaj gönderme paneli

declare(strict_types=1);

require_once __DIR__ . '/../inc/functions.php';
require_once __DIR__ . '/../inc/csrf.php';
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';

girisli_zorunlu();

$eylem = $_REQUEST['eylem'] ?? '';
$kid = aktif_id();

if ($eylem === 'gonder') {
    sadece_post();
    csrf_dogrula();

    $alici = post_int('alici_id', 0);
    $ilan = post_int('ilan_id', 0);
    $icerik = trim((string) post('icerik', ''));

    if ($alici <= 0 || $icerik === '')
        hata('Mesaj içeriği boş olamaz.');
    if (mb_strlen($icerik) > 4000)
        hata('Mesaj çok uzun.');

    try {
        $r = Db::spTek('sp_Mesaj_Gonder', [$kid, $alici, $ilan, $icerik]);
    } catch (PDOException $e) {
        hata($e->getMessage());
    }
    basari(['id' => (int) ($r['id'] ?? 0)], 'Mesaj gönderildi.');
}

if ($eylem === 'konusmalar') {
    $liste = Db::spListe('sp_Mesaj_Konusmalar', [$kid]);
    basari($liste);
}

if ($eylem === 'konusma') {
    $diger = (int) ($_REQUEST['diger_id'] ?? 0);
    if ($diger <= 0)
        hata('Geçersiz konuşma.');
    $liste = Db::spListe('sp_Mesaj_Konusma', [$kid, $diger]);
    basari($liste);
}

if ($eylem === 'okunmamis') {
    $r = Db::spTek('sp_Mesaj_OkunmamisSayisi', [$kid]);
    basari(['sayi' => (int) ($r['sayi'] ?? 0)]);
}

hata('Geçersiz eylem.');
