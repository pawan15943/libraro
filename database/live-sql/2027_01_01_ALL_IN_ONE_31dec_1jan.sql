-- ALL live SQL for the code of 31 Dec 2026 and 1 Jan 2027, in one file.
-- phpMyAdmin > choose the live database > SQL (or Import) > run the whole file once. Take a backup (Export) first.
-- Upload the new code first, then run this straight away.
-- Safe to run again, also when some of the separate files were already run: nothing is added twice and nothing is deleted.
-- Needs 2026_12_30_admin_user_access.sql (30 Dec) to be on live already.
-- Replaces: admin_masters_menu, app_management, app_management_notifications, admin_menu_order, masters_menu,
--           features_menu_and_crm_district_rules, manage_subscriptions_permission, crm_payment_template_text, festivals_2027.
-- Not included, because the code does not need them (one-time lead sharing): crm_assign_unpaid_expired_leads, crm_rebalance_bulk_leads.

SET NAMES utf8mb4;

-- ============ 1. New tables ============
-- CRM Settings: district-wise auto assignment
CREATE TABLE IF NOT EXISTS crm_district_rules (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    district VARCHAR(100) NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    UNIQUE KEY crm_district_rules_district_unique (district),
    KEY crm_district_rules_user_id_index (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- App Management: settings and banners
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

-- Starting banners = the ones the apps show today (only if the table is still empty)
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

-- ============ 2. Admin permissions ============
INSERT INTO permissions (name, slug, guard_name, created_at, updated_at)
SELECT x.n, x.n, 'web', NOW(), NOW()
FROM (SELECT 'manage-masters' n UNION ALL SELECT 'manage-app' UNION ALL SELECT 'manage-subscriptions') x
WHERE NOT EXISTS (SELECT 1 FROM permissions p WHERE p.name = x.n AND p.guard_name = 'web');

-- Whoever can open the subscription plans today may also edit them, as before
INSERT INTO admin_user_permissions (user_id, permission_id, created_at, updated_at)
SELECT v.user_id, m.id, NOW(), NOW()
FROM admin_user_permissions v
JOIN permissions pv ON pv.id = v.permission_id AND pv.name = 'view-subscriptions' AND pv.guard_name = 'web'
JOIN permissions m ON m.name = 'manage-subscriptions' AND m.guard_name = 'web'
LEFT JOIN admin_user_permissions x ON x.user_id = v.user_id AND x.permission_id = m.id
WHERE x.user_id IS NULL;

INSERT IGNORE INTO role_has_permissions (role_id, permission_id)
SELECT v.role_id, m.id
FROM role_has_permissions v
JOIN permissions pv ON pv.id = v.permission_id AND pv.name = 'view-subscriptions' AND pv.guard_name = 'web'
JOIN permissions m ON m.name = 'manage-subscriptions' AND m.guard_name = 'web';

-- ============ 3. Admin sidebar menu (guard web only; library and learner menus are not touched) ============
INSERT INTO menus (parent_id, name, url, icon, guard, has_permissions, `order`, status, created_at, updated_at)
SELECT NULL, x.n, x.u, x.i, 'web', x.p, x.o, 1, NOW(), NOW()
FROM (SELECT 'App Management' n, 'admin.app.settings' u, 'fa-solid fa-mobile-screen' i, 'manage-app' p, 6 o
      UNION ALL SELECT 'Masters', 'admin.masters', 'fa-solid fa-database', 'manage-masters', 8) x
WHERE NOT EXISTS (SELECT 1 FROM menus m WHERE m.guard = 'web' AND m.parent_id IS NULL AND m.url = x.u);

-- "Manage Subscriptions" pointed at a library-only page
UPDATE menus SET url = 'admin.subscriptions', updated_at = NOW()
WHERE guard = 'web' AND name = 'Manage Subscriptions' AND url = 'expired.learner.report';

SET @website := (SELECT id FROM menus WHERE guard = 'web' AND parent_id IS NULL AND url = 'page' AND deleted_at IS NULL ORDER BY id LIMIT 1);
SET @app_menu := (SELECT id FROM menus WHERE guard = 'web' AND parent_id IS NULL AND url = 'admin.app.settings' AND deleted_at IS NULL ORDER BY id LIMIT 1);
SET @masters := (SELECT id FROM menus WHERE guard = 'web' AND parent_id IS NULL AND url = 'admin.masters' AND deleted_at IS NULL ORDER BY id LIMIT 1);

-- New sub-menus (skipped when the page already has one anywhere)
INSERT INTO menus (parent_id, name, url, icon, guard, has_permissions, `order`, status, created_at, updated_at)
SELECT x.parent, x.n, x.u, NULL, 'web', x.p, x.o, 1, NOW(), NOW()
FROM (SELECT @app_menu parent, 'App Settings' n, 'admin.app.settings' u, 'manage-app' p, 1 o
      UNION ALL SELECT @app_menu, 'Banners', 'admin.app.banners', 'manage-app', 2
      UNION ALL SELECT @masters, 'State & City', 'admin.masters', 'manage-masters', 1
      UNION ALL SELECT @masters, 'How to Use', 'admin.masters.howto', 'manage-masters', 2
      UNION ALL SELECT @masters, 'Festivals', 'admin.app.festivals', 'manage-app', 3) x
WHERE x.parent IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.guard = 'web' AND m.parent_id IS NOT NULL AND m.url = x.u);

-- Move menus to their new parent
UPDATE menus SET parent_id = @website, updated_at = NOW() WHERE guard = 'web' AND url = 'blogs' AND @website IS NOT NULL;
UPDATE menus SET parent_id = @app_menu, updated_at = NOW() WHERE guard = 'web' AND url = 'admin.notifications.index' AND @app_menu IS NOT NULL;
UPDATE menus SET parent_id = @masters, updated_at = NOW() WHERE guard = 'web' AND url = 'admin.app.festivals' AND @masters IS NOT NULL;
UPDATE menus SET parent_id = @masters, name = 'Video Tutorials', updated_at = NOW() WHERE guard = 'web' AND url = 'videos.index' AND @masters IS NOT NULL;
UPDATE menus SET parent_id = @masters, name = 'Features', updated_at = NOW() WHERE guard = 'web' AND url = 'feature.create' AND @masters IS NOT NULL;

-- Order: main menus
UPDATE menus SET `order` = CASE url
    WHEN 'home' THEN 1 WHEN 'library' THEN 2 WHEN 'admin.subscriptions' THEN 3 WHEN 'crm.queue' THEN 4 WHEN 'page' THEN 5
    WHEN 'admin.app.settings' THEN 6 WHEN 'admin.users' THEN 7 WHEN 'admin.masters' THEN 8 WHEN 'admin.limo.questions' THEN 9
    ELSE `order` END
WHERE guard = 'web' AND parent_id IS NULL;

-- Order: sub-menus
UPDATE menus SET `order` = CASE url
    WHEN 'page' THEN 1 WHEN 'blogs' THEN 2 WHEN 'demo' THEN 5 WHEN 'inquiry' THEN 6
    WHEN 'subscription.master' THEN 1 WHEN 'permissions' THEN 2
    WHEN 'admin.app.settings' THEN 1 WHEN 'admin.app.banners' THEN 2 WHEN 'admin.notifications.index' THEN 3
    WHEN 'admin.masters' THEN 1 WHEN 'admin.masters.howto' THEN 2 WHEN 'admin.app.festivals' THEN 3 WHEN 'videos.index' THEN 4 WHEN 'feature.create' THEN 5
    ELSE `order` END
WHERE guard = 'web' AND parent_id IS NOT NULL;

-- ============ 4. CRM: WhatsApp text "Complete your payment" ============
UPDATE `crm_templates`
SET `body` = 'Hi {name}, your library is registered on Libraro but the plan is not active yet.

Complete the payment here to start using it: web login link: https://libraro.in/library/login

Username : demoaccount@gmail.com
Password : 987654321

Download app and check :
https://play.google.com/store/apps/details?id=com.techito.libraro

Need help? Just reply to this message. — Pawan Rathore, Libraro',
    `updated_at` = NOW()
WHERE `channel` = 'whatsapp' AND `name` = 'Complete your payment';

-- ============ 5. Festivals 2027 (79 dates; 2026 is not touched) ============
-- Eid and Hazrat Ali dates are tentative (moon sighting): correct them in Admin > Masters > Festivals.
UPDATE india_festivals SET festival_name = 'New Year', description = 'Celebration of the Gregorian New Year' WHERE festival_date = '2027-01-01' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'New Year', '2027-01-01', 'Celebration of the Gregorian New Year' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-01-01');
UPDATE india_festivals SET festival_name = 'Swami Vivekananda Jayanti', description = 'Birth anniversary of Swami Vivekananda, National Youth Day' WHERE festival_date = '2027-01-12' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Swami Vivekananda Jayanti', '2027-01-12', 'Birth anniversary of Swami Vivekananda, National Youth Day' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-01-12');
UPDATE india_festivals SET festival_name = 'Lohri', description = 'Harvest festival celebrated in North India' WHERE festival_date = '2027-01-14' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Lohri', '2027-01-14', 'Harvest festival celebrated in North India' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-01-14');
UPDATE india_festivals SET festival_name = 'Makar Sankranti / Pongal / Guru Gobind Singh Jayanti', description = 'Harvest festival & birth anniversary of the tenth Sikh Guru' WHERE festival_date = '2027-01-15' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Makar Sankranti / Pongal / Guru Gobind Singh Jayanti', '2027-01-15', 'Harvest festival & birth anniversary of the tenth Sikh Guru' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-01-15');
UPDATE india_festivals SET festival_name = 'Netaji Subhas Chandra Bose Jayanti', description = 'Birth anniversary of Netaji Subhas Chandra Bose' WHERE festival_date = '2027-01-23' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Netaji Subhas Chandra Bose Jayanti', '2027-01-23', 'Birth anniversary of Netaji Subhas Chandra Bose' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-01-23');
UPDATE india_festivals SET festival_name = 'Republic Day', description = 'National holiday celebrating Constitution of India' WHERE festival_date = '2027-01-26' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Republic Day', '2027-01-26', 'National holiday celebrating Constitution of India' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-01-26');
UPDATE india_festivals SET festival_name = 'Mauni Amavasya', description = 'New moon day during Magh month' WHERE festival_date = '2027-02-06' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Mauni Amavasya', '2027-02-06', 'New moon day during Magh month' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-02-06');
UPDATE india_festivals SET festival_name = 'Vasant Panchami / Saraswati Puja', description = 'Spring festival honoring Goddess Saraswati' WHERE festival_date = '2027-02-11' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Vasant Panchami / Saraswati Puja', '2027-02-11', 'Spring festival honoring Goddess Saraswati' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-02-11');
UPDATE india_festivals SET festival_name = 'Ratha Saptami / Narmada Jayanti', description = 'Festival of Lord Surya & birthday of Goddess Narmada' WHERE festival_date = '2027-02-13' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Ratha Saptami / Narmada Jayanti', '2027-02-13', 'Festival of Lord Surya & birthday of Goddess Narmada' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-02-13');
UPDATE india_festivals SET festival_name = 'Chhatrapati Shivaji Maharaj Jayanti', description = 'Birth anniversary of Chhatrapati Shivaji Maharaj' WHERE festival_date = '2027-02-19' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Chhatrapati Shivaji Maharaj Jayanti', '2027-02-19', 'Birth anniversary of Chhatrapati Shivaji Maharaj' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-02-19');
UPDATE india_festivals SET festival_name = 'Guru Ravidas Jayanti', description = 'Birth anniversary of Guru Ravidas' WHERE festival_date = '2027-02-20' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Guru Ravidas Jayanti', '2027-02-20', 'Birth anniversary of Guru Ravidas' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-02-20');
UPDATE india_festivals SET festival_name = 'Maharishi Dayanand Saraswati Jayanti', description = 'Birth anniversary of the founder of Arya Samaj' WHERE festival_date = '2027-03-02' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Maharishi Dayanand Saraswati Jayanti', '2027-03-02', 'Birth anniversary of the founder of Arya Samaj' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-03-02');
UPDATE india_festivals SET festival_name = 'Mahashivratri', description = 'Great night of Lord Shiva' WHERE festival_date = '2027-03-06' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Mahashivratri', '2027-03-06', 'Great night of Lord Shiva' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-03-06');
UPDATE india_festivals SET festival_name = 'Eid-ul-Fitr / Ramakrishna Jayanti', description = 'End of Ramadan (tentative, moon sighting) & birth anniversary of Ramakrishna Paramahamsa' WHERE festival_date = '2027-03-10' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Eid-ul-Fitr / Ramakrishna Jayanti', '2027-03-10', 'End of Ramadan (tentative, moon sighting) & birth anniversary of Ramakrishna Paramahamsa' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-03-10');
UPDATE india_festivals SET festival_name = 'Holika Dahan / Chhoti Holi', description = 'Bonfire night before Holi' WHERE festival_date = '2027-03-21' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Holika Dahan / Chhoti Holi', '2027-03-21', 'Bonfire night before Holi' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-03-21');
UPDATE india_festivals SET festival_name = 'Holi / Chaitanya Mahaprabhu Jayanti', description = 'Festival of Colours & birth anniversary of Chaitanya Mahaprabhu' WHERE festival_date = '2027-03-22' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Holi / Chaitanya Mahaprabhu Jayanti', '2027-03-22', 'Festival of Colours & birth anniversary of Chaitanya Mahaprabhu' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-03-22');
UPDATE india_festivals SET festival_name = 'Easter', description = 'Christian festival celebrating the resurrection of Jesus' WHERE festival_date = '2027-03-28' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Easter', '2027-03-28', 'Christian festival celebrating the resurrection of Jesus' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-03-28');
UPDATE india_festivals SET festival_name = 'Gudi Padwa / Ugadi / Chaitra Navratri', description = 'Hindu New Year & start of Chaitra Navratri' WHERE festival_date = '2027-04-07' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Gudi Padwa / Ugadi / Chaitra Navratri', '2027-04-07', 'Hindu New Year & start of Chaitra Navratri' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-04-07');
UPDATE india_festivals SET festival_name = 'Jhulelal Jayanti / Cheti Chand', description = 'Birthday of Lord Jhulelal and Sindhi New Year' WHERE festival_date = '2027-04-08' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Jhulelal Jayanti / Cheti Chand', '2027-04-08', 'Birthday of Lord Jhulelal and Sindhi New Year' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-04-08');
UPDATE india_festivals SET festival_name = 'Baisakhi / Ambedkar Jayanti', description = 'Harvest festival & birth anniversary of Dr. B. R. Ambedkar' WHERE festival_date = '2027-04-14' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Baisakhi / Ambedkar Jayanti', '2027-04-14', 'Harvest festival & birth anniversary of Dr. B. R. Ambedkar' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-04-14');
UPDATE india_festivals SET festival_name = 'Ram Navami / Swaminarayan Jayanti', description = 'Birthday of Lord Rama & Lord Swaminarayan' WHERE festival_date = '2027-04-15' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Ram Navami / Swaminarayan Jayanti', '2027-04-15', 'Birthday of Lord Rama & Lord Swaminarayan' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-04-15');
UPDATE india_festivals SET festival_name = 'Mahavir Jayanti', description = 'Birth anniversary of Lord Mahavira' WHERE festival_date = '2027-04-19' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Mahavir Jayanti', '2027-04-19', 'Birth anniversary of Lord Mahavira' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-04-19');
UPDATE india_festivals SET festival_name = 'Hanuman Jayanti', description = 'Birthday of Lord Hanuman' WHERE festival_date = '2027-04-20' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Hanuman Jayanti', '2027-04-20', 'Birthday of Lord Hanuman' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-04-20');
UPDATE india_festivals SET festival_name = 'Vallabhacharya Jayanti', description = 'Birth anniversary of Shri Vallabhacharya' WHERE festival_date = '2027-05-02' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Vallabhacharya Jayanti', '2027-05-02', 'Birth anniversary of Shri Vallabhacharya' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-05-02');
UPDATE india_festivals SET festival_name = 'Rabindranath Tagore Jayanti', description = 'Birth anniversary of Rabindranath Tagore' WHERE festival_date = '2027-05-07' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Rabindranath Tagore Jayanti', '2027-05-07', 'Birth anniversary of Rabindranath Tagore' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-05-07');
UPDATE india_festivals SET festival_name = 'Parshuram Jayanti', description = 'Birthday of Lord Parshuram' WHERE festival_date = '2027-05-08' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Parshuram Jayanti', '2027-05-08', 'Birthday of Lord Parshuram' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-05-08');
UPDATE india_festivals SET festival_name = 'Akshaya Tritiya', description = 'Auspicious day for new beginnings' WHERE festival_date = '2027-05-09' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Akshaya Tritiya', '2027-05-09', 'Auspicious day for new beginnings' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-05-09');
UPDATE india_festivals SET festival_name = 'Shankaracharya / Surdas / Ramanuja Jayanti', description = 'Birth anniversary of Adi Shankaracharya, Sant Surdas & Ramanujacharya' WHERE festival_date = '2027-05-10' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Shankaracharya / Surdas / Ramanuja Jayanti', '2027-05-10', 'Birth anniversary of Adi Shankaracharya, Sant Surdas & Ramanujacharya' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-05-10');
UPDATE india_festivals SET festival_name = 'Sita Navami', description = 'Birthday of Goddess Sita' WHERE festival_date = '2027-05-14' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Sita Navami', '2027-05-14', 'Birthday of Goddess Sita' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-05-14');
UPDATE india_festivals SET festival_name = 'Eid-ul-Adha (Bakrid)', description = 'Festival of Sacrifice (tentative, moon sighting)' WHERE festival_date = '2027-05-17' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Eid-ul-Adha (Bakrid)', '2027-05-17', 'Festival of Sacrifice (tentative, moon sighting)' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-05-17');
UPDATE india_festivals SET festival_name = 'Narasimha Jayanti', description = 'Birthday of Lord Narasimha' WHERE festival_date = '2027-05-18' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Narasimha Jayanti', '2027-05-18', 'Birthday of Lord Narasimha' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-05-18');
UPDATE india_festivals SET festival_name = 'Buddha Purnima', description = 'Birth of Gautama Buddha' WHERE festival_date = '2027-05-20' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Buddha Purnima', '2027-05-20', 'Birth of Gautama Buddha' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-05-20');
UPDATE india_festivals SET festival_name = 'Shani Jayanti / Vat Savitri', description = 'Birthday of Lord Shani & Vat Savitri fast' WHERE festival_date = '2027-06-04' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Shani Jayanti / Vat Savitri', '2027-06-04', 'Birthday of Lord Shani & Vat Savitri fast' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-06-04');
UPDATE india_festivals SET festival_name = 'Maharana Pratap Jayanti', description = 'Birth anniversary of Maharana Pratap' WHERE festival_date = '2027-06-07' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Maharana Pratap Jayanti', '2027-06-07', 'Birth anniversary of Maharana Pratap' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-06-07');
UPDATE india_festivals SET festival_name = 'Ganga Dussehra', description = 'Descent of River Ganga to Earth' WHERE festival_date = '2027-06-13' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Ganga Dussehra', '2027-06-13', 'Descent of River Ganga to Earth' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-06-13');
UPDATE india_festivals SET festival_name = 'Gayatri Jayanti', description = 'Birthday of Goddess Gayatri' WHERE festival_date = '2027-06-14' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Gayatri Jayanti', '2027-06-14', 'Birthday of Goddess Gayatri' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-06-14');
UPDATE india_festivals SET festival_name = 'Kabirdas Jayanti', description = 'Birth anniversary of Sant Kabirdas' WHERE festival_date = '2027-06-18' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Kabirdas Jayanti', '2027-06-18', 'Birth anniversary of Sant Kabirdas' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-06-18');
UPDATE india_festivals SET festival_name = 'Rath Yatra', description = 'Chariot festival of Jagannath' WHERE festival_date = '2027-07-05' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Rath Yatra', '2027-07-05', 'Chariot festival of Jagannath' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-07-05');
UPDATE india_festivals SET festival_name = 'Guru Purnima', description = 'Day to honour teachers and gurus' WHERE festival_date = '2027-07-18' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Guru Purnima', '2027-07-18', 'Day to honour teachers and gurus' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-07-18');
UPDATE india_festivals SET festival_name = 'Hariyali Teej', description = 'Monsoon festival of Goddess Parvati and Lord Shiva' WHERE festival_date = '2027-08-04' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Hariyali Teej', '2027-08-04', 'Monsoon festival of Goddess Parvati and Lord Shiva' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-08-04');
UPDATE india_festivals SET festival_name = 'Nag Panchami', description = 'Worship of Nag Devta' WHERE festival_date = '2027-08-06' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Nag Panchami', '2027-08-06', 'Worship of Nag Devta' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-08-06');
UPDATE india_festivals SET festival_name = 'Tulsidas Jayanti', description = 'Birth anniversary of Goswami Tulsidas' WHERE festival_date = '2027-08-08' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Tulsidas Jayanti', '2027-08-08', 'Birth anniversary of Goswami Tulsidas' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-08-08');
UPDATE india_festivals SET festival_name = 'Independence Day / Eid-e-Milad', description = 'National holiday & birthday of Prophet Muhammad (Eid tentative, moon sighting)' WHERE festival_date = '2027-08-15' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Independence Day / Eid-e-Milad', '2027-08-15', 'National holiday & birthday of Prophet Muhammad (Eid tentative, moon sighting)' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-08-15');
UPDATE india_festivals SET festival_name = 'Raksha Bandhan', description = 'Celebration of sibling bond' WHERE festival_date = '2027-08-17' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Raksha Bandhan', '2027-08-17', 'Celebration of sibling bond' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-08-17');
UPDATE india_festivals SET festival_name = 'Kajari Teej', description = 'Teej festival of the Bhadrapada month' WHERE festival_date = '2027-08-20' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Kajari Teej', '2027-08-20', 'Teej festival of the Bhadrapada month' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-08-20');
UPDATE india_festivals SET festival_name = 'Krishna Janmashtami', description = 'Birthday of Lord Krishna' WHERE festival_date = '2027-08-25' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Krishna Janmashtami', '2027-08-25', 'Birthday of Lord Krishna' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-08-25');
UPDATE india_festivals SET festival_name = 'Dahi Handi', description = 'Festival recalling the childhood of Lord Krishna' WHERE festival_date = '2027-08-26' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Dahi Handi', '2027-08-26', 'Festival recalling the childhood of Lord Krishna' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-08-26');
UPDATE india_festivals SET festival_name = 'Hartalika Teej', description = 'Teej festival of Goddess Parvati and Lord Shiva' WHERE festival_date = '2027-09-03' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Hartalika Teej', '2027-09-03', 'Teej festival of Goddess Parvati and Lord Shiva' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-09-03');
UPDATE india_festivals SET festival_name = 'Ganesh Chaturthi', description = 'Ganesh festival' WHERE festival_date = '2027-09-04' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Ganesh Chaturthi', '2027-09-04', 'Ganesh festival' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-09-04');
UPDATE india_festivals SET festival_name = 'Radha Ashtami', description = 'Birthday of Radha Rani' WHERE festival_date = '2027-09-08' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Radha Ashtami', '2027-09-08', 'Birthday of Radha Rani' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-09-08');
UPDATE india_festivals SET festival_name = 'Onam', description = 'Harvest festival of Kerala' WHERE festival_date = '2027-09-12' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Onam', '2027-09-12', 'Harvest festival of Kerala' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-09-12');
UPDATE india_festivals SET festival_name = 'Anant Chaturdashi / Ganesh Visarjan', description = 'Last day of the Ganesh festival' WHERE festival_date = '2027-09-14' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Anant Chaturdashi / Ganesh Visarjan', '2027-09-14', 'Last day of the Ganesh festival' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-09-14');
UPDATE india_festivals SET festival_name = 'Visvesvaraya Jayanti', description = 'Birth anniversary of Sir M. Visvesvaraya, Engineer''s Day' WHERE festival_date = '2027-09-15' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Visvesvaraya Jayanti', '2027-09-15', 'Birth anniversary of Sir M. Visvesvaraya, Engineer''s Day' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-09-15');
UPDATE india_festivals SET festival_name = 'Vishwakarma Puja', description = 'Worship of Lord Vishwakarma' WHERE festival_date = '2027-09-17' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Vishwakarma Puja', '2027-09-17', 'Worship of Lord Vishwakarma' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-09-17');
UPDATE india_festivals SET festival_name = 'Navratri Begins / Maharaja Agrasen Jayanti', description = 'Start of Navratri festival & birth anniversary of Maharaja Agrasen' WHERE festival_date = '2027-09-30' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Navratri Begins / Maharaja Agrasen Jayanti', '2027-09-30', 'Start of Navratri festival & birth anniversary of Maharaja Agrasen' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-09-30');
UPDATE india_festivals SET festival_name = 'Gandhi Jayanti', description = 'Birth anniversary of Mahatma Gandhi' WHERE festival_date = '2027-10-02' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Gandhi Jayanti', '2027-10-02', 'Birth anniversary of Mahatma Gandhi' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-10-02');
UPDATE india_festivals SET festival_name = 'Durga Ashtami', description = 'Eighth day of Navratri' WHERE festival_date = '2027-10-07' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Durga Ashtami', '2027-10-07', 'Eighth day of Navratri' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-10-07');
UPDATE india_festivals SET festival_name = 'Maha Navami', description = 'Ninth day of Navratri' WHERE festival_date = '2027-10-08' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Maha Navami', '2027-10-08', 'Ninth day of Navratri' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-10-08');
UPDATE india_festivals SET festival_name = 'Dussehra', description = 'Victory of good over evil' WHERE festival_date = '2027-10-09' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Dussehra', '2027-10-09', 'Victory of good over evil' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-10-09');
UPDATE india_festivals SET festival_name = 'Sharad Purnima', description = 'Full moon night of the Ashwin month' WHERE festival_date = '2027-10-14' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Sharad Purnima', '2027-10-14', 'Full moon night of the Ashwin month' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-10-14');
UPDATE india_festivals SET festival_name = 'Valmiki Jayanti / Meerabai Jayanti', description = 'Birth anniversary of Maharishi Valmiki & Meerabai' WHERE festival_date = '2027-10-15' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Valmiki Jayanti / Meerabai Jayanti', '2027-10-15', 'Birth anniversary of Maharishi Valmiki & Meerabai' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-10-15');
UPDATE india_festivals SET festival_name = 'Karwa Chauth', description = 'Fast observed by married women' WHERE festival_date = '2027-10-18' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Karwa Chauth', '2027-10-18', 'Fast observed by married women' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-10-18');
UPDATE india_festivals SET festival_name = 'Ahoi Ashtami', description = 'Fast observed by mothers for their children' WHERE festival_date = '2027-10-22' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Ahoi Ashtami', '2027-10-22', 'Fast observed by mothers for their children' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-10-22');
UPDATE india_festivals SET festival_name = 'Dhanteras', description = 'First day of the Diwali festival' WHERE festival_date = '2027-10-27' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Dhanteras', '2027-10-27', 'First day of the Diwali festival' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-10-27');
UPDATE india_festivals SET festival_name = 'Narak Chaturdashi / Kali Puja', description = 'Chhoti Diwali & worship of Goddess Kali' WHERE festival_date = '2027-10-28' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Narak Chaturdashi / Kali Puja', '2027-10-28', 'Chhoti Diwali & worship of Goddess Kali' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-10-28');
UPDATE india_festivals SET festival_name = 'Diwali / Deepavali', description = 'Festival of Lights' WHERE festival_date = '2027-10-29' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Diwali / Deepavali', '2027-10-29', 'Festival of Lights' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-10-29');
UPDATE india_festivals SET festival_name = 'Govardhan Puja / Gujarati New Year', description = 'Worship of Govardhan Hill & Gujarati New Year' WHERE festival_date = '2027-10-30' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Govardhan Puja / Gujarati New Year', '2027-10-30', 'Worship of Govardhan Hill & Gujarati New Year' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-10-30');
UPDATE india_festivals SET festival_name = 'Bhai Dooj', description = 'Celebration of brother and sister bond' WHERE festival_date = '2027-10-31' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Bhai Dooj', '2027-10-31', 'Celebration of brother and sister bond' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-10-31');
UPDATE india_festivals SET festival_name = 'Chhath Puja', description = 'Festival of Lord Surya and Chhathi Maiya' WHERE festival_date = '2027-11-04' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Chhath Puja', '2027-11-04', 'Festival of Lord Surya and Chhathi Maiya' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-11-04');
UPDATE india_festivals SET festival_name = 'Jalaram Bapa Jayanti', description = 'Birth anniversary of Sant Jalaram Bapa' WHERE festival_date = '2027-11-05' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Jalaram Bapa Jayanti', '2027-11-05', 'Birth anniversary of Sant Jalaram Bapa' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-11-05');
UPDATE india_festivals SET festival_name = 'Tulsi Vivah', description = 'Ceremonial wedding of Tulsi and Lord Vishnu' WHERE festival_date = '2027-11-11' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Tulsi Vivah', '2027-11-11', 'Ceremonial wedding of Tulsi and Lord Vishnu' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-11-11');
UPDATE india_festivals SET festival_name = 'Dev Deepavali', description = 'Festival of lamps in Varanasi' WHERE festival_date = '2027-11-13' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Dev Deepavali', '2027-11-13', 'Festival of lamps in Varanasi' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-11-13');
UPDATE india_festivals SET festival_name = 'Guru Nanak Jayanti / Children''s Day', description = 'Birth anniversary of Guru Nanak Dev Ji & Jawaharlal Nehru' WHERE festival_date = '2027-11-14' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Guru Nanak Jayanti / Children''s Day', '2027-11-14', 'Birth anniversary of Guru Nanak Dev Ji & Jawaharlal Nehru' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-11-14');
UPDATE india_festivals SET festival_name = 'Kalabhairav Jayanti', description = 'Birthday of Lord Kalabhairav' WHERE festival_date = '2027-11-20' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Kalabhairav Jayanti', '2027-11-20', 'Birthday of Lord Kalabhairav' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-11-20');
UPDATE india_festivals SET festival_name = 'Vivah Panchami', description = 'Wedding anniversary of Lord Rama and Goddess Sita' WHERE festival_date = '2027-12-03' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Vivah Panchami', '2027-12-03', 'Wedding anniversary of Lord Rama and Goddess Sita' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-12-03');
UPDATE india_festivals SET festival_name = 'Gita Jayanti', description = 'Birth anniversary of the Bhagavad Gita' WHERE festival_date = '2027-12-09' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Gita Jayanti', '2027-12-09', 'Birth anniversary of the Bhagavad Gita' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-12-09');
UPDATE india_festivals SET festival_name = 'Hazrat Ali''s Birthday', description = 'Birthday of Hazrat Ali (tentative, moon sighting)' WHERE festival_date = '2027-12-12' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Hazrat Ali''s Birthday', '2027-12-12', 'Birthday of Hazrat Ali (tentative, moon sighting)' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-12-12');
UPDATE india_festivals SET festival_name = 'Dattatreya Jayanti / Annapurna Jayanti', description = 'Birthday of Lord Dattatreya & Goddess Annapurna' WHERE festival_date = '2027-12-13' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Dattatreya Jayanti / Annapurna Jayanti', '2027-12-13', 'Birthday of Lord Dattatreya & Goddess Annapurna' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-12-13');
UPDATE india_festivals SET festival_name = 'Christmas', description = 'Christian holiday celebrating Jesus’ birth' WHERE festival_date = '2027-12-25' ORDER BY festival_id LIMIT 1;
INSERT INTO india_festivals (festival_id, festival_name, festival_date, description) SELECT m.id, 'Christmas', '2027-12-25', 'Christian holiday celebrating Jesus’ birth' FROM (SELECT COALESCE(MAX(festival_id), 0) + 1 AS id FROM india_festivals) m WHERE NOT EXISTS (SELECT 1 FROM india_festivals f WHERE f.festival_date = '2027-12-25');

