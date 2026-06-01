<?php
require_once __DIR__ . '/../inc/functions.php';
require_once __DIR__ . '/../inc/csrf.php';
require_once __DIR__ . '/../inc/auth.php';
//bu da alternatif admin girişi. normal giriş de sorun çıkarmaz bu alternatif ama.
if (admin_mi()) {
    yonlendir(APP_URL . '/admin/');
}
?>
<!DOCTYPE html>
<html lang="tr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yönetim girişi · Kampüsten</title>
    <link href="<?= APP_URL ?>/assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= APP_URL ?>/assets/css/custom.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <meta name="csrf-token" content="<?= g(csrf_token()) ?>">
</head>

<body style="background:#1f2540">
    <div class="auth-wrap">
        <div class="auth-card">
            <div class="text-center mb-4">
                <div class="brand-logo justify-content-center mb-2">
                    <span class="logo-mark"><i class="bi bi-shield-lock"></i></span>
                    <span class="logo-text">Yönetim Paneli</span>
                </div>
                <p class="text-muted small mb-0">Yalnızca yetkili admin hesapları erişebilir.</p>
            </div>

            <form id="adminGirisForm">
                <?= csrf_alani() ?>
                <input type="hidden" name="eylem" value="giris">
                <div class="mb-3">
                    <label class="form-label">E-posta</label>
                    <input type="email" name="eposta" class="form-control" required autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label">Şifre</label>
                    <input type="password" name="sifre" class="form-control" required>
                </div>
                <button class="btn btn-primary w-100 py-2"><span class="btn-text">Giriş</span></button>
            </form>
        </div>
    </div>

    <script src="<?= APP_URL ?>/assets/js/jquery-3.6.0.min.js"></script>
    <script src="<?= APP_URL ?>/assets/js/custom.js"></script>
    <script>
        $('#adminGirisForm').on('submit', function (e) {
            e.preventDefault();
            const $btn = $(this).find('button[type=submit]');
            $btn.prop('disabled', true).find('.btn-text').text('...');
            $.post('<?= APP_URL ?>/ajax/auth.php', $(this).serialize())
                .done(function (r) {
                    if (r.status === 'success' && r.data && r.data.rol === 'admin') {
                        window.location.href = '<?= APP_URL ?>/admin/';
                    } else {
                        toast(r.message || 'Yonetici degil.', 'error');
                        $btn.prop('disabled', false).find('.btn-text').text('Giris');
                    }
                })
                .fail(function (xhr) {
                    toast((xhr.responseJSON && xhr.responseJSON.message) || 'Sunucu hatasi.', 'error');
                    $btn.prop('disabled', false).find('.btn-text').text('Giris');
                });
        });
    </script>
</body>

</html>