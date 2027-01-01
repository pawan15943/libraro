-- Admin panel: one permission per menu + action permissions (add / edit / delete ...) for every module.
-- Same as migration 2027_01_02_000001_admin_menu_action_permissions.
-- phpMyAdmin > SQL: paste ALL of it and run it in one go, just before uploading the code.
-- Safe to run more than once. Nobody loses access: whoever holds the old permission gets the new ones it
-- used to cover. Payments, status, branch delete and library delete stay with the super admin until ticked.

-- 1 on the first run only, so a later run never gives back what you have unticked since
SET @first_run := (SELECT COUNT(*) = 0 FROM permissions WHERE guard_name = 'web' AND name = 'add-libraries');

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
('delete-libraries', 'delete-libraries', 'web', NOW(), NOW());

DROP TEMPORARY TABLE IF EXISTS tmp_perm_map;
CREATE TEMPORARY TABLE tmp_perm_map AS
SELECT o.id AS old_id, n.id AS new_id FROM (
  SELECT 'manage-libraries' AS old_name, 'add-libraries' AS new_name
  UNION ALL SELECT 'manage-libraries', 'edit-libraries'
  UNION ALL SELECT 'manage-libraries', 'send-library-reminders'
  UNION ALL SELECT 'manage-libraries', 'add-branches'
  UNION ALL SELECT 'manage-libraries', 'edit-branches'
  UNION ALL SELECT 'manage-libraries', 'manage-branch-plans'
  UNION ALL SELECT 'manage-subscriptions', 'add-subscriptions'
  UNION ALL SELECT 'manage-subscriptions', 'edit-subscriptions'
  UNION ALL SELECT 'manage-subscriptions', 'delete-subscriptions'
  UNION ALL SELECT 'manage-permissions', 'add-plan-permissions'
  UNION ALL SELECT 'manage-permissions', 'edit-plan-permissions'
  UNION ALL SELECT 'manage-permissions', 'delete-plan-permissions'
  UNION ALL SELECT 'crm-view-leads', 'crm-view-lead-list'
  UNION ALL SELECT 'crm-view-leads', 'crm-view-follow-ups'
  UNION ALL SELECT 'crm-view-leads', 'crm-view-call-log'
  UNION ALL SELECT 'manage-website-pages', 'add-pages'
  UNION ALL SELECT 'manage-website-pages', 'edit-pages'
  UNION ALL SELECT 'manage-website-pages', 'delete-pages'
  UNION ALL SELECT 'manage-blogs', 'add-blogs'
  UNION ALL SELECT 'manage-blogs', 'edit-blogs'
  UNION ALL SELECT 'manage-blogs', 'delete-blogs'
  UNION ALL SELECT 'manage-app', 'edit-app-settings'
  UNION ALL SELECT 'manage-app', 'manage-app-banners'
  UNION ALL SELECT 'manage-app', 'add-banners'
  UNION ALL SELECT 'manage-app', 'edit-banners'
  UNION ALL SELECT 'manage-app', 'delete-banners'
  UNION ALL SELECT 'manage-app', 'manage-festivals'
  UNION ALL SELECT 'manage-app', 'add-festivals'
  UNION ALL SELECT 'manage-app', 'edit-festivals'
  UNION ALL SELECT 'manage-app', 'delete-festivals'
  UNION ALL SELECT 'manage-notifications', 'send-notifications'
  UNION ALL SELECT 'manage-notifications', 'edit-notifications'
  UNION ALL SELECT 'manage-notifications', 'delete-notifications'
  UNION ALL SELECT 'view-users', 'add-users'
  UNION ALL SELECT 'view-users', 'edit-users'
  UNION ALL SELECT 'view-users', 'delete-users'
  UNION ALL SELECT 'view-roles', 'add-roles'
  UNION ALL SELECT 'view-roles', 'edit-roles'
  UNION ALL SELECT 'view-roles', 'delete-roles'
  UNION ALL SELECT 'view-permissions', 'add-admin-permissions'
  UNION ALL SELECT 'view-permissions', 'edit-admin-permissions'
  UNION ALL SELECT 'view-permissions', 'delete-admin-permissions'
  UNION ALL SELECT 'manage-masters', 'add-states-cities'
  UNION ALL SELECT 'manage-masters', 'edit-states-cities'
  UNION ALL SELECT 'manage-masters', 'delete-states-cities'
  UNION ALL SELECT 'manage-masters', 'manage-how-to-use'
  UNION ALL SELECT 'manage-masters', 'add-help-topics'
  UNION ALL SELECT 'manage-masters', 'edit-help-topics'
  UNION ALL SELECT 'manage-masters', 'delete-help-topics'
  UNION ALL SELECT 'manage-videos', 'add-videos'
  UNION ALL SELECT 'manage-videos', 'delete-videos'
  UNION ALL SELECT 'manage-features', 'add-features'
  UNION ALL SELECT 'manage-features', 'edit-features'
  UNION ALL SELECT 'manage-features', 'delete-features'
) m
JOIN permissions o ON o.guard_name = 'web' AND o.name = CONVERT(m.old_name USING utf8mb4) COLLATE utf8mb4_unicode_ci
JOIN permissions n ON n.guard_name = 'web' AND n.name = CONVERT(m.new_name USING utf8mb4) COLLATE utf8mb4_unicode_ci;

