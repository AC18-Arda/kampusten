<?php
require_once __DIR__ . '/inc/functions.php';
require_once __DIR__ . '/inc/csrf.php';
require_once __DIR__ . '/inc/auth.php';
//sisteme giriş kodu
if (girisli_mi()) {
    yonlendir(APP_URL . '/');
}
$donus = getp('donus', APP_URL . '/');
?>
<!DOCTYPE html>
<html lang="tr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş yap · Kampüsten</title>
    <?php require __DIR__ . '/inc/header_imports.php'; ?>
</head>

<body>
    <?php require __DIR__ . '/inc/header.php'; ?>

    <div class="auth-wrap">
        <div class="auth-card">
            <div class="text-center mb-4">
                <h1 class="mb-1">Tekrar hoşgeldin</h1>
                <p class="text-muted small mb-0">Üniversite e-postan ile giriş yap.</p>
            </div>

            <form id="girisForm" autocomplete="on">
                <?= csrf_alani() ?>
                <input type="hidden" name="eylem" value="giris">

                <div class="mb-3">
                    <label class="form-label">E-posta</label>
                    <input type="email" name="eposta" class="form-control" placeholder="ad.soyad@bartin.edu.tr" required
                        autofocus>
                </div>

                <div class="mb-3">
                    <label class="form-label d-flex justify-content-between">
                        <span>Şifre</span>
                    </label>
                    <div class="input-group">
                        <input type="password" name="sifre" id="sifre" class="form-control" required>
                        <button type="button" class="btn btn-outline-secondary sifre-goz" data-hedef="#sifre"
                            tabindex="-1"><i class="bi bi-eye"></i></button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2">
                    <span class="btn-text">Giriş yap</span>
                </button>

                <div class="text-center mt-3 small">
                    Henüz hesabın yok mu?
                    <a href="<?= APP_URL ?>/kayit.php">Kayıt ol</a>
                </div>
            </form>
        </div>
    </div>

    <?php require __DIR__ . '/inc/footer.php'; ?>
    <?php require __DIR__ . '/inc/footer_scripts.php'; ?>
    <script>
        $('#girisForm').on('submit', function (e) {
            e.preventDefault();
            const $btn = $(this).find('button[type="submit"]');
            $btn.prop('disabled', true).find('.btn-text').text('Bekleyiniz...');
            $.post('<?= APP_URL ?>/ajax/auth.php', $(this).serialize())
                .done(function (r) {
                    if (r.status === 'success') {
                        toast(r.message, 'success');
                        setTimeout(function () { window.location.href = <?= json_encode($donus) ?>; }, 350);
                    } else {
                        toast(r.message || 'Giriş yapılamadı.', 'error');
                        $btn.prop('disabled', false).find('.btn-text').text('Giriş yap');
                    }
                })
                .fail(function (xhr) {
                    toast((xhr.responseJSON && xhr.responseJSON.message) || 'Sunucu hatası.', 'error');
                    $btn.prop('disabled', false).find('.btn-text').text('Giriş yap');
                });
        });
    </script>
</body>

</html>