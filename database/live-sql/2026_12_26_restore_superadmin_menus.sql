-- Restore missing superadmin (guard = 'web') sidebar menus.
-- Re-runnable: rows are inserted only if missing; existing rows that are
-- disabled (status = 0) or soft-deleted are switched back on.

-- ---------- 1. Parent menus ----------
INSERT INTO menus (name, url, icon, parent_id, `order`, status, guard, has_permissions, created_at, updated_at)
SELECT * FROM (
    SELECT 'Manage Website' AS name, 'page' AS url, 'fa fa-globe' AS icon, NULL AS parent_id, 3 AS `order`, 1 AS status, 'web' AS guard, 'manage-website-pages' AS has_permissions, NOW() AS created_at, NOW() AS updated_at
    UNION ALL SELECT 'Notifications',   'admin.notifications.index', 'fa-solid fa-bell',       NULL, 5, 1, 'web', NULL,           NOW(), NOW()
    UNION ALL SELECT 'User Management', 'admin.users',               'fa-solid fa-users-gear', NULL, 8, 1, 'web', 'manage-users', NOW(), NOW()
    UNION ALL SELECT 'Limo AI',         'admin.limo.questions',      NULL,                     NULL, 9, 1, 'web', NULL,           NOW(), NOW()
) AS src
WHERE NOT EXISTS (
    SELECT 1 FROM (SELECT name, guard, parent_id FROM menus) AS m
    WHERE m.name = src.name AND m.guard = 'web' AND m.parent_id IS NULL
);

UPDATE menus
SET status = 1, deleted_at = NULL
WHERE guard = 'web' AND parent_id IS NULL
  AND name IN ('Dashboard', 'Blog', 'Manage Library', 'Manage Website', 'Manage Subscriptions', 'Notifications', 'User Management', 'Limo AI');

-- Fix duplicate order (Blog and Manage Library were both 2)
UPDATE menus SET `order` = 2 WHERE guard = 'web' AND parent_id IS NULL AND name = 'Blog';
UPDATE menus SET `order` = 3 WHERE guard = 'web' AND parent_id IS NULL AND name = 'Manage Library';
UPDATE menus SET `order` = 4 WHERE guard = 'web' AND parent_id IS NULL AND name = 'Manage Website';
UPDATE menus SET `order` = 5 WHERE guard = 'web' AND parent_id IS NULL AND name = 'Manage Subscriptions';
UPDATE menus SET `order` = 6 WHERE guard = 'web' AND parent_id IS NULL AND name = 'Notifications';

-- ---------- 2. Submenus ----------
SET @website := (SELECT id FROM menus WHERE guard = 'web' AND parent_id IS NULL AND name = 'Manage Website'  ORDER BY id LIMIT 1);
SET @users   := (SELECT id FROM menus WHERE guard = 'web' AND parent_id IS NULL AND name = 'User Management' ORDER BY id LIMIT 1);
SET @limo    := (SELECT id FROM menus WHERE guard = 'web' AND parent_id IS NULL AND name = 'Limo AI'         ORDER BY id LIMIT 1);

INSERT INTO menus (name, url, icon, parent_id, `order`, status, guard, has_permissions, created_at, updated_at)
SELECT * FROM (
    SELECT 'Page' AS name, 'page' AS url, 'fa fa-plus' AS icon, @website AS parent_id, 1 AS `order`, 1 AS status, 'web' AS guard, 'manage-website-pages' AS has_permissions, NOW() AS created_at, NOW() AS updated_at
    UNION ALL SELECT 'Demo',                 'demo',                 'fa fa-keys',               @website, 2, 1, 'web', 'manage-demo-requests', NOW(), NOW()
    UNION ALL SELECT 'Inquiry',              'inquiry',              'fa fa-keys',               @website, 3, 1, 'web', 'manage-inquiries',     NOW(), NOW()
    UNION ALL SELECT 'Users',                'admin.users',          'fa-solid fa-user',         @users,   1, 1, 'web', 'view-users',           NOW(), NOW()
    UNION ALL SELECT 'Roles',                'admin.roles',          'fa-solid fa-shield-halved',@users,   2, 1, 'web', 'view-roles',           NOW(), NOW()
    UNION ALL SELECT 'Admin Permissions',    'admin-permissions',    'fa-solid fa-key',          @users,   3, 1, 'web', 'view-permissions',     NOW(), NOW()
    UNION ALL SELECT 'Unanswered Questions', 'admin.limo.questions', NULL,                       @limo,    1, 1, 'web', NULL,                   NOW(), NOW()
    UNION ALL SELECT 'Knowledge Base',       'admin.limo.knowledge', NULL,                       @limo,    2, 1, 'web', NULL,                   NOW(), NOW()
) AS src
WHERE src.parent_id IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM (SELECT name, parent_id FROM menus) AS m
    WHERE m.name = src.name AND m.parent_id = src.parent_id
);

UPDATE menus
SET status = 1, deleted_at = NULL
WHERE guard = 'web' AND parent_id IN (@website, @users, @limo);
