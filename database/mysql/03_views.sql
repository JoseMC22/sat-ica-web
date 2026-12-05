-- =============================================================
-- SAT Ica — 03_views.sql
-- Step 3 of 6. Optional read-side views that write the publication
-- contract of the site into the database, so a report, the DB admin
-- in phpMyAdmin or any future consumer sees exactly the rows the
-- public pages show: published, not scheduled in the future and not
-- soft-deleted.
--
-- The application itself does NOT read these views (it goes through
-- Eloquent with bound parameters); they are a convenience for
-- maintenance and reporting. Skip the file if you do not want them.
--
-- Safe to re-run: each view is dropped before it is created.
-- =============================================================

SET NAMES utf8mb4;

-- ------------------------------------------------------------
-- v_public_articles: the news feed contract.
-- ------------------------------------------------------------
DROP VIEW IF EXISTS `v_public_articles`;
CREATE VIEW `v_public_articles` AS
SELECT
    a.`id`,
    a.`slug`,
    a.`title`,
    a.`excerpt`,
    a.`image_path`,
    a.`published_at`,
    a.`category_id`,
    c.`name` AS `category_name`,
    c.`slug` AS `category_slug`,
    u.`name` AS `author_name`
FROM `articles` a
LEFT JOIN `categories` c ON c.`id` = a.`category_id`
LEFT JOIN `users` u ON u.`id` = a.`user_id`
WHERE a.`deleted_at` IS NULL
  AND a.`status` = 'published'
  AND a.`published_at` IS NOT NULL
  AND a.`published_at` <= NOW();

-- ------------------------------------------------------------
-- v_public_documents: normativa legal + portal de transparencia.
-- Both modules store the file as a path on the public disk, and both
-- gate publication with the `published` boolean; `published_at` is a
-- plain date and may be null (document announced, date not set yet).
-- ------------------------------------------------------------
DROP VIEW IF EXISTS `v_public_documents`;
CREATE VIEW `v_public_documents` AS
SELECT
    'legal' AS `source`,
    d.`id` AS `id`,
    d.`slug` AS `slug`,
    d.`title` AS `title`,
    d.`document_type` AS `kind`,
    d.`summary` AS `summary`,
    d.`file_path` AS `file_path`,
    d.`published_at` AS `published_at`
FROM `legal_documents` d
WHERE d.`deleted_at` IS NULL
  AND d.`published` = 1
  AND (d.`published_at` IS NULL OR d.`published_at` <= CURDATE())
UNION ALL
SELECT
    'transparency' AS `source`,
    t.`id` AS `id`,
    t.`slug` AS `slug`,
    t.`title` AS `title`,
    NULL AS `kind`,
    NULL AS `summary`,
    t.`document_path` AS `file_path`,
    t.`published_at` AS `published_at`
FROM `transparency_items` t
WHERE t.`deleted_at` IS NULL
  AND t.`published` = 1
  AND (t.`published_at` IS NULL OR t.`published_at` <= CURDATE());
