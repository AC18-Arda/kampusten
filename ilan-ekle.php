<?php
require_once __DIR__ . '/inc/functions.php';
require_once __DIR__ . '/inc/csrf.php';
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/db.php';
//ilan ekleme panelinin kodu
girisli_zorunlu();

$kategoriler = Db::spListe('sp_Kategori_Listele');
?>
<!DOCTYPE html>
<html lang="tr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>İlan ver · Kampüsten</title>
    <?php require __DIR__ . '/inc/header_imports.php'; ?>
    <style>
        .onizleme-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(110px, 1fr));
            gap: .5rem;
            margin-top: .5rem;
        }

        .onizleme-thumb {
            aspect-ratio: 1;
            background-size: cover;
            background-position: center;
            border-radius: 10px;
            border: 1px solid #e6e8ef;
        }
    </style>
</head>

<body>
    <?php require __DIR__ . '/inc/header.php'; ?>

    <main class="container my-4">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <h1 class="h4 mb-3">Yeni ilan</h1>
                <p class="text-muted small">İlanın yayına alınması yöneticinin onayına bağlıdır.
                    Doğru ve net bilgi ver; ilanın daha hızlı onaylanır.</p>

                <form id="ilanForm" class="k-card" enctype="multipart/form-data">
                    <?= csrf_alani() ?>
                    <input type="hidden" name="eylem" value="ekle">

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Başlık</label>
                            <input type="text" name="baslik" class="form-control" maxlength="180" required
                                minlength="4">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Kategori</label>
                            <select name="kategori_id" class="form-select" required>
                                <option value="">Seç…</option>
                                <?php foreach ($kategoriler as $k): ?>
                                    <option value="<?= (int) $k['id'] ?>"><?= g($k['ad']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Fiyat</label>
                            <div class="input-group">
                                <input type="number" name="fiyat" class="form-control" min="0" step="0.01" value="0"
                                    required>
                                <span class="input-group-text">TL</span>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Durum</label>
                            <select name="durum_tipi" class="form-select">
                                <option value="ikinci_el">İkinci el</option>
                                <option value="az_kullanilmis">Az kullanılmış</option>
                                <option value="sifir">Sıfır</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Şehir</label>
                            <input type="text" name="sehir" class="form-control" placeholder="Örn. Istanbul">
                        </div>

                        <div class="col-12">
                            <label class="form-label">Açıklama</label>
                            <textarea name="aciklama" class="form-control" rows="6" minlength="10" required
                                placeholder="Ürün durumu, kullanım süresi, varsa eksiklikler…"></textarea>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">İletişim tercihi</label>
                            <select name="iletisim_tip" class="form-select">
                                <option value="mesaj">Sadece mesaj</option>
                                <option value="telefon">Sadece telefon</option>
                                <option value="her_ikisi">İkisi de</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Resimler (en fazla 6 adet, 5 MB'a kadar)</label>
                            <input type="file" name="resimler[]" class="form-control resim-input"
                                accept="image/png,image/jpeg,image/webp" multiple data-onizleme="#onizleme">
                            <div id="onizleme" class="onizleme-grid"></div>
                        </div>
                    </div>

                    <hr class="my-4">
                    <div class="d-flex justify-content-between">
                        <a href="<?= APP_URL ?>/profil.php" class="btn btn-link">Vazgeç</a>
                        <button type="submit" class="btn btn-primary px-4">
                            <span class="btn-text">İlanı yayınla</span>
                        </button>
                    </div>
                </form>

                <div class="alert alert-info small mt-3">
                    <i class="bi bi-info-circle"></i>
                    İlanlar uygunsuz içerik için otomatik denetlenir. Onaydan sonra liste sayfasında görünür.
                </div>
            </div>
        </div>
    </main>

    <?php require __DIR__ . '/inc/footer.php'; ?>
    <?php require __DIR__ . '/inc/footer_scripts.php'; ?>
    <script>
        $('#ilanForm').on('submit', function (e) {
            e.preventDefault();
            const $btn = $(this).find('button[type="submit"]');
            $btn.prop('disabled', true).find('.btn-text').text('Yükleniyor…');

            $.ajax({
                url: '<?= APP_URL ?>/ajax/ilan.php',
                method: 'POST',
                data: new FormData(this),
                processData: false,
                contentType: false,
            }).done(function (r) {
                if (r.status === 'success') {
                    toast(r.message, 'success');
                    setTimeout(function () { window.location.href = '<?= APP_URL ?>/profil.php#ilanlarim'; }, 700);
                } else {
                    toast(r.message || 'Hata.', 'error');
                    $btn.prop('disabled', false).find('.btn-text').text('İlanı yayınla');
                }
            }).fail(function (xhr) {
                toast((xhr.responseJSON && xhr.responseJSON.message) || 'Sunucu hatası.', 'error');
                $btn.prop('disabled', false).find('.btn-text').text('İlanı yayınla');
            });
        });
    </script>
</body>

</html>