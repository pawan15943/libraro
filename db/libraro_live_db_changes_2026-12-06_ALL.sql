-- =====================================================================
-- Libraro live DB changes, 2026-12-06: ALL OF TODAY IN ONE FILE
-- (phpMyAdmin: select the libraro database, paste one part, Go). Every statement is safe to run more than once.
--
-- What came today and what it needs in the DB:
--   1. Renewal window per branch (Branches → "Renew opens" tile)              → PART A, section 1
--   2. Change Plan / Edit Plan / Restore windows per branch (Branches tiles)  → PART A, section 2
--   3. Locker numbers per branch (Branches → "Lockers", locker map)           → PART A, section 3 + PART B, item 1
--   4. DPDP: data-protection page + learner consent forms                     → PART A, section 4 + PART B, item 2
--   5. Learner number made unique (learners who could not log in)             → PART A, section 5
--   6. Library SEO + trust details (Settings → Search listing / Trust)        → PART A, section 6
--   7. Google profile link per branch (Settings; dashboard button)            → PART A, section 7
--   8. Student selections on every branch page (Settings → Student selections)→ PART A, section 8 + PART B, item 3
--   *  Lockers on / off, fixed billing tile, receipts redesign, branch setting pages,
--      branch "Website page" link: no DB change.
--
-- ORDER:
--   PART A → run BEFORE deploying the new code (new columns / table the code reads).
--   PART B → run AFTER the new code is live (sidebar menus: the old code does not know these routes).
--
-- The same SQL is also in libraro_live_db_changes_2026-12-06.sql (PART A) and
-- libraro_live_db_changes_2026-12-06_after_deploy.sql (PART B): run either those two OR this file, not both
-- (running both does no harm either: everything is skipped when it already exists).
-- =====================================================================


-- #####################################################################
-- PART A: BEFORE THE DEPLOY
-- #####################################################################

-- ---------------------------------------------------------------------
-- 1. Renewal window: days before a plan ends when it can be renewed / upgraded.
--    Every branch starts at 5 (the old fixed value), so nothing changes until an owner edits it.
--    Run BEFORE deploying the code (the code reads branches.renew_window_days).
-- ---------------------------------------------------------------------

-- 1a. column (works on MySQL and MariaDB: adds it only when it is missing)
SET @lr_has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'branches' AND COLUMN_NAME = 'renew_window_days');
SET @lr_sql := IF(@lr_has_col = 0,
    'ALTER TABLE `branches` ADD COLUMN `renew_window_days` TINYINT UNSIGNED NOT NULL DEFAULT 5',
    'SELECT ''renew_window_days already exists'' AS info');
PREPARE lr_stmt FROM @lr_sql;
EXECUTE lr_stmt;
DEALLOCATE PREPARE lr_stmt;

-- 1b. mark the migration as run
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_06_000001_add_renew_window_days_to_branches', (SELECT IFNULL(MAX(`batch`), 0) + 1 FROM `migrations` m) FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_06_000001_add_renew_window_days_to_branches');

-- ---------------------------------------------------------------------
-- 2. Change Plan / Edit Plan / Restore windows per branch.
--    change_plan_days 7 and edit_plan_days 3 (days from the plan start) and restore_days 0 (= no limit)
--    are the old fixed rules, so nothing changes until an owner edits them.
--    Run BEFORE deploying the code (the code reads these columns).
-- ---------------------------------------------------------------------

-- 2a. columns (each added only when it is missing)
SET @lr_has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'branches' AND COLUMN_NAME = 'change_plan_days');
SET @lr_sql := IF(@lr_has_col = 0,
    'ALTER TABLE `branches` ADD COLUMN `change_plan_days` TINYINT UNSIGNED NOT NULL DEFAULT 7',
    'SELECT ''change_plan_days already exists'' AS info');
PREPARE lr_stmt FROM @lr_sql;
EXECUTE lr_stmt;
DEALLOCATE PREPARE lr_stmt;

SET @lr_has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'branches' AND COLUMN_NAME = 'edit_plan_days');
SET @lr_sql := IF(@lr_has_col = 0,
    'ALTER TABLE `branches` ADD COLUMN `edit_plan_days` TINYINT UNSIGNED NOT NULL DEFAULT 3',
    'SELECT ''edit_plan_days already exists'' AS info');
PREPARE lr_stmt FROM @lr_sql;
EXECUTE lr_stmt;
DEALLOCATE PREPARE lr_stmt;

