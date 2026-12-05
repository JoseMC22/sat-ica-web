-- =============================================================
-- SAT Ica — 00_create_database.sql
-- Step 0 of 6. Creates the empty database with the charset the
-- application needs: utf8mb4 (full Unicode, accents and emoji) and
-- utf8mb4_unicode_ci (correct Spanish ordering).
--
-- cPanel CAVEAT (read before running):
--   In cPanel the database is usually created through
--   "MySQL (r) Databases", which prefixes it with the account name
--   (for example cpuser_sat_ica) and creates the DB user with it.
--   In that case this step is SKIPPED: select the existing database
--   in phpMyAdmin and continue with 01_schema.sql.
--
-- The statement below has IF NOT EXISTS, so when the database already
-- exists MySQL only emits a warning ("database exists"), it does not
-- fail. If the cPanel account has no CREATE privilege at all, MySQL
-- answers "Access denied" — that is also expected: it only means the
-- database must be created from cPanel's UI, not from SQL.
--
-- Change the name below to the one you want (or to the cpuser_ name
-- cPanel already created) before importing. Do not add a USE
-- statement here: in phpMyAdmin you choose the database in the left
-- panel, and run.php connects with the DB_DATABASE of the .env.
-- =============================================================

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `sat_ica`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
