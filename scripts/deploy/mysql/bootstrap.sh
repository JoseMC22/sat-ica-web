#!/bin/bash
# =============================================================
# SAT Ica — cPanel MySQL production bootstrap (run ONCE)
# -------------------------------------------------------------
#   1. Canonical schema:      php artisan migrate --force
#                             (the schema AND the roles/permissions matrix:
#                             the project ships no seeders and no seed data)
#   2. MySQL extras:          indexes, views, procedures (via run.php)
#   3. First admin account:   php artisan admin:create (bcrypt, from env)
#
# No content is created here: no institutional pages, no advertising zone, no
# hero row and no categories. An editor creates those from the panel.
#
# Usage (cPanel Terminal / SSH):
#   chmod +x scripts/deploy/mysql/bootstrap.sh
#   ADMIN_EMAIL=tu.correo@sat-ica.gob.pe \
#   ADMIN_PASSWORD='UnaClaveLarga12+' \
#   ADMIN_ROLE=admin \
#   ./scripts/deploy/mysql/bootstrap.sh
#
# Requirements: the .env of the deployment must already point to the
# cPanel MySQL (DB_CONNECTION=mysql + DB name/user/pass of cPanel).
# Secrets stay in the shell environment — never in git.
# =============================================================
set -euo pipefail

cd "$(dirname "$0")/../../.."   # project root

echo "==> [1/3] Canonical schema and RBAC matrix (Laravel migrations)"
php artisan migrate --force

echo "==> [2/3] MySQL extras (indexes / views / procedures)"
php scripts/deploy/sql/run.php \
    database/mysql/02_indexes.sql \
    database/mysql/03_views.sql \
    database/mysql/04_procedures.sql

echo "==> [3/3] Admin account (bcrypt, from ADMIN_* environment)"
php artisan admin:create

echo "==> Bootstrap done. Continue with DEPLOY.md, then log in at /admin."