-- ============ 6. Mark these changes as done, so "php artisan migrate" does not repeat them ============
SET @batch := (SELECT COALESCE(MAX(batch), 0) + 1 FROM migrations);
INSERT INTO migrations (migration, batch)
SELECT x.m, @batch FROM (SELECT '2026_12_30_000002_create_crm_district_rules_table' m
      UNION ALL SELECT '2026_12_31_000001_add_admin_masters_menu'
      UNION ALL SELECT '2027_01_01_000001_create_app_management_tables'
      UNION ALL SELECT '2027_01_01_000002_group_masters_menu'
      UNION ALL SELECT '2027_01_01_000002_move_notifications_into_app_management'
      UNION ALL SELECT '2027_01_01_000003_manage_subscriptions_permission'
      UNION ALL SELECT '2027_01_01_000004_crm_payment_template_text'
      UNION ALL SELECT '2027_01_01_000005_move_features_into_masters_menu') x
WHERE NOT EXISTS (SELECT 1 FROM migrations g WHERE g.migration = x.m);

-- ============ 7. Check: every row should say OK ============
SELECT 'CRM district table' AS item, IF(COUNT(*) = 1, 'OK', 'MISSING') AS result FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'crm_district_rules'
UNION ALL SELECT 'CRM leads: district column (30 Dec)', IF(COUNT(*) = 1, 'OK', 'MISSING') FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'crm_leads' AND column_name = 'district'
UNION ALL SELECT 'App banners', IF(COUNT(*) > 0, 'OK', 'MISSING') FROM app_banners
UNION ALL SELECT 'Admin permissions', IF(COUNT(DISTINCT name) = 3, 'OK', 'MISSING') FROM permissions WHERE guard_name = 'web' AND name IN ('manage-masters', 'manage-app', 'manage-subscriptions')
UNION ALL SELECT 'Masters sub-menus', IF(COUNT(*) = 5, 'OK', CONCAT(COUNT(*), ' instead of 5')) FROM menus WHERE guard = 'web' AND parent_id = @masters AND deleted_at IS NULL
UNION ALL SELECT 'App Management sub-menus', IF(COUNT(*) = 3, 'OK', CONCAT(COUNT(*), ' instead of 3')) FROM menus WHERE guard = 'web' AND parent_id = @app_menu AND deleted_at IS NULL
UNION ALL SELECT 'CRM payment text', IF(COUNT(*) > 0, 'OK', 'MISSING') FROM crm_templates WHERE channel = 'whatsapp' AND name = 'Complete your payment' AND body LIKE '%com.techito.libraro%'
UNION ALL SELECT 'Festivals 2027', IF(COUNT(DISTINCT festival_date) >= 79, 'OK', CONCAT(COUNT(DISTINCT festival_date), ' instead of 79')) FROM india_festivals WHERE YEAR(festival_date) = 2027;

-- After running: php artisan permission:cache-reset   (or php artisan cache:clear)
