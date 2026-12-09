-- =============================================================
-- SAT Ica — 01_schema.sql
-- Step 1 of 6. Every table the application needs, translated 1:1
-- from database/migrations (state of 2026-12-07).
--
-- This file is a faithful MySQL mirror, not a second source of
-- truth: `php artisan migrate --force` stays the owner of the
-- schema. Both converge: after importing this file the `migrations`
-- table is filled at the bottom, so artisan reports "Nothing to
-- migrate" instead of trying to recreate the tables.
--
-- No demo, test or institutional sample rows live here (only the
-- deploy bookkeeping at the end). There is no data file to import
-- after it: the roles/permissions matrix comes from the migration
-- `insert_roles_and_permissions` and the first admin from
-- `php artisan admin:create`.
--
-- Engine InnoDB, utf8mb4 / utf8mb4_unicode_ci, foreign keys with the
-- exact names Laravel generates, so a later migration can drop them
-- by name.
--
-- Notes that matter when reading the DDL:
--  * banners has NO impressions column (S1: clicks are the only
--    metric; 2026_12_07 drops it) and NO cta_label (dropped on
--    2026-12-06). Both migrations are recorded as applied at the
--    bottom of this file, so artisan does not try to re-run them.
--  * articles.category_id has an index but NO foreign key, on
--    purpose: content must be auditable before the category module
--    is populated (see the migration comment).
--  * cache / cache_locks / sessions / jobs / failed_jobs come from
--    the base migrations; 2026_12_05_000000_create_production_* is
--    an idempotent guard that only creates them when missing, so the
--    base definition (BIGINT expiration with its index) is the one
--    that actually exists.
-- =============================================================

SET NAMES utf8mb4;

