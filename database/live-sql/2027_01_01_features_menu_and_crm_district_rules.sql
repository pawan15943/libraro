-- Same as migrations 2026_12_30_000002_create_crm_district_rules_table and 2027_01_01_000005_move_features_into_masters_menu.
-- Safe to run more than once. Run 2027_01_01_masters_menu.sql first. No existing data is removed.

-- 1. CRM Settings: table for district-wise auto assignment (the page fails without it)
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

-- 2. Sidebar: "Add Feature" moves from Manage Website to Masters, as "Features"
SET @masters := (SELECT id FROM (SELECT id FROM menus WHERE guard = 'web' AND parent_id IS NULL AND url = 'admin.masters' AND deleted_at IS NULL ORDER BY id LIMIT 1) t);
UPDATE menus SET parent_id = @masters, name = 'Features', `order` = 5, updated_at = NOW()
WHERE guard = 'web' AND url = 'feature.create' AND @masters IS NOT NULL;
