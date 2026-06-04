-- Migration: create site_settings table expected by ConfigurationManager.
-- The application reads `SELECT setting_key, setting_value FROM site_settings WHERE is_active = 1`
-- and upserts via ON DUPLICATE KEY UPDATE on setting_key (so setting_key must be UNIQUE).
-- Seeds initial values from the existing system_settings table when present.

CREATE TABLE IF NOT EXISTS `site_settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT NULL,
  `setting_type` VARCHAR(20) NOT NULL DEFAULT 'string',
  `description` TEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_setting_key` (`setting_key`),
  KEY `idx_is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed from system_settings if it exists (safe no-op if already seeded)
INSERT INTO `site_settings` (`setting_key`, `setting_value`, `setting_type`, `description`, `is_active`)
SELECT `setting_key`,
       `setting_value`,
       CASE WHEN `setting_type` IN ('string','integer','boolean','json','text') THEN `setting_type` ELSE 'string' END,
       `description`,
       1
FROM `system_settings`
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);

-- Baseline defaults (only inserted if missing)
INSERT INTO `site_settings` (`setting_key`, `setting_value`, `setting_type`, `description`, `is_active`) VALUES
  ('site_name', 'Jobkash', 'string', 'Website name', 1),
  ('site_description', 'Find your dream job with our comprehensive job board platform', 'string', 'Website description', 1),
  ('site_email', 'noreply@jobkash.com', 'string', 'Contact email', 1),
  ('maintenance_mode', '0', 'boolean', 'Enable maintenance mode', 1),
  ('user_registration_enabled', '1', 'boolean', 'Allow new user registrations', 1)
ON DUPLICATE KEY UPDATE `setting_value` = `site_settings`.`setting_value`;
