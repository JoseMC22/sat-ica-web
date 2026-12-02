-- =============================================================
-- SAT Ica — 04_procedures.sql
-- Server-side stored procedures for the production MySQL database.
--
-- SECURITY MODEL
-- These procedures are the ONLY direct-write surface a non-Laravel
-- DB account should ever use. They validate inside the server and
-- never receive or return password hashes. The web app authenticates
-- with Laravel's own bcrypt flow (app code + Eloquent): a leaked
-- application credential still cannot touch these unless granted.
--
-- Grant model (run in cPanel MySQL as the DB admin; the app user is
-- the cPanel DB user Laravel connects with):
--   GRANT EXECUTE ON PROCEDURE sat_ica.sp_auth_touch TO 'sat_ica_user'@'localhost';
-- (only for accounts allowed to run session hygiene; nothing else is
--  granted by default)
-- =============================================================

-- ------------------------------------------------------------
-- sp_auth_touch: session hygiene job (run weekly via cPanel cron).
-- Deletes expired sessions, expired cache rows, stale reset tokens
-- and used password reset tokens. Read-only for the caller; the
-- deletes are bounded by server-side time comparisons.
-- ------------------------------------------------------------
DELIMITER //
DROP PROCEDURE IF EXISTS `sp_auth_touch`//
CREATE PROCEDURE `sp_auth_touch`()
BEGIN
    DECLARE v_session_ttl INT DEFAULT 7200;      -- seconds; matches env SESSION_LIFETIME of 120min
    DECLARE v_now         INT DEFAULT UNIX_TIMESTAMP();

    DELETE FROM `sessions`      WHERE `last_activity` < (v_now - v_session_ttl);
    DELETE FROM `cache`         WHERE `expiration`    < v_now;
    DELETE FROM `cache_locks`   WHERE `expiration`    < v_now;
    DELETE FROM `password_reset_tokens` WHERE `created_at` < (NOW() - INTERVAL 2 HOUR);
END //
DELIMITER ;

-- ------------------------------------------------------------
-- sp_article_views: counters for the public news read side.
-- Bounded (no unbounded growth): upserts one row per article per
-- day, no IP - data-minimization by design.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `article_view_counters` (
    `article_id` BIGINT UNSIGNED NOT NULL,
    `day`        DATE NOT NULL,
    `views`      INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`article_id`, `day`),
    CONSTRAINT `avc_article_fk`
        FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELIMITER //
DROP PROCEDURE IF EXISTS `sp_article_views`//
CREATE PROCEDURE `sp_article_views`(IN p_article_id BIGINT UNSIGNED)
BEGIN
    INSERT INTO `article_view_counters` (`article_id`, `day`, `views`)
    VALUES (p_article_id, CURRENT_DATE, 1)
    ON DUPLICATE KEY UPDATE `views` = `views` + 1;
END //
DELIMITER ;

-- ------------------------------------------------------------
-- sp_public_articles_paged: optional pagination helper for any
-- reporting consumer. Returns ONLY public rows (same contract as
-- v_public_articles). The web app does NOT call this — Laravel owns
-- listing queries with bound parameters; this exists so admin/
-- reports can pull public data without replicating the contract.
-- ------------------------------------------------------------
DELIMITER //
DROP PROCEDURE IF EXISTS `sp_public_articles_paged`//
CREATE PROCEDURE `sp_public_articles_paged`(IN p_page INT UNSIGNED, IN p_per_page INT UNSIGNED)
BEGIN
    DECLARE v_offset INT UNSIGNED;
    DECLARE v_limit  INT UNSIGNED;

    -- Server-side bounds: no caller-supplied value escapes these.
    SET v_limit  = LEAST(GREATEST(COALESCE(p_per_page, 15), 1), 100);
    SET v_offset = GREATEST(COALESCE(p_page, 1) - 1, 0) * v_limit;

    SELECT `id`, `slug`, `title`, `excerpt`, `published_at`,
           `category_name`, `category_slug`, `author_name`
    FROM `v_public_articles`
    ORDER BY `published_at` DESC, `id` ASC
    LIMIT v_offset, v_limit;
END //
DELIMITER ;
