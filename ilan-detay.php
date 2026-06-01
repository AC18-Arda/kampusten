<?php
require_once __DIR__ . '/inc/functions.php';
require_once __DIR__ . '/inc/csrf.php';
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/db.php';
//detaylı ilan sayfası kodu
$id = get_int('id', 0);
if ($id <= 0) {
    flash_yaz('warning', 'Geçersiz ilan.');
    yonlendir(APP_URL . '/ilanlar.php');
}

$ilan = Db::spTek('sp_Ilan_Detay', [$id]);
if (!$ilan || (string) $ilan['onay_durum'] !== 'onaylandi' && !(admin_mi() || aktif_id() === (int) $ilan['satici_id'])) {
    flash_yaz('warning', 'İlan bulunamadı veya erişim yok.');
    yonlendir(APP_URL . '/ilanlar.php');
}

$resimler = Db::spListe('sp_Ilan_Resimleri', [$id]);
$favori = false;
if (girisli_mi()) {
    $rfc = Db::spTek('sp_Favori_KontrolEt', [aktif_id(), $id]);
    $favori = (int) ($rfc['var'] ?? 0) > 0;
}
$kullaniciSahip = girisli_mi() && aktif_id() === (int) $ilan['satici_id'];
?>
<!DOCTYPE html>
<html lang="tr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= g($ilan['baslik']) ?> · Kampüsten</title>
    <?php require __DIR__ . '/inc/header_imports.php'; ?>
</head>

