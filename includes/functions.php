<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

// ── XSS Protection ─────────────────────────────────────────
function e(mixed $v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ── Sanitize input ─────────────────────────────────────────
function clean(string $s): string
{
    return trim(strip_tags($s));
}

function cleanPhone(string $p): string
{
    return preg_replace('/[^0-9+]/', '', $p);
}

// ── Stars HTML ─────────────────────────────────────────────
function starsHtml(float $rating, string $size = ''): string
{
    $cls  = $size ? "stars stars-$size" : 'stars';
    $html = "<span class=\"$cls\">";
    for ($i = 1; $i <= 5; $i++) {
        $html .= ($i <= round($rating)) ? '★' : '☆';
    }
    return $html . '</span>';
}

// ── WhatsApp link ──────────────────────────────────────────
function waLink(string $number, string $name = ''): string
{
    $num = preg_replace('/\D/', '', $number);
    $msg = urlencode("السلام عليكم، رأيت ملفك على منصة حرفتي وأريد الاستفسار عن خدماتك.");
    return "https://wa.me/$num?text=$msg";
}

// ── Avatar URL ─────────────────────────────────────────────
function avatarUrl(?string $avatar): string
{
    return $avatar
        ? '/' . ltrim($avatar, '/')
        : '/assets/img/default-avatar.svg';
}

// ── Portfolio image URL ────────────────────────────────────
function portfolioUrl(string $filename): string
{
    return UPLOAD_URL . 'portfolio/' . $filename;
}

// ── Upload image securely ──────────────────────────────────
function uploadImage(array $file, string $folder = 'portfolio'): array
{
    // فحص الأخطاء الأساسية
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'msg' => 'فشل في رفع الملف.'];
    }

    // فحص الحجم
    if ($file['size'] > UPLOAD_MAX_MB * 1024 * 1024) {
        return ['ok' => false, 'msg' => 'الملف أكبر من ' . UPLOAD_MAX_MB . ' ميجابايت.'];
    }

    // فحص MIME الحقيقي (وليس الـ header المُرسل)
    $finfo    = finfo_open(FILEINFO_MIME_TYPE);
    $realMime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($realMime, ALLOWED_MIME, true)) {
        return ['ok' => false, 'msg' => 'نوع الملف غير مسموح. استخدم JPG أو PNG أو WebP.'];
    }

    // فحص الامتداد
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXT, true)) {
        return ['ok' => false, 'msg' => 'امتداد الملف غير مسموح.'];
    }

    // اسم فريد
    $filename = bin2hex(random_bytes(8)) . '_' . time() . '.' . $ext;
    $dest     = UPLOAD_PATH . $folder . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'msg' => 'تعذّر حفظ الملف على السيرفر.'];
    }

    return ['ok' => true, 'filename' => $filename];
}

