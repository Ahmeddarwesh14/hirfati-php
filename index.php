<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

// ── قراءة الفلاتر من URL ───────────────────────────────────
$profId = (int)($_GET['prof']   ?? 0);
$areaId = (int)($_GET['area']   ?? 0);
$search = clean($_GET['q']      ?? '');
$sort   = in_array($_GET['sort'] ?? '', ['rating','newest','exp'], true)
          ? $_GET['sort'] : 'rating';
$page   = max(1, (int)($_GET['page'] ?? 1));

// ── جلب البيانات ──────────────────────────────────────────
$result      = getCraftsmen($profId, $areaId, $search, $sort, $page);
$craftsmen   = $result['rows'];
$totalPages  = $result['pages'];
$totalCount  = $result['total'];
$professions = getProfessions();
$areas       = getAreas();

// رابط الصفحة الحالية بدون page
$baseUrl = '?prof=' . $profId . '&area=' . $areaId . '&q=' . urlencode($search) . '&sort=' . $sort;

$pageTitle = 'حرفتي | ابحث عن حرفي في أربيل';
$pageDesc  = 'صباغين، كهربائيين، نجارين وأكثر في أربيل - بتقييمات حقيقية';

require_once __DIR__ . '/includes/header.php';
?>

<!-- ════════════════════════════════════════════════════════
     HERO SECTION
════════════════════════════════════════════════════════ -->
<section class="hero-section">
  <div class="container">
    <div class="hero-badge">📍 أربيل — هەولێر</div>
    <h1>ابحث عن <span>الحرفي المثالي</span><br/>في منطقتك</h1>
    <p class="hero-sub">صباغين، كهربائيين، نجارين وأكثر<br class="d-sm-none"/> — بتقييمات حقيقية من جيرانك</p>

    <!-- Search Form -->
    <form action="/index.php" method="GET" role="search" class="hero-search-form">
      <input type="hidden" name="prof" value="<?= $profId ?>"/>
      <input type="hidden" name="area" value="<?= $areaId ?>"/>
      <input type="hidden" name="sort" value="<?= e($sort) ?>"/>
      <div class="hero-search-box">
        <i class="bi bi-search search-icon"></i>
        <input
          type="search"
          name="q"
          id="heroSearch"
          value="<?= e($search) ?>"
          placeholder="ابحث عن مهنة أو اسم حرفي..."
          autocomplete="off"
          aria-label="بحث عن حرفي"
        />
        <button type="submit" class="btn btn-primary search-btn">بحث</button>
      </div>
    </form>

    <!-- Profession Chips -->
    <div class="filter-chips-wrap" role="navigation" aria-label="فلاتر المهنة">
      <a href="<?= "?area=$areaId&q=" . urlencode($search) . "&sort=$sort" ?>"
         class="filter-chip <?= $profId === 0 ? 'active' : '' ?>">الكل</a>
      <?php foreach ($professions as $p): ?>
        <a href="<?= "?prof={$p['id']}&area=$areaId&q=" . urlencode($search) . "&sort=$sort" ?>"
           class="filter-chip <?= $profId === (int)$p['id'] ? 'active' : '' ?>">
          <?= e($p['icon']) ?> <?= e($p['name_ar']) ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ════════════════════════════════════════════════════════
     STATS BAR
════════════════════════════════════════════════════════ -->
<div class="stats-bar">
  <div class="container">
    <div class="d-flex gap-4 justify-content-center align-items-center py-2 overflow-auto hide-scroll">
      <?php
      $totalCraftsmen = (int)(queryOne("SELECT COUNT(*) AS n FROM craftsmen WHERE is_available=1")['n'] ?? 0);
      $totalProfs     = count($professions);
      $totalAreas     = count($areas);
      $avgRating      = (float)(queryOne("SELECT ROUND(AVG(avg_rating),1) AS r FROM craftsmen WHERE total_reviews>0")['r'] ?? 0);
      ?>
      <div class="stat-item"><span class="stat-num"><?= $totalCraftsmen ?>+</span><span class="stat-label">حرفي مسجّل</span></div>
      <div class="stat-sep">|</div>
      <div class="stat-item"><span class="stat-num"><?= $totalProfs ?></span><span class="stat-label">مهنة متاحة</span></div>
      <div class="stat-sep">|</div>
      <div class="stat-item"><span class="stat-num"><?= count($areas) ?></span><span class="stat-label">منطقة في أربيل</span></div>
      <div class="stat-sep">|</div>
      <div class="stat-item"><span class="stat-num"><?= $avgRating > 0 ? $avgRating . ' ⭐' : '—' ?></span><span class="stat-label">متوسط التقييم</span></div>
    </div>
  </div>
