-- =============================================================
-- SAT Ica — 05_seed.sql
-- Step 5 of 6. The minimum rows the application needs to boot in
-- production. Nothing else: no news, no banners, no organizational
-- units, no institutional sample content.
--
-- Contents, in this order:
--   1. permissions  — the 27 permissions of
--                     database/seeders/RolesAndPermissionsSeeder.php
--   2. roles        — super-admin, admin, editor, author, publicidad
--   3. role_has_permissions — the exact matrix of that seeder
--   4. banner_zones — the single `home-hero` zone (1280x320) of
--                     database/seeders/BannerZonesSeeder.php
--   5. hero_sections — the editable hero of the home page, one row,
--                     of database/seeders/HeroSectionSeeder.php
--   6. categories   — the six editorial categories of the news module.
--                     The article form files each piece under one of them,
--                     and the select is empty without them.
--   7. users        — ONE placeholder super-admin
--                     >>> CHANGE THE PASSWORD ON FIRST LOGIN <<<
--
-- All guard_name values are 'web' (the only guard of the app).
-- Safe to re-run: roles/permissions use INSERT IGNORE on their
-- unique (name, guard_name) key, and the role matrix is rebuilt for
-- those five roles only (same effect as the seeder's
-- syncPermissions()).
--
-- The user is inserted with model_type = App\Models\User, written
-- here with CHAR(92) so the backslashes survive any SQL client.
-- =============================================================

SET NAMES utf8mb4;

-- ------------------------------------------------------------
-- 1. permissions (exact list of RolesAndPermissionsSeeder)
-- ------------------------------------------------------------
INSERT IGNORE INTO `permissions` (`name`, `guard_name`, `created_at`, `updated_at`) VALUES
    ('articles.view',        'web', NOW(), NOW()),
    ('articles.create',      'web', NOW(), NOW()),
    ('articles.edit',        'web', NOW(), NOW()),
    ('articles.delete',      'web', NOW(), NOW()),
    ('articles.publish',     'web', NOW(), NOW()),
    ('articles.own.edit',    'web', NOW(), NOW()),
    ('articles.own.delete',  'web', NOW(), NOW()),
    ('categories.manage',    'web', NOW(), NOW()),
    ('tags.manage',          'web', NOW(), NOW()),
    ('banners.view',         'web', NOW(), NOW()),
    ('banners.create',       'web', NOW(), NOW()),
    ('banners.edit',         'web', NOW(), NOW()),
    ('banners.delete',       'web', NOW(), NOW()),
    ('banners.track',        'web', NOW(), NOW()),
    ('zones.manage',         'web', NOW(), NOW()),
    ('orgchart.view',        'web', NOW(), NOW()),
    ('orgchart.manage',      'web', NOW(), NOW()),
    ('users.view',           'web', NOW(), NOW()),
    ('users.create',         'web', NOW(), NOW()),
    ('users.edit',           'web', NOW(), NOW()),
    ('users.delete',         'web', NOW(), NOW()),
    ('users.impersonate',    'web', NOW(), NOW()),
    ('roles.manage',         'web', NOW(), NOW()),
    ('permissions.manage',   'web', NOW(), NOW()),
    ('audit.view',           'web', NOW(), NOW()),
    ('settings.manage',      'web', NOW(), NOW()),
    ('backup.manage',        'web', NOW(), NOW());

-- ------------------------------------------------------------
-- 2. roles
-- ------------------------------------------------------------
INSERT IGNORE INTO `roles` (`name`, `guard_name`, `created_at`, `updated_at`) VALUES
    ('super-admin', 'web', NOW(), NOW()),
    ('admin',       'web', NOW(), NOW()),
    ('editor',      'web', NOW(), NOW()),
    ('author',      'web', NOW(), NOW()),
    ('publicidad',  'web', NOW(), NOW());

-- ------------------------------------------------------------
-- 3. role_has_permissions — rebuild the matrix of these five roles
-- ------------------------------------------------------------
DELETE `rp` FROM `role_has_permissions` `rp`
INNER JOIN `roles` `r` ON `r`.`id` = `rp`.`role_id`
WHERE `r`.`guard_name` = 'web'
  AND `r`.`name` IN ('super-admin', 'admin', 'editor', 'author', 'publicidad');

-- super-admin: every permission
INSERT IGNORE INTO `role_has_permissions` (`permission_id`, `role_id`)
SELECT `p`.`id`, `r`.`id`
FROM `permissions` `p`
CROSS JOIN `roles` `r`
WHERE `p`.`guard_name` = 'web'
  AND `r`.`name` = 'super-admin'
  AND `r`.`guard_name` = 'web';

-- admin: everything except users.impersonate, settings.manage, backup.manage
INSERT IGNORE INTO `role_has_permissions` (`permission_id`, `role_id`)
SELECT `p`.`id`, `r`.`id`
FROM `permissions` `p`
CROSS JOIN `roles` `r`
WHERE `p`.`guard_name` = 'web'
  AND `r`.`name` = 'admin'
  AND `r`.`guard_name` = 'web'
  AND `p`.`name` NOT IN ('users.impersonate', 'settings.manage', 'backup.manage');

