<?php
$sayfaBaslik = 'Yönetim Logları';
$aktifMenu = 'log';
require __DIR__ . '/inc/layout_baslik.php';
//burası admin logları. ai loglarıyla karıştırma yeterli
$liste = Db::spListe('sp_AdminLog_Listele', [200]);
?>

<div class="k-card p-0">
    <table class="table mb-0 align-middle">
        <thead>
            <tr>
                <th>Zaman</th>
                <th>Yönetici</th>
                <th>İşlem</th>
                <th>Hedef</th>
                <th>IP</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($liste as $l): ?>
                <tr>
                    <td class="small"><?= g(date('d.m.Y H:i:s', strtotime($l['tarih']))) ?></td>
                    <td><?= g($l['admin_ad']) ?></td>
                    <td><?= g($l['islem']) ?></td>
                    <td class="small text-muted"><?= g($l['hedef_tip']) ?>#<?= (int) $l['hedef_id'] ?></td>
                    <td class="small text-muted"><?= g($l['ip']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$liste): ?>
                <tr>
                    <td colspan="5" class="text-center text-muted py-4">Kayıt yok.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/inc/layout_son.php'; ?>