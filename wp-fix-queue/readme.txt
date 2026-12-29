=== WP Fix Queue ===
Contributors: hamza9t8
Tags: broken links, internal links, orphan pages, seo, maintenance
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.3.8
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

One prioritized queue for broken links, orphan pages and internal-link fixes. Human-approved, rollback-safe.

== Description ==
WP Fix Queue scans your content in small resumable batches and builds one prioritized fix queue: broken internal links, broken external links, external redirects, unverified external links (403/429 is never called broken), orphan pages, and deterministic internal-link suggestions.

Every fix is human-approved and snapshot-backed: add internal link, replace URL, unlink, or create a redirect — then roll back if it looks wrong. Rollback refuses if the post was edited since the fix.

Includes an environment panel (PHP/WordPress/database/server) with end-of-life warnings, CSV export, and an optional portal connector (off by default) for managing many sites from one dashboard.

== External services ==
The optional portal connector is disabled by default. If you enable it and generate a site key, a portal you control can read this site's fix queue and send approved fix commands over HTTPS using that key. No data is sent anywhere unless you enable the connector. External link checking makes HTTP requests to URLs linked from your content to verify they resolve.

== Installation ==
Upload the plugin, activate, then Fix Queue → Scan site now.

== Changelog ==

# Changelog

## 0.3.8
- Update check cache-busts GitHub raw CDN so new versions appear immediately

## 0.3.8
- Settings notices actually render (check-updates and rollback messages)

## 0.3.6
- Update notice faster: 15-minute version cache, "Check for updates now" button in settings, portal check_updates command forces fresh GitHub check

## 0.3.5
- Release notes in WordPress "View version details" (live from repo CHANGELOG) + readme changelog synced

## 0.3.4 — Antigravity P0 hotfixes
- Maintenance: Throwable catch + shutdown cleanup (no permanent brick)
- Reconcile timezone via started_mysql; version cache 1h always honored
- Backup filenames randomized, rollback realpath guard
- Portal commands act as site admin (KSES parity); scan_start 2 batches; '/' replace variant skipped; readme stable tag synced

## 0.3.3
- Version check cache 15min and never trusts a cached version <= installed (stale-cache downgrade/no-update bug)

## 0.3.2
- Self-update proof release (no functional change)

## 0.3.1
- Fix self-update package unwrap for bulk Updates screen (hook_extra plugins array)

## 0.3.0
- Site manager: portal sees installed version + available plugin/theme/core updates
- Update plugins/themes/core from portal; every upgrade runs inside maintenance mode, always lifted after (even on failure)
- Maintenance mode on/off command

## 0.2.1
- Self-update from GitHub: standard WP update prompt, one click, no zip uploads
- Automatic pre-update backup (uploads/wpfq-backups, keep 3) + one-click rollback in settings; data untouched

## 0.2.0 — ruthless review fixes
- Contract schema_version 2: last_scan timestamp (was array breaking portal sync), queue includes detail, capabilities
- Reconciliation: findings not seen in a scan auto-resolve
- External HEAD 404 confirmed with GET; unlisted statuses = unverified, never ok
- www/apex host normalization; relative URLs resolved against source post
- Fixes match relative-path variants; Elementor detected via _elementor_data; KSES guard for embed/script content
- Environment reports builder + theme

## 0.1.3
- One-click portal connection card at top of queue page: enables connector, generates key, copyable WPFQ1 connection code

## 0.1.2 — external audit fixes (Antigravity audit, verified)
- P0: wp_slash on fix/rollback + persisted-content hash; wrap_first_mention protects Gutenberg comments/tags/shortcodes/code; wp_safe_remote_* + scheme filter (SSRF); external redirects allowlisted per-row
- P1: &amp; URL variants in replace/unlink; subdirectory redirect paths; CURRENT_TIMESTAMP defaults; mbstring guard; CSV formula-injection guard; connector HTTPS + rate limit; post_types whitelist; scan resume button

## 0.1.1
- Portal command endpoint: POST /wpfq/v1/command (apply/rollback/scan_start, site-key auth, allowlisted)

## 0.1.0 — dogfood
- Batched scanner: broken internal/external, external redirect/unverified, orphans, link suggestions
- Prioritized queue UI, filters, CSV export
- Fixes: add link, replace URL, unlink, PHP redirect; snapshot rollback with edit-conflict refusal
- Environment panel with EOL warnings
- Portal connector (dark): site key + read-only REST status/queue
