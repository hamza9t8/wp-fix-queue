# WP Fix Queue — Agent Handoff: Verify, Fix, Ideate, Roadmap
Date: 2026-12-29 · From: Hamza + Muse · For: Antigravity (external agent)
Repo (public): https://github.com/hamza9t8/wp-fix-queue · Plugin v0.3.3 on GitHub, v0.3.1 live on polluxury.com (real dogfood site, Kadence, PHP 8.3, WP 7.2, MariaDB, LiteSpeed)

## What exists today (verify every claim against code/live, do not trust this doc)
- Plugin: batched resumable scanner (broken internal/external HEAD+GET-confirmed, unverified 403/429, redirects, orphans, link suggestions), fingerprint upsert, reconciliation auto-resolve, approval queue, fixes (add_link/replace_url/unlink/create_redirect/dismiss) with snapshot rollback + hash-conflict refusal, Elementor refusal, KSES guard, PHP 404 redirects, environment/builder report.
- Connector (dark by default, HTTPS, SHA-256 hash-only key, rate-limited): GET status (schema v2: counts, environment, updates{maintenance,wpfq_version,wpfq_new_version,plugins,themes,core}), GET queue (with detail), POST command allowlist (apply/rollback/scan_start/update_plugin/update_theme/update_core/maintenance_on/off).
- One-click connect: plugin top card generates WPFQ1 code (name+URL+key packed); portal header Add site → paste code → synced.
- Self-update from GitHub (WP update prompt), automatic pre-update backup (uploads/wpfq-backups, keep 3) + one-click rollback in settings. NOTE: first bulk-update attempt failed (package unwrap), backup worked; fixed v0.3.1; version-cache bug fixed v0.3.3 (15min, never trust cached <= installed). Portal one-click update proof pending cache expiry.
- Site manager: portal updates plugin/theme/core/self, every upgrade inside maintenance mode (.maintenance), always lifted after even on failure; manual maintenance toggle.
- Portal (private Muse Space, not public SaaS yet): fleet summary, site cards (version, health, fixes by type, updates), site detail (environment, prioritized queue with notes, approve/unlink/replace/redirect/dismiss/rollback/scan executing live), Updates panel, command log done/failed, demo site.
- Ruthless review already done (builder compat, code quality, detection): dogfood-grade not release-grade. Known gaps: builder CTA/menu/header/footer extraction invisible, occurrence-level fix identity missing, CI smoke not actually run, no wp.org build yet (must strip GitHub updater), i18n missing, signed commands/replay protection missing, scan-state in wp_options, queue pagination, external multi-post dedup.

## Hamza's vision (the brief — ideate and challenge this)
**One hub for dozens of websites.** One person handles all sites from a single massive dashboard instead of dozens of browser profiles, switching/scrolling/searching each wp-admin.
- **Homescreen = command center:** main things needing fix on the go, across ALL sites, everything in control at a glance. Priority inbox, not per-site silos.
- **Scheduled scans:** every hour / 12h / user-set frequency per site; on each scan plugin pushes data to dashboard (push, not only portal pull). Alerts only when something changed/broke.
- **Beyond fixing → operating:** posting new content to sites from portal (single + bulk?), media, scheduling.
- **Better Search Replace done right:** existing plugins don't work as intended; site admin fixes whole-site wording with a single command (find X replace Y) — safely: dry-run preview, serialized-data aware, builder-aware (Elementor JSON, Gutenberg attrs, Divi/Flatsome shortcodes), snapshot + rollback, per-site or fleet-wide.
- **Daily site-admin features:** whatever an admin needs daily, in the hub — find these by research, not guessing.
- **Agency angle:** agencies already have sophisticated workflows (MainWP/ManageWP/Umbrella). Ours must be unique: **all-fix for their whole portfolio** — the fix queue + safe apply/rollback + maintenance updates as the wedge, not another generic manager clone.
- **Pricing (rough, Hamza's, challenge it):** Free = 1 site locked model. ~$50/year = 10 sites with updates. ~$300/year agency = 100 sites. Plugin free on WordPress.org (distribution), portal is the paid product.

## Your tasks
1. **Verify:** clone repo, audit v0.3.3 vs claims above; list what is broken/unproven. Especially: self-update path, maintenance update path, rollback, connector security (key auth, no signed commands yet), scan accuracy claims.
2. **Fix list:** prioritized P0/P1 with file:line, before charging anyone. Include wp.org submission readiness (Plugin Check, readme, i18n, strip external updater, screenshots) and what review will reject.
3. **Competitor teardown (live, sourced):** MainWP, ManageWP, WP Umbrella, InfiniteWP, AdminWP, plus Better Search Replace / Search & Replace plugins. Pricing, site limits, what they cannot do (fix queue? safe rollback? maintenance updates? search-replace safety?), agency complaints (reviews/forums). Where is the real wedge?
4. **Feature ideation ranked by (agency pain × willingness to pay × build cost):** homescreen command center design, scheduled scan push architecture (WP-Cron reliability, push auth/signing, backoff), content posting, search-replace engine design, daily-admin features, client reports, uptime, backups?, security checks?, user roles/team, white-label. Kill list too — what NOT to build.
5. **Pricing red-team:** test Hamza's $0/1, $50/10, $300/100 against competitor anchors + our costs (hosting portal, support). LTD vs yearly. Pakistan ops: Paddle MoR, payout, tax — verify current facts, flag unverified.
6. **Architecture for scale:** portal as real SaaS (auth, billing, multi-tenant, key storage/rotation, signed commands Ed25519 + replay protection, queue/workers for fleet scans/updates, audit log). What breaks at 100 sites/user, 1000 users?
7. **Roadmap:** 30/60/90 days to first paying agency, with kill gates and what to dogfood on Hamza's own sites first.

## Rules
- Clean-room only; no copied competitor code/UI/copy. No fake stats/testimonials. Flag self-reported/secondary numbers.
- Human approval before any fix/update applies; rollback always; maintenance mode for upgrades; never auto-apply.
- External 403/429 = unverified, never broken. Redirects PHP-only, never .htaccess. No raw SQL replace on serialized data, ever.
- Challenge Hamza + Muse where evidence disagrees; credit sources; separate verified / reported / guessed.
