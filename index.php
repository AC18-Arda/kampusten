<?php
require_once __DIR__ . '/inc/functions.php';
require_once __DIR__ . '/inc/csrf.php';
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/db.php';
//burası klasik tanıtım sayfamız
$kategoriler = Db::spListe('sp_Kategori_Listele');
$sonIlanlar = Db::spListe('sp_Ilan_Listele', [null, 0, null, null, null, 'yeni', 8, 0]);
$populer = Db::spListe('sp_Ilan_Listele', [null, 0, null, null, null, 'populer', 4, 0]);
?>
<!DOCTYPE html>
<html lang="tr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kampüsten · Üniversite kampüsleri için alım-satım ağı</title>
    <meta name="description" content="Kampüsten: sadece .edu.tr üyeleri için kampüs içi güvenli alım-satım platformu.">
    <?php require __DIR__ . '/inc/header_imports.php'; ?>
</head>

<body>
    <?php require __DIR__ . '/inc/header.php'; ?>

    <main class="container my-4">
        <section class="hero mb-5">
            <div class="hero-illust"></div>
            <div class="row align-items-center">
                <div class="col-lg-7">
                    <span class="badge bg-soft-info mb-3 px-3 py-2">Sadece .edu.tr üyeleri</span>
                    <h1 class="mb-3">Kampüsünün ikinci el pazarı, <br>tek noktada.</h1>
                    <p class="lead mb-4">
                        Ders kitabından laptopa, hesap makinesinden bisiklete; kampüs içinde
                        güvenli alıcı ve satıcılarla buluş. Sahte ilanları otomatik filtreleyen
                        AI moderasyonu ve kampüs odaklı asistanımız hep yanında.
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="<?= APP_URL ?>/ilanlar.php" class="btn btn-primary px-4 py-2">
                            <i class="bi bi-search"></i> İlanları gez
                        </a>
                        <a href="<?= APP_URL ?>/<?= girisli_mi() ? 'ilan-ekle.php' : 'kayit.php' ?>"
                            class="btn btn-outline-primary px-4 py-2">
                            <i class="bi bi-plus-lg"></i> İlan ver
                        </a>
                        <a href="<?= APP_URL ?>/ai-asistan.php" class="btn btn-link">
                            <i class="bi bi-stars text-warning"></i> AI Asistan'a sor
                        </a>
                    </div>
                </div>
                <div class="col-lg-5 d-none d-lg-block">
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="k-card text-center">
                                <div class="display-6 fw-bold text-primary">10+</div>
                                <div class="text-muted small">Üniversite domaini</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="k-card text-center">
                                <div class="display-6 fw-bold text-primary"><?= count($kategoriler) ?></div>
                                <div class="text-muted small">Kategori</div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="k-card">
                                <div class="d-flex align-items-center gap-3">
                                    <i class="bi bi-shield-check fs-2 text-success"></i>
                                    <div>
                                        <div class="fw-semibold">Doğrulanmış öğrenci & akademisyen ağı</div>
                                        <div class="small text-muted">
                                            Anonim hesap yok. Her üye kayıtlı bir kampüse bağlı.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="mb-5">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0">Kategoriler</h2>
                <a href="<?= APP_URL ?>/ilanlar.php" class="small">Tümünü gör <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($kategoriler as $k): ?>
                    <a class="kat-chip" href="<?= APP_URL ?>/ilanlar.php?kategori=<?= (int) $k['id'] ?>">
                        <i class="bi bi-<?= g($k['ikon'] ?? 'tag') ?>"></i>
                        <?= g($k['ad']) ?>
                        <span class="text-muted small">(<?= (int) $k['ilan_sayi'] ?>)</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="mb-5">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0">Yeni ilanlar</h2>
                <a href="<?= APP_URL ?>/ilanlar.php" class="small">Tümü</a>
            </div>
            <?php if (!$sonIlanlar): ?>
                <div class="bos-durum">
                    <i class="bi bi-inbox"></i>
                    <p class="mt-3 mb-0">Henüz onaylı ilan bulunmuyor.</p>
                </div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($sonIlanlar as $i): ?>
                        <div class="col-6 col-md-4 col-lg-3">
                            <?php require __DIR__ . '/inc/parca_ilan_kart.php'; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <?php if ($populer): ?>
            <section class="mb-5">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 mb-0">Bu hafta popüler</h2>
                </div>
                <div class="row g-3">
                    <?php foreach ($populer as $i): ?>
                        <div class="col-6 col-md-3">
                            <?php require __DIR__ . '/inc/parca_ilan_kart.php'; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <section class="k-card text-center my-5">
            <h3 class="h4 mb-2">Bir şey mi soracaksın?</h3>
            <p class="text-muted mb-3">
                Kampüsten AI Asistanı, ders kitabı önerisinden ilan yazımına kadar
                yardımcı olur. Üniversite dilini bilir.
            </p>
            <a href="<?= APP_URL ?>/ai-asistan.php" class="btn btn-primary">
                <i class="bi bi-stars"></i> Asistana git
            </a>
        </section>
    </main>

    <?php require __DIR__ . '/inc/footer.php'; ?>
    <?php require __DIR__ . '/inc/footer_scripts.php'; ?>
</body>

</html>