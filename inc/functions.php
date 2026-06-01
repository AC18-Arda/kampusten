<?php
//Yardımcı fonksiyonlar

declare(strict_types=1);

require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'secure' => false,
        'samesite' => 'Lax',
    ]);
    session_name('KAMPUSTEN_SID');
    session_start();
}

//Html çıktısı
function g(?string $metin): string
{
    return htmlspecialchars((string) $metin, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

//Json formatına uygun yanıtla
function json_yanit(string $durum, mixed $data = null, string $mesaj = '', int $kod = 200): never
{
    http_response_code($kod);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode([
        'status' => $durum,
        'data' => $data,
        'message' => $mesaj,
    ], JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    exit;
}

function basari(mixed $data = null, string $mesaj = ''): never
{
    json_yanit('success', $data, $mesaj, 200);
}

function hata(string $mesaj, int $kod = 400, mixed $data = null): never
{
    json_yanit('error', $data, $mesaj, $kod);
}

//isteklerin güvenliği bölümü
function post(string $anahtar, ?string $varsayilan = null): ?string
{
    if (!isset($_POST[$anahtar])) {
        return $varsayilan;
    }
    return trim((string) $_POST[$anahtar]);
}

function getp(string $anahtar, ?string $varsayilan = null): ?string
{
    if (!isset($_GET[$anahtar])) {
        return $varsayilan;
    }
    return trim((string) $_GET[$anahtar]);
}

function post_int(string $anahtar, int $varsayilan = 0): int
{
    if (!isset($_POST[$anahtar]) || $_POST[$anahtar] === '') {
        return $varsayilan;
    }
    return (int) $_POST[$anahtar];
}

function get_int(string $anahtar, int $varsayilan = 0): int
{
    if (!isset($_GET[$anahtar]) || $_GET[$anahtar] === '') {
        return $varsayilan;
    }
    return (int) $_GET[$anahtar];
}

//post isteği harici reddet
function sadece_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        hata('Yalnizca POST istegine izin veriliyor.', 405);
    }
}

//Json isteği
function json_body(): array
{
    $ham = file_get_contents('php://input') ?: '';
    if ($ham === '')
        return [];
    try {
        $decoded = json_decode($ham, true, 8, JSON_THROW_ON_ERROR);
    } catch (Throwable) {
        return [];
    }
    return is_array($decoded) ? $decoded : [];
}

//türkçeye uyumluluk
function slug_uret(string $metin): string
{
    $cevir = [
        'ç' => 'c',
        'Ç' => 'c',
        'ğ' => 'g',
        'Ğ' => 'g',
        'ı' => 'i',
        'İ' => 'i',
        'ö' => 'o',
        'Ö' => 'o',
        'ş' => 's',
        'Ş' => 's',
        'ü' => 'u',
        'Ü' => 'u',
    ];
    $metin = strtr($metin, $cevir);
    $metin = mb_strtolower($metin, 'UTF-8');
    $metin = preg_replace('/[^a-z0-9]+/', '-', $metin) ?? '';
    return trim($metin, '-');
}

//fiyat formatı
function fiyat_yaz(float|int|string $fiyat, string $birim = 'TL'): string
{
    return number_format((float) $fiyat, 2, ',', '.') . ' ' . $birim;
}

//zamanı uyumlu şekilde ayarlama
function zaman_kisalt(string $tarih): string
{
    if ($tarih === '' || $tarih === null)
        return '';
    try {
        $t = new DateTimeImmutable($tarih);
    } catch (Throwable) {
        return $tarih;
    }
    $simdi = new DateTimeImmutable('now');
    $fark = $simdi->getTimestamp() - $t->getTimestamp();
    if ($fark < 60)
        return 'az once';
    if ($fark < 3600)
        return floor($fark / 60) . ' dakika once';
    if ($fark < 86400)
        return floor($fark / 3600) . ' saat once';
    if ($fark < 604800)
        return floor($fark / 86400) . ' gun once';
    return $t->format('d.m.Y');
}

//ip bağlantısı
function istemci_ip(): string
{
    foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $k) {
        if (!empty($_SERVER[$k])) {
            $ip = explode(',', (string) $_SERVER[$k])[0];
            return trim($ip);
        }
    }
    return '0.0.0.0';
}


function yonlendir(string $url): never
{
    header('Location: ' . $url);
    exit;
}

//mesajı oku
function flash_yaz(string $tip, string $mesaj): void
{
    $_SESSION['_flash'][] = ['tip' => $tip, 'mesaj' => $mesaj];
}

function flash_oku(): array
{
    $liste = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $liste;
}
