<?php

declare(strict_types=1);
//burası ai asistanla konuşulan yer. 
require_once __DIR__ . '/../inc/functions.php';
require_once __DIR__ . '/../inc/csrf.php';
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';

sadece_post();
csrf_dogrula();

$kid = aktif_id();

$eylem = post('eylem', '');

if ($eylem === 'sohbet') {
    $soru = trim((string) post('soru', ''));
    if ($soru === '')
        hata('Soru boş olamaz.');
    if (mb_strlen($soru) > 4000)
        hata('Soru cok uzun.');

    $gecmisJson = (string) post('gecmis', '[]');
    $gecmis = json_decode($gecmisJson, true);
    if (!is_array($gecmis))
        $gecmis = [];

    $simdi = time();
    $son = $_SESSION['_ai_son'] ?? 0;
    if ($son && ($simdi - $son) < 2) {
        hata('Çok hızlı soru gönderiyorsunuz, birkaç saniye bekleyin.', 429);
    }
    $_SESSION['_ai_son'] = $simdi;

    $payload = [
        'soru' => $soru,
        'gecmis' => array_values(array_filter($gecmis, fn($m) => is_array($m) && isset($m['rol'], $m['icerik']))),
    ];
    $cevap = ai_istek('/sohbet', $payload);

    try {
        Db::spCalistir('sp_AI_LogEkle', [
            $kid,
            $soru,
            (string) ($cevap['cevap'] ?? ''),
            (string) ($cevap['model'] ?? ''),
            (int) ($cevap['sure_ms'] ?? 0),
        ]);
    } catch (Throwable) {
    }

    basari($cevap);
}

if ($eylem === 'ilan-yardim') {
    girisli_zorunlu();
    $notlar = trim((string) post('notlar', ''));
    $kategori = (string) post('kategori', '');
    if (mb_strlen($notlar) < 5)
        hata('Lütfen birkaç kelime daha yazın.');

    $cevap = ai_istek('/ilan-yardim', [
        'notlar' => $notlar,
        'kategori' => $kategori !== '' ? $kategori : null,
    ]);

    basari($cevap);
}

hata('Geçersiz eylem.');


function ai_istek(string $yol, array $payload): array
{
    $url = AI_API_URL . $yol;
    $body = json_encode($payload, JSON_UNESCAPED_UNICODE);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Accept: application/json',
        ],
        CURLOPT_TIMEOUT => AI_API_TIMEOUT,
        CURLOPT_CONNECTTIMEOUT => 5,
    ]);
    $cevap = curl_exec($ch);
    if ($cevap === false) {
        $err = curl_error($ch);
        curl_close($ch);
        hata('AI servisine erişilemedi: ' . $err, 502);
    }
    $kod = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $json = json_decode((string) $cevap, true);
    if ($kod >= 400 || !is_array($json)) {
        $mesaj = is_array($json) && isset($json['detail']) ? (string) $json['detail'] : 'AI servisi hata döndü.';
        hata($mesaj, 502);
    }
    return $json;
}
