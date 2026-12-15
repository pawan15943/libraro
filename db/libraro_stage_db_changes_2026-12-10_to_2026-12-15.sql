-- =====================================================================
-- Libraro: DB changes of the last 5 days (2026-12-10 → 2026-12-15), for STAGE
-- phpMyAdmin: select the libraro database, paste, Go. Safe to run more than once
-- (CREATE TABLE IF NOT EXISTS, INSERT ... WHERE NOT EXISTS).
--
-- What's in it (the only DB change in these 5 days, commit f9128541 of 2026-12-13):
--   1. staff_attendances + staff_attendance_logs tables (Staff attendance, docs/STAFF_ATTENDANCE.md)
--   2. 3 sidebar links under "Staff": Attendance QR, Staff Attendance, Mark my attendance
-- The free-shift / booking fixes of 2026-12-15 change no table, so nothing for them here.
--
-- STEP 0 (optional, run first on stage): is stage behind on older December changes?
--   SELECT migration FROM migrations WHERE migration LIKE '2026_12_%' ORDER BY migration;
--   Expect 2026_12_03_000001 and the 2026_12_06_* rows (9 in all) before running this file.
--   Any of those missing: run db/libraro_live_db_changes_2026-12-03.sql and
--   db/libraro_live_db_changes_2026-12-06_ALL.sql first.
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. Staff attendance tables
-- ---------------------------------------------------------------------

-- 1a. one row per staff member, branch and day (first scan = in_time, later scans move out_time)
CREATE TABLE IF NOT EXISTS `staff_attendances` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `library_id` BIGINT UNSIGNED NOT NULL,
    `branch_id` BIGINT UNSIGNED NOT NULL,
    `library_user_id` BIGINT UNSIGNED NOT NULL,
    `date` DATE NOT NULL,
    `in_time` DATETIME NOT NULL,
    `out_time` DATETIME NULL DEFAULT NULL,
    `punches` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `staff_att_user_branch_date_unique` (`library_user_id`, `branch_id`, `date`),
    KEY `staff_attendances_library_id_index` (`library_id`),
    KEY `staff_att_branch_date_index` (`branch_id`, `date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_13_000001_create_staff_attendances_table', (SELECT IFNULL(MAX(`batch`), 0) + 1 FROM `migrations` m) FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_13_000001_create_staff_attendances_table');

-- 1b. every scan (in / out)
CREATE TABLE IF NOT EXISTS `staff_attendance_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `library_id` BIGINT UNSIGNED NOT NULL,
    `branch_id` BIGINT UNSIGNED NOT NULL,
    `library_user_id` BIGINT UNSIGNED NOT NULL,
    `staff_attendance_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `punch_at` DATETIME NOT NULL,
    `type` VARCHAR(10) NOT NULL,
    `source` VARCHAR(20) NOT NULL DEFAULT 'QR',
    `ip` VARCHAR(45) NULL DEFAULT NULL,
    `user_agent` VARCHAR(255) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `staff_attendance_logs_library_id_index` (`library_id`),
    KEY `staff_attendance_logs_staff_attendance_id_index` (`staff_attendance_id`),
    KEY `staff_att_logs_user_punch_index` (`library_user_id`, `punch_at`),
    KEY `staff_att_logs_branch_punch_index` (`branch_id`, `punch_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_13_000002_create_staff_attendance_logs_table', (SELECT IFNULL(MAX(`batch`), 0) + 1 FROM `migrations` m) FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_13_000002_create_staff_attendance_logs_table');

-- ---------------------------------------------------------------------
-- 2. Sidebar: the three staff attendance links go INSIDE the existing "Staff" menu (no separate group).
--    No permission of their own (every plan gets them; partials/library-sidebar shows them even to staff
--    without "Add User"). Owner sees "Attendance QR" + "Staff Attendance", staff see only "Mark my attendance".
--    Safe to run again, and safe if an older version of this file already made a separate
--    "Staff Attendance" group: its links are moved under "Staff" and the empty group is removed.
-- ---------------------------------------------------------------------

-- 2a. add the links under "Staff" (skipped when they already exist anywhere)
INSERT INTO `menus` (`name`, `url`, `icon`, `parent_id`, `order`, `guard`, `status`, `has_permissions`, `created_at`, `updated_at`)
SELECT c.name, c.url, NULL, p.id, c.ord, 'library', 1, NULL, NOW(), NOW()
FROM (
    SELECT 'Attendance QR' AS name, 'staff.attendance.qr' AS url, 4 AS ord
    UNION ALL SELECT 'Staff Attendance', 'staff.attendance.records', 5
    UNION ALL SELECT 'Mark my attendance', 'staff.attendance.my', 6
) c
JOIN `menus` p ON p.url = 'library-users.index' AND p.name = 'Staff' AND p.guard = 'library' AND p.parent_id IS NULL AND p.deleted_at IS NULL
WHERE NOT EXISTS (SELECT 1 FROM `menus` x WHERE x.url = c.url AND x.guard = 'library' AND x.parent_id IS NOT NULL);

-- 2b. links made earlier under a separate group: move them under "Staff", same names and order as above
UPDATE `menus` m
JOIN `menus` p ON p.url = 'library-users.index' AND p.name = 'Staff' AND p.guard = 'library' AND p.parent_id IS NULL AND p.deleted_at IS NULL
SET m.parent_id = p.id,
    m.name = CASE m.url WHEN 'staff.attendance.qr' THEN 'Attendance QR' WHEN 'staff.attendance.records' THEN 'Staff Attendance' ELSE 'Mark my attendance' END,
    m.`order` = CASE m.url WHEN 'staff.attendance.qr' THEN 4 WHEN 'staff.attendance.records' THEN 5 ELSE 6 END,
    m.updated_at = NOW()
WHERE m.guard = 'library' AND m.parent_id IS NOT NULL AND m.parent_id <> p.id
  AND m.url IN ('staff.attendance.qr', 'staff.attendance.records', 'staff.attendance.my');

-- 2c. remove the old, now empty "Staff Attendance" group
DELETE g FROM `menus` g
WHERE g.url = 'staff.attendance.qr' AND g.guard = 'library' AND g.parent_id IS NULL
  AND NOT EXISTS (SELECT 1 FROM (SELECT parent_id FROM `menus` WHERE parent_id IS NOT NULL) k WHERE k.parent_id = g.id);

-- check: expect 3 rows, parent = the "Staff" menu
-- SELECT m.id, m.name, m.url, m.`order`, p.name AS parent FROM menus m JOIN menus p ON p.id = m.parent_id WHERE m.url LIKE 'staff.attendance%';

-- ---------------------------------------------------------------------
-- Final check (expect: 2 tables, 2 migration rows, 3 menu rows under "Staff")
-- ---------------------------------------------------------------------
SELECT 'tables' AS what, COUNT(*) AS found FROM information_schema.tables
 WHERE table_schema = DATABASE() AND table_name IN ('staff_attendances', 'staff_attendance_logs')
UNION ALL
SELECT 'migrations', COUNT(*) FROM `migrations` WHERE `migration` LIKE '2026_12_13_%'
UNION ALL
SELECT 'menus', COUNT(*) FROM `menus` WHERE `url` LIKE 'staff.attendance%' AND `guard` = 'library' AND `parent_id` IS NOT NULL;
