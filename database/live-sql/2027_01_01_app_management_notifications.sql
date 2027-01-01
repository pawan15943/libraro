-- App Management phase B: move the admin "Notifications" menu under App Management.
-- Same as migration 2027_01_01_000002_move_notifications_into_app_management. Safe to run more than once.
-- Run AFTER 2027_01_01_app_management.sql. Only the admin menu row changes; notifications data, library and learner apps are untouched.
-- If you run `php artisan migrate` on live instead, skip this file.

SET @app_menu := (SELECT id FROM menus WHERE parent_id IS NULL AND url = 'admin.app.settings' AND guard = 'web' LIMIT 1);

UPDATE menus SET parent_id = @app_menu, `order` = 4, updated_at = NOW()
WHERE guard = 'web' AND url = 'admin.notifications.index' AND @app_menu IS NOT NULL;

-- After running: php artisan cache:clear
