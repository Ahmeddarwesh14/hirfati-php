<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';

// منع أي output قبل JSON يكسر الاستجابة
ini_set('display_errors', '0');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'msg' => 'Method Not Allowed'], 405);
}

$user = currentUser();
if (!$user) {
    jsonResponse(['ok' => false, 'msg' => 'يجب تسجيل الدخول أولاً.'], 401);
}
if ($user['role'] !== 'customer') {
    jsonResponse(['ok' => false, 'msg' => 'التقييم للزبائن فقط.'], 403);
}

verifyCsrf();

$craftsmanId = (int)($_POST['craftsman_id'] ?? 0);
$ratingRaw   = $_POST['rating'] ?? '';
$rating      = (int)$ratingRaw;
$comment     = mb_substr(clean($_POST['comment'] ?? ''), 0, 500);

// ── Validation ─────────────────────────────────────────────
if ($craftsmanId <= 0) {
    jsonResponse(['ok' => false, 'msg' => 'craftsman_id غير صحيح.'], 400);
}

// FIX: تأكد أن القيمة وصلت وهي رقم بين 1 و 5
if ($ratingRaw === '' || $ratingRaw === null) {
    jsonResponse(['ok' => false, 'msg' => 'حقل rating لم يصل للخادم.'], 400);
}
if ($rating < 1 || $rating > 5) {
    jsonResponse([
        'ok'  => false,
        'msg' => 'يرجى اختيار عدد النجوم (القيمة الواصلة: ' . htmlspecialchars($ratingRaw) . ')',
    ], 400);
}

$craftsman = getCraftsman($craftsmanId);
if (!$craftsman) {
    jsonResponse(['ok' => false, 'msg' => 'الحرفي غير موجود.'], 404);
}
if ((int)$craftsman['user_id'] === (int)$user['id']) {
    jsonResponse(['ok' => false, 'msg' => 'لا يمكنك تقييم نفسك.'], 403);
}
if (hasReviewed($craftsmanId, (int)$user['id'])) {
    jsonResponse(['ok' => false, 'msg' => 'لقد قيّمت هذا الحرفي مسبقاً.'], 409);
}

// ── حفظ التقييم ────────────────────────────────────────────
try {
    queryInsert(
        "INSERT INTO reviews (craftsman_id, customer_id, rating, comment)
         VALUES (?, ?, ?, ?)",
        [$craftsmanId, (int)$user['id'], $rating, $comment ?: null]
    );

    $updated = queryOne(
        "SELECT avg_rating, total_reviews FROM craftsmen WHERE id = ?",
        [$craftsmanId]
    );

    jsonResponse([
        'ok'            => true,
        'msg'           => 'تم إرسال تقييمك بنجاح!',
        'avg_rating'    => number_format((float)($updated['avg_rating'] ?? 0), 1),
        'total_reviews' => (int)($updated['total_reviews'] ?? 0),
        'reviewer'      => e($user['full_name']),
        'rating'        => $rating,
        'comment'       => e($comment),
    ]);

} catch (\PDOException $ex) {
    error_log('Review DB error: ' . $ex->getMessage());
    // إذا كان خطأ duplicate key
    if ($ex->getCode() === '23000') {
        jsonResponse(['ok' => false, 'msg' => 'قيّمت هذا الحرفي مسبقاً.'], 409);
    }
    jsonResponse(['ok' => false, 'msg' => 'خطأ في قاعدة البيانات.'], 500);
}
