<?php
require_once __DIR__ . '/inc/functions.php';
require_once __DIR__ . '/inc/csrf.php';
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/db.php';
//burada profil bilgileri ve paneli yer alır.
girisli_zorunlu();

$kul = Db::spTek('sp_Kullanici_Getir', [aktif_id()]);
$ilanlar = Db::spListe('sp_Ilan_KullaniciIlanlari', [aktif_id()]);
?>
<!DOCTYPE html>
<html lang="tr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profilim · Kampüsten</title>
    <?php require __DIR__ . '/inc/header_imports.php'; ?>
</head>

<body>
    <?php require __DIR__ . '/inc/header.php'; ?>

    <main class="container my-4">
        <div class="row g-4">
            <aside class="col-lg-4">
                <div class="k-card text-center">
                    <div class="avatar-mini mx-auto mb-3" style="width:80px;height:80px;font-size:32px">
                        <?= g(mb_substr($kul['ad'], 0, 1)) ?>
                    </div>
                    <h2 class="h5 mb-0"><?= g($kul['ad'] . ' ' . $kul['soyad']) ?></h2>
                    <div class="text-muted small"><?= g($kul['eposta']) ?></div>
                    <div class="mt-2">
                        <span class="badge bg-soft-info text-capitalize"><?= g($kul['rol']) ?></span>
                        <?php if ($kul['universite_ad']): ?>
                            <span class="badge bg-soft-success"><?= g($kul['universite_ad']) ?></span>
                        <?php endif; ?>
                    </div>
                    <hr>
                    <div class="small text-start">
                        <p class="text-muted mb-1">Bölüm</p>
                        <p><?= g($kul['bolum'] ?: '—') ?></p>
                        <p class="text-muted mb-1">Üye olma tarihi</p>
                        <p><?= g(date('d.m.Y', strtotime($kul['kayit_tarih']))) ?></p>
                    </div>
                </div>
            </aside>

            <section class="col-lg-8">
                <ul class="nav nav-pills mb-3" id="profilTab">
                    <li class="nav-item">
                        <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tabBilgi">Hesap</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="pill" data-bs-target="#tabIlanlar"
                            id="ilanlarim-tab">İlanlarım</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="pill" data-bs-target="#tabSifre">Şifre</button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="tabBilgi">
                        <form id="profilForm" class="k-card">
                            <?= csrf_alani() ?>
                            <input type="hidden" name="eylem" value="guncelle">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Ad</label>
                                    <input type="text" name="ad" class="form-control" value="<?= g($kul['ad']) ?>"
                                        required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Soyad</label>
                                    <input type="text" name="soyad" class="form-control" value="<?= g($kul['soyad']) ?>"
                                        required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Telefon</label>
                                    <input type="tel" name="telefon" class="form-control"
                                        value="<?= g($kul['telefon']) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Bölüm</label>
                                    <input type="text" name="bolum" class="form-control"
                                        value="<?= g($kul['bolum']) ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Hakkında</label>
                                    <textarea name="hakkinda" class="form-control"
                                        rows="3"><?= g($kul['hakkinda']) ?></textarea>
                                </div>
                            </div>
                            <button class="btn btn-primary mt-3">Bilgileri kaydet</button>
                        </form>
                    </div>

                    <div class="tab-pane fade" id="tabIlanlar">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="h6 mb-0">Yayınladığım ilanlar</h2>
                            <a href="<?= APP_URL ?>/ilan-ekle.php" class="btn btn-primary btn-sm">
                                <i class="bi bi-plus"></i> Yeni ilan
                            </a>
                        </div>

                        <?php if (!$ilanlar): ?>
                            <div class="bos-durum k-card">
                                <i class="bi bi-journal-x"></i>
                                <p class="mt-3 mb-0">Henüz ilanınız yok.</p>
                            </div>
                        <?php else: ?>
                            <div class="k-card p-0">
                                <table class="table mb-0 align-middle">
                                    <thead>
                                        <tr>
                                            <th>İlan</th>
                                            <th>Durum</th>
                                            <th>Fiyat</th>
                                            <th>Görüntülenme</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($ilanlar as $i): ?>
                                            <tr>
                                                <td>
                                                    <a href="<?= APP_URL ?>/ilan-detay.php?id=<?= (int) $i['id'] ?>"
                                                        class="fw-semibold text-dark">
                                                        <?= g($i['baslik']) ?>
                                                    </a>
                                                    <div class="small text-muted"><?= g($i['kategori_ad']) ?></div>
                                                </td>
                                                <td>
                                                    <?php
                                                    $renkler = [
                                                        'beklemede' => ['bg-soft-warning', 'Onay bekliyor'],
                                                        'onaylandi' => ['bg-soft-success', 'Yayında'],
                                                        'reddedildi' => ['bg-soft-danger', 'Reddedildi'],
                                                    ];
                                                    $d = $renkler[$i['onay_durum']];
                                                    ?>
                                                    <span class="badge <?= $d[0] ?>"><?= $d[1] ?></span>
                                                    <?php if ((int) $i['satildi'] === 1): ?>
                                                        <span class="badge bg-soft-info">Satıldı</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= fiyat_yaz($i['fiyat'], $i['para_birim']) ?></td>
                                                <td><?= (int) $i['goruntulenme'] ?></td>
                                                <td class="text-end">
                                                    <?php if ((int) $i['satildi'] === 0): ?>
                                                        <button class="btn btn-sm btn-outline-success btn-satildi"
                                                            data-id="<?= (int) $i['id'] ?>">
                                                            Satıldı
                                                        </button>
                                                    <?php endif; ?>
                                                    <button class="btn btn-sm btn-outline-danger btn-sil"
                                                        data-id="<?= (int) $i['id'] ?>"
                                                        data-onayla="Bu ilanı silmek istediğinize emin misiniz?">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="tab-pane fade" id="tabSifre">
                        <form id="sifreForm" class="k-card">
                            <?= csrf_alani() ?>
                            <input type="hidden" name="eylem" value="sifre">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label">Mevcut şifre</label>
                                    <input type="password" name="eski" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Yeni şifre</label>
                                    <input type="password" name="yeni" class="form-control" minlength="8" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Yeni şifre (tekrar)</label>
                                    <input type="password" name="yeni2" class="form-control" minlength="8" required>
                                </div>
                            </div>
                            <button class="btn btn-primary mt-3">Şifreyi güncelle</button>
                        </form>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <?php require __DIR__ . '/inc/footer.php'; ?>
    <?php require __DIR__ . '/inc/footer_scripts.php'; ?>
    <script>
        if (location.hash === '#ilanlarim') {
            document.getElementById('ilanlarim-tab').click();
        }

        $('#profilForm').on('submit', function (e) {
            e.preventDefault();
            $.post('<?= APP_URL ?>/ajax/profil.php', $(this).serialize())
                .done(function (r) { toast(r.message, r.status === 'success' ? 'success' : 'error'); });
        });

        $('#sifreForm').on('submit', function (e) {
            e.preventDefault();
            $.post('<?= APP_URL ?>/ajax/profil.php', $(this).serialize())
                .done(function (r) {
                    toast(r.message, r.status === 'success' ? 'success' : 'error');
                    if (r.status === 'success') $('#sifreForm')[0].reset();
                });
        });

        $(document).on('click', '.btn-sil', function () {
            const id = $(this).data('id');
            const $tr = $(this).closest('tr');
            $.post('<?= APP_URL ?>/ajax/ilan.php', { eylem: 'sil', id, _token: $('meta[name=csrf-token]').attr('content') })
                .done(function (r) {
                    if (r.status === 'success') { $tr.fadeOut(); toast(r.message, 'success'); }
                    else { toast(r.message, 'error'); }
                });
        });

        $(document).on('click', '.btn-satildi', function () {
            if (!confirm('Bu ilani satıldı olarak işaretleyelim mi?')) return;
            const id = $(this).data('id');
            $.post('<?= APP_URL ?>/ajax/ilan.php', { eylem: 'satildi', id, _token: $('meta[name=csrf-token]').attr('content') })
                .done(function (r) {
                    toast(r.message, r.status === 'success' ? 'success' : 'error');
                    if (r.status === 'success') location.reload();
                });
        });
    </script>
</body>

</html>