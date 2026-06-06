<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'msg' => 'Method Not Allowed'], 405);
}

requireCraftsman();
verifyCsrf();

$user        = currentUser();
$craftsmanId = (int)($_POST['craftsman_id'] ?? 0);

$craftsman = getCraftsman($craftsmanId);
if (!$craftsman || (int)$craftsman['user_id'] !== (int)$user['id']) {
    jsonResponse(['ok' => false, 'msg' => 'غير مصرح.'], 403);
}

// ── قراءة وتنظيف البيانات ─────────────────────────────────
$fullName   = mb_substr(clean($_POST['full_name']   ?? ''), 0, 150);
$whatsapp   = mb_substr(cleanPhone($_POST['whatsapp'] ?? ''), 0, 20);
$profId     = (int)($_POST['profession_id'] ?? 0);
$areaId     = (int)($_POST['area_id']       ?? 0);
$yearsExp   = max(0, min(50, (int)($_POST['years_exp'] ?? 0)));
$bio        = mb_substr(clean($_POST['bio'] ?? ''), 0, 500);

// ── Validation ────────────────────────────────────────────
$errors = [];
if (mb_strlen($fullName) < 3)         $errors[] = 'الاسم يجب أن يكون 3 أحرف على الأقل.';
if (!preg_match('/^\d{7,15}$/', $whatsapp)) $errors[] = 'رقم الواتساب غير صحيح.';
if ($profId <= 0)                      $errors[] = 'اختر مهنة صحيحة.';
if ($areaId <= 0)                      $errors[] = 'اختر منطقة صحيحة.';

// التحقق من وجود المهنة والمنطقة
if (empty($errors)) {
    if (!queryOne("SELECT id FROM professions WHERE id = ?", [$profId]))
        $errors[] = 'المهنة غير موجودة.';
    if (!queryOne("SELECT id FROM areas WHERE id = ?", [$areaId]))
        $errors[] = 'المنطقة غير موجودة.';
}

if (!empty($errors)) {
    jsonResponse(['ok' => false, 'msg' => implode(' | ', $errors)], 422);
}

// ── التحديث ───────────────────────────────────────────────
try {
    // تحديث اسم المستخدم
    query(
        "UPDATE users SET full_name = ?, updated_at = NOW() WHERE id = ?",
        [$fullName, (int)$user['id']]
    );

    // تحديث بيانات الحرفي
    query(
        "UPDATE craftsmen SET
            profession_id = ?, area_id = ?, whatsapp = ?,
            years_exp = ?, bio = ?, updated_at = NOW()
         WHERE id = ?",
        [$profId, $areaId, $whatsapp, $yearsExp, $bio ?: null, $craftsmanId]
    );

    // تحديث الجلسة
    $_SESSION['user']['full_name'] = $fullName;

    jsonResponse(['ok' => true, 'msg' => 'تم حفظ التغييرات بنجاح ✅']);

} catch (\PDOException $e) {
    error_log('Profile update error: ' . $e->getMessage());
    jsonResponse(['ok' => false, 'msg' => 'حدث خطأ في الحفظ، يرجى المحاولة لاحقاً.'], 500);
}