-- editor: news + categories/tags + advertising + org chart (S2)
INSERT IGNORE INTO `role_has_permissions` (`permission_id`, `role_id`)
SELECT `p`.`id`, `r`.`id`
FROM `permissions` `p`
CROSS JOIN `roles` `r`
WHERE `p`.`guard_name` = 'web'
  AND `r`.`name` = 'editor'
  AND `r`.`guard_name` = 'web'
  AND `p`.`name` IN (
        'articles.view', 'articles.create', 'articles.edit',
        'articles.own.edit', 'articles.own.delete', 'articles.publish',
        'categories.manage', 'tags.manage',
        'banners.view', 'banners.create', 'banners.edit',
        'banners.delete', 'banners.track',
        'orgchart.view', 'orgchart.manage'
  );

-- author: own news only
INSERT IGNORE INTO `role_has_permissions` (`permission_id`, `role_id`)
SELECT `p`.`id`, `r`.`id`
FROM `permissions` `p`
CROSS JOIN `roles` `r`
WHERE `p`.`guard_name` = 'web'
  AND `r`.`name` = 'author'
  AND `r`.`guard_name` = 'web'
  AND `p`.`name` IN (
        'articles.view', 'articles.create',
        'articles.own.edit', 'articles.own.delete'
  );

-- publicidad: advertising only
INSERT IGNORE INTO `role_has_permissions` (`permission_id`, `role_id`)
SELECT `p`.`id`, `r`.`id`
FROM `permissions` `p`
CROSS JOIN `roles` `r`
WHERE `p`.`guard_name` = 'web'
  AND `r`.`name` = 'publicidad'
  AND `r`.`guard_name` = 'web'
  AND `p`.`name` IN (
        'banners.view', 'banners.create', 'banners.edit',
        'banners.delete', 'banners.track'
  );

-- ------------------------------------------------------------
-- 4. banner_zones — the only advertising space of the site
-- ------------------------------------------------------------
INSERT IGNORE INTO `banner_zones` (`name`, `key`, `width`, `height`, `created_at`, `updated_at`) VALUES
    ('Home · hero', 'home-hero', 1280, 320, NOW(), NOW());

-- ------------------------------------------------------------
-- 5. hero_sections — the editable home hero (a single row)
--
--    Same copy database/seeders/HeroSectionSeeder.php creates on a
--    fresh install. `INSERT ... WHERE NOT EXISTS` instead of
--    INSERT IGNORE because the row has no unique key: re-running the
--    file must never duplicate the hero, and must never overwrite
--    the texts the editorial team already wrote.
-- ------------------------------------------------------------
INSERT INTO `hero_sections`
    (`title`, `lead`, `primary_cta_label`, `primary_cta_url`,
     `secondary_cta_label`, `secondary_cta_url`, `background_image_path`,
     `created_at`, `updated_at`)
SELECT 'Administración tributaria transparente al servicio de Ica',
       'Información institucional, normativa, noticias y servicios del SAT Ica en un solo lugar, con contenido accesible para todas las personas.',
       'Conoce la institución', '/quienes-somos',
       'Últimas noticias', '#noticias', NULL,
       NOW(), NOW()
FROM (SELECT 1) AS `seed`
WHERE NOT EXISTS (SELECT 1 FROM `hero_sections`);

-- ------------------------------------------------------------
-- 6. placeholder super-admin
--
--   email:    admin@example.com
--   password: CambiarEstaClave123!   <<< CHANGE ME
--
-- Replace BOTH the email and the password before the site goes
-- public, or create the real account and delete this row. The hash
-- below is bcrypt (cost 12) of the placeholder password written in
-- the README; it is not a secret and it is the whole reason that
-- password must be changed.
-- ------------------------------------------------------------
INSERT IGNORE INTO `categories` (`name`, `slug`, `description`, `created_at`, `updated_at`) VALUES
    ('Noticias',      'noticias',      'Novedades y noticias institucionales del SAT Ica.',        NOW(), NOW()),
    ('Comunicados',   'comunicados',   'Comunicados oficiales y avisos a la ciudadanía.',           NOW(), NOW()),
    ('Normativa',     'normativa',     'Normas, resoluciones y disposiciones tributarias.',         NOW(), NOW()),
    ('Transparencia', 'transparencia', 'Información pública y rendición de cuentas.',               NOW(), NOW()),
    ('Eventos',       'eventos',       'Actividades, campañas y jornadas de la institución.',       NOW(), NOW()),
    ('Institucional', 'institucional', 'Información sobre la institución y su organización.',       NOW(), NOW());

INSERT IGNORE INTO `users`
    (`name`, `email`, `email_verified_at`, `password`, `created_at`, `updated_at`) VALUES
    ('Administrador SAT Ica', 'admin@example.com', NOW(),
     '$2y$12$dcD.YEjTssO4ZVZvGrmo7eqLRt1RJzzKBrn9TkBPSxpnjMOusnr.6',
     NOW(), NOW());

INSERT IGNORE INTO `model_has_roles` (`role_id`, `model_type`, `model_id`)
SELECT `r`.`id`,
       CONCAT('App', CHAR(92), 'Models', CHAR(92), 'User'),
       `u`.`id`
FROM `roles` `r`
CROSS JOIN `users` `u`
WHERE `r`.`name` = 'super-admin'
  AND `r`.`guard_name` = 'web'
  AND `u`.`email` = 'admin@example.com';
