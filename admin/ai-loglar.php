<?php
$sayfaBaslik = 'AI Logları';
$aktifMenu = 'ai';
require __DIR__ . '/inc/layout_baslik.php';
//burası loglar, log panelinde hata olursa buraya bak
$sayfa = max(1, get_int('sayfa', 1));
$limit = 30;
$offset = ($sayfa - 1) * $limit;
$liste = Db::spListe('sp_AI_Loglar', [$limit, $offset]);
?>

<p class="text-muted small">Asistana yapılan son sohbet çağrıları. Modelin verdiği yanıtlar ve süreler kayıt altındadır.
</p>

<?php foreach ($liste as $l): ?>
    <div class="k-card mb-3">
        <div class="d-flex justify-content-between mb-1">
            <strong><i class="bi bi-person"></i> <?= g($l['kullanici_ad'] ?? 'Misafir') ?></strong>
            <small class="text-muted">
                <?= g(date('d.m.Y H:i', strtotime($l['tarih']))) ?> ·
                <i class="bi bi-cpu"></i> <?= g($l['model']) ?> ·
                <i class="bi bi-stopwatch"></i> <?= (int) $l['sure_ms'] ?> ms
            </small>
        </div>
        <p class="mb-2"><strong>S:</strong> <?= nl2br(g($l['soru'])) ?></p>
        <p class="mb-0 small" style="white-space: pre-wrap"><strong>C:</strong> <?= g($l['cevap']) ?></p>
    </div>
<?php endforeach; ?>

<?php if (!$liste): ?>
    <div class="bos-durum k-card"><i class="bi bi-stars"></i>
        <p class="mt-3 mb-0">Henüz çağrı yok.</p>
    </div>
<?php endif; ?>

<nav>
    <ul class="pagination">
        <?php if ($sayfa > 1): ?>
            <li class="page-item"><a class="page-link" href="?sayfa=<?= $sayfa - 1 ?>">Önceki</a></li><?php endif; ?>
        <li class="page-item active"><span class="page-link"><?= $sayfa ?></span></li>
        <?php if (count($liste) >= $limit): ?>
            <li class="page-item"><a class="page-link" href="?sayfa=<?= $sayfa + 1 ?>">Sonraki</a></li><?php endif; ?>
    </ul>
</nav>

<?php require __DIR__ . '/inc/layout_son.php'; ?>