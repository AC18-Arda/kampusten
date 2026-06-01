<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['_csrf'];
}

function csrf_alani(): string
{
    return '<input type="hidden" name="_token" value="' . g(csrf_token()) . '">';
}


function csrf_dogrula(): void
{
    $beklenen = $_SESSION['_csrf'] ?? null;
    if (!$beklenen) {
        hata('Oturum dogrulanamadi.', 403);
    }

    $gelen = $_POST['_token'] ?? null;
    if (!$gelen) {
        $body = json_body();
        $gelen = $body['_token'] ?? null;
    }
    if (!$gelen) {
        $gelen = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    }

    if (!is_string($gelen) || !hash_equals($beklenen, $gelen)) {
        hata('Guvenlik dogrulamasi basarisiz. Sayfayi yenileyip tekrar deneyin.', 403);
    }
}
