<?php
$aktif_kul = aktif_kullanici();
$okunmamis = 0;
if ($aktif_kul) {
    try {
        $r = Db::spTek('sp_Mesaj_OkunmamisSayisi', [$aktif_kul['id']]);
        $okunmamis = (int) ($r['sayi'] ?? 0);
    } catch (Throwable) {}
}
?>
<nav class="navbar navbar-expand-lg site-nav sticky-top">
    <div class="container">
        <a class="navbar-brand brand-logo" href="<?= APP_URL ?>/">
            <span class="logo-mark">K</span>
            <span class="logo-text">Kampüsten</span>
        </a>

        <button class="navbar-toggler border-0" type="button"
                data-bs-toggle="collapse" data-bs-target="#anaMenu" aria-label="Menu">
            <i class="bi bi-list fs-3"></i>
        </button>

        <div class="collapse navbar-collapse" id="anaMenu">
            <form class="d-flex flex-grow-1 mx-lg-4 my-3 my-lg-0" action="<?= APP_URL ?>/ilanlar.php" method="get">
                <div class="input-group search-wrap">
                    <span class="input-group-text bg-white border-end-0">
                        <i class="bi bi-search text-muted"></i>
                    </span>
                    <input type="text" name="q" class="form-control border-start-0 ps-0"
                           placeholder="Kitap, laptop, hesap makinesi…"
                           value="<?= g(getp('q', '')) ?>">
                </div>
            </form>

            <ul class="navbar-nav align-items-lg-center gap-lg-1">
                <li class="nav-item">
                    <a class="nav-link" href="<?= APP_URL ?>/ilanlar.php">İlanlar</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= APP_URL ?>/ai-asistan.php">
                        <i class="bi bi-stars text-warning"></i> Asistan
                    </a>
                </li>

                <?php if ($aktif_kul): ?>
                    <li class="nav-item">
                        <a class="nav-link position-relative" href="<?= APP_URL ?>/mesajlar.php" title="Mesajlar">
                            <i class="bi bi-chat-dots"></i>
                            <?php if ($okunmamis > 0): ?>
                                <span class="badge bg-danger rounded-pill nav-badge"><?= $okunmamis ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= APP_URL ?>/favoriler.php" title="Favorilerim">
                            <i class="bi bi-heart"></i>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= APP_URL ?>/ilan-ekle.php" class="btn btn-primary px-3 mx-lg-2">
                            <i class="bi bi-plus-lg"></i> İlan ver
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#"
                           data-bs-toggle="dropdown">
                            <span class="avatar-mini me-2"><?= g(mb_substr($aktif_kul['ad'], 0, 1)) ?></span>
                            <?= g($aktif_kul['ad']) ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="<?= APP_URL ?>/profil.php"><i class="bi bi-person me-2"></i>Profilim</a></li>
                            <li><a class="dropdown-item" href="<?= APP_URL ?>/profil.php#ilanlarim"><i class="bi bi-list-ul me-2"></i>İlanlarım</a></li>
                            <?php if ($aktif_kul['rol'] === 'admin'): ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="<?= APP_URL ?>/admin/"><i class="bi bi-speedometer2 me-2"></i>Yönetim paneli</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?= APP_URL ?>/cikis.php"><i class="bi bi-box-arrow-right me-2"></i>Çıkış yap</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= APP_URL ?>/giris.php">Giriş</a></li>
                    <li class="nav-item">
                        <a href="<?= APP_URL ?>/kayit.php" class="btn btn-primary px-3">Kayıt ol</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<?php
$_flash = flash_oku();
if (!empty($_flash)):
?>
<div class="container mt-3">
    <?php foreach ($_flash as $f): ?>
        <div class="alert alert-<?= g($f['tip']) ?> alert-dismissible fade show" role="alert">
            <?= g($f['mesaj']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
