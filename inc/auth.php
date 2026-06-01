<?php
//oturum açma ile ilgili fonksiyonlar kodu

declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';

function oturum_ac(array $kullanici): void
{
    // Kullanıcı Oturumu önlemi
    session_regenerate_id(true);
    $_SESSION['kullanici'] = [
        'id' => (int) $kullanici['id'],
        'ad' => $kullanici['ad'],
        'soyad' => $kullanici['soyad'],
        'eposta' => $kullanici['eposta'],
        'rol' => $kullanici['rol'],
    ];
    try {
        Db::spCalistir('sp_Kullanici_SonGiris', [(int) $kullanici['id']]);
    } catch (Throwable) {
    }
}

function oturum_kapat(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'] ?? false,
            $params['httponly'] ?? true
        );
    }
    session_destroy();
}

function aktif_kullanici(): ?array
{
    return $_SESSION['kullanici'] ?? null;
}

function aktif_id(): int
{
    return (int) ($_SESSION['kullanici']['id'] ?? 0);
}

function girisli_mi(): bool
{
    return !empty($_SESSION['kullanici']);
}

function admin_mi(): bool
{
    return girisli_mi() && ($_SESSION['kullanici']['rol'] ?? '') === 'admin';
}

function girisli_zorunlu(): void
{
    if (!girisli_mi()) {
        if (istek_ajax()) {
            hata('Bu islem icin giris yapmalisiniz.', 401);
        }
        yonlendir(APP_URL . '/giris.php?donus=' . urlencode($_SERVER['REQUEST_URI'] ?? '/'));
    }
}

function admin_zorunlu(): void
{
    if (!admin_mi()) {
        if (istek_ajax()) {
            hata('Yetkisiz erisim.', 403);
        }
        yonlendir(APP_URL . '/admin/giris.php');
    }
}

function istek_ajax(): bool
{
    if (
        !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
        strtolower((string) $_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
    ) {
        return true;
    }
    $kabul = $_SERVER['HTTP_ACCEPT'] ?? '';
    return str_contains((string) $kabul, 'application/json');
}

//edu.tr doğrulama alanı
function edutr_eposta_mi(string $eposta): bool
{
    if (!filter_var($eposta, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $eposta = strtolower($eposta);
    $parcalar = explode('@', $eposta, 2);
    if (count($parcalar) !== 2)
        return false;
    $alan = $parcalar[1];
    //.edu.tr seklinde olmalı yoksa reddet
    return (bool) preg_match('/(^|\.)edu\.tr$/', $alan);
}

function eposta_domain(string $eposta): string
{
    $p = explode('@', strtolower($eposta), 2);
    return $p[1] ?? '';
}