<body>
    <?php require __DIR__ . '/inc/header.php'; ?>

    <main class="container my-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small text-muted">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/">Anasayfa</a></li>
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/ilanlar.php">İlanlar</a></li>
                <li class="breadcrumb-item">
                    <a href="<?= APP_URL ?>/ilanlar.php?kategori=<?= (int) $ilan['kategori_id'] ?>">
                        <?= g($ilan['kategori_ad']) ?>
                    </a>
                </li>
            </ol>
        </nav>

        <div class="row g-4">
            <div class="col-lg-8">
                <?php
                $ilkResim = $resimler[0]['dosya_yolu'] ?? '';
                $kapakUrl = $ilkResim ? UPLOAD_URL . '/' . $ilkResim : '';
                ?>
                <div class="galeri-ana" id="galeriAna"
                    style="<?= $kapakUrl ? 'background-image:url(\'' . g($kapakUrl) . '\')' : '' ?>"></div>

                <?php if (count($resimler) > 1): ?>
                    <div class="galeri-mini">
                        <?php foreach ($resimler as $idx => $r): ?>
                            <div class="<?= $idx === 0 ? 'aktif' : '' ?>"
                                data-src="<?= g(UPLOAD_URL . '/' . $r['dosya_yolu']) ?>"
                                style="background-image:url('<?= g(UPLOAD_URL . '/' . $r['dosya_yolu']) ?>')"></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="k-card mt-4">
                    <h1 class="h4"><?= g($ilan['baslik']) ?></h1>
                    <div class="d-flex flex-wrap gap-2 small text-muted mb-3">
                        <span><i class="bi bi-tag"></i> <?= g($ilan['kategori_ad']) ?></span>
                        <?php if ($ilan['sehir']): ?>
                            <span>· <i class="bi bi-geo-alt"></i> <?= g($ilan['sehir']) ?></span>
                        <?php endif; ?>
                        <span>· <i class="bi bi-eye"></i> <?= (int) $ilan['goruntulenme'] ?> görüntülenme</span>
                        <span>· <i class="bi bi-clock"></i> <?= g(zaman_kisalt($ilan['olusturma_tarih'])) ?></span>
                    </div>
                    <h5>Açıklama</h5>
                    <p style="white-space: pre-line"><?= g($ilan['aciklama']) ?></p>

                    <hr>
                    <dl class="row mb-0 small">
                        <dt class="col-4 col-md-3 text-muted">Durum</dt>
                        <dd class="col-8 col-md-9">
                            <?=
                                match ($ilan['durum_tipi']) {
                                    'sifir' => 'Sıfır',
                                    'az_kullanilmis' => 'Az kullanılmış',
                                    default => 'İkinci el'
                                } ?>
                        </dd>

                        <dt class="col-4 col-md-3 text-muted">Satıcı tipi</dt>
                        <dd class="col-8 col-md-9 text-capitalize"><?= g($ilan['satici_rol']) ?></dd>

                        <?php if ($ilan['satici_universite']): ?>
                            <dt class="col-4 col-md-3 text-muted">Üniversite</dt>
                            <dd class="col-8 col-md-9"><?= g($ilan['satici_universite']) ?></dd>
                        <?php endif; ?>
                    </dl>
                </div>
            </div>

            <aside class="col-lg-4">
                <div class="k-card mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge bg-soft-success">Onaylı ilan</span>
                        <?php if (girisli_mi() && !$kullaniciSahip): ?>
                            <button type="button"
                                class="fav-btn position-static d-inline-flex <?= $favori ? 'aktif' : '' ?>"
                                data-ilan="<?= (int) $ilan['id'] ?>" style="position:static; background:#f6f7fb">
                                <i class="bi bi-heart<?= $favori ? '-fill' : '' ?>"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                    <div class="fs-3 fw-bold text-primary mb-3"><?= fiyat_yaz($ilan['fiyat'], $ilan['para_birim']) ?>
                    </div>

                    <div class="border-top pt-3">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <div class="avatar-mini" style="width:42px;height:42px;font-size:16px">
                                <?= g(mb_substr($ilan['satici_ad'], 0, 1)) ?>
                            </div>
                            <div>
                                <div class="fw-semibold"><?= g($ilan['satici_ad']) ?></div>
                                <div class="small text-muted">
                                    <?= g($ilan['satici_bolum'] ?: $ilan['satici_universite'] ?: 'Doğrulanmış üye') ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if ($kullaniciSahip): ?>
                        <div class="alert alert-info small mt-3 mb-0">
                            Bu sizin ilanınız. Profilinizden düzenleyebilirsiniz.
                        </div>
                    <?php elseif (girisli_mi()): ?>
                        <button type="button" class="btn btn-primary w-100 mt-3" data-bs-toggle="modal"
                            data-bs-target="#mesajModal">
                            <i class="bi bi-chat-dots"></i> Satıcıya mesaj gönder
                        </button>
                        <?php if (in_array($ilan['iletisim_tip'], ['telefon', 'her_ikisi'], true) && !empty($ilan['satici_telefon'])): ?>
                            <a href="tel:<?= g(preg_replace('/[^0-9+]/', '', $ilan['satici_telefon'])) ?>"
                                class="btn btn-outline-primary w-100 mt-2">
                                <i class="bi bi-telephone"></i> <?= g($ilan['satici_telefon']) ?>
                            </a>
                        <?php endif; ?>
                        <button type="button" class="btn btn-link text-danger w-100 mt-2" data-bs-toggle="modal"
                            data-bs-target="#sikayetModal">
                            <i class="bi bi-flag"></i> İlanı şikayet et
                        </button>
                    <?php else: ?>
                        <a href="<?= APP_URL ?>/giris.php?donus=<?= urlencode($_SERVER['REQUEST_URI']) ?>"
                            class="btn btn-primary w-100 mt-3">
                            Mesaj göndermek için giriş yap
                        </a>
                    <?php endif; ?>
                </div>

                <div class="k-card small text-muted">
                    <strong class="d-block text-dark mb-2">Güvenli alışveriş</strong>
                    <ul class="ps-3 mb-0">
                        <li>Buluşmayı mümkünse kampüste yapın.</li>
                        <li>Kapora yatırmadan önce ürünü görün.</li>
                        <li>Şüpheli durumları bildirme bağlantısıyla iletin.</li>
                    </ul>
                </div>
            </aside>
        </div>
    </main>

    <?php if (girisli_mi() && !$kullaniciSahip): ?>
        <!-- Mesaj Modal -->
        <div class="modal fade" id="mesajModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Satıcıya mesaj gönder</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form id="mesajForm">
                        <div class="modal-body">
                            <?= csrf_alani() ?>
                            <input type="hidden" name="alici_id" value="<?= (int) $ilan['satici_id'] ?>">
                            <input type="hidden" name="ilan_id" value="<?= (int) $ilan['id'] ?>">
                            <textarea name="icerik" class="form-control" rows="4" required
                                placeholder="Merhaba, ilanınız hakkında bilgi alabilir miyim?"></textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Vazgeç</button>
                            <button type="submit" class="btn btn-primary">Gönder</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Sikayet Modal -->
        <div class="modal fade" id="sikayetModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">İlanı şikayet et</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form id="sikayetForm">
                        <div class="modal-body">
                            <?= csrf_alani() ?>
                            <input type="hidden" name="ilan_id" value="<?= (int) $ilan['id'] ?>">
                            <input type="hidden" name="hedef_kul_id" value="<?= (int) $ilan['satici_id'] ?>">
                            <div class="mb-3">
                                <label class="form-label">Şikayet sebebi</label>
                                <select name="sebep" class="form-select" required>
                                    <option value="">Seçin…</option>
                                    <option>Yanıltıcı bilgi</option>
                                    <option>Sahte / dolandırıcılık</option>
                                    <option>Yasak ürün</option>
                                    <option>Uygunsuz içerik</option>
                                    <option>Spam</option>
                                    <option>Diğer</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Açıklama (opsiyonel)</label>
                                <textarea name="aciklama" class="form-control" rows="3"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Vazgeç</button>
                            <button type="submit" class="btn btn-danger">Şikayet et</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php require __DIR__ . '/inc/footer.php'; ?>
    <?php require __DIR__ . '/inc/footer_scripts.php'; ?>
    <script>
        // Galeri
        $('.galeri-mini > div').on('click', function () {
            $('.galeri-mini > div').removeClass('aktif');
            $(this).addClass('aktif');
            $('#galeriAna').css('background-image', "url('" + $(this).data('src') + "')");
        });

        // Mesaj gonder
        $('#mesajForm').on('submit', function (e) {
            e.preventDefault();
            $.post('<?= APP_URL ?>/ajax/mesaj.php', $(this).serialize() + '&eylem=gonder')
                .done(function (r) {
                    if (r.status === 'success') {
                        toast('Mesaj gönderildi.', 'success');
                        bootstrap.Modal.getInstance(document.getElementById('mesajModal')).hide();
                        $('#mesajForm textarea').val('');
                    } else { toast(r.message, 'error'); }
                }).fail(function (xhr) {
                    toast((xhr.responseJSON && xhr.responseJSON.message) || 'Hata.', 'error');
                });
        });

        // Sikayet
        $('#sikayetForm').on('submit', function (e) {
            e.preventDefault();
            $.post('<?= APP_URL ?>/ajax/sikayet.php', $(this).serialize() + '&eylem=ekle')
                .done(function (r) {
                    if (r.status === 'success') {
                        toast('Şikayetiniz alındı, en kısa sürede incelenecek.', 'success');
                        bootstrap.Modal.getInstance(document.getElementById('sikayetModal')).hide();
                    } else { toast(r.message, 'error'); }
                });
        });
    </script>
</body>

</html>