INSERT IGNORE INTO admin_user_permissions (user_id, permission_id, created_at, updated_at)
SELECT a.user_id, t.new_id, NOW(), NOW() FROM admin_user_permissions a JOIN tmp_perm_map t ON t.old_id = a.permission_id WHERE @first_run = 1;

INSERT IGNORE INTO role_has_permissions (role_id, permission_id)
SELECT r.role_id, t.new_id FROM role_has_permissions r JOIN tmp_perm_map t ON t.old_id = r.permission_id WHERE @first_run = 1;

DROP TEMPORARY TABLE tmp_perm_map;

-- each admin menu checks its own permission
UPDATE menus SET has_permissions = CASE url
  WHEN 'home' THEN 'view-dashboard'
  WHEN 'library' THEN 'manage-libraries'
  WHEN 'subscription.master' THEN 'view-subscriptions'
  WHEN 'admin.subscriptions' THEN 'view-subscriptions'
  WHEN 'permissions' THEN 'manage-permissions'
  WHEN 'page' THEN 'manage-website-pages'
  WHEN 'blogs' THEN 'manage-blogs'
  WHEN 'demo' THEN 'manage-demo-requests'
  WHEN 'inquiry' THEN 'manage-inquiries'
  WHEN 'admin.users' THEN 'view-users'
  WHEN 'admin.roles' THEN 'view-roles'
  WHEN 'admin-permissions' THEN 'view-permissions'
  WHEN 'admin.masters' THEN 'manage-masters'
  WHEN 'admin.masters.howto' THEN 'manage-how-to-use'
  WHEN 'admin.app.festivals' THEN 'manage-festivals'
  WHEN 'videos.index' THEN 'manage-videos'
  WHEN 'feature.create' THEN 'manage-features'
  WHEN 'admin.app.settings' THEN 'manage-app'
  WHEN 'admin.app.banners' THEN 'manage-app-banners'
  WHEN 'admin.notifications.index' THEN 'manage-notifications'
  WHEN 'crm.dashboard' THEN 'crm-view-dashboard'
  WHEN 'crm.queue' THEN 'crm-view-leads'
  WHEN 'crm.leads.index' THEN 'crm-view-lead-list'
  WHEN 'crm.reminders.index' THEN 'crm-view-follow-ups'
  WHEN 'crm.calls.index' THEN 'crm-view-call-log'
  WHEN 'crm.import' THEN 'crm-import-leads'
  WHEN 'crm.settings.index' THEN 'crm-manage-settings'
  ELSE has_permissions END
WHERE guard = 'web' AND url IN ('home', 'library', 'subscription.master', 'admin.subscriptions', 'permissions', 'page', 'blogs', 'demo', 'inquiry', 'admin.users', 'admin.roles', 'admin-permissions', 'admin.masters', 'admin.masters.howto', 'admin.app.festivals', 'videos.index', 'feature.create', 'admin.app.settings', 'admin.app.banners', 'admin.notifications.index', 'crm.dashboard', 'crm.queue', 'crm.leads.index', 'crm.reminders.index', 'crm.calls.index', 'crm.import', 'crm.settings.index');
