-- Admin panel: permission to see revenue and payment amounts. Safe to run again.
-- Given to nobody: tick it on a role under "Financial summary".
INSERT IGNORE INTO permissions (name, slug, guard_name, created_at, updated_at) VALUES
('view-financials', 'view-financials', 'web', NOW(), NOW());
