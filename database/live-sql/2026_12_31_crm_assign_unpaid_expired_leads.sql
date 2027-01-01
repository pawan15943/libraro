-- Calling CRM: unassigned open leads of unpaid / expired libraries → split equally (round-robin) between the users listed below by email.
-- Run the whole file at once in phpMyAdmin (SQL tab). Same as the app's "Assign" button:
-- sets crm_leads.assigned_to, moves pending follow-ups to the agent, writes "Assigned to <agent>" in the lead history.
-- Safe to run again: already-assigned leads are skipped.
--
-- A lead is picked when ALL hold:
--   * not deleted, not assigned to anyone, not in a closed stage (Enrolled / Not Interested / Invalid)
--   * linked to a library (crm_leads.library_id) that is not deleted, and
--   * that library is unpaid (libraries.is_paid = 0) OR its latest paid plan ended before today.

-- 1. Agents, in this order (lead 1 → first email, lead 2 → second, lead 3 → third, lead 4 → first …)
DROP TEMPORARY TABLE IF EXISTS tmp_crm_agents;
CREATE TEMPORARY TABLE tmp_crm_agents (seq INT PRIMARY KEY, user_id BIGINT UNSIGNED, name VARCHAR(191));

SET @s := -1;
INSERT INTO tmp_crm_agents (seq, user_id, name)
SELECT @s := @s + 1, u.id, u.name
FROM (
    SELECT id, name, email FROM users
    WHERE email IN ('iampawanbalsora@gmail.com', 'iamheenakaushar@gmail.com', 'rathore.sandy@gmail.com')
      AND IFNULL(status, 1) = 1
    ORDER BY FIELD(email, 'iampawanbalsora@gmail.com', 'iamheenakaushar@gmail.com', 'rathore.sandy@gmail.com')
    LIMIT 100
) u;

SET @k := (SELECT COUNT(*) FROM tmp_crm_agents);
SET @by := (SELECT u.id FROM users u
            JOIN model_has_roles m ON m.model_id = u.id AND m.model_type = 'App\\Models\\User'
            JOIN roles r ON r.id = m.role_id AND r.name = 'superadmin'
            ORDER BY u.id LIMIT 1);

-- Check: the agents found (should list all 3; a missing one = wrong email or inactive user)
SELECT seq + 1 AS turn, user_id, name FROM tmp_crm_agents ORDER BY seq;

-- 2. Leads to assign, in id order, each given an agent turn
DROP TEMPORARY TABLE IF EXISTS tmp_crm_assign;
CREATE TEMPORARY TABLE tmp_crm_assign (lead_id BIGINT UNSIGNED PRIMARY KEY, seq INT, agent_id BIGINT UNSIGNED);

SET @n := -1;
INSERT INTO tmp_crm_assign (lead_id, seq)
SELECT x.id, MOD(@n := @n + 1, @k)
FROM (
    SELECT cl.id
    FROM crm_leads cl
    JOIN libraries l ON l.id = cl.library_id AND l.deleted_at IS NULL
    LEFT JOIN (
        SELECT library_id, MAX(end_date) AS last_end
        FROM library_transactions
        WHERE is_paid = 1 AND deleted_at IS NULL
        GROUP BY library_id
    ) t ON t.library_id = l.id
    WHERE cl.deleted_at IS NULL
      AND cl.assigned_to IS NULL
      AND cl.stage_id NOT IN (SELECT id FROM crm_stages WHERE parent_id IS NULL AND is_closed = 1)
      AND (l.is_paid = 0 OR t.last_end < CURDATE())
    ORDER BY cl.id
    LIMIT 18446744073709551615   -- keeps the id order inside the sub-query
) x
WHERE @k > 0;

UPDATE tmp_crm_assign a JOIN tmp_crm_agents g ON g.seq = a.seq SET a.agent_id = g.user_id;

-- 3. Preview: who gets how many
SELECT g.name AS agent, COUNT(*) AS leads
FROM tmp_crm_assign a JOIN tmp_crm_agents g ON g.user_id = a.agent_id
GROUP BY g.name;

-- 4. Assign
UPDATE crm_leads cl JOIN tmp_crm_assign a ON a.lead_id = cl.id
SET cl.assigned_to = a.agent_id, cl.updated_at = NOW()
WHERE cl.assigned_to IS NULL AND a.agent_id IS NOT NULL;

-- 5. Pending follow-ups of those leads go to the new agent
UPDATE crm_reminders r JOIN tmp_crm_assign a ON a.lead_id = r.lead_id
SET r.user_id = a.agent_id, r.updated_at = NOW()
WHERE r.status = 'pending' AND a.agent_id IS NOT NULL;

-- 6. Lead history entry, like the app's Assign button
INSERT INTO crm_activities (lead_id, user_id, type, title, body, meta, created_at, updated_at)
SELECT a.lead_id, @by, 'assigned', CONCAT('Assigned to ', g.name), 'Bulk assign: unpaid / expired library', NULL, NOW(), NOW()
FROM tmp_crm_assign a JOIN tmp_crm_agents g ON g.user_id = a.agent_id;

DROP TEMPORARY TABLE IF EXISTS tmp_crm_assign;
DROP TEMPORARY TABLE IF EXISTS tmp_crm_agents;
