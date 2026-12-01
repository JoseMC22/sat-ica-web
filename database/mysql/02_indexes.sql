-- =============================================================
-- SAT Ica — 02_indexes.sql
-- Production performance indexes for the cPanel MySQL database.
-- The Laravel migrations create the primary keys and the minimal
-- indexes the framework needs; this file adds the compound indexes
-- the public pages actually query on every request (news listing,
-- publication windows, admin listings) so the site stays fast on
-- shared hardware.
--
-- Idempotent: uses IF NOT EXISTS-style checks via procedure guards
-- below, so the bootstrap.sh script can be safely re-run.
-- =============================================================

DELIMITER //

DROP PROCEDURE IF EXISTS satica_add_index //
CREATE PROCEDURE satica_add_index(IN p_table VARCHAR(64), IN p_index VARCHAR(64), IN p_cols TEXT)
BEGIN
    DECLARE v_count INT DEFAULT 0;
    SELECT COUNT(*) INTO v_count
        FROM information_schema.statistics
        WHERE table_schema = DATABASE()
          AND table_name   = p_table
          AND index_name   = p_index;

    IF v_count = 0 THEN
        SET @ddl = CONCAT('ALTER TABLE `', p_table, '` ADD INDEX `', p_index, '` (', p_cols, ')');
        PREPARE stmt FROM @ddl;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END //

DELIMITER ;

-- News: public listing filters status + published_at window, sorts desc.
CALL satica_add_index('articles', 'idx_articles_publication', '`status`, `published_at` DESC, `id`');
CALL satica_add_index('articles', 'idx_articles_slug_status', '`slug`, `status`');
-- Admin listing: search title, sort created.
CALL satica_add_index('articles', 'idx_articles_title', '`title`(80)');

-- Banners: publication window + zone lookups.
CALL satica_add_index('banners', 'idx_banners_publication', '`status`, `published_at`');

-- Audit log: user lookup, most recent first.
CALL satica_add_index('audits', 'idx_audits_user_event', '`user_id`, `created_at` DESC');

-- Spatie permission: role lookups for canAccessPanel().
CALL satica_add_index('model_has_roles', 'idx_model_has_roles_model', '`model_type`, `model_id`');

-- Cache/session GC helpers (INSERT/DELETE by expiry).
CALL satica_add_index('cache', 'idx_cache_expiration', '`expiration`');
CALL satica_add_index('sessions', 'idx_sessions_last_activity', '`last_activity`');

DROP PROCEDURE IF EXISTS satica_add_index //
