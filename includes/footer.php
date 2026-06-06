<!-- ── Footer ────────────────────────────────────────── -->
<footer class="site-footer mt-auto">
  <div class="container">
    <div class="row gy-4 py-4">
      <div class="col-md-4">
        <div class="d-flex align-items-center gap-2 mb-2">
          <div class="logo-box logo-box-sm">🔨</div>
          <span class="brand-text fs-5">حِرفَ<span class="brand-accent">تي</span></span>
        </div>
        <p class="text-white-50 small mb-0">
          منصة تربط الحرفيين اليوميين بالزبائن في مدينة أربيل — بشكل سريع وموثوق.
        </p>
      </div>
      <div class="col-md-4">
        <h6 class="text-white fw-bold mb-3">روابط سريعة</h6>
        <ul class="list-unstyled footer-links">
          <li><a href="/index.php"><i class="bi bi-chevron-left me-1"></i>الصفحة الرئيسية</a></li>
          <li><a href="/pages/register.php?role=craftsman"><i class="bi bi-chevron-left me-1"></i>سجّل كحرفي</a></li>
          <li><a href="/pages/login.php"><i class="bi bi-chevron-left me-1"></i>تسجيل الدخول</a></li>
        </ul>
      </div>
      <div class="col-md-4">
        <h6 class="text-white fw-bold mb-3">المهن المتاحة</h6>
        <div class="d-flex flex-wrap gap-1" id="footerProfs">
          <?php
          if (function_exists('getProfessions')) {
              foreach (getProfessions() as $p):
          ?>
            <span class="badge bg-dark text-white-50"><?= e($p['icon']) ?> <?= e($p['name_ar']) ?></span>
          <?php endforeach; } ?>
        </div>
      </div>
    </div>
    <hr class="border-secondary"/>
    <div class="text-center text-white-50 small py-2">
      &copy; <?= date('Y') ?> حرفتي — أربيل، العراق. جميع الحقوق محفوظة.
    </div>
  </div>
</footer>

<!-- ── Mobile Bottom Nav ─────────────────────────────── -->
<nav class="d-md-none mobile-bottom-nav" aria-label="التنقل السفلي">
  <?php $page = basename($_SERVER['PHP_SELF']); ?>
  <a href="/index.php" class="nav-btn <?= $page === 'index.php' ? 'active' : '' ?>">
    <i class="bi bi-house"></i><span>الرئيسية</span>
  </a>
  <a href="/index.php?focus=search" class="nav-btn" id="mobileSearchBtn">
    <i class="bi bi-search"></i><span>بحث</span>
  </a>
  <?php if (isCraftsman()): ?>
    <a href="/pages/dashboard.php" class="nav-btn <?= $page === 'dashboard.php' ? 'active' : '' ?>">
      <i class="bi bi-grid"></i><span>لوحتي</span>
    </a>
  <?php else: ?>
    <a href="/pages/register.php" class="nav-btn <?= $page === 'register.php' ? 'active' : '' ?>">
      <i class="bi bi-person-plus"></i><span>سجّل</span>
    </a>
  <?php endif; ?>
  <a href="<?= isLoggedIn() ? '/pages/logout.php' : '/pages/login.php' ?>"
     class="nav-btn <?= $page === 'login.php' ? 'active' : '' ?>">
    <i class="bi bi-person-circle"></i>
    <span><?= isLoggedIn() ? 'خروج' : 'دخول' ?></span>
  </a>
</nav>
<div class="d-md-none" style="height:70px"></div>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/assets/js/app.js"></script>
</body>
</html>
