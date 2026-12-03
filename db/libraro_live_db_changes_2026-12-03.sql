-- =====================================================================
-- Libraro live DB changes, 2026-12-03 (phpMyAdmin: select the libraro database, paste, Go)
-- Safe to run more than once.
--
-- Today's work and what it needs in the DB:
--   * Simple start + More features (new toggles: advanced shifts, custom plan dates, Plans / Plan Types /
--     Plan Prices menus)  → section 1 only. The toggles themselves are saved in branches.hide_field
--     (existing column), so they need no SQL.
--   * Speed (.htaccess gzip + caching, unused CSS/JS removed), translations  → no SQL.
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. Simple start: new libraries begin with only the basic options
--    (App\Support\FeatureToggles::basicHidden). Existing libraries stay 0: nothing changes for them.
--    Run BEFORE deploying the code (the code reads libraries.simple_start).
-- ---------------------------------------------------------------------

-- 1a. column (works on MySQL and MariaDB: adds it only when it is missing)
SET @lr_has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'libraries' AND COLUMN_NAME = 'simple_start');
SET @lr_sql := IF(@lr_has_col = 0,
    'ALTER TABLE `libraries` ADD COLUMN `simple_start` TINYINT(1) NOT NULL DEFAULT 0',
    'SELECT ''simple_start already exists'' AS info');
PREPARE lr_stmt FROM @lr_sql;
EXECUTE lr_stmt;
DEALLOCATE PREPARE lr_stmt;

-- 1b. mark the migration as run
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_03_000001_add_simple_start_to_libraries', (SELECT IFNULL(MAX(`batch`), 0) + 1 FROM `migrations` m) FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_03_000001_add_simple_start_to_libraries');

-- ---------------------------------------------------------------------
-- 2. OPTIONAL: put the library "three" (3@gmail.com) on Simple start, as done on the local DB.
--    Its branches get the basic options (what they hide now is replaced). Off by default:
--    run 2a first, and only if it shows the right library, remove the "-- " in front of 2b and 2c.
--    Orders menu ids are read from this database, so the list matches it.
-- ---------------------------------------------------------------------

-- 2a. check: should show 1 library and its branches, with what they hide now (keep this as your backup)
SELECT l.`id` AS library_id, l.`library_name`, l.`email`, b.`id` AS branch_id, b.`name` AS branch, b.`hide_field`
FROM `libraries` l JOIN `branches` b ON b.`library_id` = l.`id` AND b.`deleted_at` IS NULL
WHERE l.`library_name` = 'three' AND l.`email` = '3@gmail.com' AND l.`deleted_at` IS NULL;

-- 2b. basic options on every branch of that library
-- UPDATE `branches` b JOIN `libraries` l ON l.`id` = b.`library_id`
-- SET b.`hide_field` = CONCAT(
--     '["10","chat","requests","enquiries","9","notifications","quiz","27","26","global_discount","lp_study","lp_idcard","lp_blog","13","14","33","34","15","adv_shifts","custom_plan","m_plans","m_plan_types","m_plan_prices","12","22","1","2","30","29","32","31","8","5","4","3","7","19","20"',
--     IFNULL((SELECT CONCAT(',', GROUP_CONCAT(CONCAT('"', t.`id`, '"') ORDER BY t.`id`)) FROM `toggle_features` t WHERE t.`category` = 'Orders'), ''),
--     ']')
-- WHERE l.`library_name` = 'three' AND l.`email` = '3@gmail.com' AND l.`deleted_at` IS NULL AND b.`deleted_at` IS NULL;

-- 2c. mark it as a Simple start library (owner always sees More features)
-- UPDATE `libraries` SET `simple_start` = 1 WHERE `library_name` = 'three' AND `email` = '3@gmail.com' AND `deleted_at` IS NULL;

-- =====================================================================
-- CHECK (run after)
-- =====================================================================
-- SHOW COLUMNS FROM `libraries` LIKE 'simple_start';                         → 1 row, default 0
-- SELECT COUNT(*) FROM `libraries` WHERE `simple_start` = 1;                → 0 before 2c (1 after it); new registrations add more
-- SELECT `migration` FROM `migrations` WHERE `migration` LIKE '2026_12_03_%'; → 1 row

-- =====================================================================
-- UNDO — only if you need to roll back; uncomment and run
-- =====================================================================
-- ALTER TABLE `libraries` DROP COLUMN `simple_start`;
-- DELETE FROM `migrations` WHERE `migration` = '2026_12_03_000001_add_simple_start_to_libraries';
-- Section 2: run the 2a output back, e.g.  UPDATE `branches` SET `hide_field` = '<old value>' WHERE `id` = <branch_id>;
