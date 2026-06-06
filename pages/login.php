<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';

// إعادة توجيه إذا كان مسجلاً
if (isLoggedIn()) { header('Location: /index.php'); exit; }

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $phone    = cleanPhone($_POST['phone']    ?? '');
    $password = $_POST['password'] ?? '';

    if (!$phone)    $errors[] = 'رقم الهاتف مطلوب.';
    if (!$password) $errors[] = 'كلمة المرور مطلوبة.';

    if (empty($errors)) {
        $result = login($phone, $password);
        if ($result['ok']) {
            $redirect = $_SESSION['_after_login'] ?? '/index.php';
            unset($_SESSION['_after_login']);
            header("Location: $redirect"); exit;
        }
        $errors[] = $result['msg'];
    }
}

$pageTitle = 'تسجيل الدخول — حرفتي';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-page">
  <div class="auth-card">
    <!-- Logo -->
    <div class="text-center mb-4">
      <div class="logo-box-xl mx-auto mb-2">🔨</div>
      <h1 class="h4 fw-bold">مرحباً بك 👋</h1>
      <p class="text-muted small">سجّل دخولك للوصول لحسابك</p>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger rounded-3 small" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <?= e($errors[0]) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="/pages/login.php" novalidate>
      <?= csrfField() ?>

      <div class="mb-3">
        <label class="form-label fw-semibold small" for="phone">رقم الهاتف</label>
        <div class="input-group">
          <span class="input-group-text bg-light border-end-0">
            <i class="bi bi-phone text-muted"></i>
          </span>
          <input type="tel" id="phone" name="phone"
                 class="form-control border-start-0 ps-0"
                 value="<?= e($_POST['phone'] ?? '') ?>"
                 placeholder="07XXXXXXXXX"
                 required autocomplete="tel" dir="ltr"/>
        </div>
      </div>

      <div class="mb-4">
        <label class="form-label fw-semibold small" for="password">كلمة المرور</label>
        <div class="input-group">
          <span class="input-group-text bg-light border-end-0">
            <i class="bi bi-lock text-muted"></i>
          </span>
          <input type="password" id="password" name="password"
                 class="form-control border-start-0 ps-0"
                 placeholder="••••••••"
                 required autocomplete="current-password"/>
          <button type="button" class="input-group-text bg-light toggle-pass"
                  data-target="password" aria-label="إظهار/إخفاء كلمة المرور">
            <i class="bi bi-eye text-muted"></i>
          </button>
        </div>
      </div>

      <button type="submit" class="btn btn-primary-custom w-100 py-2">
        <i class="bi bi-box-arrow-in-right me-2"></i>تسجيل الدخول
      </button>
    </form>

    <hr class="my-3"/>

    <p class="text-center small mb-0">
      ليس لديك حساب؟
      <a href="/pages/register.php" class="text-orange fw-bold">سجّل الآن</a>
    </p>

    <!-- Test hint (remove in production) -->
    <div class="alert alert-info mt-3 small rounded-3 mb-0">
      <i class="bi bi-info-circle me-1"></i>
      <strong>للتجربة:</strong> هاتف <code dir="ltr">07501234567</code> — كلمة المرور <code>123456</code>
    </div>
  </div>
</div>

<script>
document.querySelectorAll('.toggle-pass').forEach(btn => {
  btn.addEventListener('click', () => {
    const inp = document.getElementById(btn.dataset.target);
    const icon = btn.querySelector('i');
    if (inp.type === 'password') {
      inp.type = 'text';
      icon.className = 'bi bi-eye-slash text-muted';
    } else {
      inp.type = 'password';
      icon.className = 'bi bi-eye text-muted';
    }
  });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
