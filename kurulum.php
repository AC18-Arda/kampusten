<?php
//bu dosya hayati, bu dosyayı websiteyi sunucuya taşıyacaksan mutlaka çalıştır
//bu dosya çalışmaz ise site de database de çalışmaz.

declare(strict_types=1);

require_once __DIR__ . '/inc/config.php';

$varsayilanAdminEposta = 'admin@kampusten.local';
$varsayilanAdminSifre = 'Admin1234!';

$sonuclar = [];
$hata = null;

try {
    // Önce veritabanı olmadan bağlan, sonra oluşturursun onu
    $host = env('DB_HOST', 'localhost');
    $port = env('DB_PORT', '3306');
    $kul = env('DB_USER', 'root');
    $sifre = env('DB_PASSWORD', '');
    $isim = env('DB_NAME', 'kampusten');

    $pdoRoot = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $kul, $sifre, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $sonuclar[] = "MySQL'e bağlanıldı.";

    $pdoRoot->exec("CREATE DATABASE IF NOT EXISTS {$isim} DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $sonuclar[] = "Veritabanı hazırlandı: {$isim}";

    // Boş veritabanından baslamak icin DROP + CREATE (mevcut kalintilari temizler ki hata vermesin).
    $pdoRoot->exec("DROP DATABASE IF EXISTS {$isim}");
    $pdoRoot->exec("CREATE DATABASE {$isim} DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $sonuclar[] = "Veritabanı sıfırlandı.";

    // Kurulum SQL dosyasını çalıştır ve sonra database oluşur
    $sqlHam = file_get_contents(__DIR__ . '/kurulum.sql');
    if ($sqlHam === false)
        throw new RuntimeException('kurulum.sql okunamadı.');

    // UTF-8  uyumluluk sağlar
    if (str_starts_with($sqlHam, "\xEF\xBB\xBF")) {
        $sqlHam = substr($sqlHam, 3);
    }

    $pdo = new PDO("mysql:host={$host};port={$port};dbname={$isim};charset=utf8mb4", $kul, $sifre, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => true,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
    ]);

    $sql = '';
    foreach (preg_split('/\r\n|\r|\n/', $sqlHam) as $satir) {
        $kirpilmis = ltrim($satir);
        if (str_starts_with($kirpilmis, '--'))
            continue;
        $sql .= $satir . "\n";
    }

    // CREATE DATABASE / USE'yi zaten PHP halletti, atla bunu
    $sql = preg_replace('/CREATE\s+DATABASE[^;]*;/i', '', $sql) ?? $sql;
    $sql = preg_replace('/^\s*USE\s+\w+\s*;/im', '', $sql) ?? $sql;

    // DELIMITER bloklarına göre parçala 
    $parcalar = preg_split('/DELIMITER\s+\$\$|DELIMITER\s+;/i', $sql);
    if (!$parcalar)
        throw new RuntimeException('SQL ayrastırılamadı.');

    foreach ($parcalar as $i => $p) {
        $p = trim($p);
        if ($p === '')
            continue;
        // Çift indeksli parçalar normal SQL, tek indeksli olanlar SP gövdesi olmaktadır
        $ayrac = ($i % 2 === 0) ? ';' : '$$';
        $stmts = explode($ayrac, $p);
        foreach ($stmts as $stmt) {
            $stmt = trim($stmt);
            if ($stmt === '')
                continue;
            $pdo->exec($stmt);
        }
    }
    $sonuclar[] = "Tablolar ve depolanmış işlemler oluşturuldu.";

    // 3) Admin hash'ini gercekleştir
    $hash = password_hash($varsayilanAdminSifre, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("UPDATE kullanicilar SET sifre_hash = ? WHERE eposta = ?");
    $stmt->execute([$hash, $varsayilanAdminEposta]);

    if ($stmt->rowCount() === 0) {
        // Admin satırı yoksa oluşturan kod
        $stmt = $pdo->prepare(
            "INSERT INTO kullanicilar (ad, soyad, eposta, sifre_hash, rol, durum)
             VALUES ('Sistem', 'Yonetici', ?, ?, 'admin', 'aktif')"
        );
        $stmt->execute([$varsayilanAdminEposta, $hash]);
        $sonuclar[] = "Admin hesabı oluşturuldu.";
    } else {
        $sonuclar[] = "Admin hesabı şifresi yenilendi.";
    }

} catch (Throwable $e) {
    $hata = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="tr">

<head>
    <meta charset="UTF-8">
    <title>Kurulum · Kampüsten</title>
    <link href="<?= APP_URL ?>/assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= APP_URL ?>/assets/css/custom.css" rel="stylesheet">
</head>

<body>
    <div class="container py-5" style="max-width: 720px">
        <h1 class="h3 mb-4">Kampüsten · Kurulum</h1>

        <?php if ($hata): ?>
            <div class="alert alert-danger">
                <strong>Hata:</strong> <?= htmlspecialchars($hata) ?>
            </div>
        <?php else: ?>
            <div class="alert alert-success">
                <strong>Kurulum tamamlandı!</strong>
            </div>
            <ul>
                <?php foreach ($sonuclar as $s): ?>
                    <li><?= htmlspecialchars($s) ?></li>
                <?php endforeach; ?>
            </ul>
            <div class="k-card mt-3">
                <h2 class="h5">Varsayılan yönetici</h2>
                <p class="mb-1"><strong>E-posta:</strong> <?= htmlspecialchars($varsayilanAdminEposta) ?></p>
                <p class="mb-3"><strong>Şifre:</strong> <code><?= htmlspecialchars($varsayilanAdminSifre) ?></code></p>
                <a href="<?= APP_URL ?>/admin/giris.php" class="btn btn-primary">Yönetim paneline git</a>
                <a href="<?= APP_URL ?>/" class="btn btn-link">Anasayfaya dön</a>
            </div>
            <div class="alert alert-warning mt-3 small">
                Güvenlik için bu dosyayı (<code>kurulum.php</code>) artık silebilir veya
                farklı bir konuma taşıyabilirsiniz.
            </div>
        <?php endif; ?>
    </div>
</body>

</html>