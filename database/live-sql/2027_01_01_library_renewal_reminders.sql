-- Renewal reminders sent from the admin panel (who, when, WhatsApp / e-mail). Same as migration
-- 2027_01_01_000006_create_library_renewal_reminders_table. Safe to run more than once (phpMyAdmin > SQL).

CREATE TABLE IF NOT EXISTS library_renewal_reminders (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  library_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NULL,
  channel VARCHAR(10) NOT NULL,
  plan_end DATE NULL,
  message TEXT NOT NULL,
  created_at TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (id),
  KEY lib_renewal_reminders_lib_idx (library_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