// ── JSON response (لـ API) ─────────────────────────────────
function jsonResponse(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// ══════════════════════════════════════════════════════════
// ── Database Query Helpers ─────────────────────────────────
// ══════════════════════════════════════════════════════════

function getProfessions(): array
{
    return queryAll(
        "SELECT * FROM professions WHERE is_active = 1 ORDER BY sort_order"
    );
}

function getAreas(): array
{
    return queryAll("SELECT * FROM areas ORDER BY sort_order");
}

// ── قائمة الحرفيين مع فلاتر ──────────────────────────────
function getCraftsmen(
    int    $profId  = 0,
    int    $areaId  = 0,
    string $search  = '',
    string $sort    = 'rating',
    int    $page    = 1,
    int    $perPage = 12
): array {
    $where  = ['c.is_available = 1', 'u.is_active = 1'];
    $params = [];

    if ($profId > 0) { $where[] = 'c.profession_id = ?'; $params[] = $profId; }
    if ($areaId > 0) { $where[] = 'c.area_id = ?';       $params[] = $areaId; }
    if ($search !== '') {
        $where[]  = '(u.full_name LIKE ? OR p.name_ar LIKE ?)';
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    $orderBy = match($sort) {
        'newest' => 'c.id DESC',
        'exp'    => 'c.years_exp DESC',
        default  => 'c.avg_rating DESC, c.total_reviews DESC',
    };

    $whereStr = implode(' AND ', $where);
    $offset   = ($page - 1) * $perPage;

    // العدد الكلي
    $total = (int) queryOne(
        "SELECT COUNT(*) AS n
         FROM craftsmen c
         JOIN users u       ON u.id = c.user_id
         JOIN professions p ON p.id = c.profession_id
         WHERE $whereStr",
        $params
    )['n'];

    // النتائج
    $rows = queryAll(
        "SELECT c.id, c.avg_rating, c.total_reviews, c.years_exp,
                c.is_available, c.is_verified, c.whatsapp, c.cover_image,
                u.full_name, u.avatar,
                p.name_ar AS prof_name, p.icon AS prof_icon, p.color AS prof_color,
                a.name_ar AS area_name
         FROM craftsmen c
         JOIN users u       ON u.id = c.user_id
         JOIN professions p ON p.id = c.profession_id
         JOIN areas a       ON a.id = c.area_id
         WHERE $whereStr
         ORDER BY $orderBy
         LIMIT ? OFFSET ?",
        [...$params, $perPage, $offset]
    );

    return ['rows' => $rows, 'total' => $total, 'pages' => (int)ceil($total / $perPage)];
}

// ── ملف حرفي كامل ─────────────────────────────────────────
function getCraftsman(int $id): ?array
{
    return queryOne(
        "SELECT c.*, u.full_name, u.phone, u.email, u.avatar,
                p.name_ar AS prof_name, p.icon AS prof_icon, p.color AS prof_color,
                a.name_ar AS area_name
         FROM craftsmen c
         JOIN users u       ON u.id = c.user_id
         JOIN professions p ON p.id = c.profession_id
         JOIN areas a       ON a.id = c.area_id
         WHERE c.id = ?",
        [$id]
    );
}

function getCraftsmanByUserId(int $userId): ?array
{
    return queryOne(
        "SELECT c.*, u.full_name, u.phone, u.email, u.avatar,
                p.name_ar AS prof_name, a.name_ar AS area_name
         FROM craftsmen c
         JOIN users u       ON u.id = c.user_id
         JOIN professions p ON p.id = c.profession_id
         JOIN areas a       ON a.id = c.area_id
         WHERE c.user_id = ?",
        [$userId]
    );
}

// ── صور المعرض ────────────────────────────────────────────
function getPortfolio(int $craftsmanId): array
{
    return queryAll(
        "SELECT * FROM portfolio_images
         WHERE craftsman_id = ?
         ORDER BY sort_order ASC, id ASC",
        [$craftsmanId]
    );
}

// ── التقييمات ─────────────────────────────────────────────
function getReviews(int $craftsmanId, int $limit = 20): array
{
    return queryAll(
        "SELECT r.id, r.rating, r.comment, r.created_at,
                u.full_name, u.avatar
         FROM reviews r
         JOIN users u ON u.id = r.customer_id
         WHERE r.craftsman_id = ? AND r.is_approved = 1
         ORDER BY r.created_at DESC
         LIMIT ?",
        [$craftsmanId, $limit]
    );
}

// ── هل قيّم هذا الزبون هذا الحرفي؟ ──────────────────────
function hasReviewed(int $craftsmanId, int $customerId): bool
{
    $r = queryOne(
        "SELECT id FROM reviews WHERE craftsman_id = ? AND customer_id = ?",
        [$craftsmanId, $customerId]
    );
    return $r !== null;
}

// ── إحصائيات الحرفي ───────────────────────────────────────
function getCraftsmanStats(int $craftsmanId): array
{
    return [
        'reviews'  => (int)(queryOne(
            "SELECT COUNT(*) AS n FROM reviews WHERE craftsman_id = ? AND is_approved = 1",
            [$craftsmanId]
        )['n'] ?? 0),
        'portfolio' => (int)(queryOne(
            "SELECT COUNT(*) AS n FROM portfolio_images WHERE craftsman_id = ?",
            [$craftsmanId]
        )['n'] ?? 0),
    ];
}

// ── Pagination HTML ────────────────────────────────────────
function paginationHtml(int $current, int $total, string $baseUrl): string
{
    if ($total <= 1) return '';
    $html = '<nav><ul class="pagination justify-content-center gap-1">';
    for ($i = 1; $i <= $total; $i++) {
        $active = ($i === $current) ? 'active' : '';
        $html  .= "<li class=\"page-item $active\">
                    <a class=\"page-link\" href=\"{$baseUrl}&page={$i}\">$i</a>
                   </li>";
    }
    return $html . '</ul></nav>';
}


// ══════════════════════════════════════════════════════════
// ── secureUpload: نسخة محسّنة بـ fallback لـ finfo ────────
// ══════════════════════════════════════════════════════════
function secureUpload(array $file, string $folder = 'portfolio'): array
{
    // 1. فحص أخطاء الرفع
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errMsg = match($file['error']) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'الملف أكبر من الحجم المسموح.',
            UPLOAD_ERR_PARTIAL   => 'الملف لم يُرفع كاملاً.',
            UPLOAD_ERR_NO_TMP_DIR => 'مجلد temp غير موجود على الخادم.',
            UPLOAD_ERR_CANT_WRITE => 'لا يمكن الكتابة على القرص.',
            default => 'خطأ غير معروف رقم ' . $file['error'],
        };
        return ['ok' => false, 'msg' => $errMsg];
    }

    // 2. فحص الحجم
    $maxBytes = UPLOAD_MAX_MB * 1024 * 1024;
    if ($file['size'] > $maxBytes) {
        return ['ok' => false, 'msg' => 'الملف أكبر من ' . UPLOAD_MAX_MB . ' MB.'];
    }

    // 3. فحص أن الملف مُرفوع فعلاً (وليس ملفاً محلياً)
    if (!is_uploaded_file($file['tmp_name'])) {
        return ['ok' => false, 'msg' => 'ملف غير صالح.'];
    }

    // 4. الحصول على الامتداد الحقيقي من اسم الملف
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXT, true)) {
        return ['ok' => false, 'msg' => "امتداد .$ext غير مسموح. استخدم: " . implode(', ', ALLOWED_EXT)];
    }

    // 5. فحص MIME — مع fallback إذا لم يكن finfo متاحاً
    $realMime = null;

    if (function_exists('finfo_open')) {
        $finfo    = finfo_open(FILEINFO_MIME_TYPE);
        $realMime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
    } elseif (function_exists('mime_content_type')) {
        // fallback أقدم
        $realMime = mime_content_type($file['tmp_name']);
    }

    if ($realMime !== null && !in_array($realMime, ALLOWED_MIME, true)) {
        return ['ok' => false, 'msg' => "نوع الملف ($realMime) غير مسموح."];
    }

    // إذا لم يكن finfo ولا mime_content_type متاحَين،
    // نتحقق من magic bytes يدوياً
    if ($realMime === null) {
        $handle = fopen($file['tmp_name'], 'rb');
        $bytes  = fread($handle, 12);
        fclose($handle);

        $isJpeg = substr($bytes, 0, 3) === "\xFF\xD8\xFF";
        $isPng  = substr($bytes, 0, 8) === "\x89PNG\r\n\x1A\n";
        $isWebp = substr($bytes, 0, 4) === 'RIFF' && substr($bytes, 8, 4) === 'WEBP';

        if (!$isJpeg && !$isPng && !$isWebp) {
            return ['ok' => false, 'msg' => 'محتوى الملف لا يطابق صورة صالحة.'];
        }
    }

    // 6. التأكد من أن مجلد الرفع موجود وقابل للكتابة
    $uploadDir = UPLOAD_PATH . $folder . '/';
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            return ['ok' => false, 'msg' => 'تعذّر إنشاء مجلد الرفع على الخادم.'];
        }
    }
    if (!is_writable($uploadDir)) {
        return ['ok' => false, 'msg' => 'مجلد الرفع غير قابل للكتابة. غيّر الصلاحيات إلى 755.'];
    }

    // 7. اسم ملف فريد وآمن
    $filename = bin2hex(random_bytes(10)) . '_' . time() . '.' . $ext;
    $dest     = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'msg' => 'فشل نقل الملف إلى مجلد الرفع.'];
    }

    return ['ok' => true, 'filename' => $filename];
}
