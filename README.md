# WP Fix Queue

One prioritized queue for the fixes WordPress sites accumulate: broken internal/external links, orphan pages, and missing internal links. Human-approved fixes, rollback on every change, flat and light. No AI credits, no per-seat pricing, no account or card required.

**Status: v0.1.0 dogfood.** Built to be tested on real sites first and refined on real data. Expect rough edges; report them as issues with the Environment panel output.

## What v0.1 does

- Batched, resumable scan (works on 128M / 30s shared hosting; no cron dependency)
- Finds: broken internal links, broken external links, external redirects, **unverified** external links (403/429/timeout is never called "broken"), orphan pages, deterministic internal-link suggestions
- Fix queue sorted by priority, filter by type/status, CSV export
- Fixes: add internal link, replace URL, unlink, create redirect (PHP-served on 404s — Apache/Nginx/LiteSpeed safe)
- Every content fix snapshots before/after; rollback refuses if the post was edited since
- Elementor pages are detected and flagged instead of silently no-oped
- Environment panel: PHP/WordPress/MySQL-MariaDB/server/memory/cron report with EOL warnings
- Portal connector (dark by default): per-site key (hash-only storage), read-only REST status + queue for the phase-2 single dashboard

## Architecture in one line

Plugin on each site scans and applies; portal (phase 2) decides. The portal never holds site admin credentials and never touches site databases. See `docs/ARCHITECTURE.md`.

## Requirements

WordPress 6.4+, PHP 7.4+ (8.3+ recommended), MySQL 5.7+ / MariaDB 10.4+.

## Install (dogfood)

1. Download `wp-fix-queue.zip` from Releases (or zip the `wp-fix-queue/` folder).
2. wp-admin → Plugins → Add New → Upload → activate.
3. Fix Queue → Scan site now. Work the queue top-down. Roll back anything that looks wrong and file an issue.

## Roadmap

- v0.2: client maintenance report (PDF/HTML), Search Console prioritization, scheduled scans + email digest, Elementor-aware fixes
- v1: portal dashboard (all sites, one queue), signed fix commands, regression alerts, publish guard, care-plan mode

## License

GPL-2.0-or-later.
