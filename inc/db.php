<?php
//database tetikleyicisi

declare(strict_types=1);

require_once __DIR__ . '/config.php';

final class Db
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $host = env('DB_HOST', 'localhost');
        $port = env('DB_PORT', '3306');
        $isim = env('DB_NAME', 'kampusten');
        $kul = env('DB_USER', 'root');
        $sifre = env('DB_PASSWORD', '');
        $karakter = env('DB_CHARSET', 'utf8mb4');

        $dsn = "mysql:host={$host};port={$port};dbname={$isim};charset={$karakter}";

        $secenekler = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$karakter} COLLATE utf8mb4_unicode_ci",
        ];

        try {
            self::$pdo = new PDO($dsn, $kul, $sifre, $secenekler);
        } catch (PDOException $e) {
            if (env('APP_ENV') === 'development') {
                throw $e;
            }
            http_response_code(500);
            exit(json_encode([
                'status' => 'error',
                'data' => null,
                'message' => 'Veritabanina baglanilamadi.'
            ], JSON_UNESCAPED_UNICODE));
        }

        return self::$pdo;
    }

    /**
     * Stored procedure cagrir, tek satir doner.
     */
    public static function spTek(string $sp, array $params = []): array|false
    {
        $stmt = self::cagir($sp, $params);
        $satir = $stmt->fetch();
        $stmt->closeCursor();
        return $satir;
    }

    /**
     * Stored procedure cagrir, satir dizisi doner.
     */
    public static function spListe(string $sp, array $params = []): array
    {
        $stmt = self::cagir($sp, $params);
        $sonuc = $stmt->fetchAll();
        $stmt->closeCursor();
        return $sonuc;
    }

    /**
     * Geri donus istemeyen stored procedure cagrisi.
     */
    public static function spCalistir(string $sp, array $params = []): void
    {
        $stmt = self::cagir($sp, $params);
        $stmt->closeCursor();
    }

    private static function cagir(string $sp, array $params): PDOStatement
    {
        $tireler = implode(',', array_fill(0, count($params), '?'));
        $sql = "CALL {$sp}({$tireler})";
        $stmt = self::pdo()->prepare($sql);
        foreach (array_values($params) as $i => $deger) {
            $tip = PDO::PARAM_STR;
            if ($deger === null) {
                $tip = PDO::PARAM_NULL;
            } elseif (is_int($deger)) {
                $tip = PDO::PARAM_INT;
            } elseif (is_bool($deger)) {
                $tip = PDO::PARAM_INT;
                $deger = $deger ? 1 : 0;
            }
            $stmt->bindValue($i + 1, $deger, $tip);
        }
        $stmt->execute();
        return $stmt;
    }
}
