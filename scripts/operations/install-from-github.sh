#!/usr/bin/env bash
# Explicit first import only. No update or container startup hook calls this script.
set +x
export GSSST_ENV="${GSSST_ENV:-.env.production}"
source "$(dirname "$0")/stack.sh"
[[ $GSSST_ENV != .env && -f $GSSST_ENV ]] || { echo 'Prepare the production env file first.' >&2; exit 2; }
dc config -q
sha256sum -c backups/SHA256SUMS
tmp=$(mktemp -d /tmp/gssst-import.XXXXXXXX)
trap 'rm -rf -- "$tmp"' EXIT
mkdir -m 700 "$tmp/gnupg" "$tmp/snapshot"
echo 'First installation only. Keep the site closed until all checks pass.'
read -rsp 'Enter the backup unlock code: ' passphrase
printf '\n'
gpg --homedir "$tmp/gnupg" --batch --no-symkey-cache --pinentry-mode loopback \
    --passphrase-fd 3 --output "$tmp/archive.tar" --decrypt backups/initial-site.tar.gpg 3<<<"$passphrase"
unset passphrase
python3 - "$tmp" <<'PY'
import pathlib, shutil, sys, tarfile
root = pathlib.Path(sys.argv[1])
expected = {'SHA256SUMS', 'release', 'origin', 'wordpress.sql.gz', 'content.tar.gz'}
with tarfile.open(root / 'archive.tar', 'r:') as archive:
    for item in archive:
        if not item.isfile() or item.name not in expected:
            raise SystemExit('Unexpected backup member')
        expected.remove(item.name)
        with archive.extractfile(item) as src, (root / 'snapshot' / item.name).open('xb') as dst:
            shutil.copyfileobj(src, dst)
if expected:
    raise SystemExit('Incomplete backup')
PY
(cd "$tmp/snapshot" && sha256sum -c SHA256SUMS)
dc up -d --wait --wait-timeout 180 db redis
[[ $(dbtool mysql -Nse 'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE()') == 0 ]] ||
    { echo 'Existing database detected. Stop here. Use apply-release.sh for code updates.' >&2; exit 1; }
dc up -d wordpress
dc exec -T wordpress sh -ec '
    for i in $(seq 1 90); do
        if test -s wp-config.php; then exit 0; fi
        sleep 1
    done
    echo "WordPress files did not initialize" >&2
    exit 1
'
scripts/operations/restore.sh "$tmp/snapshot" --empty-target
scripts/operations/migrate.sh apply
scripts/operations/health-check.sh
