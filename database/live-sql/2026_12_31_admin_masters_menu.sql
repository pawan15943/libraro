-- Admin "Masters" hub (State + City) — same as migration 2026_12_31_000001_add_admin_masters_menu
-- Safe to run more than once. Admin (web guard) rows only; library, learner and API data are not changed.
-- If you run `php artisan migrate` on live instead, skip this file.

-- 1. Permission
INSERT INTO permissions (name, guard_name, created_at, updated_at)
SELECT 'manage-masters', 'web', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE name = 'manage-masters' AND guard_name = 'web');

-- 2. Sidebar menu (top level, last position)
INSERT INTO menus (parent_id, name, url, icon, guard, has_permissions, `order`, status, created_at, updated_at)
SELECT NULL, 'Masters', 'admin.masters', 'fa-solid fa-database', 'web', 'manage-masters',
       (SELECT IFNULL(MAX(m.`order`), 0) + 1 FROM menus m WHERE m.parent_id IS NULL), 1, NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM menus WHERE parent_id IS NULL AND url = 'admin.masters' AND guard = 'web');

-- After running: php artisan permission:cache-reset   (or php artisan cache:clear)
-- Superadmin sees "Masters" at once; give other admin users the "Masters" tick in User Management.
