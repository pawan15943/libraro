-- Calling CRM: WhatsApp text "Complete your payment" (same as migration 2027_01_01_000004).
-- {name} = library name. Safe to run again.
SET NAMES utf8mb4;

UPDATE `crm_templates`
SET `body` = 'Hi {name}, your library is registered on Libraro but the plan is not active yet.

Complete the payment here to start using it: web login link: https://libraro.in/library/login

Username : demoaccount@gmail.com
Password : 987654321

Download app and check :
https://play.google.com/store/apps/details?id=com.techito.libraro

Need help? Just reply to this message. — Pawan Rathore, Libraro',
    `updated_at` = NOW()
WHERE `channel` = 'whatsapp' AND `name` = 'Complete your payment';

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2027_01_01_000004_crm_payment_template_text', COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`
HAVING NOT EXISTS (SELECT 1 FROM (SELECT `migration` FROM `migrations`) m WHERE m.`migration` = '2027_01_01_000004_crm_payment_template_text');

SELECT `id`, `name`, `body` FROM `crm_templates` WHERE `name` = 'Complete your payment';
