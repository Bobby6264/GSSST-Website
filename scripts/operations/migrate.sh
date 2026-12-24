#!/usr/bin/env bash
source "$(dirname "$0")/stack.sh"
case "${1:-status}" in status|apply) ;; *) echo 'Use status or apply.' >&2; exit 2;; esac
dc run --rm --no-deps -T -v "$root/scripts:/opt/gssst:ro" wp-cli php /opt/gssst/operations/migrate.php "${1:-status}"
