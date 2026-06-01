<?php
require_once __DIR__ . '/inc/functions.php';
require_once __DIR__ . '/inc/csrf.php';
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/db.php';
//kullanıcı burdan kayıt olur
if (girisli_mi()) {
    yonlendir(APP_URL . '/');
}
$univler = Db::spListe('sp_Universite_Listele');
?>
<!DOCTYPE html>
<html lang="tr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kayıt ol · Kampüsten</title>
    <?php require __DIR__ . '/inc/header_imports.php'; ?>
</head>

<body>
    <?php require __DIR__ . '/inc/header.php'; ?>

    <div class="auth-wrap">
        <div class="auth-card" style="max-width:560px">
            <div class="text-center mb-4">
                <h1 class="mb-1">Kampüsten'e katıl</h1>
                <p class="text-muted small mb-0">
                    Yalnızca <strong>.edu.tr</strong> uzantılı e-posta adresleri kabul edilir.
                </p>
            </div>

            <form id="kayitForm" autocomplete="on">
                <?= csrf_alani() ?>
                <input type="hidden" name="eylem" value="kayit">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Ad</label>
                        <input type="text" name="ad" class="form-control" maxlength="80" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Soyad</label>
                        <input type="text" name="soyad" class="form-control" maxlength="80" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">E-posta (.edu.tr)</label>
                        <input type="email" name="eposta" id="eposta" class="form-control" required>
                        <small id="eposta-uyari" class="form-text"></small>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label">Bölüm / birim</label>
                        <input type="text" name="bolum" class="form-control" placeholder="Örn. Bilgisayar Mühendisliği">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">Rol</label>
                        <select name="rol" class="form-select">
                            <option value="ogrenci">Öğrenci</option>
                            <option value="akademisyen">Akademisyen</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Telefon <span class="text-muted small">(opsiyonel)</span></label>
                        <input type="tel" name="telefon" class="form-control" placeholder="05XX XXX XX XX">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Şifre</label>
                        <div class="input-group">
                            <input type="password" name="sifre" id="sifre1" class="form-control" required minlength="8">
                            <button type="button" class="btn btn-outline-secondary sifre-goz" data-hedef="#sifre1"
                                tabindex="-1">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <small class="form-text">Şifre en az 8 karakter, harf ve rakam içermelidir.</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Şifre (tekrar)</label>
                        <input type="password" name="sifre2" class="form-control" required minlength="8">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 mt-4">
                    <span class="btn-text">Hesap oluştur</span>
                </button>

                <p class="text-center mt-3 small mb-0">
                    Zaten hesabın var mı? <a href="<?= APP_URL ?>/giris.php">Giriş yap</a>
                </p>
            </form>

        </div>
    </div>

    <?php require __DIR__ . '/inc/footer.php'; ?>
    <?php require __DIR__ . '/inc/footer_scripts.php'; ?>
    <script>
        $('#kayitForm').on('submit', function (e) {
            e.preventDefault();
            const $btn = $(this).find('button[type="submit"]');
            $btn.prop('disabled', true).find('.btn-text').text('Hesap oluşturuluyor...');
            $.post('<?= APP_URL ?>/ajax/auth.php', $(this).serialize())
                .done(function (r) {
                    if (r.status === 'success') {
                        toast(r.message, 'success');
                        setTimeout(function () { window.location.href = '<?= APP_URL ?>/'; }, 600);
                    } else {
                        toast(r.message || 'Kayıt başarısız.', 'error');
                        $btn.prop('disabled', false).find('.btn-text').text('Hesap oluştur');
                    }
                })
                .fail(function (xhr) {
                    toast((xhr.responseJSON && xhr.responseJSON.message) || 'Sunucu hatası.', 'error');
                    $btn.prop('disabled', false).find('.btn-text').text('Hesap oluştur');
                });
        });
    </script>
</body>

</html>