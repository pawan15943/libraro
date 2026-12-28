-- Directory SEO: clean, city-scoped URL name for public library pages
-- (/libraries/{city}/{seo_slug}). Values are filled in by the app itself the first
-- time a library page or the libraries sitemap needs them, so only the column is added here.
-- Same change as database/migrations/2026_12_27_000001_add_seo_slug_to_branches_table.php.
-- Re-runnable: does nothing if the column already exists. Works on MySQL and MariaDB.

SET @has_col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'branches' AND COLUMN_NAME = 'seo_slug');

SET @sql := IF(@has_col = 0,
    'ALTER TABLE branches ADD COLUMN seo_slug VARCHAR(191) NULL AFTER slug, ADD INDEX branches_city_seo_slug_index (city_id, seo_slug)',
    'SELECT ''seo_slug already exists''');

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
