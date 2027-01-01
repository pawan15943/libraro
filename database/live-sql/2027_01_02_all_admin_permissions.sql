-- Admin panel: ALL module-wise permissions in one file (menus + add / edit / delete + full mobile / e-mail / revenue).
-- Use this one instead of 2027_01_02_admin_menu_action_permissions.sql and 2027_01_02_contact_view_permissions.sql.
-- phpMyAdmin: select the database > SQL > paste all > Go. Safe to run again, also when an earlier file stopped halfway.

-- 1. permissions
INSERT IGNORE INTO permissions (name, slug, guard_name, created_at, updated_at) VALUES
('view-dashboard', 'view-dashboard', 'web', NOW(), NOW()),
('manage-libraries', 'manage-libraries', 'web', NOW(), NOW()),
('view-subscriptions', 'view-subscriptions', 'web', NOW(), NOW()),
('manage-permissions', 'manage-permissions', 'web', NOW(), NOW()),
('manage-website-pages', 'manage-website-pages', 'web', NOW(), NOW()),
('manage-blogs', 'manage-blogs', 'web', NOW(), NOW()),
('manage-demo-requests', 'manage-demo-requests', 'web', NOW(), NOW()),
('manage-inquiries', 'manage-inquiries', 'web', NOW(), NOW()),
('view-users', 'view-users', 'web', NOW(), NOW()),
('view-roles', 'view-roles', 'web', NOW(), NOW()),
('view-permissions', 'view-permissions', 'web', NOW(), NOW()),
('manage-features', 'manage-features', 'web', NOW(), NOW()),
('manage-videos', 'manage-videos', 'web', NOW(), NOW()),
('manage-notifications', 'manage-notifications', 'web', NOW(), NOW()),
('manage-masters', 'manage-masters', 'web', NOW(), NOW()),
('manage-app', 'manage-app', 'web', NOW(), NOW()),
('crm-view-leads', 'crm-view-leads', 'web', NOW(), NOW()),
('crm-view-all-leads', 'crm-view-all-leads', 'web', NOW(), NOW()),
('crm-create-leads', 'crm-create-leads', 'web', NOW(), NOW()),
('crm-edit-leads', 'crm-edit-leads', 'web', NOW(), NOW()),
('crm-delete-leads', 'crm-delete-leads', 'web', NOW(), NOW()),
('crm-assign-leads', 'crm-assign-leads', 'web', NOW(), NOW()),
('crm-export-leads', 'crm-export-leads', 'web', NOW(), NOW()),
('crm-log-calls', 'crm-log-calls', 'web', NOW(), NOW()),
('crm-send-messages', 'crm-send-messages', 'web', NOW(), NOW()),
('crm-manage-reminders', 'crm-manage-reminders', 'web', NOW(), NOW()),
('crm-view-dashboard', 'crm-view-dashboard', 'web', NOW(), NOW()),
('crm-import-leads', 'crm-import-leads', 'web', NOW(), NOW()),
('crm-manage-settings', 'crm-manage-settings', 'web', NOW(), NOW()),
('manage-subscriptions', 'manage-subscriptions', 'web', NOW(), NOW()),
('add-libraries', 'add-libraries', 'web', NOW(), NOW()),
('edit-libraries', 'edit-libraries', 'web', NOW(), NOW()),
('send-library-reminders', 'send-library-reminders', 'web', NOW(), NOW()),
('add-branches', 'add-branches', 'web', NOW(), NOW()),
('edit-branches', 'edit-branches', 'web', NOW(), NOW()),
('manage-branch-plans', 'manage-branch-plans', 'web', NOW(), NOW()),
('add-subscriptions', 'add-subscriptions', 'web', NOW(), NOW()),
('edit-subscriptions', 'edit-subscriptions', 'web', NOW(), NOW()),
('delete-subscriptions', 'delete-subscriptions', 'web', NOW(), NOW()),
('add-plan-permissions', 'add-plan-permissions', 'web', NOW(), NOW()),
('edit-plan-permissions', 'edit-plan-permissions', 'web', NOW(), NOW()),
('delete-plan-permissions', 'delete-plan-permissions', 'web', NOW(), NOW()),
('crm-view-lead-list', 'crm-view-lead-list', 'web', NOW(), NOW()),
('crm-view-follow-ups', 'crm-view-follow-ups', 'web', NOW(), NOW()),
('crm-view-call-log', 'crm-view-call-log', 'web', NOW(), NOW()),
('add-pages', 'add-pages', 'web', NOW(), NOW()),
('edit-pages', 'edit-pages', 'web', NOW(), NOW()),
('delete-pages', 'delete-pages', 'web', NOW(), NOW()),
('add-blogs', 'add-blogs', 'web', NOW(), NOW()),
('edit-blogs', 'edit-blogs', 'web', NOW(), NOW()),
('delete-blogs', 'delete-blogs', 'web', NOW(), NOW()),
('edit-app-settings', 'edit-app-settings', 'web', NOW(), NOW()),
('manage-app-banners', 'manage-app-banners', 'web', NOW(), NOW()),
('add-banners', 'add-banners', 'web', NOW(), NOW()),
('edit-banners', 'edit-banners', 'web', NOW(), NOW()),
('delete-banners', 'delete-banners', 'web', NOW(), NOW()),
('manage-festivals', 'manage-festivals', 'web', NOW(), NOW()),
('add-festivals', 'add-festivals', 'web', NOW(), NOW()),
('edit-festivals', 'edit-festivals', 'web', NOW(), NOW()),
('delete-festivals', 'delete-festivals', 'web', NOW(), NOW()),
('send-notifications', 'send-notifications', 'web', NOW(), NOW()),
('edit-notifications', 'edit-notifications', 'web', NOW(), NOW()),
('delete-notifications', 'delete-notifications', 'web', NOW(), NOW()),
('add-users', 'add-users', 'web', NOW(), NOW()),
('edit-users', 'edit-users', 'web', NOW(), NOW()),
('delete-users', 'delete-users', 'web', NOW(), NOW()),
('add-roles', 'add-roles', 'web', NOW(), NOW()),
('edit-roles', 'edit-roles', 'web', NOW(), NOW()),
('delete-roles', 'delete-roles', 'web', NOW(), NOW()),
('add-admin-permissions', 'add-admin-permissions', 'web', NOW(), NOW()),
('edit-admin-permissions', 'edit-admin-permissions', 'web', NOW(), NOW()),
('delete-admin-permissions', 'delete-admin-permissions', 'web', NOW(), NOW()),
('add-states-cities', 'add-states-cities', 'web', NOW(), NOW()),
('edit-states-cities', 'edit-states-cities', 'web', NOW(), NOW()),
('delete-states-cities', 'delete-states-cities', 'web', NOW(), NOW()),
('manage-how-to-use', 'manage-how-to-use', 'web', NOW(), NOW()),
('add-help-topics', 'add-help-topics', 'web', NOW(), NOW()),
('edit-help-topics', 'edit-help-topics', 'web', NOW(), NOW()),
('delete-help-topics', 'delete-help-topics', 'web', NOW(), NOW()),
('add-videos', 'add-videos', 'web', NOW(), NOW()),
('delete-videos', 'delete-videos', 'web', NOW(), NOW()),
('add-features', 'add-features', 'web', NOW(), NOW()),
('edit-features', 'edit-features', 'web', NOW(), NOW()),
('delete-features', 'delete-features', 'web', NOW(), NOW()),
('change-library-status', 'change-library-status', 'web', NOW(), NOW()),
('manage-library-payments', 'manage-library-payments', 'web', NOW(), NOW()),
('delete-branches', 'delete-branches', 'web', NOW(), NOW()),
('delete-libraries', 'delete-libraries', 'web', NOW(), NOW()),
('view-full-mobile', 'view-full-mobile', 'web', NOW(), NOW()),
('view-full-email', 'view-full-email', 'web', NOW(), NOW()),
('view-financials', 'view-financials', 'web', NOW(), NOW());