SET @lr_has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'branches' AND COLUMN_NAME = 'restore_days');
SET @lr_sql := IF(@lr_has_col = 0,
    'ALTER TABLE `branches` ADD COLUMN `restore_days` SMALLINT UNSIGNED NOT NULL DEFAULT 0',
    'SELECT ''restore_days already exists'' AS info');
PREPARE lr_stmt FROM @lr_sql;
EXECUTE lr_stmt;
DEALLOCATE PREPARE lr_stmt;

-- 2b. mark the migration as run
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_06_000002_add_plan_windows_to_branches', (SELECT IFNULL(MAX(`batch`), 0) + 1 FROM `migrations` m) FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_06_000002_add_plan_windows_to_branches');

-- ---------------------------------------------------------------------
-- 3. Locker numbers per branch: the owner enters a series (001 – 050, A-01 – A-20 …).
--    Every branch starts with no series (locker_from NULL), so locker numbers stay free text as before
--    until an owner sets one. learners.locker_no is not changed.
--    Run BEFORE deploying the code (the code reads these columns).
-- ---------------------------------------------------------------------

-- 3a. columns (each added only when it is missing)
SET @lr_has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'branches' AND COLUMN_NAME = 'locker_prefix');
SET @lr_sql := IF(@lr_has_col = 0,
    'ALTER TABLE `branches` ADD COLUMN `locker_prefix` VARCHAR(20) NULL DEFAULT NULL',
    'SELECT ''locker_prefix already exists'' AS info');
PREPARE lr_stmt FROM @lr_sql;
EXECUTE lr_stmt;
DEALLOCATE PREPARE lr_stmt;

SET @lr_has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'branches' AND COLUMN_NAME = 'locker_from');
SET @lr_sql := IF(@lr_has_col = 0,
    'ALTER TABLE `branches` ADD COLUMN `locker_from` INT UNSIGNED NULL DEFAULT NULL',
    'SELECT ''locker_from already exists'' AS info');
PREPARE lr_stmt FROM @lr_sql;
EXECUTE lr_stmt;
DEALLOCATE PREPARE lr_stmt;

SET @lr_has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'branches' AND COLUMN_NAME = 'locker_to');
SET @lr_sql := IF(@lr_has_col = 0,
    'ALTER TABLE `branches` ADD COLUMN `locker_to` INT UNSIGNED NULL DEFAULT NULL',
    'SELECT ''locker_to already exists'' AS info');
PREPARE lr_stmt FROM @lr_sql;
EXECUTE lr_stmt;
DEALLOCATE PREPARE lr_stmt;

SET @lr_has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'branches' AND COLUMN_NAME = 'locker_pad');
SET @lr_sql := IF(@lr_has_col = 0,
    'ALTER TABLE `branches` ADD COLUMN `locker_pad` TINYINT UNSIGNED NOT NULL DEFAULT 0',
    'SELECT ''locker_pad already exists'' AS info');
PREPARE lr_stmt FROM @lr_sql;
EXECUTE lr_stmt;
DEALLOCATE PREPARE lr_stmt;

-- 3b. mark the migration as run
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_06_000003_add_locker_series_to_branches', (SELECT IFNULL(MAX(`batch`), 0) + 1 FROM `migrations` m) FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_06_000003_add_locker_series_to_branches');

-- =====================================================================
-- 4. DPDP Act: a library accepts the data-protection terms (Settings → Data protection) before it can
--    download learner consent forms. One row per acceptance (who, when, version). docs/DPDP.md
-- =====================================================================

-- 4a. table (created only when it is missing)
CREATE TABLE IF NOT EXISTS `library_dpdp_acceptances` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `library_id` BIGINT UNSIGNED NOT NULL,
    `version` VARCHAR(20) NOT NULL,
    `accepted_name` VARCHAR(150) NOT NULL,
    `accepted_role` VARCHAR(50) NULL DEFAULT NULL,
    `ip` VARCHAR(45) NULL DEFAULT NULL,
    `user_agent` VARCHAR(255) NULL DEFAULT NULL,
    `accepted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `library_dpdp_acceptances_library_id_index` (`library_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4b. mark the migration as run
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_06_000004_create_library_dpdp_acceptances_table', (SELECT IFNULL(MAX(`batch`), 0) + 1 FROM `migrations` m) FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_06_000004_create_library_dpdp_acceptances_table');

