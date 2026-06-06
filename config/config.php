<?php
declare(strict_types=1);

// ── قاعدة البيانات ─────────────────────────────────────────
define('DB_HOST',    'localhost');
define('DB_NAME',    'hirfati');
define('DB_USER',    'root');      // ← غيّر قبل الرفع للإنتاج
define('DB_PASS',    '');          // ← غيّر قبل الرفع للإنتاج
define('DB_CHARSET', 'utf8mb4');

// ── إعدادات التطبيق ────────────────────────────────────────
define('APP_NAME',    'حرفتي');
define('APP_URL',     'http://localhost');  // ← غيّر لرابط موقعك
define('APP_VERSION', '1.0.0');

// ── الملفات ────────────────────────────────────────────────
define('UPLOAD_MAX_MB',   5);
define('UPLOAD_MAX_PORTFOLIO', 9);   // أقصى عدد صور في المعرض
define('ALLOWED_MIME',  ['image/jpeg','image/png','image/webp']);
define('ALLOWED_EXT',   ['jpg','jpeg','png','webp']);
define('UPLOAD_PATH',   __DIR__ . '/../assets/uploads/');
define('UPLOAD_URL',    '/assets/uploads/');

// ── الجلسة ─────────────────────────────────────────────────
define('SESSION_NAME',     'hirfati_s');
define('SESSION_LIFETIME', 7200);   // ساعتان

// ── Rate Limiting للتسجيل ──────────────────────────────────
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_SEC',  900);  // 15 دقيقة
