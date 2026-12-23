# GSSST website handover to CIC

**Purpose** — Publish the G. S. Sanyal School of Telecommunication website. The department manages content. CIC manages the server, network, backups and availability. Name an owner for application updates before launch.

## What CIC receives

| Item | Location or action |
|---|---|
| Source | [GitHub repository](https://github.com/Bobby6264/GSSST-Website). Use the [karan release branch](https://github.com/Bobby6264/GSSST-Website/tree/karan) for this handover. Record the approved commit. If production requires main, wait for the approved merge. |
| Installation | [Server setup commands](SERVER-SETUP.md) and [standalone production Compose](../docker-compose.prod.yml) |
| Site content | Private snapshot folder containing SQL, uploads, plugins, source URL, release information and checksums. Transfer separately. |
| Secrets | Generate on the server. Keep a separate encrypted recovery copy under CIC control. |
| Gateway | [Nginx example](../docker/nginx/gssst.conf.example) |
| Operations | [Health checks, backups, restore and migrations](../scripts/operations/) |

The 23 December 2026 snapshot `20261223T065829Z-dxsmk0b3` came from a local working tree with changes beyond commit `7f96172`. The snapshot does not contain the theme. Verify that the approved GitHub release includes the new files before deploying. If content has changed, use the latest department-approved export.

## Decisions before launch

| CIC to confirm | Proposed arrangement |
|---|---|
| Host and storage | Linux with Docker Compose v2. Start with 4 vCPU, 8 GB RAM and 80 GB SSD, then size from measured usage. Keep backup storage separate. |
| Hostname | Assign the institutional hostname and a certificate with monitored renewal. |
| Routing | DNS points to CIC's gateway or server address. The SSH address alone does not determine the public DNS record. |
| Network | Allow public HTTPS on 443 and HTTP redirect on 80. Restrict SSH to approved administrators. Keep 8000, MySQL 3306 and Redis 6379 private. |
| Email | Supply approved SMTP host, port, encryption and sender credentials. Allow the required outbound connection. |
| Maintenance | Confirm patch owner, service monitoring, backup retention, recovery targets and emergency contact. |

The tested stack uses WordPress 7.2, PHP 8.3.38, MySQL 8.0.46, Redis 8.10.1, WP-CLI 2.12.0, Redis Object Cache 2.8.0 and User Role Editor 4.66.2. Review support and security patches before launch. Pinning controls the installed version. It does not keep it patched.

## Connect the website

For a proxy on the same host, the request path is **visitor → HTTPS gateway → 127.0.0.1:8000 → WordPress container port 80**. MySQL and Redis stay on Docker's internal network.

1. Keep the gateway closed during the first restore. Follow the [server guide](SERVER-SETUP.md). Use the final hostname in `SITE_URL` with `https://` and set `TLS_PROXY=1`.
2. On a host using Nginx's `conf.d` directory, copy the example to a new site file. Check for existing sites before copying. Replace every `gssst.example.org` and both certificate paths. Match the upstream port to `APP_PORT`.

```bash
sudo cp -n docker/nginx/gssst.conf.example /etc/nginx/conf.d/gssst.conf
sudoedit /etc/nginx/conf.d/gssst.conf
sudo nginx -t && sudo systemctl reload nginx
```

3. For a separate gateway, use the application server's private interface instead of loopback. Restrict that published port to the gateway in the network firewall. Terminate TLS there, preserve the approved Host and overwrite forwarded headers. Never publish the Docker container IP in DNS.
4. Check HTTPS and run the following from the release checkout after opening the route.

```bash
export GSSST_ENV="$PWD/.env.production"
scripts/operations/health-check.sh --public
```

The check returns a nonzero exit code on failure. It tests the database, Redis, WordPress, uploads, hero images, review schema, migrations, key pages and public HTTPS. Monitor HTTPS from outside the server as well. Keep query strings containing reset links out of gateway access logs and restrict error-log access.

## Content acceptance

The isolated rehearsal restored the 23 December snapshot to empty volumes. It matched 10 accounts, 9 faculty, 22 published pages, 78 public projects, 142 current and former student entries, 30 media attachments and all 148 uploaded files. Academic Review contained zero submissions. These figures describe that snapshot only.

- Have the department check the homepage, faculty profiles, both hero images, PDFs and public Statistics page.
- Verify a faculty member can add an activity and edit only their own entries. Confirm faculty can export reports. Administrators can open Academic Review, create entries for a selected faculty owner, edit any activity and export all reports. Anonymous visitors must have no access. Use a test environment for sample entries.
- Re-enter SMTP credentials if salts changed. Test email verification and password reset with an authorized mailbox. Rotate development credentials, issue individual administrator accounts and remove temporary access after acceptance.
- Record the domain, release ID, snapshot ID, backup location, rollback owner, acceptance date and approver. Never record passwords in this guide.

## How future changes reach the site

| Change | Delivery |
|---|---|
| News, images, faculty profiles and other everyday edits | Edit the live WordPress dashboard. They survive subsequent code releases. |
| Code or layout | Back up, pull the approved release commit and run `scripts/operations/apply-release.sh` with the production environment selected. |
| Required database or content change | The developer adds a numbered step to [the migration registry](../scripts/operations/migrate.php). Test it twice on a restored copy. The release script applies it once and records completion. |
| Bulk data created on a laptop | Reconcile changes with the department. Use a reviewed, targeted import with stable identifiers, media mapping and conflict checks. Never automatically replace the live database. |

A migration should check the existing value before changing it, preserve newer live edits, and fail clearly on a conflict. Never copy live credentials, private submissions or database dumps into Git. **Git pull alone cannot transfer WordPress content.**

## Backups and rollback

1. Store the database and uploads on persistent volumes. Install the supplied [service](../scripts/operations/gssst-backup.service) and [timer](../scripts/operations/gssst-backup.timer) after adapting the checkout, environment and storage paths. Use a protected, CIC-controlled checkout and service account. Avoid running a user-writable checkout as root.
2. Test a manual backup and restore first. The timer runs at 02:00 server time when enabled. Monitor failures, free space and backup age. Encrypt and copy snapshots off-host. Apply approved retention and test restoration monthly.
3. One database container is a single point of failure. Daily snapshots alone can lose nearly a day of changes. Arrange independent MySQL binary-log archiving and managed failover if shorter recovery targets are required.
4. Before each release record the working commit and snapshot. If a check fails, stop traffic and preserve the current state. If the schema is compatible, redeploy the previous tested release. Otherwise restore into a new isolated project and reconcile any newer edits before switching traffic. Never run `docker compose down -v` on the live project.
