-- =============================================================
-- SAT Ica — 03_views.sql
-- Read-side views for the production MySQL database.
--
-- The public pages ALWAYS go through Laravel Eloquent (bound
-- parameters, whitelisted sort columns); these views formalize the
-- publication contract in the database itself so a reporting tool,
-- the DB admin or any future consumer sees the same rows the site
-- shows: only published, only non-future published_at, soft-deletes
-- excluded.
-- =============================================================

-- Public news feed: the one contract every public news page follows.
DROP VIEW IF EXISTS `v_public_articles`;
CREATE VIEW `v_public_articles` AS
SELECT
    a.`id`,
    a.`slug`,
    a.`title`,
    a.`excerpt`,
    a.`published_at`,
    a.`category_id`,
    c.`name`  AS `category_name`,
    c.`slug`  AS `category_slug`,
    u.`name`  AS `author_name`
FROM `articles` a
LEFT JOIN `categories` c ON c.`id` = a.`category_id`
LEFT JOIN `users` u      ON u.`id` = a.`user_id`
WHERE a.`deleted_at` IS NULL
  AND a.`status` = 'published'
  AND a.`published_at` IS NOT NULL
  AND a.`published_at` <= NOW();

-- Transparency/legal documents: the same contract.
DROP VIEW IF EXISTS `v_public_documents`;
CREATE VIEW `v_public_documents` AS
SELECT 'legal' AS `source`, `id`, `title`, `document_type` AS `kind`,
       `file_url`, `published_at`
FROM `legal_documents`
WHERE `status` = 'published' AND `published_at` <= NOW()
UNION ALL
SELECT 'transparency', `id`, `title`, NULL, `file_url`, `published_at`
FROM `transparency_items`
WHERE `status` = 'published' AND `published_at` <= NOW();
