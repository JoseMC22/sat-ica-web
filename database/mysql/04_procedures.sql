-- =============================================================
-- SAT Ica — 04_procedures.sql
-- Step 4 of 6. Stored procedures that are genuinely useful on this
-- deployment: exactly one, `sp_auth_touch`, a maintenance sweep.
--
-- WHY ONLY ONE
-- On shared cPanel hosting there is no Redis: sessions, cache,
-- cache locks and password reset tokens all live in MySQL. Expired
-- rows are only removed when the framework happens to touch them, so
-- the tables grow forever. This procedure is the housekeeping job;
-- run it from a cPanel cron (see README) or by hand in phpMyAdmin.
--
-- WHAT IS DELIBERATELY NOT HERE
-- * Banner expiry is NOT a procedure: the application owns that
--   lifecycle in `php artisan banners:expire` (status transitions go
--   through the model so the audit trail records who/when changed).
--   Duplicating it in SQL would bypass the audit trail.
-- * Click counting is NOT a procedure: BannerTrackingController
--   increments the single aggregate counter.
-- * There is no per-article view counter table or procedure: the app
--   does not measure article views and no table exists for it.
--
-- The procedure is optional: nothing in the application calls it.
-- It never reads or writes password hashes, and it takes no caller
-- input, so it cannot be used to address an arbitrary row.
-- =============================================================

SET NAMES utf8mb4;

DELIMITER //

DROP PROCEDURE IF EXISTS `sp_auth_touch` //
CREATE PROCEDURE `sp_auth_touch`()
BEGIN
    -- 7200 s = 120 min, the default SESSION_LIFETIME of this app.
    DECLARE v_session_ttl INT DEFAULT 7200;
    -- Reset tokens live 60 min (auth.passwords.users.expire); 2 h is a
    -- safe sweep margin above that.
    DECLARE v_token_ttl INT DEFAULT 7200;
    DECLARE v_now INT DEFAULT UNIX_TIMESTAMP();

    DELETE FROM `sessions`
    WHERE `last_activity` < (v_now - v_session_ttl);

    DELETE FROM `cache`
    WHERE `expiration` < v_now;

    DELETE FROM `cache_locks`
    WHERE `expiration` < v_now;

    DELETE FROM `password_reset_tokens`
    WHERE `created_at` IS NOT NULL
      AND `created_at` < (NOW() - INTERVAL v_token_ttl SECOND);
END //

DELIMITER ;

-- Run on demand (or from cron) with:
--   CALL sp_auth_touch();
