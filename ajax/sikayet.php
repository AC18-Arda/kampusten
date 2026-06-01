<?php
declare(strict_types=1);
//burası şikayet edince açılan pencerenin kodu
require_once __DIR__ . '/../inc/functions.php';
require_once __DIR__ . '/../inc/csrf.php';
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';

sadece_post();
csrf_dogrula();
girisli_zorunlu();

$eylem = post('eylem', '');
$kid = aktif_id();

if ($eylem === 'ekle') {
    $ilan = post_int('ilan_id', 0);
    $hedef = post_int('hedef_kul_id', 0);
    $sebep = mb_substr((string) post('sebep', ''), 0, 120);
    $aciklama = (string) post('aciklama', '');

    if ($sebep === '')
        hata('Şikayet sebebi gereklidir.');
    if ($ilan <= 0 && $hedef <= 0)
        hata('Hedef belirtilmemiş.');

    Db::spCalistir('sp_Sikayet_Ekle', [$kid, $ilan, $hedef, $sebep, $aciklama !== '' ? $aciklama : null]);
    basari(null, 'Şikayet kaydedildi.');
}

hata('Geçersiz eylem.');
