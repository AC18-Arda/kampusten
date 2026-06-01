<?php
$sayfaBaslik = 'Genel bakış';
$aktifMenu = 'dashboard';
require __DIR__ . '/inc/layout_baslik.php';
//Bu da özet sayfamız
$ozet = Db::spTek('sp_Dashboard_Ozet') ?: [];
$kayitTrend = Db::spListe('sp_Dashboard_KayitTrendi');
$katDag = Db::spListe('sp_Dashboard_KategoriDagilim');
$sonLog = Db::spListe('sp_AdminLog_Listele', [15]);
?>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="stat-box">
            <div class="ico"><i class="bi bi-people"></i></div>
            <div>
                <div class="val"><?= (int) ($ozet['aktif_kullanici'] ?? 0) ?></div>
                <div class="lbl">Aktif kullanıcı</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-box">
            <div class="ico"><i class="bi bi-list-check"></i></div>
            <div>
                <div class="val"><?= (int) ($ozet['aktif_ilan'] ?? 0) ?></div>
                <div class="lbl">Yayındaki ilan</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-box">
            <div class="ico" style="background:#fff3d9;color:#8a5a00"><i class="bi bi-hourglass-split"></i></div>
            <div>
                <div class="val"><?= (int) ($ozet['bekleyen_ilan'] ?? 0) ?></div>
                <div class="lbl">Onay bekleyen</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-box">
            <div class="ico" style="background:#fde2e2;color:#a93030"><i class="bi bi-flag"></i></div>
            <div>
                <div class="val"><?= (int) ($ozet['acik_sikayet'] ?? 0) ?></div>
                <div class="lbl">Açık şikayet</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="stat-box">
            <div class="ico" style="background:#e3f6ed;color:#1e7a4f"><i class="bi bi-cart-check"></i></div>
            <div>
                <div class="val"><?= (int) ($ozet['satilan'] ?? 0) ?></div>
                <div class="lbl">Satılan ilan</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-box">
            <div class="ico"><i class="bi bi-chat-dots"></i></div>
            <div>
                <div class="val"><?= (int) ($ozet['bugun_mesaj'] ?? 0) ?></div>
                <div class="lbl">Bugünkü mesaj</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-box">
            <div class="ico"><i class="bi bi-stars"></i></div>
            <div>
                <div class="val"><?= (int) ($ozet['bugun_ai'] ?? 0) ?></div>
                <div class="lbl">Bugünkü AI çağrı</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-box">
            <div class="ico"><i class="bi bi-person-plus"></i></div>
            <div>
                <div class="val"><?= (int) ($ozet['bugun_kayit'] ?? 0) ?></div>
                <div class="lbl">Bugünkü kayıt</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="k-card">
            <h2 class="h6">Son 14 günde kayıt olan kullanıcılar</h2>
            <canvas id="grfKayit" height="100"></canvas>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="k-card">
            <h2 class="h6">Kategori dağılımı</h2>
            <canvas id="grfKat" height="200"></canvas>
        </div>
    </div>
    <div class="col-12">
        <div class="k-card">
            <h2 class="h6">Son yönetim olayları</h2>
            <?php if (!$sonLog): ?>
                <p class="text-muted small mb-0">Henüz kayıt yok.</p>
            <?php else: ?>
                <table class="table table-sm mb-0">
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
                        <?php foreach ($sonLog as $l): ?>
                            <tr>
                                <td class="small"><?= g(date('d.m.Y H:i', strtotime($l['tarih']))) ?></td>
                                <td><?= g($l['admin_ad']) ?></td>
                                <td><?= g($l['islem']) ?></td>
                                <td class="small text-muted"><?= g($l['hedef_tip']) ?>#<?= (int) $l['hedef_id'] ?></td>
                                <td class="small text-muted"><?= g($l['ip']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    const trendVeri = <?= json_encode($kayitTrend, JSON_UNESCAPED_UNICODE) ?>;
    const katVeri = <?= json_encode($katDag, JSON_UNESCAPED_UNICODE) ?>;

    new Chart(document.getElementById('grfKayit'), {
        type: 'line',
        data: {
            labels: trendVeri.map(t => t.gun.substring(5)),
            datasets: [{
                label: 'Kayıt',
                data: trendVeri.map(t => t.sayi),
                borderColor: '#2f5dd7',
                backgroundColor: 'rgba(47,93,215,.12)',
                fill: true, tension: .35, pointRadius: 3
            }]
        },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });

    new Chart(document.getElementById('grfKat'), {
        type: 'doughnut',
        data: {
            labels: katVeri.map(k => k.ad),
            datasets: [{
                data: katVeri.map(k => k.sayi),
                backgroundColor: ['#2f5dd7', '#6c8cff', '#9aaef0', '#ffa94d', '#ff6b6b', '#2bb673', '#9b59b6', '#34495e', '#16a085', '#f1c40f']
            }]
        },
        options: { plugins: { legend: { position: 'bottom', labels: { font: { size: 11 } } } } }
    });
</script>

<?php require __DIR__ . '/inc/layout_son.php'; ?>