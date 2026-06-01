<?php
//uygulama yapılandırma kodu

declare(strict_types=1);

if (!function_exists('env_yukle')) {
    function env_yukle(string $dosya): void
    {
        if (!is_readable($dosya)) {
            return;
        }
        $satirlar = file($dosya, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($satirlar as $satir) {
            $satir = trim($satir);
            if ($satir === '' || str_starts_with($satir, '#')) {
                continue;
            }
            if (!str_contains($satir, '=')) {
                continue;
            }
            [$anahtar, $deger] = array_map('trim', explode('=', $satir, 2));
            if ($anahtar === '')
                continue;
            if (strlen($deger) >= 2) {
                $ilk = $deger[0];
                $son = $deger[strlen($deger) - 1];
                if (($ilk === '"' && $son === '"') || ($ilk === "'" && $son === "'")) {
                    $deger = substr($deger, 1, -1);
                }
            }
            if (!array_key_exists($anahtar, $_ENV)) {
                $_ENV[$anahtar] = $deger;
            }
            if (getenv($anahtar) === false) {
                putenv("$anahtar=$deger");
            }
        }
    }
}

if (!function_exists('env')) {
    function env(string $anahtar, mixed $varsayilan = null): mixed
    {
        $deger = $_ENV[$anahtar] ?? getenv($anahtar);
        if ($deger === false || $deger === null || $deger === '') {
            return $varsayilan;
        }
        return $deger;
    }
}

env_yukle(__DIR__ . '/../.env');

// Genel saat
date_default_timezone_set('Europe/Istanbul');
mb_internal_encoding('UTF-8');

// Hata raporlama 
if (env('APP_ENV', 'development') === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

// Uygulama sabitleri
define('APP_NAME', (string) env('APP_NAME', 'Kampusten'));
define('APP_URL', rtrim((string) env('APP_URL', 'http://localhost:8000'), '/'));
define('AI_API_URL', rtrim((string) env('AI_API_URL', 'http://127.0.0.1:8001'), '/'));
define('AI_API_TIMEOUT', (int) env('AI_API_TIMEOUT', 60));
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads');
define('UPLOAD_URL', APP_URL . '/assets/uploads');

if (!is_dir(UPLOAD_DIR)) {
    @mkdir(UPLOAD_DIR, 0775, true);
}
