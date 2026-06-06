<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'msg' => 'Method Not Allowed'], 405);
}

requireCraftsman();
verifyCsrf();

$user    = currentUser();
$imageId = (int)($_POST['image_id'] ?? 0);

if ($imageId <= 0) {
    jsonResponse(['ok' => false, 'msg' => 'بيانات غير صحيحة.'], 400);
}

// جلب الصورة مع التحقق من الملكية
$image = queryOne(
    "SELECT pi.*, c.user_id, c.id AS craftsman_id, c.cover_image
     FROM portfolio_images pi
     JOIN craftsmen c ON c.id = pi.craftsman_id
     WHERE pi.id = ?",
    [$imageId]
);

if (!$image) {
    jsonResponse(['ok' => false, 'msg' => 'الصورة غير موجودة.'], 404);
}

if ((int)$image['user_id'] !== (int)$user['id']) {
    jsonResponse(['ok' => false, 'msg' => 'غير مصرح.'], 403);
}

// حذف الملف
$filePath = UPLOAD_PATH . 'portfolio/' . $image['filename'];
if (file_exists($filePath)) @unlink($filePath);

// حذف من قاعدة البيانات
query("DELETE FROM portfolio_images WHERE id = ?", [$imageId]);

// إذا كانت هي صورة الغلاف، استبدلها بالتالية
if ($image['cover_image'] === $image['filename']) {
    $next = queryOne(
        "SELECT filename FROM portfolio_images WHERE craftsman_id = ? ORDER BY sort_order, id LIMIT 1",
        [(int)$image['craftsman_id']]
    );
    query(
        "UPDATE craftsmen SET cover_image = ? WHERE id = ?",
        [$next['filename'] ?? null, (int)$image['craftsman_id']]
    );
}

$remaining = (int)(queryOne(
    "SELECT COUNT(*) AS n FROM portfolio_images WHERE craftsman_id = ?",
    [(int)$image['craftsman_id']]
)['n'] ?? 0);

jsonResponse(['ok' => true, 'remaining' => $remaining]);
