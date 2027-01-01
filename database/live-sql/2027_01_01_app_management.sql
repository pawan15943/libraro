-- Admin "App Management" (phase A): same as migration 2027_01_01_000001_create_app_management_tables
-- Safe to run more than once. Adds 2 new tables + admin (web guard) permission and menu rows only.
-- Library, learner and API data are not changed: the apps keep getting their current banners/settings.
-- If you run `php artisan migrate` on live instead, skip this file.

-- 1. Tables
CREATE TABLE IF NOT EXISTS app_settings (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  app VARCHAR(20) NOT NULL,
  `key` VARCHAR(60) NOT NULL,
  value TEXT NULL,
  updated_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  UNIQUE KEY app_settings_app_key_unique (app, `key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_banners (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  app VARCHAR(20) NOT NULL,
  slot VARCHAR(40) NOT NULL,
  title VARCHAR(150) NULL,
  description VARCHAR(255) NULL,
  image VARCHAR(255) NOT NULL,
  link VARCHAR(255) NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  start_date DATE NULL,
  end_date DATE NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  KEY app_banners_app_slot_is_active_index (app, slot, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Starting banners = the ones the apps show today (only if the table is still empty)
INSERT INTO app_banners (app, slot, title, image, sort_order, is_active, created_at, updated_at)
SELECT * FROM (
  SELECT 'library' a, 'dashboard_slider' s, 'Welcome to Libraro' t, 'img/slider/last_banner_1.webp' i, 1 o, 1 ac, NOW() c, NOW() u UNION ALL
  SELECT 'library', 'dashboard_slider', 'Quick QR Seat Booking', 'img/slider/last_banner_2.webp', 2, 1, NOW(), NOW() UNION ALL
  SELECT 'library', 'dashboard_slider', 'Quick QR Attendance', 'img/slider/last_banner_3.webp', 3, 1, NOW(), NOW() UNION ALL
  SELECT 'library', 'dashboard_slider', 'Libraro top features', 'img/slider/last_banner_4.webp', 4, 1, NOW(), NOW() UNION ALL
  SELECT 'library', 'dashboard_slider', 'Why fear Libraro is here', 'img/slider/last_banner_5.webp', 5, 1, NOW(), NOW() UNION ALL
  SELECT 'learner', 'home_slider', 'Welcome to Libraro', 'img/slider/last_banner_1.webp', 1, 1, NOW(), NOW() UNION ALL
  SELECT 'learner', 'home_slider', 'Libraro top features', 'img/slider/last_banner_4.webp', 2, 1, NOW(), NOW() UNION ALL
  SELECT 'learner', 'home_slider', 'Why fear Libraro is here', 'img/slider/last_banner_5.webp', 3, 1, NOW(), NOW() UNION ALL
  SELECT 'learner', 'profile_slider', NULL, 'img/slider/topbanner.jpeg', 1, 1, NOW(), NOW() UNION ALL
  SELECT 'learner', 'profile_slider', NULL, 'img/slider/last_banner_4.webp', 2, 1, NOW(), NOW()
) seed
WHERE NOT EXISTS (SELECT 1 FROM app_banners);

-- 3. Permission
INSERT INTO permissions (name, guard_name, created_at, updated_at)
SELECT 'manage-app', 'web', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE name = 'manage-app' AND guard_name = 'web');

-- 4. Sidebar menu: App Management (top level, last) + 3 children
INSERT INTO menus (parent_id, name, url, icon, guard, has_permissions, `order`, status, created_at, updated_at)
SELECT NULL, 'App Management', 'admin.app.settings', 'fa-solid fa-mobile-screen', 'web', 'manage-app',
       (SELECT IFNULL(MAX(m.`order`), 0) + 1 FROM menus m WHERE m.parent_id IS NULL), 1, NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM menus WHERE parent_id IS NULL AND url = 'admin.app.settings' AND guard = 'web');

SET @app_menu := (SELECT id FROM menus WHERE parent_id IS NULL AND url = 'admin.app.settings' AND guard = 'web' LIMIT 1);

INSERT INTO menus (parent_id, name, url, icon, guard, has_permissions, `order`, status, created_at, updated_at)
SELECT @app_menu, x.n, x.u, NULL, 'web', 'manage-app', x.o, 1, NOW(), NOW()
FROM (SELECT 'App Settings' n, 'admin.app.settings' u, 1 o UNION ALL
      SELECT 'Banners', 'admin.app.banners', 2 UNION ALL
      SELECT 'Festivals', 'admin.app.festivals', 3) x
WHERE NOT EXISTS (SELECT 1 FROM menus m WHERE m.parent_id IS NOT NULL AND m.url = x.u AND m.guard = 'web'); -- any parent: Festivals moves to Masters later

-- After running: php artisan permission:cache-reset   (or php artisan cache:clear)
-- Superadmin sees "App Management" at once; give other admin users the "manage-app" tick in User Management.
