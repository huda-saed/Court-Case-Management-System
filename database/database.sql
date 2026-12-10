-- ============================================================================
--  Somaliland Court Case Management System  -  database schema + demo data
--  Import with phpMyAdmin (Import tab) or:  mysql -u root < database.sql
-- ============================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
CREATE DATABASE IF NOT EXISTS `court_case_management` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `court_case_management`;

DROP TABLE IF EXISTS `settings`, `login_attempts`, `password_resets`, `activity_logs`, `notifications`, `judgments`, `documents`, `hearings`,
  `case_assignments`, `case_parties`, `cases`, `clients`, `lawyers`, `judges`, `users`, `courts`, `cities`, `regions`;

CREATE TABLE `regions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), UNIQUE KEY `uq_region_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cities` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `region_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), UNIQUE KEY `uq_city` (`region_id`, `name`),
  CONSTRAINT `fk_city_region` FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `courts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `code` VARCHAR(10) NOT NULL,
  `court_type` ENUM('supreme','appeal','regional','district') NOT NULL DEFAULT 'regional',
  `region_id` INT UNSIGNED NOT NULL,
  `city_id` INT UNSIGNED NULL,
  `address` VARCHAR(255) NULL,
  `phone` VARCHAR(20) NULL,
  `email` VARCHAR(120) NULL,
  `status` ENUM('pending','approved','suspended') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), UNIQUE KEY `uq_court_name` (`name`), UNIQUE KEY `uq_court_code` (`code`), KEY `idx_court_status` (`status`),
  CONSTRAINT `fk_court_region` FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_court_city` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `court_id` INT UNSIGNED NULL COMMENT 'NULL = super administrator',
  `full_name` VARCHAR(120) NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(20) NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('super_admin','court_admin','judge','clerk','lawyer','client') NOT NULL,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `language` ENUM('en','so') NOT NULL DEFAULT 'en',
  `last_login` DATETIME NULL,
  `failed_attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `locked_until` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), UNIQUE KEY `uq_user_username` (`username`), UNIQUE KEY `uq_user_email` (`email`),
  KEY `idx_user_court` (`court_id`), KEY `idx_user_role` (`role`),
  CONSTRAINT `fk_user_court` FOREIGN KEY (`court_id`) REFERENCES `courts` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `judges` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `court_id` INT UNSIGNED NOT NULL,
  `specialization` VARCHAR(100) NULL,
  `rank_title` VARCHAR(80) NULL,
  `years_experience` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), UNIQUE KEY `uq_judge_user` (`user_id`), KEY `idx_judge_court` (`court_id`),
  CONSTRAINT `fk_judge_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_judge_court` FOREIGN KEY (`court_id`) REFERENCES `courts` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `lawyers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `court_id` INT UNSIGNED NOT NULL,
  `license_no` VARCHAR(40) NOT NULL,
  `firm_name` VARCHAR(120) NULL,
  `specialization` VARCHAR(100) NULL,
  `address` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), UNIQUE KEY `uq_lawyer_user` (`user_id`), UNIQUE KEY `uq_lawyer_license` (`license_no`), KEY `idx_lawyer_court` (`court_id`),
  CONSTRAINT `fk_lawyer_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_lawyer_court` FOREIGN KEY (`court_id`) REFERENCES `courts` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `clients` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL COMMENT 'optional client-portal login',
  `court_id` INT UNSIGNED NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `national_id` VARCHAR(40) NULL,
  `gender` ENUM('male','female') NULL,
  `phone` VARCHAR(20) NULL,
  `email` VARCHAR(120) NULL,
  `address` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), UNIQUE KEY `uq_client_user` (`user_id`), KEY `idx_client_court` (`court_id`), KEY `idx_client_name` (`full_name`),
  CONSTRAINT `fk_client_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_client_court` FOREIGN KEY (`court_id`) REFERENCES `courts` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cases` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `court_id` INT UNSIGNED NOT NULL,
  `case_number` VARCHAR(40) NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `case_type` ENUM('civil','criminal','family','commercial','land','employment') NOT NULL,
  `description` TEXT NULL,
  `priority` ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  `status` ENUM('registered','under_review','pending','hearing_scheduled','in_progress','judgment_issued','closed','archived') NOT NULL DEFAULT 'registered',
  `filing_date` DATE NOT NULL,
  `next_hearing_date` DATE NULL,
  `registered_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), UNIQUE KEY `uq_case_number` (`case_number`),
  KEY `idx_case_court_status` (`court_id`, `status`), KEY `idx_case_type` (`case_type`), KEY `idx_case_filing` (`filing_date`),
  CONSTRAINT `fk_case_court` FOREIGN KEY (`court_id`) REFERENCES `courts` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_case_user` FOREIGN KEY (`registered_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `case_parties` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `case_id` INT UNSIGNED NOT NULL,
  `party_type` ENUM('plaintiff','defendant') NOT NULL,
  `client_id` INT UNSIGNED NULL,
  `name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(20) NULL,
  `email` VARCHAR(120) NULL,
  `address` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), KEY `idx_party_case` (`case_id`), KEY `idx_party_client` (`client_id`),
  CONSTRAINT `fk_party_case` FOREIGN KEY (`case_id`) REFERENCES `cases` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_party_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `case_assignments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `case_id` INT UNSIGNED NOT NULL,
  `assignee_type` ENUM('judge','lawyer') NOT NULL,
  `judge_id` INT UNSIGNED NULL,
  `lawyer_id` INT UNSIGNED NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `assigned_by` INT UNSIGNED NULL,
  `notes` VARCHAR(255) NULL,
  `assigned_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), KEY `idx_assign_case` (`case_id`, `is_active`), KEY `idx_assign_judge` (`judge_id`), KEY `idx_assign_lawyer` (`lawyer_id`),
  CONSTRAINT `fk_assign_case` FOREIGN KEY (`case_id`) REFERENCES `cases` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_assign_judge` FOREIGN KEY (`judge_id`) REFERENCES `judges` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_assign_lawyer` FOREIGN KEY (`lawyer_id`) REFERENCES `lawyers` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_assign_user` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `hearings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `court_id` INT UNSIGNED NOT NULL,
  `case_id` INT UNSIGNED NOT NULL,
  `judge_id` INT UNSIGNED NULL,
  `hearing_date` DATE NOT NULL,
  `hearing_time` TIME NOT NULL,
  `courtroom` VARCHAR(50) NOT NULL DEFAULT 'Courtroom 1',
  `hearing_type` VARCHAR(30) NOT NULL DEFAULT 'first_hearing',
  `status` ENUM('scheduled','completed','postponed','cancelled') NOT NULL DEFAULT 'scheduled',
  `outcome` TEXT NULL,
  `notes` TEXT NULL,
  `created_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), KEY `idx_hearing_date` (`hearing_date`), KEY `idx_hearing_case` (`case_id`), KEY `idx_hearing_judge_date` (`judge_id`, `hearing_date`), KEY `idx_hearing_court` (`court_id`),
  CONSTRAINT `fk_hearing_court` FOREIGN KEY (`court_id`) REFERENCES `courts` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hearing_case` FOREIGN KEY (`case_id`) REFERENCES `cases` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_hearing_judge` FOREIGN KEY (`judge_id`) REFERENCES `judges` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hearing_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `documents` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `court_id` INT UNSIGNED NOT NULL,
  `case_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `doc_type` VARCHAR(30) NOT NULL DEFAULT 'other',
  `file_name` VARCHAR(150) NOT NULL,
  `stored_name` VARCHAR(80) NOT NULL,
  `file_size` INT UNSIGNED NOT NULL DEFAULT 0,
  `mime_type` VARCHAR(100) NOT NULL,
  `visibility` ENUM('internal','shared') NOT NULL DEFAULT 'internal',
  `uploaded_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), KEY `idx_doc_case` (`case_id`), KEY `idx_doc_court` (`court_id`),
  CONSTRAINT `fk_doc_court` FOREIGN KEY (`court_id`) REFERENCES `courts` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_doc_case` FOREIGN KEY (`case_id`) REFERENCES `cases` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_doc_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `judgments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `court_id` INT UNSIGNED NOT NULL,
  `case_id` INT UNSIGNED NOT NULL,
  `judge_id` INT UNSIGNED NULL,
  `judgment_date` DATE NOT NULL,
  `decision` ENUM('in_favor_plaintiff','in_favor_defendant','dismissed','settled','convicted','acquitted','granted','other') NOT NULL,
  `summary` VARCHAR(500) NOT NULL,
  `details` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), KEY `idx_judgment_case` (`case_id`), KEY `idx_judgment_court` (`court_id`),
  CONSTRAINT `fk_judgment_court` FOREIGN KEY (`court_id`) REFERENCES `courts` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_judgment_case` FOREIGN KEY (`case_id`) REFERENCES `cases` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_judgment_judge` FOREIGN KEY (`judge_id`) REFERENCES `judges` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(100) NOT NULL COMMENT 'translation key prefix, e.g. notif.hearing_scheduled',
  `message` TEXT NULL COMMENT 'JSON parameters for the translation',
  `link` VARCHAR(255) NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), KEY `idx_notif_user` (`user_id`, `is_read`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `activity_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `court_id` INT UNSIGNED NULL,
  `action` VARCHAR(60) NOT NULL,
  `entity` VARCHAR(40) NULL,
  `entity_id` INT UNSIGNED NULL,
  `details` VARCHAR(500) NULL,
  `ip_address` VARCHAR(45) NOT NULL DEFAULT '0.0.0.0',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), KEY `idx_log_user` (`user_id`), KEY `idx_log_court` (`court_id`), KEY `idx_log_entity` (`entity`, `entity_id`), KEY `idx_log_created` (`created_at`),
  CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_log_court` FOREIGN KEY (`court_id`) REFERENCES `courts` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_resets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), KEY `idx_reset_token` (`token_hash`), KEY `idx_reset_user` (`user_id`),
  CONSTRAINT `fk_reset_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `login_attempts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(100) NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `attempted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), KEY `idx_attempt_ip` (`ip_address`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `settings` (
  `setting_key` VARCHAR(60) NOT NULL,
  `setting_value` VARCHAR(255) NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ================= DEMO DATA =================
SET FOREIGN_KEY_CHECKS=0;
INSERT INTO `regions` (`id`, `name`) VALUES
  (1, 'Maroodi Jeex'),
  (2, 'Togdheer'),
  (3, 'Sahil'),
  (4, 'Awdal'),
  (5, 'Sanaag'),
  (6, 'Sool');
INSERT INTO `cities` (`id`, `region_id`, `name`) VALUES
  (1, 1, 'Hargeisa'),
  (2, 1, 'Gabiley'),
  (3, 2, 'Burao'),
  (4, 3, 'Berbera'),
  (5, 4, 'Borama'),
  (6, 5, 'Erigavo'),
  (7, 6, 'Las Anod'),
  (8, 2, 'Odweyne'),
  (9, 4, 'Zeila'),
  (10, 3, 'Sheikh');
INSERT INTO `courts` (`id`, `name`, `code`, `court_type`, `region_id`, `city_id`, `address`, `phone`, `email`, `status`) VALUES
  (1, 'Hargeisa Regional Court', 'HGA', 'regional', 1, 1, 'Independence Avenue, Hargeisa', '+252 63 4100001', 'hargeisa@courts-demo.so', 'approved'),
  (2, 'Burao Regional Court', 'BUR', 'regional', 2, 3, 'Main Road, Burao', '+252 63 4200002', 'burao@courts-demo.so', 'approved'),
  (3, 'Berbera District Court', 'BRB', 'district', 3, 4, 'Port Road, Berbera', '+252 63 4300003', 'berbera@courts-demo.so', 'approved'),
  (4, 'Borama Regional Court', 'BRM', 'regional', 4, 5, 'Town Centre, Borama', '+252 63 4400004', 'borama@courts-demo.so', 'approved'),
  (5, 'Gabiley District Court', 'GBL', 'district', 1, 2, 'Hargeisa-Borama Road, Gabiley', '+252 63 4500005', 'gabiley@courts-demo.so', 'approved'),
  (6, 'Erigavo Regional Court', 'ERG', 'regional', 5, 6, 'Central District, Erigavo', '+252 63 4600006', 'erigavo@courts-demo.so', 'approved'),
  (7, 'Las Anod Regional Court', 'LAS', 'regional', 6, 7, 'Government Quarter, Las Anod', '+252 63 4700007', 'lasanod@courts-demo.so', 'pending');
INSERT INTO `users` (`id`, `court_id`, `full_name`, `username`, `email`, `phone`, `password_hash`, `role`, `status`, `language`, `last_login`, `failed_attempts`, `locked_until`) VALUES
  (1, NULL, 'Super Administrator', 'superadmin', 'superadmin@ccms-demo.so', '+252 63 4000001', '$2y$10$1oJDEz/dBXiz94adxj4R3ehigbvRmhGM4t7SnlAKZSzw6PW36CDl2', 'super_admin', 'active', 'en', NULL, 0, NULL),
  (2, 1, 'Mohamed Ali Hersi', 'admin.hargeisa', 'admin.hargeisa@ccms-demo.so', '+252 63 4100010', '$2y$10$.HyqQ5jVWnE94mkVWnV2.e5d88DdwhQDLKxiTC/J4ro9xXfS3XsTG', 'court_admin', 'active', 'en', NULL, 0, NULL),
  (3, 2, 'Hodan Abdillahi Yusuf', 'admin.burao', 'admin.burao@ccms-demo.so', '+252 63 4200010', '$2y$10$.HyqQ5jVWnE94mkVWnV2.e5d88DdwhQDLKxiTC/J4ro9xXfS3XsTG', 'court_admin', 'active', 'en', NULL, 0, NULL),
  (4, 4, 'Abdirashid Jama Egal', 'admin.borama', 'admin.borama@ccms-demo.so', '+252 63 4400010', '$2y$10$.HyqQ5jVWnE94mkVWnV2.e5d88DdwhQDLKxiTC/J4ro9xXfS3XsTG', 'court_admin', 'active', 'en', NULL, 0, NULL),
  (5, 3, 'Safia Ahmed Dirir', 'admin.berbera', 'admin.berbera@ccms-demo.so', '+252 63 4300010', '$2y$10$.HyqQ5jVWnE94mkVWnV2.e5d88DdwhQDLKxiTC/J4ro9xXfS3XsTG', 'court_admin', 'active', 'en', NULL, 0, NULL),
  (6, 1, 'Ahmed Yusuf Warsame', 'judge.ahmed', 'judge.ahmed@ccms-demo.so', '+252 63 4100021', '$2y$10$hn0/OFN22.EG64rOQkgqR.OhuYAOuWYrhRtlJrAeacNk29b2r0h8.', 'judge', 'active', 'en', NULL, 0, NULL),
  (7, 1, 'Fadumo Abdillahi Jama', 'judge.fadumo', 'judge.fadumo@ccms-demo.so', '+252 63 4100022', '$2y$10$hn0/OFN22.EG64rOQkgqR.OhuYAOuWYrhRtlJrAeacNk29b2r0h8.', 'judge', 'active', 'en', NULL, 0, NULL),
  (8, 1, 'Abdirahman Hassan Ali', 'judge.abdirahman', 'judge.abdirahman@ccms-demo.so', '+252 63 4100023', '$2y$10$hn0/OFN22.EG64rOQkgqR.OhuYAOuWYrhRtlJrAeacNk29b2r0h8.', 'judge', 'active', 'en', NULL, 0, NULL),
  (9, 2, 'Mohamed Ibrahim Dahir', 'judge.mohamed', 'judge.mohamed@ccms-demo.so', '+252 63 4200021', '$2y$10$hn0/OFN22.EG64rOQkgqR.OhuYAOuWYrhRtlJrAeacNk29b2r0h8.', 'judge', 'active', 'en', NULL, 0, NULL),
  (10, 2, 'Hodan Ali Farah', 'judge.hodan', 'judge.hodan@ccms-demo.so', '+252 63 4200022', '$2y$10$hn0/OFN22.EG64rOQkgqR.OhuYAOuWYrhRtlJrAeacNk29b2r0h8.', 'judge', 'active', 'en', NULL, 0, NULL),
  (11, 4, 'Yusuf Omar Elmi', 'judge.yusuf', 'judge.yusuf@ccms-demo.so', '+252 63 4400021', '$2y$10$hn0/OFN22.EG64rOQkgqR.OhuYAOuWYrhRtlJrAeacNk29b2r0h8.', 'judge', 'active', 'en', NULL, 0, NULL),
  (12, 3, 'Ismail Abdi Guled', 'judge.ismail', 'judge.ismail@ccms-demo.so', '+252 63 4300021', '$2y$10$hn0/OFN22.EG64rOQkgqR.OhuYAOuWYrhRtlJrAeacNk29b2r0h8.', 'judge', 'active', 'en', NULL, 0, NULL),
  (13, 1, 'Nimco Ahmed Farah', 'clerk.hargeisa1', 'clerk.hargeisa1@ccms-demo.so', '+252 63 4100031', '$2y$10$srql/u1cXCBFVQYi.uGxHO5tXS.J7k9aGf6oIz30MfTcVVTScxUDi', 'clerk', 'active', 'en', NULL, 0, NULL),
  (14, 1, 'Khadar Jama Hirsi', 'clerk.hargeisa2', 'clerk.hargeisa2@ccms-demo.so', '+252 63 4100032', '$2y$10$srql/u1cXCBFVQYi.uGxHO5tXS.J7k9aGf6oIz30MfTcVVTScxUDi', 'clerk', 'active', 'en', NULL, 0, NULL),
  (15, 2, 'Said Hersi Aden', 'clerk.burao', 'clerk.burao@ccms-demo.so', '+252 63 4200031', '$2y$10$srql/u1cXCBFVQYi.uGxHO5tXS.J7k9aGf6oIz30MfTcVVTScxUDi', 'clerk', 'active', 'so', NULL, 0, NULL),
  (16, 4, 'Ladan Warsame Egal', 'clerk.borama', 'clerk.borama@ccms-demo.so', '+252 63 4400031', '$2y$10$srql/u1cXCBFVQYi.uGxHO5tXS.J7k9aGf6oIz30MfTcVVTScxUDi', 'clerk', 'active', 'en', NULL, 0, NULL),
  (17, 3, 'Abdiqani Roble Mohamoud', 'clerk.berbera', 'clerk.berbera@ccms-demo.so', '+252 63 4300031', '$2y$10$srql/u1cXCBFVQYi.uGxHO5tXS.J7k9aGf6oIz30MfTcVVTScxUDi', 'clerk', 'active', 'en', NULL, 0, NULL),
  (18, 1, 'Abdilahi Mohamoud Duale', 'lawyer.abdilahi', 'lawyer.abdilahi@ccms-demo.so', '+252 63 4100041', '$2y$10$fACnZ5Y.7gdRFGJC2L30RuISwm3DsySLJi5/XtRkq.604N8TTLvry', 'lawyer', 'active', 'en', NULL, 0, NULL),
  (19, 1, 'Sagal Osman Dualeh', 'lawyer.sagal', 'lawyer.sagal@ccms-demo.so', '+252 63 4100042', '$2y$10$fACnZ5Y.7gdRFGJC2L30RuISwm3DsySLJi5/XtRkq.604N8TTLvry', 'lawyer', 'active', 'en', NULL, 0, NULL),
  (20, 2, 'Liban Hirsi Egal', 'lawyer.liban', 'lawyer.liban@ccms-demo.so', '+252 63 4200041', '$2y$10$fACnZ5Y.7gdRFGJC2L30RuISwm3DsySLJi5/XtRkq.604N8TTLvry', 'lawyer', 'active', 'en', NULL, 0, NULL),
  (21, 4, 'Maryan Yusuf Dirir', 'lawyer.maryan', 'lawyer.maryan@ccms-demo.so', '+252 63 4400041', '$2y$10$fACnZ5Y.7gdRFGJC2L30RuISwm3DsySLJi5/XtRkq.604N8TTLvry', 'lawyer', 'active', 'en', NULL, 0, NULL),
  (22, 1, 'Mahad Abdi Hussein', 'client.mahad', 'client.mahad@ccms-demo.so', '+252 63 4100051', '$2y$10$x/oNbpWTcf5pakcoV4p47OQ3SeVxseGnDFlArWyxVAOet.IfVKati', 'client', 'active', 'en', NULL, 0, NULL),
  (23, 1, 'Ayaan Farah Ismail', 'client.ayaan', 'client.ayaan@ccms-demo.so', '+252 63 4100052', '$2y$10$x/oNbpWTcf5pakcoV4p47OQ3SeVxseGnDFlArWyxVAOet.IfVKati', 'client', 'active', 'en', NULL, 0, NULL),
  (24, 2, 'Hassan Dahir Aden', 'client.hassan', 'client.hassan@ccms-demo.so', '+252 63 4200051', '$2y$10$x/oNbpWTcf5pakcoV4p47OQ3SeVxseGnDFlArWyxVAOet.IfVKati', 'client', 'active', 'so', NULL, 0, NULL),
  (25, 4, 'Sahra Mohamud Ali', 'client.sahra', 'client.sahra@ccms-demo.so', '+252 63 4400051', '$2y$10$x/oNbpWTcf5pakcoV4p47OQ3SeVxseGnDFlArWyxVAOet.IfVKati', 'client', 'active', 'en', NULL, 0, NULL);
INSERT INTO `judges` (`id`, `user_id`, `court_id`, `specialization`, `rank_title`, `years_experience`) VALUES
  (1, 6, 1, 'Civil & Commercial Law', 'Presiding Judge', 14),
  (2, 7, 1, 'Criminal & Land Law', 'Senior Judge', 11),
  (3, 8, 1, 'Family & Employment Law', 'Judge', 8),
  (4, 9, 2, 'Land & Civil Law', 'Presiding Judge', 16),
  (5, 10, 2, 'Criminal Law', 'Judge', 7),
  (6, 11, 4, 'Civil & Family Law', 'Presiding Judge', 12),
  (7, 12, 3, 'Commercial Law', 'Judge', 9);
INSERT INTO `lawyers` (`id`, `user_id`, `court_id`, `license_no`, `firm_name`, `specialization`, `address`) VALUES
  (1, 18, 1, 'SL-BAR-0142', 'Duale & Associates', 'Civil & Commercial', '26 June Road, Hargeisa'),
  (2, 19, 1, 'SL-BAR-0177', 'Dualeh Law Chambers', 'Family, Land & Criminal', 'Jigjiga Yar, Hargeisa'),
  (3, 20, 2, 'SL-BAR-0213', 'Egal Legal Services', 'Land & Commercial', 'Main Road, Burao'),
  (4, 21, 4, 'SL-BAR-0258', 'Dirir Advocates', 'Civil & Family', 'Town Centre, Borama');
INSERT INTO `clients` (`id`, `user_id`, `court_id`, `full_name`, `national_id`, `gender`, `phone`, `email`, `address`) VALUES
  (1, 22, 1, 'Mahad Abdi Hussein', 'SL-1990-04411', 'male', '+252 63 4100051', 'client.mahad@ccms-demo.so', 'Ahmed Dhagah, Hargeisa'),
  (2, 23, 1, 'Ayaan Farah Ismail', 'SL-1994-08822', 'female', '+252 63 4100052', 'client.ayaan@ccms-demo.so', 'Mohamed Mooge, Hargeisa'),
  (3, NULL, 1, 'Abdikarim Elmi Bile', 'SL-1985-01937', 'male', '+252 63 4101003', NULL, 'Ga''an Libah, Hargeisa'),
  (4, NULL, 1, 'Ifrah Said Ahmed', 'SL-1992-05524', 'female', '+252 63 4101004', NULL, 'Koodbuur, Hargeisa'),
  (5, NULL, 1, 'Zamzam Hirsi Omar', 'SL-1988-07790', 'female', '+252 63 4101005', NULL, 'Daami, Hargeisa'),
  (6, NULL, 1, 'Jama Egal Ahmed', 'SL-1980-02265', 'male', '+252 63 4101006', NULL, 'Jigjiga Yar, Hargeisa'),
  (7, 24, 2, 'Hassan Dahir Aden', 'SL-1983-03318', 'male', '+252 63 4200051', 'client.hassan@ccms-demo.so', 'Sheikh Road, Burao'),
  (8, NULL, 2, 'Abshir Muse Jama', 'SL-1979-06641', 'male', '+252 63 4201008', NULL, 'Qoryaale, Burao'),
  (9, NULL, 2, 'Hodan Jibril Nur', 'SL-1991-09952', 'female', '+252 63 4201009', NULL, 'Burao Market, Burao'),
  (10, 25, 4, 'Sahra Mohamud Ali', 'SL-1987-04473', 'female', '+252 63 4400051', 'client.sahra@ccms-demo.so', 'Town Centre, Borama'),
  (11, NULL, 4, 'Warsame Aden Kahin', 'SL-1982-02208', 'male', '+252 63 4401011', NULL, 'Amoud, Borama'),
  (12, NULL, 4, 'Yasmin Abdullahi Dualeh', 'SL-1996-01185', 'female', '+252 63 4401012', NULL, 'Borama'),
  (13, NULL, 2, 'Abdiwali Farah Guled', 'SL-1989-05530', 'male', '+252 63 4201013', NULL, 'Burao');
INSERT INTO `cases` (`id`, `court_id`, `case_number`, `title`, `case_type`, `description`, `priority`, `status`, `filing_date`, `next_hearing_date`, `registered_by`, `created_at`) VALUES
  (1, 1, 'HGA/CIV/2026/0001', 'Mahad Abdi vs. Abdikarim Elmi - Breach of Sale Contract', 'civil', 'The plaintiff alleges that the defendant failed to deliver goods worth USD 18,000 under a written sale agreement dated 2 January 2026 and seeks performance or refund plus damages.', 'medium', 'in_progress', '2026-03-12', '2026-12-15', 13, '2026-03-12 09:00:00'),
  (2, 1, 'HGA/CRM/2026/0001', 'Republic of Somaliland vs. Jama Egal - Theft of Livestock', 'criminal', 'The accused is charged with the theft of 40 camels from a pastoral settlement near Hargeisa on the night of 14 May 2026.', 'high', 'hearing_scheduled', '2026-05-20', '2026-12-10', 13, '2026-05-20 09:00:00'),
  (3, 1, 'HGA/FAM/2026/0001', 'Ayaan Farah vs. Omar Said - Child Custody and Maintenance', 'family', 'Application for custody of two minor children and a monthly maintenance order following the dissolution of marriage.', 'medium', 'under_review', '2026-09-14', '2026-12-18', 14, '2026-09-14 09:00:00'),
  (4, 1, 'HGA/COM/2026/0001', 'Hargeisa Fresh Foods Ltd vs. Red Sea Logistics - Unpaid Invoices', 'commercial', 'Claim for USD 42,500 in unpaid freight invoices for the period March to June 2026.', 'high', 'pending', '2026-08-03', '2026-12-22', 14, '2026-08-03 09:00:00'),
  (5, 1, 'HGA/LND/2026/0001', 'Zamzam Hirsi vs. Ifrah Said - Boundary Dispute, Plot 114', 'land', 'Dispute over the eastern boundary of residential plot 114 in Ga''an Libah; both parties produce title deeds.', 'high', 'in_progress', '2026-04-22', '2027-01-05', 13, '2026-04-22 09:00:00'),
  (6, 1, 'HGA/EMP/2026/0001', 'Ifrah Said vs. Sahan Telecom - Wrongful Termination', 'employment', 'Claim for unlawful dismissal without notice and unpaid salary for three months.', 'medium', 'judgment_issued', '2026-02-09', NULL, 14, '2026-02-09 09:00:00'),
  (7, 1, 'HGA/CIV/2026/0002', 'Abdikarim Elmi vs. Hargeisa Water Agency - Property Damage', 'civil', 'Compensation claim for damage to a shop caused by a burst water main.', 'low', 'closed', '2026-01-15', NULL, 13, '2026-01-15 09:00:00'),
  (8, 1, 'HGA/FAM/2026/0002', 'Estate of the Late Elmi Warsame - Inheritance Distribution', 'family', 'Petition for distribution of the estate of the late Elmi Warsame in accordance with Sharia succession rules.', 'medium', 'registered', '2026-12-01', NULL, 14, '2026-12-01 09:00:00'),
  (9, 2, 'BUR/LND/2026/0001', 'Hassan Dahir vs. Abshir Muse - Farmland Ownership, Sheikh Road', 'land', 'Both parties claim ownership of a 6-hectare farm on the Sheikh road; the plaintiff holds a 1998 ownership certificate.', 'high', 'hearing_scheduled', '2026-06-18', '2026-12-14', 15, '2026-06-18 09:00:00'),
  (10, 2, 'BUR/CRM/2026/0001', 'Republic of Somaliland vs. Abdiwali Farah - Assault Causing Injury', 'criminal', 'The accused is charged with assault causing serious injury during a market dispute on 2 October 2026.', 'high', 'in_progress', '2026-10-05', '2026-12-11', 15, '2026-10-05 09:00:00'),
  (11, 2, 'BUR/COM/2026/0001', 'Hodan Jibril vs. Togdheer Wholesale Traders - Defective Goods', 'commercial', 'Claim for refund of USD 6,200 for defective electrical goods supplied in September 2026.', 'medium', 'pending', '2026-11-02', NULL, 15, '2026-11-02 09:00:00'),
  (12, 4, 'BRM/CIV/2026/0001', 'Sahra Mohamud vs. Warsame Aden - Unpaid Loan Recovery', 'civil', 'Recovery of a USD 9,000 loan advanced in 2025 together with agreed late-payment charges.', 'medium', 'in_progress', '2026-07-10', '2026-12-17', 16, '2026-07-10 09:00:00'),
  (13, 4, 'BRM/FAM/2026/0001', 'Yasmin Abdullahi - Guardianship Application', 'family', 'Application to be appointed guardian of her late sister''s minor child.', 'low', 'closed', '2026-03-30', NULL, 16, '2026-03-30 09:00:00'),
  (14, 3, 'BRB/COM/2026/0001', 'Berbera Port Handlers Association vs. Gulf Cargo Services - Contract Dispute', 'commercial', 'Dispute over termination of a 3-year cargo handling contract and unpaid handling fees.', 'urgent', 'under_review', '2026-11-20', NULL, 17, '2026-11-20 09:00:00');
INSERT INTO `case_parties` (`id`, `case_id`, `party_type`, `client_id`, `name`, `phone`, `email`, `address`) VALUES
  (1, 1, 'plaintiff', 1, 'Mahad Abdi Hussein', '+252 63 4100051', NULL, 'Ahmed Dhagah, Hargeisa'),
  (2, 1, 'defendant', 3, 'Abdikarim Elmi Bile', '+252 63 4101003', NULL, 'Ga''an Libah, Hargeisa'),
  (3, 2, 'plaintiff', NULL, 'Republic of Somaliland (Public Prosecution)', NULL, NULL, NULL),
  (4, 2, 'defendant', 6, 'Jama Egal Ahmed', '+252 63 4101006', NULL, 'Jigjiga Yar, Hargeisa'),
  (5, 3, 'plaintiff', 2, 'Ayaan Farah Ismail', '+252 63 4100052', NULL, 'Mohamed Mooge, Hargeisa'),
  (6, 3, 'defendant', NULL, 'Omar Said Ahmed', '+252 63 4102020', NULL, 'Hargeisa'),
  (7, 4, 'plaintiff', NULL, 'Hargeisa Fresh Foods Ltd', '+252 63 4103030', NULL, 'Industrial Zone, Hargeisa'),
  (8, 4, 'defendant', NULL, 'Red Sea Logistics Co.', '+252 63 4303031', NULL, 'Berbera'),
  (9, 5, 'plaintiff', 5, 'Zamzam Hirsi Omar', '+252 63 4101005', NULL, 'Daami, Hargeisa'),
  (10, 5, 'defendant', 4, 'Ifrah Said Ahmed', '+252 63 4101004', NULL, 'Koodbuur, Hargeisa'),
  (11, 6, 'plaintiff', 4, 'Ifrah Said Ahmed', '+252 63 4101004', NULL, 'Koodbuur, Hargeisa'),
  (12, 6, 'defendant', NULL, 'Sahan Telecom Ltd', NULL, NULL, NULL),
  (13, 7, 'plaintiff', 3, 'Abdikarim Elmi Bile', '+252 63 4101003', NULL, 'Ga''an Libah, Hargeisa'),
  (14, 7, 'defendant', NULL, 'Hargeisa Water Agency', NULL, NULL, NULL),
  (15, 8, 'plaintiff', NULL, 'Heirs of the late Elmi Warsame', NULL, NULL, NULL),
  (16, 8, 'defendant', NULL, 'Said Elmi Warsame (estate administrator)', NULL, NULL, NULL),
  (17, 9, 'plaintiff', 7, 'Hassan Dahir Aden', '+252 63 4200051', NULL, 'Sheikh Road, Burao'),
  (18, 9, 'defendant', 8, 'Abshir Muse Jama', '+252 63 4201008', NULL, 'Qoryaale, Burao'),
  (19, 10, 'plaintiff', NULL, 'Republic of Somaliland (Public Prosecution)', NULL, NULL, NULL),
  (20, 10, 'defendant', 13, 'Abdiwali Farah Guled', '+252 63 4201013', NULL, 'Burao'),
  (21, 11, 'plaintiff', 9, 'Hodan Jibril Nur', '+252 63 4201009', NULL, 'Burao Market, Burao'),
  (22, 11, 'defendant', NULL, 'Togdheer Wholesale Traders', NULL, NULL, NULL),
  (23, 12, 'plaintiff', 10, 'Sahra Mohamud Ali', '+252 63 4400051', NULL, 'Town Centre, Borama'),
  (24, 12, 'defendant', 11, 'Warsame Aden Kahin', '+252 63 4401011', NULL, 'Amoud, Borama'),
  (25, 13, 'plaintiff', 12, 'Yasmin Abdullahi Dualeh', '+252 63 4401012', NULL, 'Borama'),
  (26, 13, 'defendant', NULL, 'Ministry of Family Affairs (interested party)', NULL, NULL, NULL),
  (27, 14, 'plaintiff', NULL, 'Berbera Port Handlers Association', NULL, NULL, NULL),
  (28, 14, 'defendant', NULL, 'Gulf Cargo Services Ltd', NULL, NULL, NULL);
INSERT INTO `case_assignments` (`id`, `case_id`, `assignee_type`, `judge_id`, `lawyer_id`, `is_active`, `assigned_by`, `notes`) VALUES
  (1, 1, 'judge', 1, NULL, 1, 13, NULL),
  (2, 1, 'lawyer', NULL, 1, 1, 13, NULL),
  (3, 2, 'judge', 2, NULL, 1, 13, NULL),
  (4, 2, 'lawyer', NULL, 2, 1, 13, NULL),
  (5, 3, 'judge', 3, NULL, 1, 14, NULL),
  (6, 3, 'lawyer', NULL, 2, 1, 14, NULL),
  (7, 4, 'judge', 1, NULL, 1, 14, NULL),
  (8, 4, 'lawyer', NULL, 1, 1, 14, NULL),
  (9, 5, 'judge', 2, NULL, 1, 13, NULL),
  (10, 5, 'lawyer', NULL, 2, 1, 13, NULL),
  (11, 6, 'judge', 3, NULL, 1, 14, NULL),
  (12, 7, 'judge', 1, NULL, 1, 13, NULL),
  (13, 9, 'judge', 4, NULL, 1, 15, NULL),
  (14, 9, 'lawyer', NULL, 3, 1, 15, NULL),
  (15, 10, 'judge', 5, NULL, 1, 15, NULL),
  (16, 11, 'judge', 4, NULL, 1, 15, NULL),
  (17, 11, 'lawyer', NULL, 3, 1, 15, NULL),
  (18, 12, 'judge', 6, NULL, 1, 16, NULL),
  (19, 12, 'lawyer', NULL, 4, 1, 16, NULL),
  (20, 13, 'judge', 6, NULL, 1, 16, NULL),
  (21, 14, 'judge', 7, NULL, 1, 17, NULL);
INSERT INTO `hearings` (`id`, `court_id`, `case_id`, `judge_id`, `hearing_date`, `hearing_time`, `courtroom`, `hearing_type`, `status`, `outcome`, `notes`, `created_by`) VALUES
  (1, 1, 1, 1, '2026-04-02', '09:00:00', 'Courtroom 1', 'first_hearing', 'completed', 'Both parties appeared. Defendant requested 14 days to file a written defence; granted.', NULL, 13),
  (2, 1, 1, 1, '2026-12-15', '10:00:00', 'Courtroom 1', 'evidence', 'scheduled', NULL, NULL, 13),
  (3, 1, 2, 2, '2026-12-10', '09:30:00', 'Courtroom 2', 'mention', 'scheduled', NULL, NULL, 13),
  (4, 1, 3, 3, '2026-12-18', '11:00:00', 'Courtroom 3', 'mediation', 'scheduled', NULL, NULL, 14),
  (5, 1, 4, 1, '2026-12-22', '10:00:00', 'Courtroom 1', 'first_hearing', 'scheduled', NULL, NULL, 14),
  (6, 1, 5, 2, '2026-07-14', '09:00:00', 'Courtroom 2', 'first_hearing', 'completed', 'Court ordered a survey of the disputed boundary by the Land Registry.', NULL, 13),
  (7, 1, 5, 2, '2027-01-05', '09:00:00', 'Courtroom 2', 'site_visit', 'scheduled', NULL, NULL, 13),
  (8, 1, 6, 3, '2026-05-10', '10:00:00', 'Courtroom 3', 'evidence', 'completed', 'Witnesses for both sides were heard. Case adjourned for judgment.', NULL, 14),
  (9, 1, 6, 3, '2026-06-21', '10:00:00', 'Courtroom 3', 'judgment_reading', 'completed', 'Judgment read in open court.', NULL, 14),
  (10, 1, 7, 1, '2026-02-20', '09:00:00', 'Courtroom 1', 'mediation', 'completed', 'Parties reached a settlement; terms recorded by the court.', NULL, 13),
  (11, 2, 9, 4, '2026-12-14', '09:00:00', 'Courtroom 1', 'evidence', 'scheduled', NULL, NULL, 15),
  (12, 2, 10, 5, '2026-12-11', '10:30:00', 'Courtroom 2', 'mention', 'scheduled', NULL, NULL, 15),
  (13, 4, 12, 6, '2026-09-02', '09:30:00', 'Courtroom 1', 'first_hearing', 'completed', 'Defendant admitted the loan but disputed the late charges.', NULL, 16),
  (14, 4, 12, 6, '2026-12-17', '09:00:00', 'Courtroom 1', 'evidence', 'scheduled', NULL, NULL, 16),
  (15, 4, 13, 6, '2026-04-20', '10:00:00', 'Courtroom 1', 'first_hearing', 'completed', 'Social report accepted; guardianship granted.', NULL, 16);
INSERT INTO `documents` (`id`, `court_id`, `case_id`, `title`, `doc_type`, `file_name`, `stored_name`, `file_size`, `mime_type`, `visibility`, `uploaded_by`) VALUES
  (1, 1, 1, 'Statement of Claim - Mahad Abdi', 'statement_of_claim', 'statement_of_claim_mahad.pdf', 'demo_doc_1.pdf', 793, 'application/pdf', 'shared', 13),
  (2, 1, 1, 'Sale Agreement (copy)', 'contract', 'sale_agreement_copy.pdf', 'demo_doc_2.pdf', 735, 'application/pdf', 'shared', 13),
  (3, 1, 1, 'Clerk internal note', 'evidence', 'clerk_note.pdf', 'demo_doc_3.pdf', 695, 'application/pdf', 'internal', 14),
  (4, 1, 2, 'Police Investigation Report', 'evidence', 'police_report.pdf', 'demo_doc_4.pdf', 696, 'application/pdf', 'internal', 13),
  (5, 1, 5, 'Land Title Deed - Plot 114', 'evidence', 'title_deed_plot114.pdf', 'demo_doc_5.pdf', 693, 'application/pdf', 'shared', 14),
  (6, 1, 6, 'Judgment - Employment Dispute', 'court_order', 'judgment_employment.pdf', 'demo_doc_6.pdf', 722, 'application/pdf', 'shared', 13),
  (7, 2, 9, 'Farmland Ownership Certificate', 'evidence', 'farm_certificate.pdf', 'demo_doc_7.pdf', 682, 'application/pdf', 'shared', 15),
  (8, 4, 12, 'Loan Agreement', 'contract', 'loan_agreement.pdf', 'demo_doc_8.pdf', 705, 'application/pdf', 'shared', 16);
INSERT INTO `judgments` (`id`, `court_id`, `case_id`, `judge_id`, `judgment_date`, `decision`, `summary`, `details`) VALUES
  (1, 1, 6, 3, '2026-06-21', 'in_favor_plaintiff', 'Wrongful termination established; employer ordered to pay three months salary and compensation.', 'The court finds that the employee was dismissed without the notice required by the employment contract and the labour law. Sahan Telecom Ltd is ordered to pay USD 2,700 in unpaid salary and USD 900 compensation within 30 days.'),
  (2, 1, 7, 1, '2026-03-05', 'settled', 'Parties settled; Water Agency to repair the shop and pay USD 1,500.', 'The settlement agreement signed by both parties on 20 February 2026 is adopted as an order of the court and the case is closed.'),
  (3, 4, 13, 6, '2026-05-12', 'granted', 'Guardianship granted to the applicant.', 'The applicant is appointed guardian of the minor child, subject to an annual report to the court.');
INSERT INTO `notifications` (`user_id`, `title`, `message`, `link`, `is_read`, `created_at`) VALUES
  (22, 'notif.hearing_scheduled', '{"number": "HGA/CIV/2026/0001", "date": "15 Dec 2026", "time": "10:00"}', 'modules/case_view.php?id=1', 0, '2026-12-02 10:15:00'),
  (22, 'notif.status_changed', '{"number": "HGA/CIV/2026/0001", "status": "in_progress"}', 'modules/case_view.php?id=1', 1, '2026-04-02 12:00:00'),
  (23, 'notif.case_registered', '{"number": "HGA/FAM/2026/0001", "title": "Ayaan Farah vs. Omar Said - Child Custody and Maintenance"}', 'modules/case_view.php?id=3', 1, '2026-09-14 09:30:00'),
  (23, 'notif.hearing_scheduled', '{"number": "HGA/FAM/2026/0001", "date": "18 Dec 2026", "time": "11:00"}', 'modules/case_view.php?id=3', 0, '2026-12-03 14:20:00'),
  (24, 'notif.hearing_scheduled', '{"number": "BUR/LND/2026/0001", "date": "14 Dec 2026", "time": "09:00"}', 'modules/case_view.php?id=9', 0, '2026-11-30 11:05:00'),
  (25, 'notif.hearing_scheduled', '{"number": "BRM/CIV/2026/0001", "date": "17 Dec 2026", "time": "09:00"}', 'modules/case_view.php?id=12', 0, '2026-12-01 09:45:00'),
  (6, 'notif.case_assigned', '{"number": "HGA/COM/2026/0001", "title": "Hargeisa Fresh Foods Ltd vs. Red Sea Logistics - Unpaid Invoices"}', 'modules/case_view.php?id=4', 0, '2026-08-03 10:00:00'),
  (7, 'notif.hearing_scheduled', '{"number": "HGA/CRM/2026/0001", "date": "10 Dec 2026", "time": "09:30"}', 'modules/case_view.php?id=2', 1, '2026-11-20 09:00:00'),
  (9, 'notif.case_assigned', '{"number": "BUR/LND/2026/0001", "title": "Hassan Dahir vs. Abshir Muse - Farmland Ownership, Sheikh Road"}', 'modules/case_view.php?id=9', 1, '2026-06-18 10:30:00'),
  (18, 'notif.case_assigned', '{"number": "HGA/CIV/2026/0001", "title": "Mahad Abdi vs. Abdikarim Elmi - Breach of Sale Contract"}', 'modules/case_view.php?id=1', 1, '2026-03-12 09:40:00');
INSERT INTO `activity_logs` (`user_id`, `court_id`, `action`, `entity`, `entity_id`, `details`, `created_at`, `ip_address`) VALUES
  (13, 1, 'case_create', 'case', 1, 'HGA/CIV/2026/0001', '2026-03-12 09:40:00', '127.0.0.1'),
  (13, 1, 'judge_assign', 'case', 1, 'Ahmed Yusuf Warsame', '2026-03-12 09:42:00', '127.0.0.1'),
  (13, 1, 'hearing_schedule', 'case', 1, '2026-04-02 09:00', '2026-03-20 11:00:00', '127.0.0.1'),
  (6, 1, 'hearing_outcome', 'case', 1, 'completed: Both parties appeared.', '2026-04-02 11:30:00', '127.0.0.1'),
  (13, 1, 'status_change', 'case', 1, 'hearing_scheduled -> in_progress', '2026-04-02 12:00:00', '127.0.0.1'),
  (14, 1, 'case_create', 'case', 3, 'HGA/FAM/2026/0001 - Child Custody and Maintenance', '2026-09-14 09:30:00', '127.0.0.1'),
  (8, 1, 'judgment_save', 'case', 6, 'in_favor_plaintiff', '2026-06-21 12:00:00', '127.0.0.1'),
  (15, 2, 'case_create', 'case', 9, 'BUR/LND/2026/0001', '2026-06-18 10:30:00', '127.0.0.1'),
  (16, 4, 'case_create', 'case', 12, 'BRM/CIV/2026/0001', '2026-07-10 09:20:00', '127.0.0.1'),
  (1, NULL, 'court_create', 'court', 7, 'Las Anod Regional Court', '2026-10-01 08:00:00', '127.0.0.1'),
  (2, 1, 'judge_create', 'judge', 3, 'Abdirahman Hassan Ali', '2026-01-05 10:00:00', '127.0.0.1'),
  (1, NULL, 'login', 'user', 1, NULL, '2026-12-08 08:30:00', '127.0.0.1'),
  (2, 1, 'login', 'user', 2, NULL, '2026-12-08 08:45:00', '127.0.0.1');
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
  ('system_name', 'Somaliland Court Case Management System'),
  ('default_language', 'en'),
  ('records_per_page', '10'),
  ('session_timeout', '30'),
  ('contact_email', 'support@courts-demo.so'),
  ('footer_text', '© 2026 Somaliland Judiciary - Court Case Management System');
SET FOREIGN_KEY_CHECKS=1;
