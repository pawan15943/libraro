-- Admin sidebar: menus in working order, related ones together. Only parent_id / order of `menus` (guard web) change.
-- Safe to run more than once. Permissions, URLs, names and the library/learner menus are not touched.
-- Menus are found by URL, so ids on live may differ.

SET @website := (SELECT id FROM (SELECT id FROM menus WHERE guard = 'web' AND parent_id IS NULL AND url = 'page' AND deleted_at IS NULL ORDER BY id LIMIT 1) t);

-- 1. Main menus: Dashboard > Library > Subscriptions > CRM > Website > App > Users > Masters > Limo AI (hidden)
UPDATE menus SET `order` = CASE url
    WHEN 'home' THEN 1
    WHEN 'library' THEN 2
    WHEN 'expired.learner.report' THEN 3
    WHEN 'crm.queue' THEN 4
    WHEN 'page' THEN 5
    WHEN 'admin.app.settings' THEN 6
    WHEN 'admin.users' THEN 7
    WHEN 'admin.masters' THEN 8
    WHEN 'admin.limo.questions' THEN 9
    ELSE `order` END
WHERE guard = 'web' AND parent_id IS NULL;

-- 2. Blog is website content: move it under Manage Website
UPDATE menus SET parent_id = @website WHERE guard = 'web' AND url = 'blogs' AND parent_id IS NULL AND @website IS NOT NULL;

-- 3. Manage Website: content first, then the enquiries that come from it
UPDATE menus SET `order` = CASE url
    WHEN 'page' THEN 1
    WHEN 'blogs' THEN 2
    WHEN 'feature.create' THEN 3
    WHEN 'videos.index' THEN 4
    WHEN 'demo' THEN 5
    WHEN 'inquiry' THEN 6
    ELSE `order` END
WHERE guard = 'web' AND parent_id = @website;

-- 4. Manage Subscriptions: 1, 2 instead of 2, 3
UPDATE menus SET `order` = CASE url WHEN 'subscription.master' THEN 1 WHEN 'permissions' THEN 2 ELSE `order` END
WHERE guard = 'web' AND parent_id IS NOT NULL AND url IN ('subscription.master', 'permissions');

-- Undo: UPDATE menus SET parent_id = NULL, `order` = 2 WHERE guard = 'web' AND url = 'blogs';
