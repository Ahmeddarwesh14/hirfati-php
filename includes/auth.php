<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

// ── تهيئة الجلسة الآمنة ───────────────────────────────────
function sessionStart(): void
{
    if (session_status() !== PHP_SESSION_NONE) return;

    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'secure'   => false,   // → true عند استخدام HTTPS
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    // تجديد الجلسة كل 30 دقيقة لمنع Session Fixation
    if (!isset($_SESSION['_created'])) {
        $_SESSION['_created'] = time();
    } elseif (time() - $_SESSION['_created'] > 1800) {
        session_regenerate_id(true);
        $_SESSION['_created'] = time();
    }
}

// ── CSRF ───────────────────────────────────────────────────
function csrfToken(): string
{
    sessionStart();
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrfField(): string
{
    return '<input type="hidden" name="_csrf" value="' . csrfToken() . '">';
}

function verifyCsrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $submitted = $_POST['_csrf'] ?? '';
        if (!hash_equals(csrfToken(), $submitted)) {
            http_response_code(403);
            die('طلب غير مصرح به (CSRF).');
        }
    }
}

// ── بيانات المستخدم الحالي ────────────────────────────────
function currentUser(): ?array
{
    sessionStart();
    return $_SESSION['user'] ?? null;
}

function isLoggedIn(): bool
{
    return currentUser() !== null;
}

function isCraftsman(): bool
{
    $u = currentUser();
    return $u !== null && $u['role'] === 'craftsman';
}

function isAdmin(): bool
{
    $u = currentUser();
    return $u !== null && $u['role'] === 'admin';
}

function requireLogin(string $redirect = '/pages/login.php'): void
{
    if (!isLoggedIn()) {
        $_SESSION['_after_login'] = $_SERVER['REQUEST_URI'];
        header("Location: $redirect");
        exit;
    }
}

function requireCraftsman(): void
{
    requireLogin();
    if (!isCraftsman()) {
        setFlash('danger', 'هذه الصفحة للحرفيين فقط.');
        header('Location: /index.php');
        exit;
    }
}

// ── تسجيل الدخول ──────────────────────────────────────────
function login(string $phone, string $password): array
{
    // فحص Rate Limiting
    $key      = 'login_' . preg_replace('/\D/', '', $phone);
    $attempts = $_SESSION[$key . '_count'] ?? 0;
    $lastTime = $_SESSION[$key . '_time']  ?? 0;

    if ($attempts >= MAX_LOGIN_ATTEMPTS) {
        $diff = time() - $lastTime;
        if ($diff < LOGIN_LOCKOUT_SEC) {
            $remaining = ceil((LOGIN_LOCKOUT_SEC - $diff) / 60);
            return ['ok' => false, 'msg' => "كثرة المحاولات. حاول بعد $remaining دقيقة."];
        }
        // انتهت مدة الحظر - إعادة الضبط
        unset($_SESSION[$key . '_count'], $_SESSION[$key . '_time']);
        $attempts = 0;
    }

    $user = queryOne(
        "SELECT * FROM users WHERE phone = ? AND is_active = 1 LIMIT 1",
        [$phone]
    );

    if (!$user || !password_verify($password, $user['password_hash'])) {
        $_SESSION[$key . '_count'] = $attempts + 1;
        $_SESSION[$key . '_time']  = time();
        $left = MAX_LOGIN_ATTEMPTS - ($attempts + 1);
        $msg  = $left > 0
            ? "رقم الهاتف أو كلمة المرور غير صحيحة. ($left محاولات متبقية)"
            : 'تم تجاوز الحد. حسابك محظور مؤقتاً.';
        return ['ok' => false, 'msg' => $msg];
    }

    // نجح الدخول — مسح المحاولات
    unset($_SESSION[$key . '_count'], $_SESSION[$key . '_time']);

    // تجديد الجلسة لمنع Session Fixation
    session_regenerate_id(true);

    $_SESSION['user'] = [
        'id'        => $user['id'],
        'full_name' => $user['full_name'],
        'phone'     => $user['phone'],
        'email'     => $user['email'],
        'role'      => $user['role'],
        'avatar'    => $user['avatar'],
    ];

    // إذا كان حرفياً، احفظ ID الحرفي
    if ($user['role'] === 'craftsman') {
        $c = queryOne("SELECT id FROM craftsmen WHERE user_id = ?", [$user['id']]);
        if ($c) $_SESSION['user']['craftsman_id'] = $c['id'];
    }

    return ['ok' => true];
}

// ── تسجيل الخروج ──────────────────────────────────────────
function logout(): void
{
    sessionStart();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// ── Flash Messages ─────────────────────────────────────────
function setFlash(string $type, string $msg): void
{
    sessionStart();
    $_SESSION['_flash'] = ['type' => $type, 'msg' => $msg];
}

function getFlash(): ?array
{
    sessionStart();
    $flash = $_SESSION['_flash'] ?? null;
    unset($_SESSION['_flash']);
    return $flash;
}