-- =====================================================================
-- 5. Learner number (learner_no = learner login id) made unique across all libraries.
--    A demo code (LNDEMO020) made the generator restart at LN000001, so ~98 numbers were given
--    to two learners each and those learners could not log in. Per repeated number:
--      * the ACTIVE learner keeps it (the oldest active one if several are active),
--        or the oldest learner when none is active;
--      * every other learner gets a fresh number (above the current highest), logged in
--        learner_no_changes (old -> new) so the library can tell them;
--    then a UNIQUE index stops it from ever happening again.
--    Run BEFORE deploying the code. Safe to run more than once (2nd run changes nothing).
-- =====================================================================

-- 5a. log table (created only when it is missing)
CREATE TABLE IF NOT EXISTS `learner_no_changes` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `learner_id` BIGINT UNSIGNED NOT NULL,
    `library_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `old_learner_no` VARCHAR(50) NOT NULL,
    `new_learner_no` VARCHAR(50) NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `learner_no_changes_learner_id_index` (`learner_id`),
    KEY `learner_no_changes_library_id_index` (`library_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5b. which learner keeps each repeated number
DROP TEMPORARY TABLE IF EXISTS `tmp_ln_keep`;
CREATE TEMPORARY TABLE `tmp_ln_keep` AS
SELECT `learner_no`,
       COALESCE(MIN(CASE WHEN `status` = 1 AND `deleted_at` IS NULL THEN `id` END), MIN(`id`)) AS `keep_id`
FROM `learners`
WHERE `learner_no` IS NOT NULL
GROUP BY `learner_no`
HAVING COUNT(*) > 1;

-- 5c. fresh numbers for all the others (start above the highest LN + digits number)
SET @ln_max := (SELECT IFNULL(MAX(CAST(SUBSTRING(`learner_no`, 3) AS UNSIGNED)), 0)
                FROM `learners` WHERE `learner_no` REGEXP '^LN[0-9]+$');
