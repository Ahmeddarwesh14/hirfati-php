-- ============================================================
-- حرفتي | Hirfati — MySQL Schema + Seed Data
-- ============================================================
-- 1. افتح phpMyAdmin أو MySQL CLI
-- 2. أنشئ قاعدة بيانات اسمها hirfati
-- 3. استورد هذا الملف
-- ============================================================

CREATE DATABASE IF NOT EXISTS hirfati
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE hirfati;

-- ── المهن ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS professions (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name_ar    VARCHAR(100)  NOT NULL,
  icon       VARCHAR(10)   NOT NULL DEFAULT '🔨',
  color      VARCHAR(20)   NOT NULL DEFAULT '#EA580C',
  sort_order TINYINT       NOT NULL DEFAULT 0,
  is_active  TINYINT(1)    NOT NULL DEFAULT 1,
  created_at TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── المناطق ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS areas (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name_ar    VARCHAR(100)  NOT NULL,
  sort_order TINYINT       NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── المستخدمون ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name     VARCHAR(150) NOT NULL,
  phone         VARCHAR(20)  NOT NULL UNIQUE,
  email         VARCHAR(200) UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('customer','craftsman','admin') NOT NULL DEFAULT 'customer',
  avatar        VARCHAR(300),
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── الحرفيون ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS craftsmen (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id       INT UNSIGNED NOT NULL UNIQUE,
  profession_id INT UNSIGNED NOT NULL,
  area_id       INT UNSIGNED NOT NULL,
  bio           TEXT,
  whatsapp      VARCHAR(20)  NOT NULL,
  cover_image   VARCHAR(300),
  years_exp     TINYINT UNSIGNED NOT NULL DEFAULT 0,
  is_available  TINYINT(1)   NOT NULL DEFAULT 1,
  is_verified   TINYINT(1)   NOT NULL DEFAULT 0,
  avg_rating    DECIMAL(3,2) NOT NULL DEFAULT 0.00,
  total_reviews INT UNSIGNED NOT NULL DEFAULT 0,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_craftsmen_user       FOREIGN KEY (user_id)       REFERENCES users(id)       ON DELETE CASCADE,
  CONSTRAINT fk_craftsmen_profession FOREIGN KEY (profession_id) REFERENCES professions(id) ON DELETE RESTRICT,
  CONSTRAINT fk_craftsmen_area       FOREIGN KEY (area_id)       REFERENCES areas(id)       ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── صور الأعمال ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS portfolio_images (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  craftsman_id INT UNSIGNED NOT NULL,
  filename     VARCHAR(300) NOT NULL,
  caption      VARCHAR(200),
  sort_order   TINYINT UNSIGNED NOT NULL DEFAULT 0,
  created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_portfolio_craftsman FOREIGN KEY (craftsman_id) REFERENCES craftsmen(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── التقييمات ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS reviews (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  craftsman_id INT UNSIGNED NOT NULL,
  customer_id  INT UNSIGNED NOT NULL,
  rating       TINYINT      NOT NULL CHECK (rating BETWEEN 1 AND 5),
  comment      TEXT,
  is_approved  TINYINT(1)   NOT NULL DEFAULT 1,
  created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_review (craftsman_id, customer_id),
  CONSTRAINT fk_reviews_craftsman FOREIGN KEY (craftsman_id) REFERENCES craftsmen(id) ON DELETE CASCADE,
  CONSTRAINT fk_reviews_customer  FOREIGN KEY (customer_id)  REFERENCES users(id)     ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Indexes للأداء ────────────────────────────────────────
CREATE INDEX idx_craftsmen_prof    ON craftsmen(profession_id);
CREATE INDEX idx_craftsmen_area    ON craftsmen(area_id);
CREATE INDEX idx_craftsmen_avail   ON craftsmen(is_available);
CREATE INDEX idx_craftsmen_rating  ON craftsmen(avg_rating DESC);
CREATE INDEX idx_reviews_craftsman ON reviews(craftsman_id, is_approved);
CREATE INDEX idx_portfolio_sort    ON portfolio_images(craftsman_id, sort_order);

-- ── Triggers: تحديث التقييم تلقائياً ─────────────────────
DELIMITER $$

CREATE TRIGGER trg_rating_after_insert
AFTER INSERT ON reviews FOR EACH ROW
BEGIN
  UPDATE craftsmen
  SET
    avg_rating    = COALESCE((
      SELECT ROUND(AVG(rating), 2)
      FROM reviews
      WHERE craftsman_id = NEW.craftsman_id AND is_approved = 1
    ), 0.00),
    total_reviews = (
      SELECT COUNT(*)
      FROM reviews
      WHERE craftsman_id = NEW.craftsman_id AND is_approved = 1
    )
  WHERE id = NEW.craftsman_id;
END$$

CREATE TRIGGER trg_rating_after_update
AFTER UPDATE ON reviews FOR EACH ROW
BEGIN
  UPDATE craftsmen
  SET
    avg_rating    = COALESCE((
      SELECT ROUND(AVG(rating), 2)
      FROM reviews
      WHERE craftsman_id = NEW.craftsman_id AND is_approved = 1
    ), 0.00),
    total_reviews = (
      SELECT COUNT(*)
      FROM reviews
      WHERE craftsman_id = NEW.craftsman_id AND is_approved = 1
    )
  WHERE id = NEW.craftsman_id;
END$$

CREATE TRIGGER trg_rating_after_delete
AFTER DELETE ON reviews FOR EACH ROW
BEGIN
  UPDATE craftsmen
  SET
    avg_rating    = COALESCE((
      SELECT ROUND(AVG(rating), 2)
      FROM reviews
      WHERE craftsman_id = OLD.craftsman_id AND is_approved = 1
    ), 0.00),
    total_reviews = (
      SELECT COUNT(*)
      FROM reviews
      WHERE craftsman_id = OLD.craftsman_id AND is_approved = 1
    )
  WHERE id = OLD.craftsman_id;
END$$

DELIMITER ;

-- ══════════════════════════════════════════════════════════
-- ── Seed Data ─────────────────────────────────────────────
-- ══════════════════════════════════════════════════════════

INSERT INTO professions (name_ar, icon, color, sort_order) VALUES
('صباغ',    '🖌️', '#EA580C', 1),
('كهربائي', '⚡',  '#EAB308', 2),
('نجار',    '🪚',  '#92400E', 3),
('سباك',    '🔧',  '#3B82F6', 4),
('بلاط',    '🏠',  '#8B5CF6', 5),
('تكييف',   '❄️',  '#06B6D4', 6),
('جبس',     '🏗️',  '#EC4899', 7),
('حداد',    '⚒️',  '#6B7280', 8);

INSERT INTO areas (name_ar, sort_order) VALUES
('عنكاوا',    1),
('شارع 100',  2),
('ريزان',     3),
('باختيار',   4),
('دارتو',     5),
('المركز',    6),
('كويستان',   7),
('هوار',      8);

-- ── مستخدمون تجريبيون ─────────────────────────────────────
-- كلمة المرور لجميعهم: 123456
-- Hash: bcrypt cost=12 of "123456"

INSERT INTO users (full_name, phone, password_hash, role) VALUES
('أحمد محمد',       '07501234567', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'craftsman'),
('كاروان علي',      '07502345678', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'craftsman'),
('سامان حسين',      '07503456789', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'craftsman'),
('هاوري بهرام',     '07504567890', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'craftsman'),
('رزكار جمال',      '07505678901', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'craftsman'),
('محمد زبون',       '07599999999', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer');

INSERT INTO craftsmen (user_id, profession_id, area_id, whatsapp, years_exp, bio, is_verified) VALUES
(1, 1, 1, '9647501234567', 8,  'خبرة 8 سنوات في الصباغة والديكور الداخلي. أعمل على جميع أنواع الأسطح مع ضمان الجودة لمدة سنة.',        1),
(2, 2, 2, '9647502345678', 5,  'متخصص في التمديدات الكهربائية المنزلية والتجارية. أعمل على لوحات التوزيع والتمديدات الجديدة.',          1),
(3, 3, 3, '9647503456789', 12, 'نجار محترف متخصص في الأثاث المنزلي والمطابخ المودرن. دقة عالية وضمان على الجودة.',                     0),
(4, 4, 4, '9647504567890', 6,  'سباك محترف للمنازل والمشاريع التجارية. خبرة في إصلاح التسريبات والتمديدات الجديدة.',                   0),
(5, 5, 6, '9647505678901', 9,  'متخصص في تركيب البلاط والسيراميك والرخام. دقة في التنفيذ وتنظيف مكان العمل بعد الانتهاء.',              1);

-- تقييمات تجريبية
INSERT INTO reviews (craftsman_id, customer_id, rating, comment) VALUES
(1, 6, 5, 'عمل ممتاز، نظيف وسريع. الجدران أصبحت رائعة. أنصح به بشدة!'),
(1, 6, 5, 'أنهى العمل في الوقت المحدد. سعر مناسب وجودة عالية.'),
(2, 6, 4, 'محترف جداً في عمله. ركّب الكهرباء بسرعة وأمان. أنصح به.'),
(3, 6, 5, 'أفضل نجار عملت معه. المطبخ جاء خيالياً بكل معنى الكلمة.'),
(5, 6, 5, 'دقيق ونظيف في تركيب البلاط. الحمام أصبح كالفندق!');
