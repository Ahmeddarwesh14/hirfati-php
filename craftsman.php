<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$id       = (int)($_GET['id'] ?? 0);
$isModal  = isset($_GET['modal']);
$craftsman = $id > 0 ? getCraftsman($id) : null;

if (!$craftsman) {
    if ($isModal) { echo '<div class="p-4 text-center">الحرفي غير موجود.</div>'; exit; }
    setFlash('danger', 'الحرفي غير موجود.');
    header('Location: /index.php'); exit;
}

$portfolio   = getPortfolio((int)$craftsman['id']);
$reviews     = getReviews((int)$craftsman['id']);
$user        = currentUser();
$alreadyReviewed = $user && hasReviewed((int)$craftsman['id'], (int)$user['id']);
$canReview   = $user && $user['role'] === 'customer' && !$alreadyReviewed;
$coverImg    = !empty($portfolio) ? portfolioUrl($portfolio[0]['filename']) : null;

if (!$isModal) {
    $pageTitle = e($craftsman['full_name']) . ' — حرفتي';
    require_once __DIR__ . '/includes/header.php';
}
?>

<?php if ($isModal): ?>
<!-- ════════ MODAL VIEW ════════ -->
<div class="profile-modal-inner">
  <!-- Cover -->
  <div class="modal-cover-wrap position-relative">
    <?php if ($coverImg): ?>
      <img src="<?= e($coverImg) ?>" alt="أعمال <?= e($craftsman['full_name']) ?>"
           class="modal-cover-img"/>
    <?php else: ?>
      <div class="modal-cover-placeholder" style="background:<?= e($craftsman['prof_color']) ?>22">
        <span style="font-size:4rem"><?= e($craftsman['prof_icon']) ?></span>
      </div>
    <?php endif; ?>
    <div class="modal-cover-overlay"></div>

    <button type="button" class="btn modal-close-btn"
            data-bs-dismiss="modal" aria-label="إغلاق">
      <i class="bi bi-x-lg"></i>
    </button>

    <div class="modal-cover-info">
      <h2 class="modal-craft-name" id="profileModalLabel">
        <?= e($craftsman['full_name']) ?>
        <?php if ($craftsman['is_verified']): ?>
          <i class="bi bi-patch-check-fill text-success fs-5 ms-1" title="حرفي موثّق"></i>
        <?php endif; ?>
      </h2>
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <span class="badge modal-prof-badge">
          <?= e($craftsman['prof_icon']) ?> <?= e($craftsman['prof_name']) ?>
        </span>
        <span class="text-white-75 small"><i class="bi bi-geo-alt-fill me-1"></i><?= e($craftsman['area_name']) ?></span>
      </div>
    </div>
  </div>

  <!-- Body -->
  <div class="p-3 p-md-4">

    <!-- Info row -->
    <div class="d-flex align-items-start gap-3 mb-4">
      <img src="<?= e(avatarUrl($craftsman['avatar'])) ?>"
           alt="صورة <?= e($craftsman['full_name']) ?>"
           class="craft-avatar-lg" loading="lazy"/>
      <div>
        <h3 class="h6 fw-bold mb-1"><?= e($craftsman['full_name']) ?></h3>
        <div class="d-flex align-items-center gap-1 mb-1">
          <span class="fw-bold small"><?= number_format((float)$craftsman['avg_rating'],1) ?></span>
          <?= starsHtml((float)$craftsman['avg_rating']) ?>
          <span class="text-muted small">(<?= (int)$craftsman['total_reviews'] ?> تقييم)</span>
        </div>
      </div>
    </div>

    <!-- Details -->
    <ul class="list-unstyled info-list mb-3">
      <li>
        <span class="info-icon"><i class="bi bi-briefcase-fill"></i></span>
        خبرة <?= (int)$craftsman['years_exp'] ?> سنوات في <?= e($craftsman['prof_name']) ?>
      </li>
      <li>
        <span class="info-icon"><i class="bi bi-geo-alt-fill"></i></span>
        يعمل في منطقة <?= e($craftsman['area_name']) ?>
      </li>
      <li>
        <span class="info-icon <?= $craftsman['is_available'] ? 'text-success' : 'text-danger' ?>">
          <i class="bi bi-circle-fill" style="font-size:.5rem;margin-top:.15rem"></i>
        </span>
        <?= $craftsman['is_available'] ? 'متاح للعمل حالياً' : 'غير متاح حالياً' ?>
      </li>
    </ul>

    <?php if ($craftsman['bio']): ?>
      <p class="bio-box"><?= nl2br(e($craftsman['bio'])) ?></p>
    <?php endif; ?>

    <!-- Portfolio -->
    <?php if (!empty($portfolio)): ?>
      <h4 class="section-sub-title mt-4 mb-2">
        <i class="bi bi-images me-1"></i>معرض الأعمال
      </h4>
      <div class="portfolio-grid mb-3">
        <?php foreach ($portfolio as $img): ?>
          <a href="<?= e(portfolioUrl($img['filename'])) ?>" target="_blank"
             class="portfolio-thumb" rel="noopener">
            <img src="<?= e(portfolioUrl($img['filename'])) ?>"
                 alt="<?= e($img['caption'] ?: 'عمل') ?>" loading="lazy"/>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <!-- Reviews -->
    <h4 class="section-sub-title mt-4 mb-2">
      <i class="bi bi-star-half me-1"></i>التقييمات
    </h4>

    <?php if (empty($reviews)): ?>
      <p class="text-muted small text-center py-2">لا يوجد تقييمات بعد — كن الأول!</p>
    <?php else: ?>
      <div class="reviews-list mb-3">
        <?php foreach ($reviews as $r): ?>
          <div class="review-item">
            <div class="d-flex align-items-center justify-content-between mb-1">
              <div class="d-flex align-items-center gap-2">
                <img src="<?= e(avatarUrl($r['avatar'])) ?>"
                     alt="<?= e($r['full_name']) ?>" class="review-avatar"/>
                <span class="fw-bold small"><?= e($r['full_name']) ?></span>
              </div>
              <?= starsHtml((float)$r['rating'], 'xs') ?>
            </div>
            <?php if ($r['comment']): ?>
              <p class="review-text"><?= nl2br(e($r['comment'])) ?></p>
            <?php endif; ?>
            <span class="review-date"><?= date('Y/m/d', strtotime($r['created_at'])) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <!-- Add Review Form -->
    <?php if ($canReview): ?>
      <div class="add-review-box">
        <h5 class="small fw-bold mb-2"><i class="bi bi-pencil-square me-1"></i>أضف تقييمك</h5>
        <form action="/api/review.php" method="POST" id="reviewForm<?= (int)$craftsman['id'] ?>">
          <?= csrfField() ?>
          <input type="hidden" name="craftsman_id" value="<?= (int)$craftsman['id'] ?>"/>
          <div class="star-picker mb-2" data-form="reviewForm<?= (int)$craftsman['id'] ?>">
            <?php for ($i = 1; $i <= 5; $i++): ?>
              <span class="star-pick" data-val="<?= $i ?>">★</span>
            <?php endfor; ?>
          </div>
          <input type="hidden" name="rating" class="rating-input" value="0"/>
          <textarea name="comment" class="form-control form-control-sm mb-2"
                    rows="2" maxlength="500"
                    placeholder="شاركنا تجربتك..."></textarea>
          <button type="submit" class="btn btn-sm btn-navy">إرسال التقييم</button>
        </form>
      </div>
    <?php elseif (!$user): ?>
      <p class="text-muted small text-center mt-2">
        <a href="/pages/login.php" class="text-orange">سجّل دخولك</a> لإضافة تقييم
      </p>
    <?php elseif ($alreadyReviewed): ?>
      <p class="text-success small text-center mt-2">
        <i class="bi bi-check-circle-fill me-1"></i>لقد قيّمت هذا الحرفي مسبقاً
      </p>
    <?php endif; ?>

    <!-- WhatsApp CTA -->
    <a href="<?= e(waLink($craftsman['whatsapp'], $craftsman['full_name'])) ?>"
       target="_blank" rel="noopener"
       class="btn btn-wa-lg w-100 mt-3">
      <i class="bi bi-whatsapp me-2 fs-5"></i>
      تواصل مع <?= e($craftsman['full_name']) ?> عبر واتساب
    </a>

    <!-- View full profile link -->
    <div class="text-center mt-2">
      <a href="/craftsman.php?id=<?= (int)$craftsman['id'] ?>"
         class="text-muted small" target="_blank">
        <i class="bi bi-box-arrow-up-left me-1"></i>فتح الصفحة الكاملة
      </a>
    </div>
  </div>
