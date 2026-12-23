#!/usr/bin/env bash
# For an already initialized installation. Back up BEFORE pulling the release.
source "$(dirname "$0")/stack.sh"
[[ $GSSST_ENV != .env ]] || { echo 'Select the production environment file.' >&2; exit 2; }
dc config -q
# A mistyped project name must not silently initialize another deployment.
dc exec -T wordpress php -r 'require "wp-load.php"; exit(is_blog_installed() ? 0 : 1);'
# Routine theme updates keep the running services and their existing volumes.
# Image, Compose and schema changes require a separately reviewed maintenance step.
status=$(scripts/operations/migrate.sh status)
if grep -q ' pending$' <<< "$status"; then
    printf '%s\n' "$status" >&2
    echo 'Pending migration. Review with CIC before running migrate.sh apply.' >&2
    exit 1
fi
# Theme files are bind-mounted. Restart to discard any old PHP opcode cache.
dc restart wordpress
dc run --rm --no-deps -T wp-cli wp cache flush
scripts/operations/health-check.sh
