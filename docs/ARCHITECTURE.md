# Architecture

## Product shape

```
Site A plugin ─┐
Site B plugin ─┼─► Portal (phase 2): one dashboard, all sites, one queue
Site C plugin ─┘        │ approve fix
                        ▼ signed command
                   plugin applies locally, snapshots, reports result
```

- **Plugin decides nothing alone, portal touches nothing directly.** Fixes are approved by a human (wp-admin in v0.1, portal later), applied by the plugin on the site, with a local before/after snapshot and rollback.
- **No site credentials in the portal.** Auth is a per-site key generated on the site, shown once, stored as SHA-256 hash on the site. Rotating the key revokes the portal instantly.
- **Standalone first.** The plugin is fully useful with no portal and no account. Portal is an amplifier, not a dependency — if the portal is down, sites keep working.

## v0.1 components

| File | Job |
|---|---|
| `class-wpfq-db.php` | Custom tables (items/log/redirects), settings. MySQL 5.7 / MariaDB 10.4 safe SQL. Queue state never in transients. |
| `class-wpfq-scanner.php` | Batched resumable scan: collect → external check → orphans → suggestions. UI-driven batches; cron optional. |
| `class-wpfq-fixes.php` | Apply/rollback. Hash-checked rollback, Elementor detection, cache purge hooks. |
| `class-wpfq-redirects.php` | PHP `template_redirect` on 404s only. Never `.htaccess` (Nginx ignores it). |
| `class-wpfq-environment.php` | Host report + EOL warnings. Same payload the portal collects per site. |
| `class-wpfq-connector.php` | Dark-by-default REST: `GET /wpfq/v1/status`, `GET /wpfq/v1/queue`, `X-WPFQ-Key` auth. |
| `class-wpfq-admin.php` | Queue UI, settings, CSV export, key rotation. |

## Compatibility rules (from research/compat-qa-matrix.md)

- PHP 7.4 floor (still ~14% of sites), warn below 8.3.
- No window functions/CTEs/JSON SQL functions/MySQL-8 collations.
- Batches sized for 128M memory / 30s execution.
- External 403/429/5xx/timeout = `unverified`, never `broken`.
- Dismissed/applied findings never resurrect on rescan (fingerprint upsert).
- Clean uninstall only when owner opts in; deactivation keeps data.

## Phase 2 portal (not built yet)

- Hosted web app: accounts, sites, aggregated queue, approvals, client reports.
- Signed fix commands to plugin REST endpoint; plugin verifies signature + key, runs the same `WPFQ_Fixes` path, returns result + rollback handle.
- Pricing direction: founding lifetime $99 solo / $199 agency (landing-page test), yearly Plus for portal/report features. Flat, never per-seat.
- Open decision: hosted-only vs self-hostable agency tier.