DROP TEMPORARY TABLE IF EXISTS `tmp_ln_new`;
CREATE TEMPORARY TABLE `tmp_ln_new` (
    `learner_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    `library_id` BIGINT UNSIGNED NULL,
    `old_learner_no` VARCHAR(50) NOT NULL,
    `new_learner_no` VARCHAR(50) NOT NULL
);
INSERT INTO `tmp_ln_new` (`learner_id`, `library_id`, `old_learner_no`, `new_learner_no`)
SELECT x.`id`, x.`library_id`, x.`learner_no`, CONCAT('LN', LPAD(@ln_max := @ln_max + 1, 6, '0'))
FROM (
    SELECT l.`id`, l.`library_id`, l.`learner_no`
    FROM `learners` l
    JOIN `tmp_ln_keep` k ON k.`learner_no` = l.`learner_no` AND l.`id` <> k.`keep_id`
    ORDER BY l.`id`
) x;

-- 5d. log, then apply
INSERT INTO `learner_no_changes` (`learner_id`, `library_id`, `old_learner_no`, `new_learner_no`, `created_at`)
SELECT `learner_id`, `library_id`, `old_learner_no`, `new_learner_no`, NOW() FROM `tmp_ln_new`;

UPDATE `learners` l
JOIN `tmp_ln_new` n ON n.`learner_id` = l.`id`
SET l.`learner_no` = n.`new_learner_no`;

DROP TEMPORARY TABLE IF EXISTS `tmp_ln_keep`;
DROP TEMPORARY TABLE IF EXISTS `tmp_ln_new`;

-- 5e. unique index (added only when it is missing)
SET @lr_has_idx := (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'learners' AND INDEX_NAME = 'learners_learner_no_unique');
SET @lr_sql := IF(@lr_has_idx = 0,
    'ALTER TABLE `learners` ADD UNIQUE KEY `learners_learner_no_unique` (`learner_no`)',
    'SELECT ''learners_learner_no_unique already exists'' AS info');
PREPARE lr_stmt FROM @lr_sql;
EXECUTE lr_stmt;
DEALLOCATE PREPARE lr_stmt;

-- 5f. mark the migration as run
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_06_000005_make_learner_no_unique', (SELECT IFNULL(MAX(`batch`), 0) + 1 FROM `migrations` m) FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_06_000005_make_learner_no_unique');

-- To see who got a new number (tell these learners their new login id):
-- SELECT c.*, l.name FROM learner_no_changes c JOIN learners l ON l.id = c.learner_id ORDER BY c.library_id, c.id;

-- =====================================================================
-- 6. Library SEO + trust details (Settings → Search listing): keywords, share image, year started,
--    website and social links. Used on the public page of every branch. All empty to start: the page
--    looks as before until an owner fills them. docs/LIBRARY_SEO.md
-- =====================================================================

-- 6a. columns (each added only when it is missing)
SET @lr_has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'library_settings' AND COLUMN_NAME = 'seo_keywords');
SET @lr_sql := IF(@lr_has_col = 0,
    'ALTER TABLE `library_settings` ADD COLUMN `seo_keywords` VARCHAR(255) NULL DEFAULT NULL',
    'SELECT ''seo_keywords already exists'' AS info');
PREPARE lr_stmt FROM @lr_sql;
EXECUTE lr_stmt;
DEALLOCATE PREPARE lr_stmt;

SET @lr_has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'library_settings' AND COLUMN_NAME = 'seo_share_image');
SET @lr_sql := IF(@lr_has_col = 0,
    'ALTER TABLE `library_settings` ADD COLUMN `seo_share_image` VARCHAR(255) NULL DEFAULT NULL',
    'SELECT ''seo_share_image already exists'' AS info');
PREPARE lr_stmt FROM @lr_sql;
EXECUTE lr_stmt;
DEALLOCATE PREPARE lr_stmt;

SET @lr_has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'library_settings' AND COLUMN_NAME = 'established_year');
SET @lr_sql := IF(@lr_has_col = 0,
    'ALTER TABLE `library_settings` ADD COLUMN `established_year` SMALLINT UNSIGNED NULL DEFAULT NULL',
    'SELECT ''established_year already exists'' AS info');
PREPARE lr_stmt FROM @lr_sql;
EXECUTE lr_stmt;
DEALLOCATE PREPARE lr_stmt;

SET @lr_has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'library_settings' AND COLUMN_NAME = 'website_url');
SET @lr_sql := IF(@lr_has_col = 0,
    'ALTER TABLE `library_settings` ADD COLUMN `website_url` VARCHAR(255) NULL DEFAULT NULL',
    'SELECT ''website_url already exists'' AS info');
PREPARE lr_stmt FROM @lr_sql;
EXECUTE lr_stmt;
DEALLOCATE PREPARE lr_stmt;

SET @lr_has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'library_settings' AND COLUMN_NAME = 'instagram_url');
SET @lr_sql := IF(@lr_has_col = 0,
    'ALTER TABLE `library_settings` ADD COLUMN `instagram_url` VARCHAR(255) NULL DEFAULT NULL',
    'SELECT ''instagram_url already exists'' AS info');
PREPARE lr_stmt FROM @lr_sql;
EXECUTE lr_stmt;
DEALLOCATE PREPARE lr_stmt;

SET @lr_has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'library_settings' AND COLUMN_NAME = 'facebook_url');
SET @lr_sql := IF(@lr_has_col = 0,
    'ALTER TABLE `library_settings` ADD COLUMN `facebook_url` VARCHAR(255) NULL DEFAULT NULL',
    'SELECT ''facebook_url already exists'' AS info');
PREPARE lr_stmt FROM @lr_sql;
EXECUTE lr_stmt;
DEALLOCATE PREPARE lr_stmt;

SET @lr_has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'library_settings' AND COLUMN_NAME = 'youtube_url');
SET @lr_sql := IF(@lr_has_col = 0,
    'ALTER TABLE `library_settings` ADD COLUMN `youtube_url` VARCHAR(255) NULL DEFAULT NULL',
    'SELECT ''youtube_url already exists'' AS info');
PREPARE lr_stmt FROM @lr_sql;
EXECUTE lr_stmt;
DEALLOCATE PREPARE lr_stmt;

-- 6b. mark the migration as run
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_06_000005_add_seo_fields_to_library_settings', (SELECT IFNULL(MAX(`batch`), 0) + 1 FROM `migrations` m) FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_06_000005_add_seo_fields_to_library_settings');

-- =====================================================================
-- 7. Google Business Profile link per branch (Settings → Google profile; dashboard "View your Google profile").
-- =====================================================================

-- 7a. column (added only when it is missing)
SET @lr_has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'branches' AND COLUMN_NAME = 'google_profile_url');
SET @lr_sql := IF(@lr_has_col = 0,
    'ALTER TABLE `branches` ADD COLUMN `google_profile_url` VARCHAR(500) NULL DEFAULT NULL',
    'SELECT ''google_profile_url already exists'' AS info');
PREPARE lr_stmt FROM @lr_sql;
EXECUTE lr_stmt;
DEALLOCATE PREPARE lr_stmt;

-- 7b. mark the migration as run
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_06_000006_add_google_profile_url_to_branches', (SELECT IFNULL(MAX(`batch`), 0) + 1 FROM `migrations` m) FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_06_000006_add_google_profile_url_to_branches');

-- =====================================================================
-- 8. Student selections: selected students / toppers of a library (photo, name, exam, rank / status),
--    entered once and shown on the public page of every branch. docs/LIBRARY_SEO.md
-- =====================================================================

-- 8a. table (created only when it is missing)
CREATE TABLE IF NOT EXISTS `library_achievers` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `library_id` BIGINT UNSIGNED NOT NULL,
    `name` VARCHAR(120) NOT NULL,
    `photo` VARCHAR(255) NULL DEFAULT NULL,
    `exam` VARCHAR(120) NOT NULL,
    `result` VARCHAR(120) NOT NULL,
    `year` SMALLINT UNSIGNED NULL DEFAULT NULL,
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
    `status` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `library_achievers_library_id_index` (`library_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8b. mark the migration as run
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_06_000007_create_library_achievers_table', (SELECT IFNULL(MAX(`batch`), 0) + 1 FROM `migrations` m) FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_06_000007_create_library_achievers_table');


