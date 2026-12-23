#!/usr/bin/env bash
source "$(dirname "$0")/stack.sh"
src=${1:?Provide an absolute trusted snapshot directory}
[[ $src == /* && ${2:-} == --empty-target ]] || { echo 'Use an absolute path and --empty-target.' >&2; exit 2; }
private_path "$src"
(cd "$src" && sha256sum wordpress.sql.gz content.tar.gz origin release | cmp - SHA256SUMS)
gzip -t "$src/wordpress.sql.gz"
old=$(cat "$src/origin")
[[ "$old" =~ ^https?://[^[:space:]]+$ ]] || exit 1
new=$(dc exec -T wordpress printenv SITE_URL)
[[ "$new" =~ ^https?://[^[:space:]]+$ ]] || exit 1
source_version=$(awk '/^WordPress /{print $2}' "$src/release")
dc exec -T wordpress php -r 'require "wp-includes/version.php"; exit(version_compare($wp_version, $argv[1], ">=") ? 0 : 1);' "$source_version" ||
    { echo 'Target WordPress is older than the snapshot.' >&2; exit 1; }
python3 - "$src/content.tar.gz" <<'PY'
import pathlib, sys, tarfile
with tarfile.open(sys.argv[1], 'r:gz') as archive:
    for entry in archive:
        path = pathlib.PurePosixPath(entry.name)
        if not path.parts or path.parts[0] not in ('plugins','uploads') or '..' in path.parts or not (entry.isfile() or entry.isdir()):
            raise SystemExit('Unsupported archive entry: ' + entry.name)
PY
# Refuse in-place imports, including a second invocation against the same target.
[[ $(dbtool mysql -Nse 'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE()') == 0 ]] ||
    { echo 'Refusing to replace an existing database.' >&2; exit 1; }
dc exec -T wordpress sh -ec '
    cd wp-content
    test -f ../wp-config.php
    test ! -e object-cache.php
    test ! -d uploads || test -z "$(ls -A uploads)"
    test -z "$(find plugins -mindepth 1 -maxdepth 1 ! -name index.php ! -name hello.php ! -name akismet -print -quit)"
' || { echo 'Restore needs a new WordPress volume.' >&2; exit 1; }
dc exec -T --user www-data wordpress tar --no-same-owner -xzf - -C wp-content < "$src/content.tar.gz"
gzip -dc "$src/wordpress.sql.gz" | dbtool mysql
dc run --rm --no-deps -T wp-cli wp core is-installed
dc run --rm --no-deps -T wp-cli wp core update-db
if [[ "$old" != "$new" ]]; then
    dc run --rm --no-deps -T wp-cli wp search-replace "$old" "$new" --all-tables-with-prefix --skip-columns=guid --precise
fi
dc run --rm --no-deps -T wp-cli </dev/null
dc run --rm --no-deps -T wp-cli wp cache flush
echo "Restored to $new. Run migrations and verify before admitting traffic."
