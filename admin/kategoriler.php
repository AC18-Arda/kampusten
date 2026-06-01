<?php
$sayfaBaslik = 'Kategoriler';
$aktifMenu = 'kategori';
require __DIR__ . '/inc/layout_baslik.php';
//burada kategori düzenleriz
$kategoriler = Db::spListe('sp_Kategori_Listele');
?>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="k-card">
            <h2 class="h6">Yeni kategori ekle</h2>
            <form id="katForm">
                <?= csrf_alani() ?>
                <input type="hidden" name="eylem" value="kategori-ekle">
                <div class="mb-2">
                    <label class="form-label small">Kategori adı</label>
                    <input type="text" name="ad" class="form-control" required maxlength="120">
                </div>
                <div class="mb-2">
                    <label class="form-label small">İkon (bootstrap-icons)</label>
                    <input type="text" name="ikon" class="form-control" placeholder="book" value="tag">
                    <div class="form-text small">bootstrap-icons isimleri (örn. book, laptop, music-note)</div>
                </div>
                <div class="mb-3">
                    <label class="form-label small">Sıra</label>
                    <input type="number" name="sira" class="form-control" value="0">
                </div>
                <button class="btn btn-primary w-100">Ekle</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="k-card p-0">
            <table class="table mb-0 align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Ad</th>
                        <th>İkon</th>
                        <th>İlan</th>
                        <th>Sıra</th>
                        <th>Durum</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($kategoriler as $k): ?>
                        <tr data-id="<?= (int) $k['id'] ?>">
                            <td class="text-muted small">#<?= (int) $k['id'] ?></td>
                            <td>
                                <i class="bi bi-<?= g($k['ikon'] ?? 'tag') ?>"></i>
                                <span class="kat-ad" contenteditable="true"><?= g($k['ad']) ?></span>
                            </td>
                            <td><span class="kat-ikon" contenteditable="true"><?= g($k['ikon']) ?></span></td>
                            <td><?= (int) $k['ilan_sayi'] ?></td>
                            <td><span class="kat-sira" contenteditable="true"><?= (int) $k['sira'] ?></span></td>
                            <td>
                                <div class="form-check form-switch">
                                    <input class="form-check-input kat-aktif" type="checkbox" <?= (int) $k['aktif'] ? 'checked' : '' ?>>
                                </div>
                            </td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-outline-primary btn-kaydet"><i
                                        class="bi bi-save"></i></button>
                                <button class="btn btn-sm btn-outline-danger btn-sil"
                                    data-onayla="Bu kategoriyi silmek istediginize emin misiniz?">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    const CSRF = $('meta[name=csrf-token]').attr('content');

    $('#katForm').on('submit', function (e) {
        e.preventDefault();
        $.post('<?= APP_URL ?>/ajax/admin.php', $(this).serialize())
            .done(r => { toast(r.message, r.status === 'success' ? 'success' : 'error'); if (r.status === 'success') setTimeout(() => location.reload(), 400); });
    });

    $(document).on('click', '.btn-kaydet', function () {
        const $tr = $(this).closest('tr');
        const veri = {
            eylem: 'kategori-guncelle',
            id: $tr.data('id'),
            ad: $tr.find('.kat-ad').text().trim(),
            ikon: $tr.find('.kat-ikon').text().trim(),
            sira: $tr.find('.kat-sira').text().trim(),
            aktif: $tr.find('.kat-aktif').is(':checked') ? 1 : 0,
            _token: CSRF,
        };
        $.post('<?= APP_URL ?>/ajax/admin.php', veri)
            .done(r => toast(r.message, r.status === 'success' ? 'success' : 'error'));
    });

    $(document).on('click', '.btn-sil', function () {
        const id = $(this).closest('tr').data('id');
        $.post('<?= APP_URL ?>/ajax/admin.php', { eylem: 'kategori-sil', id, _token: CSRF })
            .done(r => { toast(r.message, r.status === 'success' ? 'success' : 'error'); if (r.status === 'success') setTimeout(() => location.reload(), 400); });
    });
</script>

<?php require __DIR__ . '/inc/layout_son.php'; ?>