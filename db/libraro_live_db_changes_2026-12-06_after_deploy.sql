-- =====================================================================
-- Libraro live DB changes, 2026-12-06 — AFTER the deploy (phpMyAdmin: select the libraro database, paste, Go)
-- Run this only after the new code is live: the old sidebar does not know the new routes (lockers.map,
-- dpdp.index, achievers.index) and would show an error. Safe to run more than once (the new sidebar also
-- skips a menu whose route is missing).
-- =====================================================================

-- 1. sidebar: "Locker map" under the Seat Map group (same permission as the seat map).
INSERT INTO `menus` (`name`, `url`, `icon`, `parent_id`, `order`, `guard`, `status`, `has_permissions`, `created_at`, `updated_at`)
SELECT 'Locker map', 'lockers.map', NULL, sm.parent_id, sm.`order`, 'library', 1, 'Seat Booking', NOW(), NOW()
FROM `menus` sm
WHERE sm.url = 'seats' AND sm.guard = 'library' AND sm.deleted_at IS NULL
  AND NOT EXISTS (SELECT 1 FROM `menus` WHERE url = 'lockers.map' AND guard = 'library')
LIMIT 1;

-- 2. sidebar: "Data protection (DPDP)" under Settings, right after "Library Settings" (the owner accepts the
--    terms there). Only a "Library Settings" item whose parent menu is live is used (an old copy sits under the
--    deleted "Library Corner" menu). Re-runnable: the UPDATE moves a row an earlier run put under a deleted parent.
INSERT INTO `menus` (`name`, `url`, `icon`, `parent_id`, `order`, `guard`, `status`, `has_permissions`, `created_at`, `updated_at`)
SELECT 'Data protection (DPDP)', 'dpdp.index', NULL, st.parent_id, st.`order` + 2, 'library', 1, NULL, NOW(), NOW()
FROM `menus` st
JOIN `menus` pm ON pm.id = st.parent_id AND pm.deleted_at IS NULL AND pm.status = 1
WHERE st.url = 'library.settings' AND st.guard = 'library' AND st.deleted_at IS NULL
  AND NOT EXISTS (SELECT 1 FROM `menus` WHERE url = 'dpdp.index' AND guard = 'library')
ORDER BY st.id DESC
LIMIT 1;

UPDATE `menus` d
JOIN `menus` dp ON dp.id = d.parent_id AND dp.deleted_at IS NOT NULL
JOIN (
    SELECT st.parent_id, st.`order` FROM `menus` st
    JOIN `menus` pm ON pm.id = st.parent_id AND pm.deleted_at IS NULL AND pm.status = 1
    WHERE st.url = 'library.settings' AND st.guard = 'library' AND st.deleted_at IS NULL
    ORDER BY st.id DESC LIMIT 1
) ok
SET d.parent_id = ok.parent_id, d.`order` = ok.`order` + 2
WHERE d.url = 'dpdp.index' AND d.guard = 'library';

-- 3. sidebar: "Student selections" under Settings, right after "Data protection (DPDP)" (same permission as
--    Library Settings). Re-runnable.
INSERT INTO `menus` (`name`, `url`, `icon`, `parent_id`, `order`, `guard`, `status`, `has_permissions`, `created_at`, `updated_at`)
SELECT 'Student selections', 'achievers.index', NULL, st.parent_id, st.`order` + 3, 'library', 1, 'Library Settings', NOW(), NOW()
FROM `menus` st
JOIN `menus` pm ON pm.id = st.parent_id AND pm.deleted_at IS NULL AND pm.status = 1
WHERE st.url = 'library.settings' AND st.guard = 'library' AND st.deleted_at IS NULL
  AND NOT EXISTS (SELECT 1 FROM `menus` WHERE url = 'achievers.index' AND guard = 'library')
ORDER BY st.id DESC
LIMIT 1;
