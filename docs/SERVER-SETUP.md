# GSSST server setup

Use Bash. Run the blocks in order. Stop if a command fails. The first installation copies the approved WordPress site. Later updates preserve the server's content. For an existing installation, go straight to [later releases](#later-releases).

## Before logging in

- This handover uses **karan**. Ask the developer for the approved commit ID. If CIC requires **main**, wait until this release has been merged there and use `main` instead of `karan` in the Git commands. The SSH username stays the same.
- Ask CIC for the final hostname, a private backup location and the proxy plan. The commands below assume Nginx runs on this server. Keep public access closed until testing is complete.
- Arrange access to GitHub and Docker. Use a verified SSH host key. Enter the SSH password only at the prompt, or use your assigned SSH key. Change any password previously shared in chat.
- The current backup folder is `20261223T065829Z-dxsmk0b3`. Confirm it is still the approved copy. If content changed, freeze edits and run `GSSST_ENV=.env scripts/operations/backup.sh /absolute/private/backup-directory` on the approved source. Use the new folder name throughout.

## 1. Transfer the backup once

From the **developer laptop** on the campus network or approved VPN, run the following. Use CIC's secure transfer service instead if the host is reachable only on campus. Transfer the whole folder, including the checksum file. Do not send the database through GitHub.

```bash
ssh karan@10.171.9.121 'install -d -m 700 "$HOME/gssst-incoming"'
read -rp "Full path to the approved snapshot folder: " snapshot
scp -r "$snapshot" karan@10.171.9.121:gssst-incoming/
```

## 2. Log in and get the release

```bash
ssh karan@10.171.9.121
```

Run the rest **on the server**. If you are already in the website folder, skip `cd`. The folder name below is an example. Use `ls` to find the actual checkout.

```bash
cd "$HOME/GSSST-Website"
git remote get-url origin
git status --short
```

Confirm the repository is `Bobby6264/GSSST-Website`. If Git lists local changes, stop and ask the maintainer to preserve them. Use a clean checkout for the first installation.

```bash
git fetch origin karan
git switch karan
git pull --ff-only origin karan
git rev-parse HEAD
git rev-parse origin/karan
test -x scripts/operations/health-check.sh
docker compose version
docker compose ls
docker volume ls
```

Both Git IDs must match the approved release. If the scripts are missing, check the release branch with the developer. If you find an existing site or volumes, identify their owner before proceeding. Never remove them to make a restore work.

## 3. Configure a new installation once

Use a unique project name. Leave existing secrets and env files alone. The default directories below are private to the account running Docker. Arrange a separate encrypted copy of secrets with CIC.

```bash
umask 077
cp -n .env.production.example .env.production
chmod 600 .env.production
scripts/operations/init-secrets.sh "$HOME/gssst-secrets"
echo "$HOME/gssst-secrets"
nano .env.production
```

Set these values in the editor.

| Setting | What to enter |
|---|---|
| COMPOSE_PROJECT_NAME | `gssst-prod` for a new site. Keep this unchanged on later releases. |
| SECRET_DIR | Paste the full path printed above, without a dollar sign or tilde. |
| SITE_URL | The approved HTTPS address without a trailing slash, for example `https://gssst.example.org`. Replace the example. |
| TLS_PROXY | `1` when CIC terminates HTTPS. |
| APP_BIND and APP_PORT | `127.0.0.1` and `8000` for a proxy on this host. |
| MYSQL_DATABASE and MYSQL_USER | Keep the template values for the new database. |
| WP_ADMIN_USER and WP_ADMIN_EMAIL | Leave blank. The backup supplies the WordPress accounts. |

Save with Ctrl+O, Enter, Ctrl+X. For an HTTP-only rehearsal use a different project, secrets directory and port, e.g. `SITE_URL=http://127.0.0.1:18000`, `APP_PORT=18000` and `TLS_PROXY=0`. Do not expose that test port publicly.

## 4. Verify the backup and start empty services

```bash
export GSSST_ENV="$PWD/.env.production"
prod=(docker compose --env-file "$GSSST_ENV" -f docker-compose.prod.yml)
snapshot="$HOME/gssst-incoming/20261223T065829Z-dxsmk0b3"
(cd "$snapshot" && sha256sum -c SHA256SUMS)
"${prod[@]}" config -q
"${prod[@]}" up -d db redis wordpress
"${prod[@]}" ps
"${prod[@]}" exec -T wordpress sh -ec 'until [ -s wp-config.php ]; do sleep 1; done'
```

All four checksum lines must say OK. If startup stalls, inspect `"${prod[@]}" logs --tail=40 db wordpress` privately. Keep the browser installer closed. Do not run the default development Compose command here.

## 5. Restore once and test

```bash
scripts/operations/restore.sh "$snapshot" --empty-target
scripts/operations/migrate.sh status
scripts/operations/migrate.sh apply
scripts/operations/health-check.sh
```

The restore imports MySQL, media and plugins, changes old URLs and activates the cache. Expect “Deployment checks passed”. If the target contains data, the restore stops. Do not force it. After a partial restore, investigate and retry in a new isolated project with empty volumes.

Ask CIC to connect the gateway using the [handover guide](CIC-HANDOVER.md). Once DNS and HTTPS are working, run the following.

```bash
scripts/operations/health-check.sh --public
```

Sign in with the approved WordPress **email**. Administrators can open **Academic Review** in the sidebar to add entries for faculty, edit any activity and export reports. Test a faculty account, both homepage images, PDFs, statistics, review filters and Excel export. Configure institutional SMTP again and test password recovery using a controlled account. Have the department verify the content before opening public access.

## Later releases

Use these commands from the existing clean production checkout on `karan`. Arrange a maintenance window first because theme files change as soon as Git updates them. Back up **before** pulling. Keep CIC's gateway in maintenance mode until verification passes.

```bash
export GSSST_ENV="$PWD/.env.production"
git status --short --branch
git rev-parse HEAD
git fetch origin karan
git log --oneline HEAD..origin/karan
```

Record the previous commit. Confirm a clean release branch and the approved incoming commit. For routine theme and content migrations, run each line separately.

```bash
scripts/operations/backup.sh "$HOME/gssst-backups"
git pull --ff-only origin karan
git rev-parse HEAD
scripts/operations/apply-release.sh
```

Confirm the pulled ID before running the release script. Reopen the gateway, then run `scripts/operations/health-check.sh --public`. Core, plugin or database-engine upgrades require a separately tested upgrade plan. If any check fails, keep the old service available and contact CIC.

**What happens to database changes?** A Git pull brings code only. The release script applies registered database changes once and checks the result. For news, profiles, uploads and other everyday edits, use the live WordPress dashboard. For a one-time change developed locally, the developer must include an approved migration in the release. Never restore a laptop database over the live site after each pull.
