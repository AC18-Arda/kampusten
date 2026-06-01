<?php
$sayfaBaslik = 'Kullanıcılar';
$aktifMenu = 'kullanici';
require __DIR__ . '/inc/layout_baslik.php';
//burası kullanıcı yönetim paneli
$arama = getp('q', '');
$rol = getp('rol', '');
$durum = getp('durum', '');
$sayfa = max(1, get_int('sayfa', 1));
$limit = 30;
$offset = ($sayfa - 1) * $limit;

$kullar = Db::spListe('sp_Kullanici_Listele', [
    $arama,
    $rol,
    $durum,
    $limit,
    $offset
]);
?>

<form class="row g-2 mb-3" method="get">
    <div class="col-md-5"><input type="text" name="q" value="<?= g($arama) ?>" class="form-control"
            placeholder="Ad, soyad veya e-posta"></div>
    <div class="col-md-2">
        <select name="rol" class="form-select">
            <option value="">Tüm roller</option>
            <option value="ogrenci" <?= $rol === 'ogrenci' ? 'selected' : '' ?>>Öğrenci</option>
            <option value="akademisyen" <?= $rol === 'akademisyen' ? 'selected' : '' ?>>Akademisyen</option>
            <option value="admin" <?= $rol === 'admin' ? 'selected' : '' ?>>Admin</option>
        </select>
    </div>
    <div class="col-md-2">
        <select name="durum" class="form-select">
            <option value="">Tüm durumlar</option>
            <option value="aktif" <?= $durum === 'aktif' ? 'selected' : '' ?>>Aktif</option>
            <option value="pasif" <?= $durum === 'pasif' ? 'selected' : '' ?>>Pasif</option>
            <option value="engelli" <?= $durum === 'engelli' ? 'selected' : '' ?>>Engelli</option>
        </select>
    </div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Filtrele</button></div>
</form>

<div class="k-card p-0">
    <table class="table mb-0 align-middle">
        <thead>
            <tr>
                <th>ID</th>
                <th>Ad Soyad</th>
                <th>E-posta</th>
                <th>Üniversite</th>
                <th>Rol</th>
                <th>Durum</th>
                <th>İlan</th>
                <th>Son giriş</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$kullar): ?>
                <tr>
                    <td colspan="9" class="text-center text-muted py-4">Sonuç yok.</td>
                </tr>
            <?php endif; ?>
            <?php foreach ($kullar as $k):
                $drnk = match ($k['durum']) {
                    'aktif' => 'bg-soft-success',
                    'engelli' => 'bg-soft-danger',
                    default => 'bg-soft-warning',
                };
                ?>
                <tr>
                    <td class="text-muted small">#<?= (int) $k['id'] ?></td>
                    <td><?= g($k['ad'] . ' ' . $k['soyad']) ?></td>
                    <td class="small"><?= g($k['eposta']) ?></td>
                    <td class="small"><?= g($k['universite_ad'] ?? '—') ?></td>
                    <td><span class="badge bg-soft-info text-capitalize"><?= g($k['rol']) ?></span></td>
                    <td><span class="badge <?= $drnk ?> text-capitalize"><?= g($k['durum']) ?></span></td>
                    <td><?= (int) $k['ilan_sayi'] ?></td>
                    <td class="small text-muted">
                        <?= $k['son_giris'] ? g(date('d.m.Y H:i', strtotime($k['son_giris']))) : '—' ?>
                    </td>
                    <td class="text-end">
                        <div class="dropdown">
                            <button class="btn btn-sm btn-light" data-bs-toggle="dropdown">
                                <i class="bi bi-three-dots"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <?php if ($k['durum'] !== 'aktif'): ?>
                                    <li><a class="dropdown-item btn-durum" data-id="<?= (int) $k['id'] ?>" data-d="aktif"
                                            href="#">Aktife al</a></li>
                                <?php endif; ?>
                                <?php if ($k['durum'] !== 'pasif'): ?>
                                    <li><a class="dropdown-item btn-durum" data-id="<?= (int) $k['id'] ?>" data-d="pasif"
                                            href="#">Pasif yap</a></li>
                                <?php endif; ?>
                                <?php if ($k['durum'] !== 'engelli'): ?>
                                    <li><a class="dropdown-item text-danger btn-durum" data-id="<?= (int) $k['id'] ?>"
                                            data-d="engelli" href="#">Engelle</a></li>
                                <?php endif; ?>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li><a class="dropdown-item btn-rol" data-id="<?= (int) $k['id'] ?>" data-r="ogrenci"
                                        href="#">Rol: Öğrenci</a></li>
                                <li><a class="dropdown-item btn-rol" data-id="<?= (int) $k['id'] ?>" data-r="akademisyen"
                                        href="#">Rol: Akademisyen</a></li>
                                <li><a class="dropdown-item btn-rol" data-id="<?= (int) $k['id'] ?>" data-r="admin"
                                        href="#">Rol: Admin</a></li>
                            </ul>
                        </div>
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
        <?php if (count($kullar) >= $limit): ?>
            <li class="page-item"><a class="page-link"
                    href="?<?= http_build_query(array_merge($_GET, ['sayfa' => $sayfa + 1])) ?>">Sonraki</a></li>
        <?php endif; ?>
    </ul>
</nav>

<script>
    const CSRF = $('meta[name=csrf-token]').attr('content');
    $(document).on('click', '.btn-durum', function (e) {
        e.preventDefault();
        const id = $(this).data('id'), d = $(this).data('d');
        $.post('<?= APP_URL ?>/ajax/admin.php', { eylem: 'kullanici-durum', id, durum: d, _token: CSRF })
            .done(r => { toast(r.message, r.status === 'success' ? 'success' : 'error'); if (r.status === 'success') setTimeout(() => location.reload(), 400); });
    });
    $(document).on('click', '.btn-rol', function (e) {
        e.preventDefault();
        if (!confirm('Kullanicinin rolunu degistirmek istediginize emin misiniz?')) return;
        const id = $(this).data('id'), r = $(this).data('r');
        $.post('<?= APP_URL ?>/ajax/admin.php', { eylem: 'kullanici-rol', id, rol: r, _token: CSRF })
            .done(res => { toast(res.message, res.status === 'success' ? 'success' : 'error'); if (res.status === 'success') setTimeout(() => location.reload(), 400); });
    });
</script>

<?php require __DIR__ . '/inc/layout_son.php'; ?>