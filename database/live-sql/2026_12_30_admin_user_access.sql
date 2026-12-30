-- Admin panel (web guard) user access — same as migrations
--   2026_12_25_000001_add_calling_crm_menu_items (Part A)
--   2026_12_30_000001_admin_user_access        (Part B)
-- Safe to run more than once. Touches only admin (web guard) rows; library, learner and API data are not changed.
-- If you run `php artisan migrate` on live instead, skip this file.

-- ============ Part A: "Calling CRM" admin sidebar menu ============
INSERT INTO menus (parent_id, name, url, icon, guard, has_permissions, `order`, status, created_at, updated_at)
SELECT NULL, 'Calling CRM', 'crm.queue', 'fa-solid fa-headset', 'web', 'crm-view-leads',
       (SELECT IFNULL(MAX(m.`order`), 0) + 1 FROM menus m WHERE m.parent_id IS NULL), 1, NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM menus WHERE parent_id IS NULL AND name = 'Calling CRM' AND guard = 'web');

SET @crm := (SELECT id FROM menus WHERE parent_id IS NULL AND name = 'Calling CRM' AND guard = 'web' ORDER BY id LIMIT 1);

INSERT INTO menus (parent_id, name, url, icon, guard, has_permissions, `order`, status, created_at, updated_at)
SELECT @crm, c.name, c.url, NULL, 'web', c.perm, c.ord, 1, NOW(), NOW()
FROM (
          SELECT 'Lead Dashboard' AS name, 'crm.dashboard'       AS url, 'crm-view-dashboard'  AS perm, 1 AS ord
UNION ALL SELECT 'Call Queue',            'crm.queue',                   'crm-view-leads',              2
UNION ALL SELECT 'All Leads',             'crm.leads.index',             'crm-view-leads',              3
UNION ALL SELECT 'Follow-ups',            'crm.reminders.index',         'crm-view-leads',              4
UNION ALL SELECT 'Call Log',              'crm.calls.index',             'crm-view-leads',              5
UNION ALL SELECT 'Import Leads',          'crm.import',                  'crm-import-leads',            6
UNION ALL SELECT 'CRM Settings',          'crm.settings.index',          'crm-manage-settings',         7
) c
WHERE @crm IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM menus x WHERE x.parent_id = @crm AND x.url = c.url AND x.name = c.name);

-- ============ Part B ============
-- 1. users.status (1 = active, 0 = inactive). If this says "Duplicate column name 'status'", it is already there: carry on.
ALTER TABLE users ADD COLUMN status TINYINT NOT NULL DEFAULT 1 AFTER password;

-- 2. Notifications menu gets its own permission (before: every admin user saw it)
INSERT INTO permissions (name, guard_name, created_at, updated_at)
SELECT 'manage-notifications', 'web', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE name = 'manage-notifications' AND guard_name = 'web');

UPDATE menus SET has_permissions = 'manage-notifications', updated_at = NOW()
WHERE guard = 'web' AND parent_id IS NULL AND name = 'Notifications' AND has_permissions IS NULL;

-- 3. Hide "Limo AI" admin menu (its pages do not exist yet)
SET @limo := (SELECT id FROM menus WHERE guard = 'web' AND parent_id IS NULL AND name = 'Limo AI' ORDER BY id LIMIT 1);
UPDATE menus SET status = 0, updated_at = NOW() WHERE @limo IS NOT NULL AND (id = @limo OR parent_id = @limo);

-- 4. "Add Feature" and "Video Upload" under "Manage Website"
SET @web := (SELECT id FROM menus WHERE guard = 'web' AND parent_id IS NULL AND name = 'Manage Website' AND deleted_at IS NULL ORDER BY id LIMIT 1);
UPDATE menus SET parent_id = @web, `order` = 5, updated_at = NOW() WHERE @web IS NOT NULL AND guard = 'web' AND name = 'Add Feature';
UPDATE menus SET parent_id = @web, `order` = 6, updated_at = NOW() WHERE @web IS NOT NULL AND guard = 'web' AND name = 'Video Upload';

-- 5. Roles are now templates: each admin user keeps what their role gave, as direct permissions
INSERT IGNORE INTO admin_user_permissions (user_id, permission_id, created_at, updated_at)
SELECT mhr.model_id, rhp.permission_id, NOW(), NOW()
FROM model_has_roles mhr
JOIN roles r ON r.id = mhr.role_id AND r.guard_name = 'web' AND r.name NOT IN ('superadmin', 'Super Admin')
JOIN role_has_permissions rhp ON rhp.role_id = r.id
WHERE mhr.model_type = 'App\\Models\\User';

-- After running: php artisan permission:cache-reset   (or php artisan cache:clear)
