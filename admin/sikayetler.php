<?php
$sayfaBaslik = 'Şikayetler';
$aktifMenu = 'sikayet';
require __DIR__ . '/inc/layout_baslik.php';
//kullanıcı şikayetleri burda birikir
$durum = getp('durum', '');
$liste = Db::spListe('sp_Sikayet_Listele', [$durum]);
?>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link <?= !$durum ? 'active' : '' ?>" href="?">Hepsi</a></li>
    <li class="nav-item"><a class="nav-link <?= $durum === 'yeni' ? 'active' : '' ?>" href="?durum=yeni">Yeni</a></li>
    <li class="nav-item"><a class="nav-link <?= $durum === 'inceleniyor' ? 'active' : '' ?>"
            href="?durum=inceleniyor">İncelenenler</a></li>
    <li class="nav-item"><a class="nav-link <?= $durum === 'sonuclandi' ? 'active' : '' ?>"
            href="?durum=sonuclandi">Sonuçlanan</a></li>
    <li class="nav-item"><a class="nav-link <?= $durum === 'reddedildi' ? 'active' : '' ?>"
            href="?durum=reddedildi">Reddedilen</a></li>
</ul>

<?php if (!$liste): ?>
    <div class="bos-durum k-card"><i class="bi bi-flag"></i>
        <p class="mt-3 mb-0">Şikayet yok.</p>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($liste as $s):
            $rk = match ($s['durum']) {
                'yeni' => 'bg-soft-warning',
                'inceleniyor' => 'bg-soft-info',
                'sonuclandi' => 'bg-soft-success',
                'reddedildi' => 'bg-soft-danger',
                default => 'bg-light',
            };
            ?>
            <div class="col-md-6 col-xl-4">
                <div class="k-card h-100">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="badge <?= $rk ?> text-capitalize"><?= g($s['durum']) ?></span>
                        <small class="text-muted"><?= g(zaman_kisalt($s['tarih'])) ?></small>
                    </div>
                    <h3 class="h6 mb-1"><?= g($s['sebep']) ?></h3>
                    <p class="small text-muted mb-2">
                        <i class="bi bi-person"></i> <?= g($s['sikayet_eden']) ?>
                        <?php if ($s['ilan_baslik']): ?>
                            · <i class="bi bi-tag"></i>
                            <a href="<?= APP_URL ?>/ilan-detay.php?id=<?= (int) $s['ilan_id'] ?>" target="_blank">
                                <?= g($s['ilan_baslik']) ?>
                            </a>
                        <?php endif; ?>
                    </p>
                    <?php if ($s['aciklama']): ?>
                        <p class="small mb-2"><?= nl2br(g($s['aciklama'])) ?></p>
                    <?php endif; ?>
                    <?php if ($s['cozum_notu']): ?>
                        <div class="alert alert-light small mt-2 mb-2 py-2">
                            <strong>Çözüm notu:</strong> <?= g($s['cozum_notu']) ?>
                        </div>
                    <?php endif; ?>
                    <div class="d-flex gap-1">
                        <button class="btn btn-sm btn-outline-info btn-cozum" data-id="<?= (int) $s['id'] ?>"
                            data-d="inceleniyor">İncele</button>
                        <button class="btn btn-sm btn-outline-success btn-cozum" data-id="<?= (int) $s['id'] ?>"
                            data-d="sonuclandi">Sonuçlandır</button>
                        <button class="btn btn-sm btn-outline-danger btn-cozum" data-id="<?= (int) $s['id'] ?>"
                            data-d="reddedildi">Reddet</button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<script>
    $(document).on('click', '.btn-cozum', function () {
        const id = $(this).data('id'), d = $(this).data('d');
        const not = prompt('Cozum notu (opsiyonel):', '');
        $.post('<?= APP_URL ?>/ajax/admin.php', {
            eylem: 'sikayet-durum', id, durum: d, not: not || '',
            _token: $('meta[name=csrf-token]').attr('content')
        }).done(r => { toast(r.message, r.status === 'success' ? 'success' : 'error'); if (r.status === 'success') setTimeout(() => location.reload(), 400); });
    });
</script>

<?php require __DIR__ . '/inc/layout_son.php'; ?>