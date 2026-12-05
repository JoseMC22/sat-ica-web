-- =============================================================
-- SAT Ica — 02_indexes.sql
-- Step 2 of 6. Optional performance indexes for the queries the
-- application actually runs. Every index that a Laravel migration
-- already declares (unique keys, single-column indexes, the
-- articles user/category/status/published_at indexes, the org tree
-- parent+order/path/depth indexes) lives in 01_schema.sql: this file
-- only adds compound indexes on top.
--
-- Idempotent: the tiny helper procedure below checks
-- information_schema.statistics first, so importing the file twice
-- (or after a partially failed import) does not raise
-- "Duplicate key name". The helper is dropped at the end, no
-- procedure is left behind.
--
-- Skip this file if you prefer to keep the database identical to the
-- migrations; nothing in the app requires these indexes.
-- =============================================================

SET NAMES utf8mb4;

DELIMITER //

DROP PROCEDURE IF EXISTS `satica_add_index` //
CREATE PROCEDURE `satica_add_index`(IN p_table VARCHAR(64), IN p_index VARCHAR(64), IN p_cols TEXT)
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

-- Public news listing: WHERE status = 'published' AND published_at <= NOW()
-- AND deleted_at IS NULL, ORDER BY published_at DESC, id ASC.
CALL satica_add_index('articles', 'idx_articles_publication', '`status`, `published_at`, `id`');

-- Banner rotation (BannerRotationService): banners of a zone that are
-- published now, heaviest first.
CALL satica_add_index('banners', 'idx_banners_rotation', '`banner_zone_id`, `status`, `weight`');

-- banners:expire: published/expired banners whose window already closed.
CALL satica_add_index('banners', 'idx_banners_expiry', '`status`, `ends_at`');

-- Audit panel: the latest events, filtered by user.
CALL satica_add_index('audits', 'idx_audits_user_created', '`user_id`, `created_at`');

-- Transparency portal: published items by date.
CALL satica_add_index('transparency_items', 'idx_transparency_publication', '`published`, `published_at`');

-- Legal corpus: published documents by date inside each type (the
-- (published, document_type) pair already exists in 01_schema.sql).
CALL satica_add_index('legal_documents', 'idx_legal_publication', '`published`, `published_at`');

DELIMITER ;

-- The helper is dropped once the indexes exist: nothing is left behind.
DROP PROCEDURE IF EXISTS `satica_add_index`;
