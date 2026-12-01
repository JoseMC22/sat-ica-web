#!/bin/bash
# =============================================================
# SAT Ica — cPanel MySQL production bootstrap (run ONCE)
# -------------------------------------------------------------
#   1. Canonical schema:      php artisan migrate --force
#   2. MySQL extras:          indexes, views, procedures (via run.php)
#   3. Roles & permissions:   RolesAndPermissionsSeeder
#   4. First admin account:   AdminUserSeeder (bcrypt, from env)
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

echo "==> [1/4] Canonical schema (Laravel migrations)"
php artisan migrate --force

echo "==> [2/4] MySQL extras (indexes / views / procedures)"
php scripts/deploy/sql/run.php \
    database/mysql/02_indexes.sql \
    database/mysql/03_views.sql \
    database/mysql/04_procedures.sql

echo "==> [3/4] Roles & permissions matrix"
php artisan db:seed --class=Database\Seeders\RolesAndPermissionsSeeder --force

echo "==> [4/4] Admin account (bcrypt)"
php artisan db:seed --class=Database\Seeders\Deploy\AdminUserSeeder --force

echo "==> Bootstrap done. Continue with DEPLOY.md, then log in at /admin."
