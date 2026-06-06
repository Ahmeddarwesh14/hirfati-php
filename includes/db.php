<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST, DB_NAME, DB_CHARSET
        );
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_FOUND_ROWS   => true,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // لا تعرض تفاصيل الخطأ للمستخدم
            error_log('DB Error: ' . $e->getMessage());
            http_response_code(500);
            die('<div style="font-family:Cairo,sans-serif;text-align:center;padding:50px;direction:rtl">
                 <h2>خطأ في الاتصال بقاعدة البيانات</h2>
                 <p>يرجى المحاولة لاحقاً أو التواصل مع الدعم.</p></div>');
        }
    }
    return $pdo;
}

// ── Helper: تنفيذ استعلام مع معاملات ──────────────────────
function query(string $sql, array $params = []): \PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

// ── Helper: صف واحد ───────────────────────────────────────
function queryOne(string $sql, array $params = []): ?array
{
    $row = query($sql, $params)->fetch();
    return $row ?: null;
}

// ── Helper: كل الصفوف ─────────────────────────────────────
function queryAll(string $sql, array $params = []): array
{
    return query($sql, $params)->fetchAll();
}

// ── Helper: INSERT وإرجاع ID ─────────────────────────────
function queryInsert(string $sql, array $params = []): int
{
    query($sql, $params);
    return (int) db()->lastInsertId();
}
