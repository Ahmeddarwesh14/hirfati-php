<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) { header('Location: /index.php'); exit; }

$role       = in_array($_GET['role'] ?? '', ['customer','craftsman'], true)
              ? $_GET['role'] : 'customer';
$errors     = [];
$step       = (int)($_POST['step'] ?? 1);
$formData   = $_POST;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $role = in_array($_POST['role'] ?? '', ['customer','craftsman'], true)
            ? $_POST['role'] : 'customer';

    // ── الخطوة الأخيرة — حفظ البيانات ───────────────────
    if ((int)$_POST['step'] === 3 || ($role === 'customer' && (int)$_POST['step'] === 2)) {

        $name     = clean($_POST['full_name'] ?? '');
        $phone    = cleanPhone($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm']  ?? '';

        // Validation
        if (mb_strlen($name) < 3)          $errors[] = 'الاسم يجب أن يكون 3 أحرف على الأقل.';
        if (!preg_match('/^07\d{9}$/', $phone)) $errors[] = 'رقم الهاتف غير صحيح. مثال: 07501234567';
        if (strlen($password) < 8)         $errors[] = 'كلمة المرور 8 أحرف على الأقل.';
        if ($password !== $confirm)        $errors[] = 'كلمتا المرور غير متطابقتين.';

        // فحص التكرار
        if (empty($errors)) {
            $exists = queryOne("SELECT id FROM users WHERE phone = ?", [$phone]);
            if ($exists) $errors[] = 'رقم الهاتف مسجّل مسبقاً.';
        }

        if (empty($errors)) {
            $hash   = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $userId = queryInsert(
                "INSERT INTO users (full_name, phone, password_hash, role) VALUES (?,?,?,?)",
                [$name, $phone, $hash, $role]
            );

            if ($role === 'craftsman') {
                $profId  = (int)($_POST['profession_id'] ?? 1);
                $areaId  = (int)($_POST['area_id']       ?? 1);
                $whatsapp = cleanPhone($_POST['whatsapp'] ?? $phone);
                $yearsExp = max(0, min(50, (int)($_POST['years_exp'] ?? 0)));
                $bio      = mb_substr(clean($_POST['bio'] ?? ''), 0, 500);

                queryInsert(
                    "INSERT INTO craftsmen (user_id, profession_id, area_id, whatsapp, years_exp, bio)
                     VALUES (?,?,?,?,?,?)",
                    [$userId, $profId, $areaId, $whatsapp, $yearsExp, $bio]
                );
            }

            // تسجيل الدخول تلقائياً
            login($phone, $password);
            setFlash('success', '🎉 تم إنشاء حسابك بنجاح! مرحباً بك في حرفتي.');
            header('Location: ' . ($role === 'craftsman' ? '/pages/dashboard.php' : '/index.php'));
            exit;
        }
    }
}