-- #####################################################################
-- PART B: AFTER THE DEPLOY (new code live)
-- #####################################################################

-- 1. sidebar: "Locker map" under the Seat Map group (same permission as the seat map).
INSERT INTO `menus` (`name`, `url`, `icon`, `parent_id`, `order`, `guard`, `status`, `has_permissions`, `created_at`, `updated_at`)
SELECT 'Locker map', 'lockers.map', NULL, sm.parent_id, sm.`order`, 'library', 1, 'Seat Booking', NOW(), NOW()
FROM `menus` sm
WHERE sm.url = 'seats' AND sm.guard = 'library' AND sm.deleted_at IS NULL
  AND NOT EXISTS (SELECT 1 FROM `menus` WHERE url = 'lockers.map' AND guard = 'library')
LIMIT 1;

-- 2. sidebar: "Data protection (DPDP)" under Settings, right after "Library Settings" (the owner accepts the
--    terms there). Only a "Library Settings" item whose parent menu is live is used (an old copy sits under the
--    deleted "Library Corner" menu). Re-runnable: the UPDATE moves a row an earlier run put under a deleted parent.
INSERT INTO `menus` (`name`, `url`, `icon`, `parent_id`, `order`, `guard`, `status`, `has_permissions`, `created_at`, `updated_at`)
SELECT 'Data protection (DPDP)', 'dpdp.index', NULL, st.parent_id, st.`order` + 2, 'library', 1, NULL, NOW(), NOW()
FROM `menus` st
JOIN `menus` pm ON pm.id = st.parent_id AND pm.deleted_at IS NULL AND pm.status = 1
WHERE st.url = 'library.settings' AND st.guard = 'library' AND st.deleted_at IS NULL
  AND NOT EXISTS (SELECT 1 FROM `menus` WHERE url = 'dpdp.index' AND guard = 'library')
ORDER BY st.id DESC
LIMIT 1;

UPDATE `menus` d
JOIN `menus` dp ON dp.id = d.parent_id AND dp.deleted_at IS NOT NULL
JOIN (
    SELECT st.parent_id, st.`order` FROM `menus` st
    JOIN `menus` pm ON pm.id = st.parent_id AND pm.deleted_at IS NULL AND pm.status = 1
    WHERE st.url = 'library.settings' AND st.guard = 'library' AND st.deleted_at IS NULL
    ORDER BY st.id DESC LIMIT 1
) ok
SET d.parent_id = ok.parent_id, d.`order` = ok.`order` + 2
WHERE d.url = 'dpdp.index' AND d.guard = 'library';

-- 3. sidebar: "Student selections" under Settings, right after "Data protection (DPDP)" (same permission as
--    Library Settings). Re-runnable.
INSERT INTO `menus` (`name`, `url`, `icon`, `parent_id`, `order`, `guard`, `status`, `has_permissions`, `created_at`, `updated_at`)
SELECT 'Student selections', 'achievers.index', NULL, st.parent_id, st.`order` + 3, 'library', 1, 'Library Settings', NOW(), NOW()
FROM `menus` st
JOIN `menus` pm ON pm.id = st.parent_id AND pm.deleted_at IS NULL AND pm.status = 1
WHERE st.url = 'library.settings' AND st.guard = 'library' AND st.deleted_at IS NULL
  AND NOT EXISTS (SELECT 1 FROM `menus` WHERE url = 'achievers.index' AND guard = 'library')
ORDER BY st.id DESC
LIMIT 1;
