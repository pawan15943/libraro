-- Admin panel: 2 permissions to see full mobile number / e-mail (libraries + Calling CRM).
-- Safe to run again. Given to nobody: tick them on a role under "Contact details".
INSERT IGNORE INTO permissions (name, slug, guard_name, created_at, updated_at) VALUES
('view-full-mobile', 'view-full-mobile', 'web', NOW(), NOW()),
('view-full-email', 'view-full-email', 'web', NOW(), NOW());
