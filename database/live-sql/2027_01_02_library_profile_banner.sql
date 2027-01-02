-- Same as migration 2027_01_02_000010_seed_library_profile_app_banner. Safe to run more than once.
-- Run after 2027_01_01_app_management.sql. If you run the migration on live instead, skip this file.
INSERT INTO app_banners (app, slot, image, sort_order, is_active, created_at, updated_at)
SELECT 'library', 'profile_slider', 'img/slider/topbanner.jpeg', 1, 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM app_banners WHERE app = 'library' AND slot = 'profile_slider');

-- From now on the apps read app_settings and app_banners. Check what is already saved BEFORE deploying the code:
SELECT app, `key`, value, updated_at FROM app_settings ORDER BY app, `key`;
SELECT app, slot, title, image, is_active, start_date, end_date FROM app_banners ORDER BY app, slot, sort_order;
