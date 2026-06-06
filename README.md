# 🔨 حرفتي — Hirfati | PHP + MySQL

منصة ربط الحرفيين اليوميين بالزبائن في مدينة أربيل

---

## 📁 هيكل المشروع

```
hirfati-php/
├── config/
│   └── config.php          ← إعدادات DB والتطبيق
├── includes/
│   ├── auth.php            ← المصادقة + CSRF + جلسات
│   ├── db.php              ← PDO singleton
│   ├── functions.php       ← دوال مساعدة + استعلامات
│   ├── header.php          ← HTML head + Navbar
│   └── footer.php          ← Footer + Bottom Nav + Scripts
├── pages/
│   ├── login.php           ← تسجيل الدخول
│   ├── register.php        ← إنشاء حساب
│   ├── dashboard.php       ← لوحة تحكم الحرفي
│   └── logout.php          ← تسجيل الخروج
├── api/
│   ├── review.php          ← إرسال تقييم
│   ├── upload.php          ← رفع صور
│   ├── delete-image.php    ← حذف صورة
│   ├── toggle-available.php← تغيير الحالة
│   └── update-profile.php  ← تحديث الملف الشخصي
├── assets/
│   ├── css/style.css       ← تصميم كامل
│   ├── js/app.js           ← JavaScript
│   ├── img/                ← صور ثابتة
│   └── uploads/            ← صور المستخدمين
├── database/
│   └── schema.sql          ← قاعدة البيانات
├── index.php               ← الصفحة الرئيسية
├── craftsman.php           ← ملف الحرفي
└── .htaccess               ← أمان + توجيه
```

---

## 🚀 التشغيل المحلي (XAMPP / Laragon)

### الخطوة 1 — تثبيت البيئة

| البرنامج | الرابط | ملاحظة |
|----------|--------|--------|
| **XAMPP** | https://www.apachefriends.org | الأسهل |
| **Laragon** | https://laragon.org | الأسرع (موصى به) |

> المطلوب: PHP 8.1+ و MySQL 8+

### الخطوة 2 — نسخ الملفات

**XAMPP:**
```
C:\xampp\htdocs\hirfati\    ← Windows
/opt/lampp/htdocs/hirfati/  ← Linux/Mac
```

**Laragon:**
```
C:\laragon\www\hirfati\
```

### الخطوة 3 — إنشاء قاعدة البيانات

1. افتح المتصفح → `http://localhost/phpmyadmin`
2. اضغط **New** أو **قاعدة بيانات جديدة**
3. الاسم: `hirfati` | Collation: `utf8mb4_unicode_ci`
4. اضغط **Import** → اختر ملف `database/schema.sql`
5. اضغط **Go** ✅

### الخطوة 4 — إعداد الاتصال

افتح `config/config.php` وعدّل:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'hirfati');
define('DB_USER', 'root');
define('DB_PASS', '');        // كلمة مرور phpMyAdmin إن وجدت
```

### الخطوة 5 — التشغيل

افتح المتصفح → `http://localhost/hirfati`

---

## 🌐 الرفع على استضافة cPanel

1. **ارفع الملفات** عبر FTP (FileZilla) إلى مجلد `public_html/hirfati/`
2. **إنشاء قاعدة بيانات** من cPanel → MySQL Databases
3. **استيراد schema.sql** من phpMyAdmin
4. **عدّل config.php** بمعلومات الاستضافة:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'cpanel_user_hirfati');
define('DB_USER', 'cpanel_user_db');
define('DB_PASS', 'كلمة_المرور');
define('APP_URL', 'https://yourdomain.com');
```

---

## 🔑 حسابات تجريبية

| المستخدم | الهاتف | كلمة المرور | الدور |
|----------|--------|-------------|-------|
| أحمد محمد | 07501234567 | 123456 | حرفي (صباغ) |
| كاروان علي | 07502345678 | 123456 | حرفي (كهربائي) |
| سامان حسين | 07503456789 | 123456 | حرفي (نجار) |
| محمد زبون | 07599999999 | 123456 | زبون |

---

## 🔒 الأمان المُطبَّق

- ✅ PDO Prepared Statements (منع SQL Injection)
- ✅ CSRF Token على كل النماذج
- ✅ password_hash() bcrypt cost=12
- ✅ Session Regeneration بعد الدخول
- ✅ XSS Prevention (htmlspecialchars كل مكان)
- ✅ File Upload: MIME حقيقي + امتداد + حجم
- ✅ .htaccess: منع تنفيذ PHP في uploads
- ✅ Rate Limiting لتسجيل الدخول (5 محاولات / 15 دقيقة)
- ✅ Security Headers (X-Frame-Options, CSP, ...)
- ✅ Input Validation + Sanitization

---

## 📦 المتطلبات

- PHP 8.1+
- MySQL 8.0+ (أو MariaDB 10.6+)
- Apache مع mod_rewrite
- امتدادات PHP: `pdo_mysql`, `fileinfo`, `mbstring`, `session`
