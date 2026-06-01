<?php
declare(strict_types=1);
//ilanı favoriye eklemek için bu kod kullanılır.
require_once __DIR__ . '/../inc/functions.php';
require_once __DIR__ . '/../inc/csrf.php';
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';

sadece_post();
csrf_dogrula();
girisli_zorunlu();

$eylem = post('eylem', '');
$kid = aktif_id();

if ($eylem === 'toggle') {
    $ilan = post_int('ilan_id', 0);
    if ($ilan <= 0)
        hata('Geçersiz ilan.');
    $r = Db::spTek('sp_Favori_Toggle', [$kid, $ilan]);
    basari(['sonuc' => $r['sonuc'] ?? 'eklendi']);
}

hata('Geçersiz eylem.');