-- 2. roles that could do everything on a page keep that: they get its new action permissions,
--    but only when they have none of them yet (so nothing you unticked comes back)
INSERT IGNORE INTO role_has_permissions (permission_id, role_id)
SELECT n.id, r.role_id FROM role_has_permissions r JOIN permissions o ON o.id = r.permission_id AND o.guard_name = 'web' AND o.name = 'manage-libraries'
JOIN permissions n ON n.guard_name = 'web' AND n.name IN ('add-libraries', 'edit-libraries', 'send-library-reminders', 'add-branches', 'edit-branches', 'manage-branch-plans')
WHERE r.role_id NOT IN (SELECT role_id FROM (SELECT x.role_id FROM role_has_permissions x JOIN permissions p ON p.id = x.permission_id WHERE p.guard_name = 'web' AND p.name IN ('add-libraries', 'edit-libraries', 'send-library-reminders', 'add-branches', 'edit-branches', 'manage-branch-plans')) done);
INSERT IGNORE INTO role_has_permissions (permission_id, role_id)
SELECT n.id, r.role_id FROM role_has_permissions r JOIN permissions o ON o.id = r.permission_id AND o.guard_name = 'web' AND o.name = 'manage-subscriptions'
JOIN permissions n ON n.guard_name = 'web' AND n.name IN ('add-subscriptions', 'edit-subscriptions', 'delete-subscriptions')
WHERE r.role_id NOT IN (SELECT role_id FROM (SELECT x.role_id FROM role_has_permissions x JOIN permissions p ON p.id = x.permission_id WHERE p.guard_name = 'web' AND p.name IN ('add-subscriptions', 'edit-subscriptions', 'delete-subscriptions')) done);
INSERT IGNORE INTO role_has_permissions (permission_id, role_id)
SELECT n.id, r.role_id FROM role_has_permissions r JOIN permissions o ON o.id = r.permission_id AND o.guard_name = 'web' AND o.name = 'manage-permissions'
JOIN permissions n ON n.guard_name = 'web' AND n.name IN ('add-plan-permissions', 'edit-plan-permissions', 'delete-plan-permissions')
WHERE r.role_id NOT IN (SELECT role_id FROM (SELECT x.role_id FROM role_has_permissions x JOIN permissions p ON p.id = x.permission_id WHERE p.guard_name = 'web' AND p.name IN ('add-plan-permissions', 'edit-plan-permissions', 'delete-plan-permissions')) done);
INSERT IGNORE INTO role_has_permissions (permission_id, role_id)
SELECT n.id, r.role_id FROM role_has_permissions r JOIN permissions o ON o.id = r.permission_id AND o.guard_name = 'web' AND o.name = 'crm-view-leads'
JOIN permissions n ON n.guard_name = 'web' AND n.name IN ('crm-view-lead-list', 'crm-view-follow-ups', 'crm-view-call-log')
WHERE r.role_id NOT IN (SELECT role_id FROM (SELECT x.role_id FROM role_has_permissions x JOIN permissions p ON p.id = x.permission_id WHERE p.guard_name = 'web' AND p.name IN ('crm-view-lead-list', 'crm-view-follow-ups', 'crm-view-call-log')) done);
INSERT IGNORE INTO role_has_permissions (permission_id, role_id)
SELECT n.id, r.role_id FROM role_has_permissions r JOIN permissions o ON o.id = r.permission_id AND o.guard_name = 'web' AND o.name = 'manage-website-pages'
JOIN permissions n ON n.guard_name = 'web' AND n.name IN ('add-pages', 'edit-pages', 'delete-pages')
WHERE r.role_id NOT IN (SELECT role_id FROM (SELECT x.role_id FROM role_has_permissions x JOIN permissions p ON p.id = x.permission_id WHERE p.guard_name = 'web' AND p.name IN ('add-pages', 'edit-pages', 'delete-pages')) done);
INSERT IGNORE INTO role_has_permissions (permission_id, role_id)
SELECT n.id, r.role_id FROM role_has_permissions r JOIN permissions o ON o.id = r.permission_id AND o.guard_name = 'web' AND o.name = 'manage-blogs'
JOIN permissions n ON n.guard_name = 'web' AND n.name IN ('add-blogs', 'edit-blogs', 'delete-blogs')
WHERE r.role_id NOT IN (SELECT role_id FROM (SELECT x.role_id FROM role_has_permissions x JOIN permissions p ON p.id = x.permission_id WHERE p.guard_name = 'web' AND p.name IN ('add-blogs', 'edit-blogs', 'delete-blogs')) done);
INSERT IGNORE INTO role_has_permissions (permission_id, role_id)
SELECT n.id, r.role_id FROM role_has_permissions r JOIN permissions o ON o.id = r.permission_id AND o.guard_name = 'web' AND o.name = 'manage-app'
JOIN permissions n ON n.guard_name = 'web' AND n.name IN ('edit-app-settings', 'manage-app-banners', 'add-banners', 'edit-banners', 'delete-banners', 'manage-festivals', 'add-festivals', 'edit-festivals', 'delete-festivals')
WHERE r.role_id NOT IN (SELECT role_id FROM (SELECT x.role_id FROM role_has_permissions x JOIN permissions p ON p.id = x.permission_id WHERE p.guard_name = 'web' AND p.name IN ('edit-app-settings', 'manage-app-banners', 'add-banners', 'edit-banners', 'delete-banners', 'manage-festivals', 'add-festivals', 'edit-festivals', 'delete-festivals')) done);
INSERT IGNORE INTO role_has_permissions (permission_id, role_id)
SELECT n.id, r.role_id FROM role_has_permissions r JOIN permissions o ON o.id = r.permission_id AND o.guard_name = 'web' AND o.name = 'manage-notifications'
JOIN permissions n ON n.guard_name = 'web' AND n.name IN ('send-notifications', 'edit-notifications', 'delete-notifications')
WHERE r.role_id NOT IN (SELECT role_id FROM (SELECT x.role_id FROM role_has_permissions x JOIN permissions p ON p.id = x.permission_id WHERE p.guard_name = 'web' AND p.name IN ('send-notifications', 'edit-notifications', 'delete-notifications')) done);
INSERT IGNORE INTO role_has_permissions (permission_id, role_id)
SELECT n.id, r.role_id FROM role_has_permissions r JOIN permissions o ON o.id = r.permission_id AND o.guard_name = 'web' AND o.name = 'view-users'
JOIN permissions n ON n.guard_name = 'web' AND n.name IN ('add-users', 'edit-users', 'delete-users')
WHERE r.role_id NOT IN (SELECT role_id FROM (SELECT x.role_id FROM role_has_permissions x JOIN permissions p ON p.id = x.permission_id WHERE p.guard_name = 'web' AND p.name IN ('add-users', 'edit-users', 'delete-users')) done);
INSERT IGNORE INTO role_has_permissions (permission_id, role_id)
SELECT n.id, r.role_id FROM role_has_permissions r JOIN permissions o ON o.id = r.permission_id AND o.guard_name = 'web' AND o.name = 'view-roles'
JOIN permissions n ON n.guard_name = 'web' AND n.name IN ('add-roles', 'edit-roles', 'delete-roles')
WHERE r.role_id NOT IN (SELECT role_id FROM (SELECT x.role_id FROM role_has_permissions x JOIN permissions p ON p.id = x.permission_id WHERE p.guard_name = 'web' AND p.name IN ('add-roles', 'edit-roles', 'delete-roles')) done);
INSERT IGNORE INTO role_has_permissions (permission_id, role_id)
SELECT n.id, r.role_id FROM role_has_permissions r JOIN permissions o ON o.id = r.permission_id AND o.guard_name = 'web' AND o.name = 'view-permissions'
JOIN permissions n ON n.guard_name = 'web' AND n.name IN ('add-admin-permissions', 'edit-admin-permissions', 'delete-admin-permissions')
WHERE r.role_id NOT IN (SELECT role_id FROM (SELECT x.role_id FROM role_has_permissions x JOIN permissions p ON p.id = x.permission_id WHERE p.guard_name = 'web' AND p.name IN ('add-admin-permissions', 'edit-admin-permissions', 'delete-admin-permissions')) done);
INSERT IGNORE INTO role_has_permissions (permission_id, role_id)
SELECT n.id, r.role_id FROM role_has_permissions r JOIN permissions o ON o.id = r.permission_id AND o.guard_name = 'web' AND o.name = 'manage-masters'
JOIN permissions n ON n.guard_name = 'web' AND n.name IN ('add-states-cities', 'edit-states-cities', 'delete-states-cities', 'manage-how-to-use', 'add-help-topics', 'edit-help-topics', 'delete-help-topics')
WHERE r.role_id NOT IN (SELECT role_id FROM (SELECT x.role_id FROM role_has_permissions x JOIN permissions p ON p.id = x.permission_id WHERE p.guard_name = 'web' AND p.name IN ('add-states-cities', 'edit-states-cities', 'delete-states-cities', 'manage-how-to-use', 'add-help-topics', 'edit-help-topics', 'delete-help-topics')) done);
INSERT IGNORE INTO role_has_permissions (permission_id, role_id)
SELECT n.id, r.role_id FROM role_has_permissions r JOIN permissions o ON o.id = r.permission_id AND o.guard_name = 'web' AND o.name = 'manage-videos'
JOIN permissions n ON n.guard_name = 'web' AND n.name IN ('add-videos', 'delete-videos')
WHERE r.role_id NOT IN (SELECT role_id FROM (SELECT x.role_id FROM role_has_permissions x JOIN permissions p ON p.id = x.permission_id WHERE p.guard_name = 'web' AND p.name IN ('add-videos', 'delete-videos')) done);
INSERT IGNORE INTO role_has_permissions (permission_id, role_id)
SELECT n.id, r.role_id FROM role_has_permissions r JOIN permissions o ON o.id = r.permission_id AND o.guard_name = 'web' AND o.name = 'manage-features'
JOIN permissions n ON n.guard_name = 'web' AND n.name IN ('add-features', 'edit-features', 'delete-features')
WHERE r.role_id NOT IN (SELECT role_id FROM (SELECT x.role_id FROM role_has_permissions x JOIN permissions p ON p.id = x.permission_id WHERE p.guard_name = 'web' AND p.name IN ('add-features', 'edit-features', 'delete-features')) done);

