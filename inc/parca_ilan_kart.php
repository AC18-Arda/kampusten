<?php

$kapak = !empty($i['kapak']) ? UPLOAD_URL . '/' . $i['kapak'] : '';
$durum = $i['durum_tipi'] ?? '';
$durumEtiket = match ($durum) {
    'sifir' => 'Sıfır',
    'az_kullanilmis' => 'Az kullanılmış',
    default => 'İkinci el'
};
?>
<a href="<?= APP_URL ?>/ilan-detay.php?id=<?= (int) $i['id'] ?>" class="text-decoration-none">
    <div class="ilan-card">
        <div class="thumb <?= $kapak ? '' : 'bos' ?>" <?= $kapak ? 'style="background-image:url(\'' . g($kapak) . '\')"' : '' ?>>
            <?php if (!$kapak): ?><i class="bi bi-image"></i><?php endif; ?>
            <span class="rozet-tip"><?= g($durumEtiket) ?></span>
            <?php if (girisli_mi()): ?>
                <button type="button" class="fav-btn" data-ilan="<?= (int) $i['id'] ?>">
                    <i class="bi bi-heart"></i>
                </button>
            <?php endif; ?>
        </div>
        <div class="body">
            <div class="baslik"><?= g($i['baslik']) ?></div>
            <div class="meta my-1">
                <i class="bi bi-tag"></i> <?= g($i['kategori_ad']) ?>
                <?php if (!empty($i['sehir'])): ?>
                    · <i class="bi bi-geo-alt"></i> <?= g($i['sehir']) ?>
                <?php endif; ?>
            </div>
            <div class="fiyat"><?= fiyat_yaz($i['fiyat'], $i['para_birim'] ?? 'TL') ?></div>
        </div>
    </div>
</a>