-- ------------------------------------------------------------
-- users (auth + profile + 2FA)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL,
    `email_verified_at` TIMESTAMP NULL DEFAULT NULL,
    `password` VARCHAR(255) NOT NULL COMMENT 'bcrypt hash from Laravel; never plaintext',
    `two_factor_secret` TEXT NULL COMMENT 'encrypted TOTP secret (Laravel encrypt)',
    `two_factor_recovery_codes` TEXT NULL COMMENT 'encrypted recovery codes',
    `two_factor_enabled` TINYINT(1) NOT NULL DEFAULT 0,
    `remember_token` VARCHAR(100) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- password_reset_tokens
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
    `email` VARCHAR(255) NOT NULL,
    `token` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- sessions (SESSION_DRIVER=database on shared hosting)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sessions` (
    `id` VARCHAR(255) NOT NULL,
    `user_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `ip_address` VARCHAR(45) NULL DEFAULT NULL,
    `user_agent` TEXT NULL,
    `payload` LONGTEXT NOT NULL,
    `last_activity` INT NOT NULL,
    PRIMARY KEY (`id`),
    KEY `sessions_user_id_index` (`user_id`),
    KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- cache / cache_locks (CACHE_STORE=database, no Redis)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cache` (
    `key` VARCHAR(255) NOT NULL,
    `value` MEDIUMTEXT NOT NULL,
    `expiration` BIGINT NOT NULL,
    PRIMARY KEY (`key`),
    KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cache_locks` (
    `key` VARCHAR(255) NOT NULL,
    `owner` VARCHAR(255) NOT NULL,
    `expiration` BIGINT NOT NULL,
    PRIMARY KEY (`key`),
    KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- queues (QUEUE_CONNECTION=database)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `jobs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `queue` VARCHAR(255) NOT NULL,
    `payload` LONGTEXT NOT NULL,
    `attempts` SMALLINT UNSIGNED NOT NULL,
    `reserved_at` INT UNSIGNED NULL DEFAULT NULL,
    `available_at` INT UNSIGNED NOT NULL,
    `created_at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`id`),
    KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `job_batches` (
    `id` VARCHAR(255) NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `total_jobs` INT NOT NULL,
    `pending_jobs` INT NOT NULL,
    `failed_jobs` INT NOT NULL,
    `failed_job_ids` LONGTEXT NOT NULL,
    `options` MEDIUMTEXT NULL,
    `cancelled_at` INT NULL DEFAULT NULL,
    `created_at` INT NOT NULL,
    `finished_at` INT NULL DEFAULT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `failed_jobs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `uuid` VARCHAR(255) NOT NULL,
    `connection` VARCHAR(255) NOT NULL,
    `queue` VARCHAR(255) NOT NULL,
    `payload` LONGTEXT NOT NULL,
    `exception` LONGTEXT NOT NULL,
    `failed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
    KEY `failed_jobs_connection_queue_failed_at_index` (`connection`, `queue`, `failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Spatie permission (S2 RBAC matrix; guard_name = 'web')
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `permissions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `guard_name` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `permissions_name_guard_name_unique` (`name`, `guard_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `roles` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `guard_name` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `roles_name_guard_name_unique` (`name`, `guard_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `model_has_permissions` (
    `permission_id` BIGINT UNSIGNED NOT NULL,
    `model_type` VARCHAR(255) NOT NULL,
    `model_id` BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (`permission_id`, `model_id`, `model_type`),
    KEY `model_has_permissions_model_id_model_type_index` (`model_id`, `model_type`),
    CONSTRAINT `model_has_permissions_permission_id_foreign`
        FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `model_has_roles` (
    `role_id` BIGINT UNSIGNED NOT NULL,
    `model_type` VARCHAR(255) NOT NULL,
    `model_id` BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (`role_id`, `model_id`, `model_type`),
    KEY `model_has_roles_model_id_model_type_index` (`model_id`, `model_type`),
    CONSTRAINT `model_has_roles_role_id_foreign`
        FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `role_has_permissions` (
    `permission_id` BIGINT UNSIGNED NOT NULL,
    `role_id` BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (`permission_id`, `role_id`),
    KEY `role_has_permissions_role_id_foreign` (`role_id`),
    CONSTRAINT `role_has_permissions_permission_id_foreign`
        FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
    CONSTRAINT `role_has_permissions_role_id_foreign`
        FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- audits (owen-it/laravel-auditing, append-only trail)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `audits` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_type` VARCHAR(255) NULL DEFAULT NULL,
    `user_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `event` VARCHAR(255) NOT NULL,
    `auditable_type` VARCHAR(255) NOT NULL,
    `auditable_id` BIGINT UNSIGNED NOT NULL,
    `old_values` TEXT NULL,
    `new_values` TEXT NULL,
    `url` TEXT NULL,
    `ip_address` VARCHAR(45) NULL DEFAULT NULL,
    `user_agent` VARCHAR(1023) NULL DEFAULT NULL,
    `tags` VARCHAR(255) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `audits_user_id_user_type_index` (`user_id`, `user_type`),
    KEY `audits_auditable_type_auditable_id_index` (`auditable_type`, `auditable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- categories / articles (news module)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL,
    `description` TEXT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `categories_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `articles` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `category_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `title` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL,
    `excerpt` TEXT NULL,
    `content` TEXT NOT NULL,
    `image_path` VARCHAR(255) NULL DEFAULT NULL,
    `status` VARCHAR(255) NOT NULL DEFAULT 'draft',
    `published_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `articles_slug_unique` (`slug`),
    KEY `articles_user_id_foreign` (`user_id`),
    KEY `articles_category_id_index` (`category_id`),
    KEY `articles_status_index` (`status`),
    KEY `articles_published_at_index` (`published_at`),
    CONSTRAINT `articles_user_id_foreign`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Advertising: zone (home hero only) + banners
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `banner_zones` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `key` VARCHAR(255) NOT NULL,
    `width` INT UNSIGNED NULL DEFAULT NULL,
    `height` INT UNSIGNED NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `banner_zones_key_unique` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `banners` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `banner_zone_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `title` VARCHAR(255) NOT NULL,
    `alt_text` VARCHAR(255) NULL DEFAULT NULL,
    `link_url` VARCHAR(2048) NULL DEFAULT NULL,
    `is_clickable` TINYINT(1) NOT NULL DEFAULT 0,
    `image_path` VARCHAR(255) NOT NULL,
    `weight` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `starts_at` TIMESTAMP NULL DEFAULT NULL,
    `ends_at` TIMESTAMP NULL DEFAULT NULL,
    `status` VARCHAR(255) NOT NULL DEFAULT 'draft',
    `clicks` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `banners_banner_zone_id_foreign` (`banner_zone_id`),
    KEY `banners_starts_at_index` (`starts_at`),
    KEY `banners_ends_at_index` (`ends_at`),
    KEY `banners_status_index` (`status`),
    CONSTRAINT `banners_banner_zone_id_foreign`
        FOREIGN KEY (`banner_zone_id`) REFERENCES `banner_zones` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- hero_sections (editable home hero, single row)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `hero_sections` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(200) NOT NULL,
    `lead` VARCHAR(500) NOT NULL,
    `primary_cta_label` VARCHAR(60) NOT NULL,
    `primary_cta_url` VARCHAR(2048) NOT NULL,
    `secondary_cta_label` VARCHAR(60) NOT NULL,
    `secondary_cta_url` VARCHAR(2048) NOT NULL,
    `background_image_path` VARCHAR(255) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- org_units (organizational chart, materialized path)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `org_units` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `parent_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `name` VARCHAR(255) NOT NULL,
    `qualified_id` VARCHAR(100) NULL DEFAULT NULL,
    `head_title` VARCHAR(150) NULL DEFAULT NULL,
    `head_name` VARCHAR(150) NULL DEFAULT NULL,
    `photo_path` VARCHAR(255) NULL DEFAULT NULL,
    `email` VARCHAR(254) NULL DEFAULT NULL,
    `phone` VARCHAR(30) NULL DEFAULT NULL,
    `order` INT UNSIGNED NOT NULL DEFAULT 0,
    `depth` INT UNSIGNED NOT NULL DEFAULT 0,
    `path` VARCHAR(255) NULL DEFAULT NULL,
    `published` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `org_units_parent_id_foreign` (`parent_id`),
    KEY `org_units_parent_id_order_index` (`parent_id`, `order`),
    KEY `org_units_path_index` (`path`),
    KEY `org_units_depth_index` (`depth`),
    CONSTRAINT `org_units_parent_id_foreign`
        FOREIGN KEY (`parent_id`) REFERENCES `org_units` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Institutional pages + legal corpus + transparency portal
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `about_pages` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `key` VARCHAR(50) NOT NULL,
    `title` VARCHAR(200) NOT NULL,
    `content` LONGTEXT NULL,
    `excerpt` VARCHAR(500) NULL DEFAULT NULL,
    `published` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `about_pages_key_unique` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `legal_documents` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(200) NOT NULL,
    `slug` VARCHAR(200) NOT NULL,
    `document_type` VARCHAR(20) NOT NULL,
    `summary` VARCHAR(1000) NULL DEFAULT NULL,
    `file_path` VARCHAR(255) NULL DEFAULT NULL,
    `published` TINYINT(1) NOT NULL DEFAULT 0,
    `published_at` DATE NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `legal_documents_slug_unique` (`slug`),
    KEY `legal_documents_published_document_type_index` (`published`, `document_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `transparency_items` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(200) NOT NULL,
    `slug` VARCHAR(200) NOT NULL,
    `description` LONGTEXT NULL,
    `document_path` VARCHAR(255) NULL DEFAULT NULL,
    `published` TINYINT(1) NOT NULL DEFAULT 0,
    `published_at` DATE NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `transparency_items_slug_unique` (`slug`),
    KEY `transparency_items_published_index` (`published`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- migrations bookkeeping
-- Laravel's own repository table. The rows are inserted at the end
-- of this file so `php artisan migrate --force` reports "Nothing to
-- migrate" after the import instead of recreating every table.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `migrations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `migration` VARCHAR(255) NOT NULL,
    `batch` INT NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Idempotent on re-import: the 19 names are removed first (only these),
-- so importing the file twice does not duplicate rows.
DELETE FROM `migrations` WHERE `migration` IN (
    '0001_01_01_000000_create_users_table',
    '0001_01_01_000001_create_cache_table',
    '0001_01_01_000002_create_jobs_table',
    '2026_11_29_040431_create_audits_table',
    '2026_11_29_040432_create_permission_tables',
    '2026_11_29_050000_add_two_factor_columns_to_users_table',
    '2026_11_30_000000_create_categories_table',
    '2026_11_30_000001_create_articles_table',
    '2026_12_01_000000_create_banner_zones_table',
    '2026_12_01_000001_create_banners_table',
    '2026_12_02_000000_create_org_units_table',
    '2026_12_03_000000_create_about_pages_table',
    '2026_12_03_000001_create_legal_documents_table',
    '2026_12_03_000002_create_transparency_items_table',
    '2026_12_04_000000_add_cta_label_to_banners_table',
    '2026_12_05_000000_add_image_path_to_articles_table',
    '2026_12_05_000000_create_production_queue_and_cache_tables',
    '2026_12_06_000000_drop_cta_label_from_banners_table',
    '2026_12_07_000000_drop_impressions_from_banners_table'
);

INSERT INTO `migrations` (`migration`, `batch`) VALUES
    ('0001_01_01_000000_create_users_table', 1),
    ('0001_01_01_000001_create_cache_table', 1),
    ('0001_01_01_000002_create_jobs_table', 1),
    ('2026_11_29_040431_create_audits_table', 1),
    ('2026_11_29_040432_create_permission_tables', 1),
    ('2026_11_29_050000_add_two_factor_columns_to_users_table', 1),
    ('2026_11_30_000000_create_categories_table', 1),
    ('2026_11_30_000001_create_articles_table', 1),
    ('2026_12_01_000000_create_banner_zones_table', 1),
    ('2026_12_01_000001_create_banners_table', 1),
    ('2026_12_02_000000_create_org_units_table', 1),
    ('2026_12_03_000000_create_about_pages_table', 1),
    ('2026_12_03_000001_create_legal_documents_table', 1),
    ('2026_12_03_000002_create_transparency_items_table', 1),
    ('2026_12_04_000000_add_cta_label_to_banners_table', 1),
    ('2026_12_05_000000_add_image_path_to_articles_table', 1),
    ('2026_12_05_000000_create_production_queue_and_cache_tables', 1),
    ('2026_12_06_000000_drop_cta_label_from_banners_table', 1),
    ('2026_12_07_000000_drop_impressions_from_banners_table', 1);
