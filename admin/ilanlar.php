<?php
$sayfaBaslik = 'İlan yönetimi';
$aktifMenu = 'ilan';
require __DIR__ . '/inc/layout_baslik.php';
//Bu da ilan yönetim sekmesi
$onay = getp('onay', '');
$arama = getp('q', '');
$sayfa = max(1, get_int('sayfa', 1));
$limit = 25;
$offset = ($sayfa - 1) * $limit;

$ilanlar = Db::spListe('sp_Ilan_AdminListele', [
    $arama !== '' ? $arama : null,
    $onay !== '' ? $onay : null,
    $limit,
    $offset,
]);
$bekleyen = Db::spListe('sp_Ilan_OnayBekleyenler');
?>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link <?= !$onay ? 'active' : '' ?>" href="?">Tümü</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $onay === 'beklemede' ? 'active' : '' ?>" href="?onay=beklemede">
            Onay bekleyenler <span class="badge bg-soft-warning ms-1"><?= count($bekleyen) ?></span>
        </a>
    </li>
    <li class="nav-item"><a class="nav-link <?= $onay === 'onaylandi' ? 'active' : '' ?>"
            href="?onay=onaylandi">Yayında</a></li>
    <li class="nav-item"><a class="nav-link <?= $onay === 'reddedildi' ? 'active' : '' ?>"
            href="?onay=reddedildi">Reddedilen</a></li>
</ul>

<form class="d-flex mb-3" method="get">
    <?php if ($onay): ?><input type="hidden" name="onay" value="<?= g($onay) ?>"><?php endif; ?>
    <input type="text" name="q" value="<?= g($arama) ?>" class="form-control me-2" placeholder="Başlığa göre ara">
    <button class="btn btn-primary">Ara</button>
</form>

<div class="k-card p-0">
    <table class="table mb-0 align-middle">
        <thead>
            <tr>
                <th>ID</th>
                <th>Başlık</th>
                <th>Kategori</th>
                <th>Satıcı</th>
                <th>Fiyat</th>
                <th>Durum</th>
                <th>Tarih</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$ilanlar): ?>
                <tr>
                    <td colspan="8" class="text-center text-muted py-4">Sonuç yok.</td>
                </tr>
            <?php endif; ?>
            <?php foreach ($ilanlar as $i):
                $renk = match ($i['onay_durum']) {
                    'onaylandi' => ['bg-soft-success', 'Yayında'],
                    'reddedildi' => ['bg-soft-danger', 'Reddedildi'],
                    default => ['bg-soft-warning', 'Beklemede'],
                };
                ?>
                <tr>
                    <td class="text-muted small">#<?= (int) $i['id'] ?></td>
                    <td><a href="<?= APP_URL ?>/ilan-detay.php?id=<?= (int) $i['id'] ?>" target="_blank" class="text-dark">
                            <?= g($i['baslik']) ?></a></td>
                    <td class="small"><?= g($i['kategori_ad']) ?></td>
                    <td class="small"><?= g($i['satici_ad']) ?></td>
                    <td><?= fiyat_yaz($i['fiyat']) ?></td>
                    <td>
                        <span class="badge <?= $renk[0] ?>"><?= $renk[1] ?></span>
                        <?php if ((int) $i['satildi']): ?><span class="badge bg-soft-info">Satıldı</span><?php endif; ?>
                    </td>
                    <td class="small text-muted"><?= g(date('d.m.Y', strtotime($i['olusturma_tarih']))) ?></td>
                    <td class="text-end">
                        <?php if ($i['onay_durum'] === 'beklemede'): ?>
                            <button class="btn btn-sm btn-success btn-onay" data-id="<?= (int) $i['id'] ?>" data-dur="onaylandi">
                                <i class="bi bi-check2"></i> Onayla
                            </button>
                            <button class="btn btn-sm btn-outline-danger btn-onay" data-id="<?= (int) $i['id'] ?>"
                                data-dur="reddedildi">
                                <i class="bi bi-x"></i> Reddet
                            </button>
                        <?php else: ?>
                            <button class="btn btn-sm btn-outline-danger btn-sil" data-id="<?= (int) $i['id'] ?>"
                                data-onayla="Bu ilani silmek istediginize emin misiniz?">
                                <i class="bi bi-trash"></i>
                            </button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<nav class="mt-3">
    <ul class="pagination">
        <?php if ($sayfa > 1): ?>
            <li class="page-item"><a class="page-link"
                    href="?<?= http_build_query(array_merge($_GET, ['sayfa' => $sayfa - 1])) ?>">Önceki</a></li>
        <?php endif; ?>
        <li class="page-item active"><span class="page-link"><?= $sayfa ?></span></li>
        <?php if (count($ilanlar) >= $limit): ?>
            <li class="page-item"><a class="page-link"
                    href="?<?= http_build_query(array_merge($_GET, ['sayfa' => $sayfa + 1])) ?>">Sonraki</a></li>
        <?php endif; ?>
    </ul>
</nav>

<script>
    const CSRF = $('meta[name=csrf-token]').attr('content');
    $(document).on('click', '.btn-onay', function () {
        const id = $(this).data('id'), dur = $(this).data('dur');
        $.post('<?= APP_URL ?>/ajax/admin.php', { eylem: 'ilan-onay', id, durum: dur, _token: CSRF })
            .done(r => { toast(r.message, r.status === 'success' ? 'success' : 'error'); if (r.status === 'success') setTimeout(() => location.reload(), 400); });
    });
    $(document).on('click', '.btn-sil', function () {
        const id = $(this).data('id');
        $.post('<?= APP_URL ?>/ajax/ilan.php', { eylem: 'sil', id, _token: CSRF })
            .done(r => { toast(r.message, r.status === 'success' ? 'success' : 'error'); if (r.status === 'success') setTimeout(() => location.reload(), 400); });
    });
</script>

<?php require __DIR__ . '/inc/layout_son.php'; ?>