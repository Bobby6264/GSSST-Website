#!/bin/sh
set -eu
umask 077
dir=${1:?Provide a new absolute directory outside the repository}
case "$dir" in /*) ;; *) exit 2;; esac
case "$(realpath -m "$dir")/" in "$(cd "$(dirname "$0")/../.." && pwd -P)/"*) echo 'Use a path outside Git.' >&2; exit 2;; esac
mkdir -m 700 "$dir"
# The private parent gates host access. Individual mounts must be readable by UID 33.
for key in db_password db_root_password auth_key secure_auth_key logged_in_key nonce_key auth_salt secure_auth_salt logged_in_salt nonce_salt; do
    openssl rand -hex 48 > "$dir/$key"
    chmod 444 "$dir/$key"
done
