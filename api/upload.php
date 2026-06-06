<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

// منع عرض أي أخطاء PHP في الـ output (تُكسر JSON)
ini_set('display_errors', '0');
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'msg' => 'Method Not Allowed'], 405);
}

$user = currentUser();
if (!$user) {
    jsonResponse(['ok' => false, 'msg' => 'يجب تسجيل الدخول.'], 401);
}

verifyCsrf();

$type = trim($_POST['type'] ?? '');

// ══════════════════════════════════════════════════════════
// رفع الأفاتار
// ══════════════════════════════════════════════════════════
if ($type === 'avatar') {
    if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        jsonResponse(['ok' => false, 'msg' => 'لم يتم استقبال الملف.'], 400);
    }

    $result = secureUpload($_FILES['file'], 'avatars');
    if (!$result['ok']) {
        jsonResponse($result, 400);
    }

    // حذف الأفاتار القديم
    $old = queryOne("SELECT avatar FROM users WHERE id = ?", [(int)$user['id']]);
    if (!empty($old['avatar'])) {
        $oldPath = __DIR__ . '/../' . ltrim($old['avatar'], '/');
        if (file_exists($oldPath) && strpos($oldPath, 'uploads/avatars/') !== false) {
            @unlink($oldPath);
        }
    }

    query(
        "UPDATE users SET avatar = ? WHERE id = ?",
        ['assets/uploads/avatars/' . $result['filename'], (int)$user['id']]
    );
    $_SESSION['user']['avatar'] = 'assets/uploads/avatars/' . $result['filename'];

    jsonResponse(['ok' => true, 'url' => '/assets/uploads/avatars/' . $result['filename']]);
}

// ══════════════════════════════════════════════════════════
// رفع صور المعرض
// ══════════════════════════════════════════════════════════
if ($type === 'portfolio') {
    requireCraftsman();

    $craftsmanId = (int)($_POST['craftsman_id'] ?? 0);
    if ($craftsmanId <= 0) {
        jsonResponse(['ok' => false, 'msg' => 'craftsman_id مطلوب.'], 400);
    }

    $craftsman = getCraftsman($craftsmanId);
    if (!$craftsman) {
        jsonResponse(['ok' => false, 'msg' => 'الحرفي غير موجود.'], 404);
    }
    if ((int)$craftsman['user_id'] !== (int)$user['id']) {
        jsonResponse(['ok' => false, 'msg' => 'غير مصرح.'], 403);
    }

    // التحقق من وجود ملفات
    // PHP يستقبل files[] كـ $_FILES['files']
    if (empty($_FILES['files'])) {
        jsonResponse(['ok' => false, 'msg' => 'لم يتم استقبال أي ملف. تأكد من اسم الحقل files[].'], 400);
    }

    // فحص الحد الأقصى
    $current = (int)(queryOne(
        "SELECT COUNT(*) AS n FROM portfolio_images WHERE craftsman_id = ?",
        [$craftsmanId]
    )['n'] ?? 0);

    if ($current >= UPLOAD_MAX_PORTFOLIO) {
        jsonResponse(['ok' => false, 'msg' => 'وصلت للحد الأقصى (' . UPLOAD_MAX_PORTFOLIO . ' صور).'], 400);
    }

    // إعادة بناء مصفوفة الملفات بشكل صحيح
    $filesRaw  = $_FILES['files'];
    $fileCount = count($filesRaw['name']);
    $uploaded  = [];
    $errors    = [];

    for ($i = 0; $i < $fileCount; $i++) {
        if ($current + count($uploaded) >= UPLOAD_MAX_PORTFOLIO) {
            $errors[] = 'تجاوزت الحد الأقصى للصور.';
            break;
        }

        // تخطي الملفات الفارغة
        if ($filesRaw['error'][$i] === UPLOAD_ERR_NO_FILE) continue;

        $file = [
            'name'     => $filesRaw['name'][$i],
            'type'     => $filesRaw['type'][$i],
            'tmp_name' => $filesRaw['tmp_name'][$i],
            'error'    => $filesRaw['error'][$i],
            'size'     => $filesRaw['size'][$i],
        ];

        $result = secureUpload($file, 'portfolio');
        if (!$result['ok']) {
            $errors[] = basename($file['name']) . ': ' . $result['msg'];
            continue;
        }

        $imgId = queryInsert(
            "INSERT INTO portfolio_images (craftsman_id, filename, sort_order) VALUES (?,?,?)",
            [$craftsmanId, $result['filename'], $current + count($uploaded)]
        );

        // أول صورة = غلاف الحرفي
        if ($current === 0 && count($uploaded) === 0) {
            query(
                "UPDATE craftsmen SET cover_image = ? WHERE id = ?",
                [$result['filename'], $craftsmanId]
            );
        }

        $uploaded[] = [
            'id'       => $imgId,
            'filename' => $result['filename'],
            'url'      => '/assets/uploads/portfolio/' . $result['filename'],
        ];
    }

    jsonResponse([
        'ok'       => true,
        'uploaded' => $uploaded,
        'errors'   => $errors,
        'total'    => $current + count($uploaded),
    ]);
}

jsonResponse(['ok' => false, 'msg' => 'نوع الرفع غير معروف: ' . htmlspecialchars($type)], 400);
