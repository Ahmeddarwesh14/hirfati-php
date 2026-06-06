<?php
require_once __DIR__ . '/functions.php';
sessionStart();
$flash = getFlash();
$user  = currentUser();
$pageTitle = $pageTitle ?? 'حرفتي | أربيل';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <meta name="description" content="<?= e($pageDesc ?? 'منصة حرفتي لربط الحرفيين اليوميين بالزبائن في أربيل') ?>"/>
  <meta name="theme-color" content="#1E3A5F"/>
  <title><?= e($pageTitle) ?></title>

  <!-- Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
  <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800;900&display=swap" rel="stylesheet"/>

  <!-- Bootstrap 5.3 RTL -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css"/>

  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"/>

  <!-- Custom Styles -->
  <link rel="stylesheet" href="/assets/css/style.css"/>
</head>
<body>

<!-- ── Navbar ────────────────────────────────────────── -->
<nav class="navbar navbar-expand-md navbar-dark sticky-top shadow-sm" id="mainNav">
  <div class="container">

    <!-- Logo -->
    <a class="navbar-brand d-flex align-items-center gap-2" href="/index.php">
      <div class="logo-box">🔨</div>
      <span class="brand-text">حِرفَ<span class="brand-accent">تي</span></span>
    </a>

    <!-- Mobile toggler -->
    <button class="navbar-toggler border-0" type="button"
            data-bs-toggle="collapse" data-bs-target="#navMenu"
            aria-controls="navMenu" aria-expanded="false" aria-label="القائمة">
      <i class="bi bi-list fs-4"></i>
    </button>

    <div class="collapse navbar-collapse" id="navMenu">
      <ul class="navbar-nav me-auto mb-2 mb-md-0 gap-1">
        <li class="nav-item">
          <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>"
             href="/index.php">
            <i class="bi bi-house-door me-1"></i>الرئيسية
          </a>
        </li>
      </ul>

      <!-- Auth links -->
      <div class="d-flex gap-2 align-items-center mt-2 mt-md-0">
        <?php if ($user): ?>
          <span class="text-white-50 small d-none d-md-inline">
            مرحباً، <?= e($user['full_name']) ?>
          </span>
          <?php if (isCraftsman()): ?>
            <a href="/pages/dashboard.php"
               class="btn btn-sm btn-outline-warning fw-bold">
              <i class="bi bi-grid me-1"></i>لوحتي
            </a>
          <?php endif; ?>
          <a href="/pages/logout.php" class="btn btn-sm btn-outline-light">
            <i class="bi bi-box-arrow-left me-1"></i>خروج
          </a>
        <?php else: ?>
          <a href="/pages/register.php?role=craftsman"
             class="btn btn-sm btn-warning fw-bold text-dark">
            <i class="bi bi-person-plus me-1"></i>سجّل كحرفي
          </a>
          <a href="/pages/login.php" class="btn btn-sm btn-outline-light">
            <i class="bi bi-person me-1"></i>دخول
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>

<!-- ── Flash Message ──────────────────────────────────── -->
<?php if ($flash): ?>
<div class="container mt-3" id="flashContainer">
  <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : ($flash['type'] === 'warning' ? 'warning' : 'danger') ?> alert-dismissible fade show rounded-3 shadow-sm" role="alert">
    <i class="bi bi-<?= $flash['type'] === 'success' ? 'check-circle' : 'exclamation-triangle' ?> me-2"></i>
    <?= e($flash['msg']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="إغلاق"></button>
  </div>
</div>
<?php endif; ?>
