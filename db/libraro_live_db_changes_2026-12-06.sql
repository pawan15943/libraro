-- =====================================================================
-- Libraro live DB changes, 2026-12-06 (phpMyAdmin: select the libraro database, paste, Go)
-- Safe to run more than once.
--
-- Today's work and what it needs in the DB:
--   * Renewal window per branch (Branches → "Renew opens" tile)  → section 1.
--   * Change Plan / Edit Plan / Restore windows per branch (Branches tiles) → section 2.
--   * Locker numbers per branch (Branches → "Lockers" tile, locker map)     → section 3
--     The sidebar menu for the locker map is in libraro_live_db_changes_2026-12-06_after_deploy.sql (run it AFTER the deploy).
-- =====================================================================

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