$professions = getProfessions();
$areas       = getAreas();
$pageTitle   = 'إنشاء حساب — حرفتي';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-page">
  <div class="auth-card">
    <div class="text-center mb-4">
      <div class="logo-box-xl mx-auto mb-2">🔨</div>
      <h1 class="h4 fw-bold">إنشاء حساب جديد</h1>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger rounded-3 small" role="alert">
        <ul class="mb-0 ps-3">
          <?php foreach ($errors as $e): ?>
            <li><?= e($e) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <!-- Role Selector -->
    <div class="role-selector mb-4">
      <a href="?role=customer"
         class="role-card <?= $role === 'customer' ? 'active' : '' ?>">
        <span class="role-icon">🏠</span>
        <span class="role-name">زبون</span>
        <span class="role-desc small">أبحث عن حرفي</span>
      </a>
      <a href="?role=craftsman"
         class="role-card <?= $role === 'craftsman' ? 'active' : '' ?>">
        <span class="role-icon">🔨</span>
        <span class="role-name">حرفي</span>
        <span class="role-desc small">أقدّم خدماتي</span>
      </a>
    </div>

    <form method="POST" novalidate>
      <?= csrfField() ?>
      <input type="hidden" name="role" value="<?= e($role) ?>"/>
      <input type="hidden" name="step" value="<?= $role === 'craftsman' ? '3' : '2' ?>"/>

      <!-- Basic Info -->
      <div class="mb-3">
        <label class="form-label fw-semibold small">الاسم الكامل</label>
        <div class="input-group">
          <span class="input-group-text bg-light border-end-0"><i class="bi bi-person text-muted"></i></span>
          <input type="text" name="full_name"
                 class="form-control border-start-0 ps-0"
                 value="<?= e($formData['full_name'] ?? '') ?>"
                 placeholder="أحمد محمد علي" required maxlength="100"/>
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold small">رقم الهاتف</label>
        <div class="input-group">
          <span class="input-group-text bg-light border-end-0"><i class="bi bi-phone text-muted"></i></span>
          <input type="tel" name="phone"
                 class="form-control border-start-0 ps-0"
                 value="<?= e($formData['phone'] ?? '') ?>"
                 placeholder="07XXXXXXXXX" required dir="ltr"/>
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold small">كلمة المرور</label>
        <div class="input-group">
          <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock text-muted"></i></span>
          <input type="password" name="password"
                 class="form-control border-start-0 ps-0"
                 placeholder="8 أحرف على الأقل" required
                 autocomplete="new-password" id="regPass"/>
          <button type="button" class="input-group-text bg-light toggle-pass"
                  data-target="regPass" aria-label="إظهار">
            <i class="bi bi-eye text-muted"></i>
          </button>
        </div>
      </div>

      <div class="mb-4">
        <label class="form-label fw-semibold small">تأكيد كلمة المرور</label>
        <div class="input-group">
          <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock-fill text-muted"></i></span>
          <input type="password" name="confirm"
                 class="form-control border-start-0 ps-0"
                 placeholder="أعد كتابة كلمة المرور" required
                 autocomplete="new-password"/>
        </div>
      </div>

      <!-- Craftsman extra fields -->
      <?php if ($role === 'craftsman'): ?>
        <hr class="my-3"/>
        <p class="small fw-bold text-muted mb-3"><i class="bi bi-tools me-1"></i>بيانات مهنتك</p>

        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label fw-semibold small">المهنة</label>
            <select name="profession_id" class="form-select" required>
              <?php foreach ($professions as $p): ?>
                <option value="<?= $p['id'] ?>"
                  <?= ($formData['profession_id'] ?? '') == $p['id'] ? 'selected' : '' ?>>
                  <?= e($p['icon']) ?> <?= e($p['name_ar']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-6">
            <label class="form-label fw-semibold small">المنطقة</label>
            <select name="area_id" class="form-select" required>
              <?php foreach ($areas as $a): ?>
                <option value="<?= $a['id'] ?>"
                  <?= ($formData['area_id'] ?? '') == $a['id'] ? 'selected' : '' ?>>
                  <?= e($a['name_ar']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="row g-2 mb-3">
          <div class="col-7">
            <label class="form-label fw-semibold small">رقم الواتساب</label>
            <input type="tel" name="whatsapp" class="form-control"
                   value="<?= e($formData['phone'] ?? '') ?>"
                   placeholder="9647XXXXXXXXX" dir="ltr"/>
          </div>
          <div class="col-5">
            <label class="form-label fw-semibold small">سنوات الخبرة</label>
            <input type="number" name="years_exp" class="form-control"
                   value="<?= (int)($formData['years_exp'] ?? 1) ?>"
                   min="0" max="50"/>
          </div>
        </div>

        <div class="mb-4">
          <label class="form-label fw-semibold small">نبذة عنك (اختياري)</label>
          <textarea name="bio" class="form-control" rows="2"
                    maxlength="500"
                    placeholder="اذكر خبرتك ومميزاتك..."><?= e($formData['bio'] ?? '') ?></textarea>
        </div>
      <?php endif; ?>

      <button type="submit" class="btn btn-primary-custom w-100 py-2">
        <i class="bi bi-person-check me-2"></i>إنشاء الحساب
      </button>
    </form>

    <hr class="my-3"/>
    <p class="text-center small mb-0">
      لديك حساب؟ <a href="/pages/login.php" class="text-orange fw-bold">تسجيل الدخول</a>
    </p>
  </div>
</div>

<script>
document.querySelectorAll('.toggle-pass').forEach(btn => {
  btn.addEventListener('click', () => {
    const inp  = document.getElementById(btn.dataset.target);
    const icon = btn.querySelector('i');
    const show = inp.type === 'password';
    inp.type       = show ? 'text' : 'password';
    icon.className = show ? 'bi bi-eye-slash text-muted' : 'bi bi-eye text-muted';
  });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
