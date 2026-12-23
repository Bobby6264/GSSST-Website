#!/usr/bin/env bash
# Shared environment for non-interactive maintenance. Explicitly choose a stack.
set -euo pipefail
umask 077
root=$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd -P)
cd "$root"
case "${GSSST_ENV:?Set GSSST_ENV to .env for local or the production environment file}" in
    .env) compose=(docker compose --env-file .env -f docker-compose.yml) ;;
    *) compose=(docker compose --env-file "$GSSST_ENV" -f docker-compose.prod.yml) ;;
esac
dc() { "${compose[@]}" "$@"; }
# Use the credentials already available inside the database service.
dbtool() {
    dc exec -T db sh -ec '
        if [ -n "${MYSQL_PASSWORD_FILE:-}" ]; then
            MYSQL_PASSWORD=$(cat "$MYSQL_PASSWORD_FILE")
        fi
        export MYSQL_PWD="$MYSQL_PASSWORD"
        tool=$1; shift
        exec "$tool" -u "$MYSQL_USER" "$@" "$MYSQL_DATABASE"
    ' sh "$@"
}
private_path() {
    case "$(realpath -m "$1")/" in "$root/"*) echo 'Keep backups outside the checkout.' >&2; exit 2;; esac
}
