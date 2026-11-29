-- MySQL Initialization Script for SAT Ica
-- Runs on container startup

-- Create database if not exists
CREATE DATABASE IF NOT EXISTS `sat_ica` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Create application user with minimal privileges
CREATE USER IF NOT EXISTS 'sat_ica'@'%' IDENTIFIED BY 'secret';

-- Grant minimal required privileges
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE ON `sat_ica`.* TO 'sat_ica'@'%';

-- Create migration user (for deploy only - more privileges)
CREATE USER IF NOT EXISTS 'sat_ica_migrate'@'%' IDENTIFIED BY 'migratesecret';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES ON `sat_ica`.* TO 'sat_ica_migrate'@'%';

-- Create read-only user (for reporting/analytics)
CREATE USER IF NOT EXISTS 'sat_ica_readonly'@'%' IDENTIFIED BY 'readonlysecret';
GRANT SELECT ON `sat_ica`.* TO 'sat_ica_readonly'@'%';

-- Flush privileges
FLUSH PRIVILEGES;

-- Set timezone
SET GLOBAL time_zone = '-05:00';

-- Configure for Laravel
SET GLOBAL innodb_file_per_table = 1;
SET GLOBAL innodb_large_prefix = 1;
SET GLOBAL innodb_default_row_format = 'DYNAMIC';

-- Create audit log table structure (will be created by migration)
-- This is just for reference
/*
CREATE TABLE `audits` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `user_type` varchar(255) DEFAULT NULL,
    `user_id` bigint unsigned DEFAULT NULL,
    `event` varchar(255) NOT NULL,
    `auditable_type` varchar(255) NOT NULL,
    `auditable_id` bigint unsigned NOT NULL,
    `old_values` json DEFAULT NULL,
    `new_values` json DEFAULT NULL,
    `url` text DEFAULT NULL,
    `ip_address` varchar(45) DEFAULT NULL,
    `user_agent` varchar(1023) DEFAULT NULL,
    `tags` varchar(255) DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `audits_user_type_user_id_index` (`user_type`,`user_id`),
    KEY `audits_auditable_type_auditable_id_index` (`auditable_type`,`auditable_id`),
    KEY `audits_created_at_index` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
*/