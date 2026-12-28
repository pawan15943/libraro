-- Directory SEO: keep test / demo branches out of the public library directory and Google.
-- show_in_directory: 1 = listed (default for every branch), 0 = hidden.
-- Same change as database/migrations/2026_12_27_000002_add_show_in_directory_to_branches_table.php.
-- Run AFTER 2026_12_27_branches_seo_slug.sql. Re-runnable on MySQL and MariaDB.

SET @has_col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'branches' AND COLUMN_NAME = 'show_in_directory');

SET @sql := IF(@has_col = 0,
    'ALTER TABLE branches ADD COLUMN show_in_directory TINYINT(1) NOT NULL DEFAULT 1 AFTER seo_slug',
    'SELECT ''show_in_directory already exists''');

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Step 2 (review first): list likely test / demo branches.
SELECT b.id, b.name, b.display_name, b.library_address, l.library_name, l.email
FROM branches b
JOIN libraries l ON l.id = b.library_id
WHERE b.deleted_at IS NULL
  AND (b.name LIKE '%test%' OR b.display_name LIKE '%test%' OR b.library_address LIKE '%test%' OR l.library_name LIKE '%test%')
ORDER BY b.id;

-- Step 3: hide the ones you confirmed. Put their ids in the list, then run:
-- UPDATE branches SET show_in_directory = 0 WHERE id IN (/* ids */);
