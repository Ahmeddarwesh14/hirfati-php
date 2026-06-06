/* ══════════════════════════════════════════════════════════
   حرفتي | Hirfati — app.js  (fixed)
   ══════════════════════════════════════════════════════════ */
'use strict';

// ── Toast helper ───────────────────────────────────────────
function showToast(msg, type = 'success') {
  const id   = 'toast_' + Date.now();
  const icon = type === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill';
  const bg   = type === 'success' ? 'bg-success' : 'bg-danger';

  let container = document.getElementById('toastContainer');
  if (!container) {
    container = document.createElement('div');
    container.id        = 'toastContainer';
    container.className = 'toast-container position-fixed top-0 start-50 translate-middle-x p-3';
    container.style.zIndex = 9999;
    document.body.appendChild(container);
  }

  container.insertAdjacentHTML('beforeend', `
    <div id="${id}" class="toast align-items-center text-white ${bg} border-0 shadow-lg" role="alert">
      <div class="d-flex align-items-center gap-2 p-3" style="font-family:'Cairo',sans-serif;font-size:.875rem;font-weight:600">
        <i class="bi ${icon} flex-shrink-0"></i>
        <span>${msg}</span>
        <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="toast"></button>
      </div>
    </div>`);

  const el = document.getElementById(id);
  const t  = new bootstrap.Toast(el, { delay: 3500 });
  t.show();
  el.addEventListener('hidden.bs.toast', () => el.remove());
}

// ══════════════════════════════════════════════════════════
// ── FIX 1: Star Picker — Event Delegation ─────────────────
// يعمل على العناصر الموجودة والمُحمَّلة لاحقاً عبر AJAX
// ══════════════════════════════════════════════════════════
document.addEventListener('mouseover', function (e) {
  const star = e.target.closest('.star-pick');
  if (!star) return;
  const picker = star.closest('.star-picker');
  const idx    = [...picker.querySelectorAll('.star-pick')].indexOf(star);
  picker.querySelectorAll('.star-pick').forEach((s, i) => {
    s.style.color = i <= idx ? '#F59E0B' : '#D4CDC7';
  });
});

document.addEventListener('mouseout', function (e) {
  const star = e.target.closest('.star-pick');
  if (!star) return;
  const picker  = star.closest('.star-picker');
  const formId  = picker.dataset.form;
  const form    = formId ? document.getElementById(formId) : picker.closest('form');
  const input   = form ? form.querySelector('.rating-input') : null;
  const current = input ? parseInt(input.value, 10) : 0;
  picker.querySelectorAll('.star-pick').forEach((s, i) => {
    s.style.color = i < current ? '#F59E0B' : '#D4CDC7';
  });
});

document.addEventListener('click', function (e) {
  const star = e.target.closest('.star-pick');
  if (!star) return;
  const picker = star.closest('.star-picker');
  const formId = picker.dataset.form;
  const form   = formId ? document.getElementById(formId) : picker.closest('form');
  const input  = form ? form.querySelector('.rating-input') : null;
  const stars  = [...picker.querySelectorAll('.star-pick')];
  const idx    = stars.indexOf(star);
  const val    = idx + 1;

  if (input) input.value = val;
  stars.forEach((s, i) => { s.style.color = i < val ? '#F59E0B' : '#D4CDC7'; });
});

// ══════════════════════════════════════════════════════════
// ── FIX 1b: Review Form Submit — Event Delegation ─────────
// يعمل على النماذج المُحمَّلة ديناميكياً أيضاً
// ══════════════════════════════════════════════════════════
document.addEventListener('submit', async function (e) {
  const form = e.target;
  if (!form.matches('form[action="/api/review.php"]')) return;
  e.preventDefault();

  const fd     = new FormData(form);
  const rating = parseInt(fd.get('rating') || '0', 10);

  if (!rating || rating < 1 || rating > 5) {
    showToast('يرجى اختيار عدد النجوم ⭐', 'error');
    return;
  }

  const btn  = form.querySelector('[type="submit"]');
  const orig = btn ? btn.textContent : '';
  if (btn) { btn.disabled = true; btn.textContent = 'جاري الإرسال...'; }

  try {
    const res  = await fetch('/api/review.php', { method: 'POST', body: fd });
    const text = await res.text();

    let data;
    try { data = JSON.parse(text); }
    catch { data = { ok: false, msg: 'خطأ في الخادم: ' + text.substring(0, 120) }; }

    if (data.ok) {
      showToast('تم إرسال تقييمك بنجاح ✅');
      const box = form.closest('.add-review-box');
      if (box) {
        box.innerHTML = `<p class="text-success text-center small mb-0 py-2">
          <i class="bi bi-check-circle-fill me-1"></i>شكراً! تم إرسال تقييمك</p>`;
      }
    } else {
      showToast(data.msg, 'error');
      if (btn) { btn.disabled = false; btn.textContent = orig; }
    }
  } catch (err) {
    showToast('حدث خطأ في الاتصال: ' + err.message, 'error');
    if (btn) { btn.disabled = false; btn.textContent = orig; }
  }
});