-- 3. each menu checks its own permission
UPDATE menus SET has_permissions = 'view-dashboard' WHERE guard = 'web' AND url IN ('home');
UPDATE menus SET has_permissions = 'manage-libraries' WHERE guard = 'web' AND url IN ('library');
UPDATE menus SET has_permissions = 'view-subscriptions' WHERE guard = 'web' AND url IN ('subscription.master', 'admin.subscriptions');
UPDATE menus SET has_permissions = 'manage-permissions' WHERE guard = 'web' AND url IN ('permissions');
UPDATE menus SET has_permissions = 'manage-website-pages' WHERE guard = 'web' AND url IN ('page');
UPDATE menus SET has_permissions = 'manage-blogs' WHERE guard = 'web' AND url IN ('blogs');
UPDATE menus SET has_permissions = 'manage-demo-requests' WHERE guard = 'web' AND url IN ('demo');
UPDATE menus SET has_permissions = 'manage-inquiries' WHERE guard = 'web' AND url IN ('inquiry');
UPDATE menus SET has_permissions = 'view-users' WHERE guard = 'web' AND url IN ('admin.users');
UPDATE menus SET has_permissions = 'view-roles' WHERE guard = 'web' AND url IN ('admin.roles');
UPDATE menus SET has_permissions = 'view-permissions' WHERE guard = 'web' AND url IN ('admin-permissions');
UPDATE menus SET has_permissions = 'manage-masters' WHERE guard = 'web' AND url IN ('admin.masters');
UPDATE menus SET has_permissions = 'manage-how-to-use' WHERE guard = 'web' AND url IN ('admin.masters.howto');
UPDATE menus SET has_permissions = 'manage-festivals' WHERE guard = 'web' AND url IN ('admin.app.festivals');
UPDATE menus SET has_permissions = 'manage-videos' WHERE guard = 'web' AND url IN ('videos.index');
UPDATE menus SET has_permissions = 'manage-features' WHERE guard = 'web' AND url IN ('feature.create');
UPDATE menus SET has_permissions = 'manage-app' WHERE guard = 'web' AND url IN ('admin.app.settings');
UPDATE menus SET has_permissions = 'manage-app-banners' WHERE guard = 'web' AND url IN ('admin.app.banners');
UPDATE menus SET has_permissions = 'manage-notifications' WHERE guard = 'web' AND url IN ('admin.notifications.index');
UPDATE menus SET has_permissions = 'crm-view-dashboard' WHERE guard = 'web' AND url IN ('crm.dashboard');
UPDATE menus SET has_permissions = 'crm-view-leads' WHERE guard = 'web' AND url IN ('crm.queue');
UPDATE menus SET has_permissions = 'crm-view-lead-list' WHERE guard = 'web' AND url IN ('crm.leads.index');
UPDATE menus SET has_permissions = 'crm-view-follow-ups' WHERE guard = 'web' AND url IN ('crm.reminders.index');
UPDATE menus SET has_permissions = 'crm-view-call-log' WHERE guard = 'web' AND url IN ('crm.calls.index');
UPDATE menus SET has_permissions = 'crm-import-leads' WHERE guard = 'web' AND url IN ('crm.import');
UPDATE menus SET has_permissions = 'crm-manage-settings' WHERE guard = 'web' AND url IN ('crm.settings.index');