</div>

<?php else: ?>
<!-- ════════ FULL PAGE VIEW ════════ -->

<div class="container py-4">
  <div class="row g-4">
    <!-- Main -->
    <div class="col-lg-8">
      <!-- Cover -->
      <div class="full-profile-cover mb-4">
        <?php if ($coverImg): ?>
          <img src="<?= e($coverImg) ?>" alt="أعمال <?= e($craftsman['full_name']) ?>"
               class="w-100 rounded-3" style="height:280px;object-fit:cover"/>
        <?php else: ?>
          <div class="rounded-3 d-flex align-items-center justify-content-center"
               style="height:200px;background:<?= e($craftsman['prof_color']) ?>22;font-size:5rem">
            <?= e($craftsman['prof_icon']) ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- Bio -->
      <div class="card border-0 shadow-sm mb-4 rounded-3">
        <div class="card-body p-4">
          <div class="d-flex gap-3 mb-3">
            <img src="<?= e(avatarUrl($craftsman['avatar'])) ?>"
                 alt="صورة <?= e($craftsman['full_name']) ?>"
                 class="craft-avatar-xl"/>
            <div>
              <h1 class="h4 fw-bold mb-1">
                <?= e($craftsman['full_name']) ?>
                <?php if ($craftsman['is_verified']): ?>
                  <i class="bi bi-patch-check-fill text-success ms-1"></i>
                <?php endif; ?>
              </h1>
              <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="prof-pill"
                      style="background:<?= e($craftsman['prof_color']) ?>1a;color:<?= e($craftsman['prof_color']) ?>">
                  <?= e($craftsman['prof_icon']) ?> <?= e($craftsman['prof_name']) ?>
                </span>
                <span class="text-muted small"><i class="bi bi-geo-alt-fill me-1"></i><?= e($craftsman['area_name']) ?></span>
                <span class="text-muted small"><i class="bi bi-briefcase me-1"></i>خبرة <?= (int)$craftsman['years_exp'] ?> سنوات</span>
              </div>
            </div>
          </div>
          <?php if ($craftsman['bio']): ?>
            <p class="mb-0 text-muted" style="line-height:1.8"><?= nl2br(e($craftsman['bio'])) ?></p>
          <?php endif; ?>
        </div>
      </div>

      <!-- Portfolio -->
      <?php if (!empty($portfolio)): ?>
        <div class="card border-0 shadow-sm mb-4 rounded-3">
          <div class="card-header bg-white border-0 pt-4 pb-0 px-4">
            <h2 class="h5 fw-bold"><i class="bi bi-images me-2 text-orange"></i>معرض الأعمال</h2>
          </div>
          <div class="card-body p-3">
            <div class="portfolio-grid">
              <?php foreach ($portfolio as $img): ?>
                <a href="<?= e(portfolioUrl($img['filename'])) ?>" target="_blank"
                   class="portfolio-thumb" rel="noopener">
                  <img src="<?= e(portfolioUrl($img['filename'])) ?>"
                       alt="<?= e($img['caption'] ?: 'عمل') ?>" loading="lazy"/>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <!-- Reviews -->
      <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white border-0 pt-4 pb-0 px-4">
          <h2 class="h5 fw-bold"><i class="bi bi-star-half me-2 text-orange"></i>التقييمات</h2>
        </div>
        <div class="card-body p-4">
          <?php if (empty($reviews)): ?>
            <p class="text-center text-muted py-3">لا يوجد تقييمات بعد</p>
          <?php else: ?>
            <div class="reviews-list">
              <?php foreach ($reviews as $r): ?>
                <div class="review-item">
                  <div class="d-flex justify-content-between align-items-start mb-1">
                    <div class="d-flex gap-2 align-items-center">
                      <img src="<?= e(avatarUrl($r['avatar'])) ?>" alt="<?= e($r['full_name']) ?>" class="review-avatar"/>
                      <span class="fw-bold small"><?= e($r['full_name']) ?></span>
                    </div>
                    <?= starsHtml((float)$r['rating']) ?>
                  </div>
                  <?php if ($r['comment']): ?>
                    <p class="review-text"><?= nl2br(e($r['comment'])) ?></p>
                  <?php endif; ?>
                  <span class="review-date"><?= date('d/m/Y', strtotime($r['created_at'])) ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <?php if ($canReview): ?>
            <div class="add-review-box mt-3">
              <h3 class="small fw-bold mb-2">✍️ أضف تقييمك</h3>
              <form action="/api/review.php" method="POST" id="reviewFormFull">
                <?= csrfField() ?>
                <input type="hidden" name="craftsman_id" value="<?= (int)$craftsman['id'] ?>"/>
                <div class="star-picker mb-2" data-form="reviewFormFull">
                  <?php for ($i = 1; $i <= 5; $i++): ?>
                    <span class="star-pick" data-val="<?= $i ?>">★</span>
                  <?php endfor; ?>
                </div>
                <input type="hidden" name="rating" class="rating-input" value="0"/>
                <textarea name="comment" class="form-control mb-2" rows="3"
                          maxlength="500" placeholder="شاركنا تجربتك..."></textarea>
                <button type="submit" class="btn btn-navy">إرسال التقييم</button>
              </form>
            </div>
          <?php elseif (!$user): ?>
            <p class="text-center mt-3">
              <a href="/pages/login.php" class="text-orange">سجّل دخولك</a> لإضافة تقييم
            </p>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Sidebar -->
    <div class="col-lg-4">
      <div class="card border-0 shadow-sm rounded-3 sticky-top" style="top:80px">
        <div class="card-body p-4 text-center">
          <div class="mb-2"><?= starsHtml((float)$craftsman['avg_rating'], 'lg') ?></div>
          <div class="display-6 fw-bold text-orange"><?= number_format((float)$craftsman['avg_rating'],1) ?></div>
          <p class="text-muted small"><?= (int)$craftsman['total_reviews'] ?> تقييم</p>

          <a href="<?= e(waLink($craftsman['whatsapp'])) ?>"
             target="_blank" rel="noopener"
             class="btn btn-wa-lg w-100 mb-2">
            <i class="bi bi-whatsapp me-2"></i>تواصل عبر واتساب
          </a>

          <div class="text-muted small mt-2">
            <div class="d-flex justify-content-between py-1 border-bottom">
              <span>المهنة</span><strong><?= e($craftsman['prof_icon']) ?> <?= e($craftsman['prof_name']) ?></strong>
            </div>
            <div class="d-flex justify-content-between py-1 border-bottom">
              <span>المنطقة</span><strong><?= e($craftsman['area_name']) ?></strong>
            </div>
            <div class="d-flex justify-content-between py-1">
              <span>الحالة</span>
              <strong class="<?= $craftsman['is_available'] ? 'text-success' : 'text-danger' ?>">
                <?= $craftsman['is_available'] ? 'متاح ✓' : 'غير متاح' ?>
              </strong>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php
  require_once __DIR__ . '/includes/footer.php';
endif;
?>
