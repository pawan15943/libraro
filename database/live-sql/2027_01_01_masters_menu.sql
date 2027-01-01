-- Masters sidebar menu: State & City, How to Use, Festivals, Video Tutorials together.
-- Same as migration 2027_01_01_000002_group_masters_menu. Safe to run more than once.
-- Only `menus` rows (guard web) change; permissions, content tables and the API are not touched.
-- Run 2027_01_01_app_management.sql and 2027_01_01_admin_menu_order.sql first. Upload the code before running this.

SET @masters := (SELECT id FROM (SELECT id FROM menus WHERE guard = 'web' AND parent_id IS NULL AND url = 'admin.masters' AND deleted_at IS NULL ORDER BY id LIMIT 1) t);

-- 1. New rows: State & City, How to Use
INSERT INTO menus (parent_id, name, url, icon, guard, has_permissions, `order`, status, created_at, updated_at)
SELECT @masters, x.n, x.u, NULL, 'web', 'manage-masters', x.o, 1, NOW(), NOW()
FROM (SELECT 'State & City' n, 'admin.masters' u, 1 o UNION ALL SELECT 'How to Use', 'admin.masters.howto', 2) x
WHERE @masters IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.guard = 'web' AND m.parent_id = @masters AND m.url = x.u);

-- 2. Move Festivals (from App Management) and Video Upload (from Manage Website)
UPDATE menus SET parent_id = @masters, `order` = 3 WHERE guard = 'web' AND url = 'admin.app.festivals' AND @masters IS NOT NULL;
UPDATE menus SET parent_id = @masters, `order` = 4, name = 'Video Tutorials' WHERE guard = 'web' AND url = 'videos.index' AND @masters IS NOT NULL;

-- 3. Close the gap left in App Management
UPDATE menus SET `order` = 3 WHERE guard = 'web' AND url = 'admin.notifications.index' AND parent_id IS NOT NULL;