// ══════════════════════════════════════════════════════════
// ── Dashboard: عند تحميل الصفحة ───────────────────────────
// ══════════════════════════════════════════════════════════
document.addEventListener('DOMContentLoaded', function () {

  // ── Profile Form ──────────────────────────────────────
  const profileForm = document.getElementById('profileForm');
  if (profileForm) {
    const bioTA    = profileForm.querySelector('[name="bio"]');
    const bioCount = document.getElementById('bioCount');
    if (bioTA && bioCount) {
      bioTA.addEventListener('input', () => { bioCount.textContent = bioTA.value.length; });
    }

    profileForm.addEventListener('submit', async function (e) {
      e.preventDefault();
      const btn  = document.getElementById('saveBtn');
      const orig = btn ? btn.innerHTML : '';
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status"></span>جاري الحفظ...';
      }

      try {
        const fd   = new FormData(profileForm);
        const res  = await fetch('/api/update-profile.php', { method: 'POST', body: fd });
        const text = await res.text();
        let data;
        try { data = JSON.parse(text); }
        catch { data = { ok: false, msg: 'خطأ في الخادم.' }; }

        showToast(data.msg, data.ok ? 'success' : 'error');
      } catch (err) {
        showToast('خطأ في الاتصال: ' + err.message, 'error');
      } finally {
        if (btn) { btn.disabled = false; btn.innerHTML = orig; }
      }
    });
  }

  // ── Toggle Availability ────────────────────────────────
  const availBtn = document.getElementById('availBtn');
  if (availBtn) {
    availBtn.addEventListener('click', async function () {
      availBtn.disabled = true;
      try {
        const fd = new FormData();
        fd.append('craftsman_id', availBtn.dataset.craftsman);
        fd.append('_csrf', typeof CSRF_TOKEN !== 'undefined' ? CSRF_TOKEN : '');

        const res  = await fetch('/api/toggle-available.php', { method: 'POST', body: fd });
        const text = await res.text();
        let data;
        try { data = JSON.parse(text); }
        catch { showToast('خطأ في الخادم.', 'error'); return; }

        if (data.ok) {
          const dot = availBtn.querySelector('.avail-dot');
          const txt = document.getElementById('availText');
          if (data.is_available) {
            availBtn.classList.replace('btn-danger-light', 'btn-success-light');
            if (dot) dot.classList.remove('dot-off');
          } else {
            availBtn.classList.replace('btn-success-light', 'btn-danger-light');
            if (dot) dot.classList.add('dot-off');
          }
          if (txt) txt.textContent = data.label;
          showToast(data.label);
        } else {
          showToast(data.msg, 'error');
        }
      } catch (err) {
        showToast('خطأ: ' + err.message, 'error');
      } finally {
        availBtn.disabled = false;
      }
    });
  }

  // ── Portfolio Upload ───────────────────────────────────
  const portfolioInput = document.getElementById('portfolioInput');
  const portfolioGrid  = document.getElementById('portfolioGrid');
  const uploadProgress = document.getElementById('uploadProgress');
  const progressBar    = document.getElementById('progressBar');
  const uploadStatus   = document.getElementById('uploadStatus');

  if (portfolioInput && portfolioGrid) {
    portfolioInput.addEventListener('change', async function () {
      if (!this.files.length) return;

      uploadProgress?.classList.remove('d-none');
      if (progressBar)  progressBar.style.width = '10%';
      if (uploadStatus) uploadStatus.textContent = 'جاري رفع الصور...';

      const fd = new FormData();
      fd.append('type', 'portfolio');
      fd.append('craftsman_id', typeof CRAFTSMAN_ID !== 'undefined' ? CRAFTSMAN_ID : '');
      fd.append('_csrf', typeof CSRF_TOKEN !== 'undefined' ? CSRF_TOKEN : '');
      for (const f of this.files) fd.append('files[]', f);

      try {
        if (progressBar) progressBar.style.width = '50%';

        const res  = await fetch('/api/upload.php', { method: 'POST', body: fd });
        const text = await res.text();

        if (progressBar) progressBar.style.width = '100%';

        // ── FIX: parse carefully, show raw error if needed ──
        let data;
        try {
          data = JSON.parse(text);
        } catch {
          showToast('خطأ من الخادم: ' + text.substring(0, 200), 'error');
          if (uploadStatus) uploadStatus.textContent = 'فشل الرفع';
          return;
        }

        if (data.ok && data.uploaded?.length) {
          data.uploaded.forEach(img => {
            const wrap = document.createElement('div');
            wrap.className  = 'portfolio-thumb-wrap';
            wrap.dataset.id = img.id;
            wrap.innerHTML  = `
              <img src="${img.url}" alt="عمل جديد" loading="lazy"/>
              <div class="portfolio-overlay">
                <button type="button" class="btn btn-sm btn-danger del-img-btn"
                        data-id="${img.id}" aria-label="حذف">
                  <i class="bi bi-trash3-fill"></i>
                </button>
              </div>`;
            portfolioGrid.appendChild(wrap);
            // FIX 3: attach delete handler to new element
            attachDeleteHandler(wrap.querySelector('.del-img-btn'));
          });
          showToast(`تم رفع ${data.uploaded.length} صورة بنجاح ✅`);
          if (uploadStatus) uploadStatus.textContent = `تم رفع ${data.uploaded.length} صورة`;
        }

        if (data.errors?.length) {
          showToast(data.errors.join(' | '), 'error');
        }

        if (!data.ok && !data.uploaded?.length) {
          showToast(data.msg || 'فشل الرفع.', 'error');
          if (uploadStatus) uploadStatus.textContent = data.msg || 'فشل الرفع';
        }

      } catch (err) {
        showToast('خطأ في الاتصال: ' + err.message, 'error');
        if (uploadStatus) uploadStatus.textContent = 'فشل الاتصال';
      } finally {
        setTimeout(() => uploadProgress?.classList.add('d-none'), 2500);
        portfolioInput.value = '';
      }
    });
  }

  // ── Delete Portfolio Image ─────────────────────────────
  function attachDeleteHandler(btn) {
    if (!btn) return;
    btn.addEventListener('click', async function () {
      if (!confirm('هل أنت متأكد من حذف هذه الصورة؟')) return;
      btn.disabled = true;

      try {
        const fd = new FormData();
        fd.append('image_id', btn.dataset.id);
        fd.append('_csrf', typeof CSRF_TOKEN !== 'undefined' ? CSRF_TOKEN : '');

        const res  = await fetch('/api/delete-image.php', { method: 'POST', body: fd });
        const text = await res.text();
        let data;
        try { data = JSON.parse(text); }
        catch { showToast('خطأ في الخادم.', 'error'); btn.disabled = false; return; }

        if (data.ok) {
          btn.closest('.portfolio-thumb-wrap')?.remove();
          showToast('تم حذف الصورة 🗑️');
        } else {
          showToast(data.msg, 'error');
          btn.disabled = false;
        }
      } catch (err) {
        showToast('خطأ: ' + err.message, 'error');
        btn.disabled = false;
      }
    });
  }

  // ربط أزرار الحذف الموجودة مسبقاً
  document.querySelectorAll('.del-img-btn').forEach(attachDeleteHandler);

  // ── Avatar Upload ──────────────────────────────────────
  const avatarInput   = document.getElementById('avatarInput');
  const previewAvatar = document.getElementById('previewAvatar');

  if (avatarInput && previewAvatar) {
    avatarInput.addEventListener('change', async function () {
      const file = this.files[0];
      if (!file) return;

      const preview = URL.createObjectURL(file);
      previewAvatar.src = preview;

      const fd = new FormData();
      fd.append('type', 'avatar');
      fd.append('file', file);
      fd.append('_csrf', typeof CSRF_TOKEN !== 'undefined' ? CSRF_TOKEN : '');

      try {
        const res  = await fetch('/api/upload.php', { method: 'POST', body: fd });
        const text = await res.text();
        let data;
        try { data = JSON.parse(text); }
        catch { showToast('خطأ في الخادم: ' + text.substring(0, 100), 'error'); return; }

        if (data.ok) showToast('تم تحديث صورتك الشخصية ✅');
        else showToast(data.msg, 'error');
      } catch (err) {
        showToast('خطأ: ' + err.message, 'error');
      } finally {
        this.value = '';
      }
    });
  }

  // ── Password toggle ────────────────────────────────────
  document.querySelectorAll('.toggle-pass').forEach(btn => {
    btn.addEventListener('click', function () {
      const inp  = document.getElementById(this.dataset.target);
      const icon = this.querySelector('i');
      if (!inp) return;
      const show = inp.type === 'password';
      inp.type       = show ? 'text' : 'password';
      icon.className = show ? 'bi bi-eye-slash text-muted' : 'bi bi-eye text-muted';
    });
  });

  // ── Mobile search shortcut ─────────────────────────────
  const mobileSearchBtn = document.getElementById('mobileSearchBtn');
  if (mobileSearchBtn) {
    mobileSearchBtn.addEventListener('click', function (e) {
      const inp = document.getElementById('heroSearch');
      if (inp) {
        e.preventDefault();
        inp.focus();
        inp.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    });
  }

  // ── Auto-dismiss flash alerts ──────────────────────────
  setTimeout(() => {
    document.querySelectorAll('#flashContainer .alert').forEach(a => {
      bootstrap.Alert.getOrCreateInstance(a)?.close();
    });
  }, 4000);

});
