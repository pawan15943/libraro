-- Calling CRM: even out the bulk-assigned leads (unpaid / expired library) between 3 agents.
-- Heena and Sandeep got all of them on the first run; this gives Pawan an equal share.
-- Only leads with NO call logged yet are moved, so work in progress stays with its agent.
-- Same as the app's "Assign" button: pending follow-ups move too, and "Assigned to <agent>" goes in the lead history.
-- Safe to run again: once the counts are even, nothing moves.
-- Run the whole file at once in phpMyAdmin (SQL tab). Needs MySQL 8 / MariaDB 10.2+ (ROW_NUMBER).

SET @receiver := (SELECT id FROM users WHERE email = 'iampawanbalsora@gmail.com');
SET @donor1   := (SELECT id FROM users WHERE email = 'iamheenakaushar@gmail.com');
SET @donor2   := (SELECT id FROM users WHERE email = 'rathore.sandy@gmail.com');
SET @by := (SELECT u.id FROM users u
            JOIN model_has_roles m ON m.model_id = u.id AND m.model_type = 'App\\Models\\User'
            JOIN roles r ON r.id = m.role_id AND r.name = 'superadmin'
            ORDER BY u.id LIMIT 1);

-- Open bulk-assigned leads now with one of the 3 agents
DROP TEMPORARY TABLE IF EXISTS tmp_crm_bulk;
CREATE TEMPORARY TABLE tmp_crm_bulk (lead_id BIGINT UNSIGNED PRIMARY KEY, agent_id BIGINT UNSIGNED, calls INT UNSIGNED);
INSERT INTO tmp_crm_bulk (lead_id, agent_id, calls)
SELECT cl.id, cl.assigned_to, cl.calls_count
FROM crm_leads cl
WHERE cl.deleted_at IS NULL
  AND cl.assigned_to IN (@receiver, @donor1, @donor2)
  AND cl.stage_id NOT IN (SELECT id FROM crm_stages WHERE parent_id IS NULL AND is_closed = 1)
  AND EXISTS (SELECT 1 FROM crm_activities a WHERE a.lead_id = cl.id AND a.body = 'Bulk assign: unpaid / expired library');

SET @total  := (SELECT COUNT(*) FROM tmp_crm_bulk);
SET @target := CEIL(@total / 3);
SET @give1  := GREATEST(0, (SELECT COUNT(*) FROM tmp_crm_bulk WHERE agent_id = @donor1) - @target);
SET @give2  := GREATEST(0, (SELECT COUNT(*) FROM tmp_crm_bulk WHERE agent_id = @donor2) - @target);

-- Leads to move: each donor's newest leads with no call yet, up to what they have over the target
DROP TEMPORARY TABLE IF EXISTS tmp_crm_move;
CREATE TEMPORARY TABLE tmp_crm_move (lead_id BIGINT UNSIGNED PRIMARY KEY);
INSERT INTO tmp_crm_move (lead_id)
SELECT z.lead_id FROM (
    SELECT lead_id, agent_id, ROW_NUMBER() OVER (PARTITION BY agent_id ORDER BY lead_id DESC) AS rn
    FROM tmp_crm_bulk
    WHERE calls = 0 AND agent_id IN (@donor1, @donor2)
) z
WHERE @receiver IS NOT NULL
  AND ((z.agent_id = @donor1 AND z.rn <= @give1) OR (z.agent_id = @donor2 AND z.rn <= @give2));

-- Preview
SELECT @total AS bulk_leads, @target AS target_each, @give1 AS from_heena, @give2 AS from_sandeep,
       (SELECT COUNT(*) FROM tmp_crm_move) AS moving_to_pawan;

-- Move
UPDATE crm_leads cl JOIN tmp_crm_move m ON m.lead_id = cl.id
SET cl.assigned_to = @receiver, cl.updated_at = NOW()
WHERE cl.calls_count = 0;

UPDATE crm_reminders r JOIN tmp_crm_move m ON m.lead_id = r.lead_id
SET r.user_id = @receiver, r.updated_at = NOW()
WHERE r.status = 'pending';

INSERT INTO crm_activities (lead_id, user_id, type, title, body, meta, created_at, updated_at)
SELECT m.lead_id, @by, 'assigned', CONCAT('Assigned to ', (SELECT name FROM users WHERE id = @receiver)),
       'Rebalance: bulk-assigned leads shared equally', NULL, NOW(), NOW()
FROM tmp_crm_move m;

-- Result: leads per agent now
SELECT u.name, COUNT(cl.id) AS leads
FROM users u LEFT JOIN crm_leads cl ON cl.assigned_to = u.id AND cl.deleted_at IS NULL
WHERE u.id IN (@receiver, @donor1, @donor2)
GROUP BY u.id, u.name;

DROP TEMPORARY TABLE IF EXISTS tmp_crm_move;
DROP TEMPORARY TABLE IF EXISTS tmp_crm_bulk;
