<?php
//burası admin panelinin başlığı
require_once __DIR__ . '/../../inc/functions.php';
require_once __DIR__ . '/../../inc/csrf.php';
require_once __DIR__ . '/../../inc/auth.php';
require_once __DIR__ . '/../../inc/db.php';

admin_zorunlu();
$sayfaBaslik = $sayfaBaslik ?? 'Yonetim';
$aktifMenu = $aktifMenu ?? '';
?>
<!DOCTYPE html>
<html lang="tr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= g($sayfaBaslik) ?> · Kampüsten Yönetim</title>
    <link href="<?= APP_URL ?>/assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= APP_URL ?>/assets/css/custom.css?v=<?= time() ?>" rel="stylesheet">
    <meta name="csrf-token" content="<?= g(csrf_token()) ?>">
    <script src="<?= APP_URL ?>/assets/js/jquery-3.6.0.min.js"></script>
    <script src="<?= APP_URL ?>/assets/js/bootstrap.bundle.min.js"></script>
    <script src="<?= APP_URL ?>/assets/js/custom.js"></script>
</head>

<body>
    <div class="admin-shell">
        <aside class="admin-side">
            <div class="brand"><i class="bi bi-shield-lock"></i> Kampüsten · Yönetim</div>
            <a href="<?= APP_URL ?>/admin/" class="<?= $aktifMenu === 'dashboard' ? 'aktif' : '' ?>">
                <i class="bi bi-speedometer2"></i> Genel bakış
            </a>
            <a href="<?= APP_URL ?>/admin/ilanlar.php" class="<?= $aktifMenu === 'ilan' ? 'aktif' : '' ?>">
                <i class="bi bi-list-ul"></i> İlanlar
            </a>
            <a href="<?= APP_URL ?>/admin/kullanicilar.php" class="<?= $aktifMenu === 'kullanici' ? 'aktif' : '' ?>">
                <i class="bi bi-people"></i> Kullanıcılar
            </a>
            <a href="<?= APP_URL ?>/admin/kategoriler.php" class="<?= $aktifMenu === 'kategori' ? 'aktif' : '' ?>">
                <i class="bi bi-tags"></i> Kategoriler
            </a>
            <a href="<?= APP_URL ?>/admin/sikayetler.php" class="<?= $aktifMenu === 'sikayet' ? 'aktif' : '' ?>">
                <i class="bi bi-flag"></i> Şikayetler
            </a>
            <a href="<?= APP_URL ?>/admin/ai-loglar.php" class="<?= $aktifMenu === 'ai' ? 'aktif' : '' ?>">
                <i class="bi bi-stars"></i> AI Logları
            </a>
            <a href="<?= APP_URL ?>/admin/loglar.php" class="<?= $aktifMenu === 'log' ? 'aktif' : '' ?>">
                <i class="bi bi-journal-text"></i> Admin Logları
            </a>
            <hr>
            <a href="<?= APP_URL ?>/" target="_blank"><i class="bi bi-box-arrow-up-right"></i> Siteyi aç</a>
            <a href="<?= APP_URL ?>/cikis.php"><i class="bi bi-box-arrow-right"></i> Çıkış</a>
        </aside>

        <main class="admin-main">
            <div class="admin-topbar">
                <h1 class="h4 mb-0"><?= g($sayfaBaslik) ?></h1>
                <div class="text-muted small">
                    <i class="bi bi-person-circle"></i>
                    <?= g(($_SESSION['kullanici']['ad'] ?? '') . ' ' . ($_SESSION['kullanici']['soyad'] ?? '')) ?>
                </div>
            </div>
            <?php $_flash = flash_oku();
            foreach ($_flash as $f): ?>
                <div class="alert alert-<?= g($f['tip']) ?> alert-dismissible fade show"><?= g($f['mesaj']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endforeach; ?>