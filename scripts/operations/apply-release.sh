#!/usr/bin/env bash
# For an already initialized installation. Back up BEFORE pulling the release.
source "$(dirname "$0")/stack.sh"
[[ $GSSST_ENV != .env ]] || { echo 'Select the production environment file.' >&2; exit 2; }
dc config -q
# A mistyped project name must not silently initialize another deployment.
dc exec -T wordpress php -r 'require "wp-load.php"; exit(is_blog_installed() ? 0 : 1);'
dc up -d db redis wordpress
# Theme files are bind-mounted. Restart to discard any old PHP opcode cache.
dc restart wordpress
dc run --rm --no-deps -T wp-cli wp cache flush
scripts/operations/migrate.sh apply
scripts/operations/health-check.sh