-- 4. check: should show 91
SELECT COUNT(*) AS permissions_ready FROM permissions WHERE guard_name = 'web' AND name IN ('view-dashboard', 'manage-libraries', 'view-subscriptions', 'manage-permissions', 'manage-website-pages', 'manage-blogs', 'manage-demo-requests', 'manage-inquiries', 'view-users', 'view-roles', 'view-permissions', 'manage-features', 'manage-videos', 'manage-notifications', 'manage-masters', 'manage-app', 'crm-view-leads', 'crm-view-all-leads', 'crm-create-leads', 'crm-edit-leads', 'crm-delete-leads', 'crm-assign-leads', 'crm-export-leads', 'crm-log-calls', 'crm-send-messages', 'crm-manage-reminders', 'crm-view-dashboard', 'crm-import-leads', 'crm-manage-settings', 'manage-subscriptions', 'add-libraries', 'edit-libraries', 'send-library-reminders', 'add-branches', 'edit-branches', 'manage-branch-plans', 'add-subscriptions', 'edit-subscriptions', 'delete-subscriptions', 'add-plan-permissions', 'edit-plan-permissions', 'delete-plan-permissions', 'crm-view-lead-list', 'crm-view-follow-ups', 'crm-view-call-log', 'add-pages', 'edit-pages', 'delete-pages', 'add-blogs', 'edit-blogs', 'delete-blogs', 'edit-app-settings', 'manage-app-banners', 'add-banners', 'edit-banners', 'delete-banners', 'manage-festivals', 'add-festivals', 'edit-festivals', 'delete-festivals', 'send-notifications', 'edit-notifications', 'delete-notifications', 'add-users', 'edit-users', 'delete-users', 'add-roles', 'edit-roles', 'delete-roles', 'add-admin-permissions', 'edit-admin-permissions', 'delete-admin-permissions', 'add-states-cities', 'edit-states-cities', 'delete-states-cities', 'manage-how-to-use', 'add-help-topics', 'edit-help-topics', 'delete-help-topics', 'add-videos', 'delete-videos', 'add-features', 'edit-features', 'delete-features', 'change-library-status', 'manage-library-payments', 'delete-branches', 'delete-libraries', 'view-full-mobile', 'view-full-email', 'view-financials');
