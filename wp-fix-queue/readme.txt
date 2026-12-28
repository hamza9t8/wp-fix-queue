=== WP Fix Queue ===
Contributors: hamza9t8
Tags: broken links, internal links, orphan pages, seo, maintenance
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.2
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
= 0.1.2 =
External audit fixes: slashing/rollback hash, Gutenberg-safe link insertion, SSRF-safe remote checks, external redirects, CSV safety, connector HTTPS + rate limit.
= 0.1.1 =
Portal command endpoint.
= 0.1.0 =
First dogfood release.
