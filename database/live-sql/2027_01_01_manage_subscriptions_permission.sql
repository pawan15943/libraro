-- Subscription plans: add/edit/switch off now needs "manage-subscriptions". Same as migration
-- 2027_01_01_000003_manage_subscriptions_permission. Safe to run more than once (phpMyAdmin > SQL).
-- Run it together with the code upload: everyone who can open the plans page today keeps full access.

INSERT IGNORE INTO permissions (name, slug, guard_name, created_at, updated_at)
VALUES ('manage-subscriptions', 'manage-subscriptions', 'web', NOW(), NOW());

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

-- the parent menu pointed at a library-only page
UPDATE menus SET url = 'admin.subscriptions'
WHERE guard = 'web' AND name = 'Manage Subscriptions' AND url = 'expired.learner.report';
