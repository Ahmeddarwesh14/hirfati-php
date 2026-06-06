<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';

requireCraftsman();
$user      = currentUser();
$craftsman = getCraftsmanByUserId((int)$user['id']);

if (!$craftsman) {
    setFlash('danger', 'لم يتم العثور على بيانات حسابك.');
    header('Location: /index.php'); exit;
}

$craftsmanId = (int)$craftsman['id'];
$portfolio   = getPortfolio($craftsmanId);
$reviews     = getReviews($craftsmanId, 5);
$stats       = getCraftsmanStats($craftsmanId);
$professions = getProfessions();
$areas       = getAreas();

$pageTitle = 'لوحة التحكم — حرفتي';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">

  <!-- ── Profile Header ───────────────────────────── -->
  <div class="dashboard-header mb-4">
    <div class="d-flex align-items-center gap-3">
      <div class="position-relative">
        <img src="<?= e(avatarUrl($craftsman['avatar'])) ?>"
             alt="صورتك الشخصية"
             class="dash-avatar" id="previewAvatar"/>
        <label for="avatarInput" class="avatar-edit-btn" title="تغيير الصورة" role="button">
          <i class="bi bi-camera-fill"></i>
        </label>
        <input type="file" id="avatarInput" accept="image/jpeg,image/png,image/webp"
               class="d-none" data-upload="avatar"/>
      </div>
      <div>
        <h1 class="h4 fw-bold text-white mb-1"><?= e($craftsman['full_name']) ?> 👋</h1>
        <p class="text-white-50 small mb-2">
          <?= e($craftsman['prof_name']) ?> | <?= e($craftsman['area_name']) ?>
        </p>
        <div class="d-flex gap-2 flex-wrap">
          <button class="btn btn-sm toggle-avail-btn <?= $craftsman['is_available'] ? 'btn-success-light' : 'btn-danger-light' ?>"
                  id="availBtn"
                  data-craftsman="<?= $craftsmanId ?>"
                  data-current="<?= (int)$craftsman['is_available'] ?>">
            <span class="avail-dot <?= $craftsman['is_available'] ? '' : 'dot-off' ?>"></span>
            <span id="availText"><?= $craftsman['is_available'] ? 'متاح الآن' : 'غير متاح' ?></span>
          </button>
          <?php if ($craftsman['is_verified']): ?>
            <span class="badge bg-success-subtle text-success border border-success-subtle">
              <i class="bi bi-patch-check-fill me-1"></i>موثّق
            </span>
          <?php endif; ?>
          <span class="badge bg-warning-subtle text-warning border border-warning-subtle">
            ★ <?= number_format((float)$craftsman['avg_rating'],1) ?>
          </span>
        </div>
      </div>
    </div>
  </div>

  <!-- ── Stats ─────────────────────────────────────── -->
  <div class="row g-3 mb-4">
    <?php
    $statsItems = [
      ['icon'=>'bi-eye-fill',       'num'=> '—',                        'label'=>'مشاهدة'],
      ['icon'=>'bi-star-fill',      'num'=> $craftsman['total_reviews'], 'label'=>'تقييم'],
      ['icon'=>'bi-images',         'num'=> $stats['portfolio'],         'label'=>'صورة'],
      ['icon'=>'bi-whatsapp',       'num'=> '—',                        'label'=>'تواصل'],
    ];
    foreach ($statsItems as $s):
    ?>
      <div class="col-6 col-md-3">
        <div class="dash-stat-card">
          <i class="bi <?= $s['icon'] ?> dash-stat-icon"></i>
          <div class="dash-stat-num"><?= $s['num'] ?></div>
          <div class="dash-stat-label"><?= $s['label'] ?></div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="row g-4">
    <!-- ── Left Column: Edit Form ────────────────── -->
    <div class="col-lg-7">
      <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white border-0 pt-4 pb-0 px-4">
          <h2 class="h5 fw-bold"><i class="bi bi-pencil-square me-2 text-orange"></i>تعديل البيانات</h2>
        </div>
        <div class="card-body p-4">
          <form id="profileForm" novalidate>
            <?= csrfField() ?>
            <input type="hidden" name="craftsman_id" value="<?= $craftsmanId ?>"/>

            <div class="row g-3">
              <div class="col-12">
                <label class="form-label small fw-semibold">الاسم الكامل</label>
                <input type="text" name="full_name" class="form-control"
                       value="<?= e($craftsman['full_name']) ?>"
                       required maxlength="150"/>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">رقم الواتساب</label>
                <input type="tel" name="whatsapp" class="form-control"
                       value="<?= e($craftsman['whatsapp']) ?>"
                       required dir="ltr" placeholder="9647XXXXXXXXX"/>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">سنوات الخبرة</label>
                <input type="number" name="years_exp" class="form-control"
                       value="<?= (int)$craftsman['years_exp'] ?>"
                       min="0" max="50"/>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">المهنة</label>
                <select name="profession_id" class="form-select">
                  <?php foreach ($professions as $p): ?>
                    <option value="<?= $p['id'] ?>"
                      <?= $craftsman['profession_id'] == $p['id'] ? 'selected' : '' ?>>
                      <?= e($p['icon']) ?> <?= e($p['name_ar']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">منطقة العمل</label>
                <select name="area_id" class="form-select">
                  <?php foreach ($areas as $a): ?>
                    <option value="<?= $a['id'] ?>"
                      <?= $craftsman['area_id'] == $a['id'] ? 'selected' : '' ?>>
                      <?= e($a['name_ar']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-12">
                <label class="form-label small fw-semibold">نبذة عنك</label>
                <textarea name="bio" class="form-control" rows="3" maxlength="500"
                          placeholder="اذكر خبرتك ومميزاتك..."><?= e($craftsman['bio']) ?></textarea>
                <div class="text-end text-muted" style="font-size:.7rem;margin-top:2px">
                  <span id="bioCount"><?= mb_strlen($craftsman['bio']) ?></span>/500
                </div>
              </div>
            </div>

            <button type="submit" class="btn btn-primary-custom w-100 mt-3" id="saveBtn">
              <i class="bi bi-floppy me-2"></i>حفظ التغييرات
            </button>
          </form>
        </div>
      </div>

      <!-- ── Portfolio ──────────────────────────── -->
      <div class="card border-0 shadow-sm rounded-3 mt-4">
        <div class="card-header bg-white border-0 pt-4 pb-0 px-4">
          <div class="d-flex align-items-center justify-content-between">
            <h2 class="h5 fw-bold mb-0">
              <i class="bi bi-images me-2 text-orange"></i>معرض الأعمال
            </h2>
            <span class="badge bg-secondary-subtle text-secondary">
              <?= count($portfolio) ?>/<?= UPLOAD_MAX_PORTFOLIO ?>
            </span>
          </div>
        </div>
        <div class="card-body p-4">
          <!-- Upload Zone -->
          <?php if (count($portfolio) < UPLOAD_MAX_PORTFOLIO): ?>
            <label class="upload-zone w-100 mb-3" for="portfolioInput" role="button">
              <div class="upload-zone-inner">
                <i class="bi bi-cloud-arrow-up fs-2 text-orange mb-2"></i>
                <p class="fw-bold small mb-0 text-orange">اضغط لرفع صور أعمالك</p>
                <p class="text-muted" style="font-size:.75rem">JPG، PNG، WebP — حد أقصى <?= UPLOAD_MAX_MB ?>MB</p>
              </div>
            </label>
            <input type="file" id="portfolioInput" accept="image/jpeg,image/png,image/webp"
                   multiple class="d-none" data-craftsman="<?= $craftsmanId ?>"/>
            <div id="uploadProgress" class="d-none mb-2">
              <div class="progress" style="height:6px">
                <div class="progress-bar bg-orange" id="progressBar"
                     role="progressbar" style="width:0%"></div>
              </div>
              <p class="text-muted small mt-1 mb-0" id="uploadStatus">جاري الرفع...</p>
            </div>
          <?php else: ?>
            <div class="alert alert-warning small rounded-3 mb-3">
              <i class="bi bi-info-circle me-1"></i>
              وصلت للحد الأقصى (<?= UPLOAD_MAX_PORTFOLIO ?> صور). احذف صورة لرفع أخرى.
            </div>
          <?php endif; ?>

          <!-- Portfolio Grid -->
          <div class="portfolio-grid" id="portfolioGrid">
            <?php foreach ($portfolio as $img): ?>
              <div class="portfolio-thumb-wrap" data-id="<?= (int)$img['id'] ?>">
                <img src="<?= e(portfolioUrl($img['filename'])) ?>"
                     alt="<?= e($img['caption'] ?: 'عمل') ?>" loading="lazy"/>
                <div class="portfolio-overlay">
                  <button type="button" class="btn btn-sm btn-danger del-img-btn"
                          data-id="<?= (int)$img['id'] ?>"
                          aria-label="حذف الصورة">
                    <i class="bi bi-trash3-fill"></i>
                  </button>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>

    <!-- ── Right Column: Reviews + Quick Stats ─── -->
    <div class="col-lg-5">

      <!-- View Profile -->
      <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body p-3 text-center">
          <a href="/craftsman.php?id=<?= $craftsmanId ?>"
             target="_blank" class="btn btn-outline-orange w-100" rel="noopener">
            <i class="bi bi-person-badge me-2"></i>عرض ملفي الشخصي
          </a>
        </div>
      </div>

      <!-- Recent Reviews -->
      <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white border-0 pt-4 pb-0 px-4">
          <h2 class="h5 fw-bold">
            <i class="bi bi-star-half me-2 text-orange"></i>آخر التقييمات
          </h2>
        </div>
        <div class="card-body p-3">
          <?php if (empty($reviews)): ?>
            <p class="text-center text-muted small py-3">لا يوجد تقييمات بعد</p>
          <?php else: ?>
            <div class="reviews-list">
              <?php foreach ($reviews as $r): ?>
                <div class="review-item review-item-sm">
                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="fw-semibold small"><?= e($r['full_name']) ?></span>
                    <?= starsHtml((float)$r['rating'], 'xs') ?>
                  </div>
                  <?php if ($r['comment']): ?>
                    <p class="review-text mb-0"><?= e(mb_substr($r['comment'], 0, 80)) ?><?= mb_strlen($r['comment']) > 80 ? '...' : '' ?></p>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
            <a href="/craftsman.php?id=<?= $craftsmanId ?>"
               class="btn btn-sm btn-link text-orange p-0 mt-2">
              عرض كل التقييمات ←
            </a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// ── بيانات للـ JS ───────────────────────────────────────────
const CRAFTSMAN_ID   = <?= $craftsmanId ?>;
const CSRF_TOKEN     = <?= json_encode(csrfToken()) ?>;
const MAX_PORTFOLIO  = <?= UPLOAD_MAX_PORTFOLIO ?>;
const PORTFOLIO_COUNT = <?= count($portfolio) ?>;
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