</div>

<!-- ════════════════════════════════════════════════════════
     PROFESSION ICONS STRIP
════════════════════════════════════════════════════════ -->
<section class="py-4 bg-white border-bottom">
  <div class="container">
    <h2 class="section-title mb-3">تصفّح <span class="text-orange">المهن</span></h2>
    <div class="prof-strip hide-scroll">
      <?php foreach ($professions as $p): ?>
        <a href="?prof=<?= $p['id'] ?>&area=<?= $areaId ?>&q=<?= urlencode($search) ?>"
           class="prof-strip-item <?= $profId === (int)$p['id'] ? 'selected' : '' ?>"
           title="<?= e($p['name_ar']) ?>">
          <div class="prof-icon-box" style="background:<?= e($p['color']) ?>1a;border-color:<?= e($p['color']) ?>44">
            <span class="prof-emoji"><?= e($p['icon']) ?></span>
          </div>
          <span class="prof-label"><?= e($p['name_ar']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ════════════════════════════════════════════════════════
     CRAFTSMEN GRID
════════════════════════════════════════════════════════ -->
<section class="py-4">
  <div class="container">

    <!-- Toolbar -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
      <div>
        <h2 class="section-title mb-0">
          <?= $profId ? e(array_column($professions,'name_ar','id')[$profId] ?? 'الحرفيون') : 'الحرفيون' ?>
          <span class="text-orange">المتاحون</span>
        </h2>
        <p class="text-muted small mb-0 mt-1"><?= $totalCount ?> نتيجة</p>
      </div>
      <div class="d-flex gap-2 align-items-center flex-wrap">
        <!-- Area filter -->
        <form method="GET" class="d-flex gap-1" id="areaForm">
          <input type="hidden" name="prof" value="<?= $profId ?>"/>
          <input type="hidden" name="q"    value="<?= e($search) ?>"/>
          <input type="hidden" name="sort" value="<?= e($sort) ?>"/>
          <select name="area" class="form-select form-select-sm area-select"
                  onchange="document.getElementById('areaForm').submit()" aria-label="فلتر المنطقة">
            <option value="0" <?= $areaId === 0 ? 'selected' : '' ?>>📍 كل المناطق</option>
            <?php foreach ($areas as $a): ?>
              <option value="<?= $a['id'] ?>" <?= $areaId === (int)$a['id'] ? 'selected' : '' ?>>
                <?= e($a['name_ar']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </form>
        <!-- Sort -->
        <form method="GET" class="d-flex" id="sortForm">
          <input type="hidden" name="prof" value="<?= $profId ?>"/>
          <input type="hidden" name="area" value="<?= $areaId ?>"/>
          <input type="hidden" name="q"    value="<?= e($search) ?>"/>
          <select name="sort" class="form-select form-select-sm area-select"
                  onchange="document.getElementById('sortForm').submit()" aria-label="ترتيب النتائج">
            <option value="rating"  <?= $sort === 'rating'  ? 'selected' : '' ?>>⭐ الأعلى تقييماً</option>
            <option value="newest"  <?= $sort === 'newest'  ? 'selected' : '' ?>>🆕 الأحدث</option>
            <option value="exp"     <?= $sort === 'exp'     ? 'selected' : '' ?>>💼 الأكثر خبرة</option>
          </select>
        </form>
      </div>
    </div>

    <!-- Cards Grid -->
    <?php if (empty($craftsmen)): ?>
      <div class="empty-state text-center py-5">
        <div class="empty-icon">😕</div>
        <h3 class="h5 mt-3">لا يوجد حرفيون في هذا التصفية</h3>
        <p class="text-muted small">جرّب تغيير الفلاتر أو البحث بكلمة أخرى</p>
        <a href="/index.php" class="btn btn-sm btn-outline-primary mt-2">إلغاء الفلاتر</a>
      </div>
    <?php else: ?>
      <div class="row g-3 craftsmen-grid">
        <?php foreach ($craftsmen as $c): ?>
          <div class="col-6 col-md-4 col-lg-3">
            <article class="craft-card h-100" onclick="openProfile(<?= (int)$c['id'] ?>)"
                     role="button" tabindex="0"
                     onkeydown="if(event.key==='Enter') openProfile(<?= (int)$c['id'] ?>)"
                     aria-label="ملف <?= e($c['full_name']) ?>">
              <!-- Cover -->
              <div class="craft-cover-wrap">
                <?php if ($c['cover_image']): ?>
                  <img src="<?= e(portfolioUrl($c['cover_image'])) ?>"
                       alt="أعمال <?= e($c['full_name']) ?>"
                       class="craft-cover" loading="lazy"/>
                <?php else: ?>
                  <div class="craft-cover-placeholder"><?= e($c['prof_icon']) ?></div>
                <?php endif; ?>

                <?php if ($c['is_verified']): ?>
                  <span class="badge bg-success craft-badge-verified">
                    <i class="bi bi-patch-check-fill me-1"></i>موثّق
                  </span>
                <?php endif; ?>

                <div class="craft-avail-badge <?= $c['is_available'] ? 'available' : 'unavailable' ?>">
                  <span class="avail-dot"></span>
                  <?= $c['is_available'] ? 'متاح' : 'غير متاح' ?>
                </div>
              </div>

              <!-- Body -->
              <div class="craft-body">
                <p class="craft-name"><?= e($c['full_name']) ?></p>

                <div class="d-flex align-items-center gap-1 mb-1 flex-wrap">
                  <span class="prof-pill"
                        style="background:<?= e($c['prof_color']) ?>1a;color:<?= e($c['prof_color']) ?>;border:1px solid <?= e($c['prof_color']) ?>44">
                    <?= e($c['prof_icon']) ?> <?= e($c['prof_name']) ?>
                  </span>
                  <span class="area-tag"><i class="bi bi-geo-alt-fill"></i> <?= e($c['area_name']) ?></span>
                </div>

                <div class="d-flex align-items-center gap-1 mb-2">
                  <?= starsHtml((float)$c['avg_rating'], 'sm') ?>
                  <span class="rating-num"><?= number_format((float)$c['avg_rating'], 1) ?></span>
                  <span class="review-count">(<?= (int)$c['total_reviews'] ?>)</span>
                </div>

                <div class="d-flex gap-1">
                  <a href="<?= e(waLink($c['whatsapp'])) ?>" target="_blank" rel="noopener"
                     class="btn btn-wa btn-sm flex-fill"
                     onclick="event.stopPropagation()" aria-label="تواصل عبر واتساب">
                    <i class="bi bi-whatsapp me-1"></i>واتساب
                  </a>
                  <button class="btn btn-outline-orange btn-sm px-2"
                          onclick="event.stopPropagation(); openProfile(<?= (int)$c['id'] ?>)"
                          aria-label="عرض الملف الشخصي">
                    ملفه
                  </button>
                </div>
              </div>
            </article>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- Pagination -->
      <?php if ($totalPages > 1): ?>
        <div class="mt-4">
          <?= paginationHtml($page, $totalPages, $baseUrl) ?>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>

<!-- ════════════════════════════════════════════════════════
     CRAFTSMAN PROFILE MODAL
════════════════════════════════════════════════════════ -->
<div class="modal fade" id="profileModal" tabindex="-1"
     aria-labelledby="profileModalLabel" aria-modal="true" role="dialog">
  <div class="modal-dialog modal-dialog-scrollable modal-dialog-centered">
    <div class="modal-content profile-modal-content">
      <div class="modal-body p-0" id="profileModalBody">
        <div class="text-center py-5">
          <div class="spinner-border text-orange" role="status">
            <span class="visually-hidden">جاري التحميل...</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<script>
// ── CSRF Token (للاستخدام في نماذج الـ Modal) ──────────────
const CSRF_TOKEN = <?= json_encode(csrfToken()) ?>;

// ── فتح ملف الحرفي ─────────────────────────────────────────
function openProfile(id) {
  const modal = new bootstrap.Modal(document.getElementById('profileModal'));
  const body  = document.getElementById('profileModalBody');

  body.innerHTML = `<div class="text-center py-5">
    <div class="spinner-border text-orange" role="status">
      <span class="visually-hidden">جاري التحميل...</span>
    </div>
  </div>`;

  modal.show();

  // نرسل CSRF مع الطلب حتى تعمل النماذج داخل الـ Modal
  fetch('/craftsman.php?id=' + id + '&modal=1&_csrf_seed=' + Date.now())
    .then(r => r.text())
    .then(html => {
      body.innerHTML = html;
      // استبدال قيمة _csrf في كل نماذج الـ Modal بالقيمة الصحيحة
      body.querySelectorAll('input[name="_csrf"]').forEach(inp => {
        inp.value = CSRF_TOKEN;
      });
    })
    .catch(() => {
      body.innerHTML = '<div class="p-4 text-center text-danger">حدث خطأ في التحميل</div>';
    });
}

// ── Mobile search focus ─────────────────────────────────────
<?php if (isset($_GET['focus']) && $_GET['focus'] === 'search'): ?>
document.addEventListener('DOMContentLoaded', () => {
  const inp = document.getElementById('heroSearch');
  if (inp) { inp.focus(); inp.scrollIntoView({behavior:'smooth'}); }
});
<?php endif; ?>
</script>
