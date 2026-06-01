<?php
require_once __DIR__ . '/inc/functions.php';
require_once __DIR__ . '/inc/csrf.php';
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/db.php';

girisli_zorunlu();

$favoriler = Db::spListe('sp_Favori_Listele', [aktif_id()]);
?>
<!DOCTYPE html>
<html lang="tr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Favorilerim · Kampüsten</title>
    <?php require __DIR__ . '/inc/header_imports.php'; ?>
</head>

<body>
    <?php require __DIR__ . '/inc/header.php'; ?>

    <main class="container my-4">
        <h1 class="h4 mb-3">Favorilerim</h1>

        <?php if (!$favoriler): ?>
            <div class="bos-durum k-card">
                <i class="bi bi-heart"></i>
                <p class="mt-3 mb-0">Henüz favori ilanınız bulunmuyor.</p>
                <a href="<?= APP_URL ?>/ilanlar.php" class="btn btn-primary mt-3">İlanlara göz at</a>
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($favoriler as $i): ?>
                    <div class="col-6 col-md-3">
                        <?php require __DIR__ . '/inc/parca_ilan_kart.php'; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <?php require __DIR__ . '/inc/footer.php'; ?>
    <?php require __DIR__ . '/inc/footer_scripts.php'; ?>
    <script>
        // Favori sayfasında favoriler gözüksün diye yazdığımız kod
        $('.fav-btn').addClass('aktif').find('i').removeClass('bi-heart').addClass('bi-heart-fill');
    </script>
</body>

</html>