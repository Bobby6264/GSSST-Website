#!/usr/bin/env bash
source "$(dirname "$0")/stack.sh"
dest=${1:?Provide an absolute backup directory}
[[ $dest == /* ]] || exit 2
private_path "$dest"
mkdir -p "$dest"
exec 9>"$dest/.backup.lock"
flock -n 9 || { echo 'Backup already running.' >&2; exit 1; }
tmp=$(mktemp -d "$dest/.incomplete-XXXXXXXX")
trap 'echo "Backup failed. Inspect $tmp" >&2' ERR
dc exec -T wordpress php -r 'require "wp-load.php"; if (!is_blog_installed()) exit(1); echo home_url();' > "$tmp/origin"
dbtool mysqldump --single-transaction --quick --no-tablespaces --set-gtid-purged=OFF --hex-blob | gzip > "$tmp/wordpress.sql.gz"
dc exec -T --user www-data wordpress sh -ec 'cd wp-content; mkdir -p uploads; tar -czf - uploads plugins' > "$tmp/content.tar.gz"
gzip -t "$tmp/wordpress.sql.gz"
tar -tzf "$tmp/content.tar.gz" >/dev/null
git rev-parse HEAD > "$tmp/release"
dc exec -T wordpress php -r 'require "wp-includes/version.php";echo "WordPress $wp_version PHP ".PHP_VERSION.PHP_EOL;' >> "$tmp/release"
git diff --quiet HEAD || echo "Local modifications present" >> "$tmp/release"
dc config --images >> "$tmp/release"
(cd "$tmp" && sha256sum wordpress.sql.gz content.tar.gz origin release > SHA256SUMS)
final="$dest/$(date -u +%Y%m%dT%H%M%SZ)-${tmp##*-}"
mv -T "$tmp" "$final"
echo "$final"
