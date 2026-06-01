<?php
require_once __DIR__ . '/inc/functions.php';
require_once __DIR__ . '/inc/csrf.php';
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/db.php';
//ana sayfadaki ilan sıralamasının ve görünüşünün kodu
$q = getp('q', '');
$kategori = get_int('kategori', 0);
$sehir = getp('sehir', '');
$minF = getp('min', '');
$maxF = getp('max', '');
$sirala = getp('sirala', 'yeni');
$sayfa = max(1, get_int('sayfa', 1));
$limit = 20;
$offset = ($sayfa - 1) * $limit;

$ilanlar = Db::spListe('sp_Ilan_Listele', [
    $q !== '' ? $q : null,
    $kategori > 0 ? $kategori : 0,
    $sehir !== '' ? $sehir : null,
    $minF !== '' ? (float) $minF : null,
    $maxF !== '' ? (float) $maxF : null,
    $sirala,
    $limit,
    $offset,
]);

$kategoriler = Db::spListe('sp_Kategori_Listele');
?>
<!DOCTYPE html>
<html lang="tr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>İlanlar · Kampüsten</title>
    <?php require __DIR__ . '/inc/header_imports.php'; ?>
</head>

<body>
    <?php require __DIR__ . '/inc/header.php'; ?>

    <main class="container my-4">
        <div class="row g-4">
            <aside class="col-lg-3">
                <form class="k-card" method="get">
                    <h6 class="mb-3">Filtrele</h6>

                    <div class="mb-3">
                        <label class="form-label small">Arama</label>
                        <input type="text" name="q" value="<?= g($q) ?>" class="form-control form-control-sm">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small">Kategori</label>
                        <select name="kategori" class="form-select form-select-sm">
                            <option value="0">— Tümü —</option>
                            <?php foreach ($kategoriler as $k): ?>
                                <option value="<?= (int) $k['id'] ?>" <?= $kategori == $k['id'] ? 'selected' : '' ?>>
                                    <?= g($k['ad']) ?> (<?= (int) $k['ilan_sayi'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small">Şehir</label>
                        <input type="text" name="sehir" value="<?= g($sehir) ?>" class="form-control form-control-sm"
                            placeholder="Örn. Ankara">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small">Fiyat aralığı (TL)</label>
                        <div class="d-flex gap-2">
                            <input type="number" name="min" value="<?= g($minF) ?>" min="0"
                                class="form-control form-control-sm" placeholder="min">
                            <input type="number" name="max" value="<?= g($maxF) ?>" min="0"
                                class="form-control form-control-sm" placeholder="max">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small">Sıralama</label>
                        <select name="sirala" class="form-select form-select-sm">
                            <option value="yeni" <?= $sirala === 'yeni' ? 'selected' : '' ?>>En yeni</option>
                            <option value="fiyat_artan" <?= $sirala === 'fiyat_artan' ? 'selected' : '' ?>>Fiyat: artan
                            </option>
                            <option value="fiyat_azalan" <?= $sirala === 'fiyat_azalan' ? 'selected' : '' ?>>Fiyat: azalan
                            </option>
                            <option value="populer" <?= $sirala === 'populer' ? 'selected' : '' ?>>Popülerlik</option>
                        </select>
                    </div>

                    <button class="btn btn-primary w-100 btn-sm"><i class="bi bi-funnel"></i> Filtrele</button>
                    <a href="<?= APP_URL ?>/ilanlar.php" class="btn btn-link w-100 btn-sm">Temizle</a>
                </form>
            </aside>

            <section class="col-lg-9">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h1 class="h4 mb-0">
                        <?= $q ? 'Arama: <span class="text-primary">' . g($q) . '</span>' : 'Tüm ilanlar' ?>
                    </h1>
                    <span class="text-muted small"><?= count($ilanlar) ?> sonuç</span>
                </div>

                <?php if (!$ilanlar): ?>
                    <div class="bos-durum k-card">
                        <i class="bi bi-search"></i>
                        <p class="mt-3 mb-0">Aramana uygun bir ilan bulunamadı.</p>
                    </div>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($ilanlar as $i): ?>
                            <div class="col-6 col-md-4">
                                <?php require __DIR__ . '/inc/parca_ilan_kart.php'; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if (count($ilanlar) >= $limit): ?>
                        <nav class="mt-4">
                            <ul class="pagination justify-content-center">
                                <?php if ($sayfa > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link"
                                            href="?<?= http_build_query(array_merge($_GET, ['sayfa' => $sayfa - 1])) ?>">Önceki</a>
                                    </li>
                                <?php endif; ?>
                                <li class="page-item active"><span class="page-link"><?= $sayfa ?></span></li>
                                <li class="page-item">
                                    <a class="page-link"
                                        href="?<?= http_build_query(array_merge($_GET, ['sayfa' => $sayfa + 1])) ?>">Sonraki</a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <?php require __DIR__ . '/inc/footer.php'; ?>
    <?php require __DIR__ . '/inc/footer_scripts.php'; ?>
</body>

</html>