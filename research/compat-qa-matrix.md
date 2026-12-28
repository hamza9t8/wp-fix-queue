# WP Fix Queue — Compatibility & QA Matrix

Researched 2026-12-28. Product: WordPress plugin — internal-link / orphan-page /
broken-link fix queue, human-approved fixes, rollback, client reports. Dogfooded on
Hamza's own sites first, sold to agencies/freelancers later.

**The one-sentence reality:** a maintenance plugin earns its money on messy client
sites, so it must *run* on old stacks while *warning* about them — and its scan/apply
engine must be built around shared-hosting limits (30s execution, 128M memory,
broken WP-Cron loopback, no shell), not around a clean VPS.

---

## 1. What the wild actually runs (Dec 2026)

### PHP (WordPress.org stats, reporting sites)
| PHP | Share | Security fixes until |
|---|---|---|
| 8.6 | ~0.1% | 31 Dec 2030 |
| 8.5 | ~7.2% | 31 Dec 2029 |
| 8.4 | ~11.5% | 31 Dec 2028 (active support ends 31 Dec 2026) |
| **8.3** | **~28.9%** | 31 Dec 2027 (security-only since 31 Dec 2025) |
| 8.2 | ~22.5% | **31 Dec 2026 — days away** |
| 8.1 | ~9.0% | ended 31 Dec 2025 |
| 8.0 | ~3.3% | ended Nov 2023 |
| **7.4** | **~14.2%** | ended Nov 2022 |
| ≤7.3 | ~4.9% | ended |

~30% of sites already run EOL PHP; on 1 Jan 2027 that jumps to ~53% when 8.2 dies.
PHP 7.4 alone is still the #3 version four years after EOL. 94% of the 1,000 most
popular plugins still declare a PHP floor of 7.4 or lower.
Sources: https://wordpress.org/about/stats ·
https://compatnav.com/guides/wordpress-php-version-statistics/ ·
https://howably.com/updates/wordpress-php-versions-end-of-life-january-2027

### WordPress core
7.1 ≈ 68% of reporting sites, 7.0 ≈ 6%, 6.9 ≈ 6%, long tail of 6.x; 7.2 shipped
8 Dec 2026. WordPress.org recommends PHP 8.3+, MariaDB 10.11+ or MySQL 8.4+, HTTPS,
Apache or Nginx. Core floor since WP 7.0 is PHP 7.4 (7.2/7.3 dropped).
Officially **only the latest WP is supported**; security fixes are backported to
older branches (currently back to 4.7) as a courtesy, no guarantee, no schedule.
Sources: https://wordpress.org/about/stats ·
https://make.wordpress.org/core/handbook/references/php-compatibility-and-wordpress-versions/ ·
https://make.wordpress.org/hosting/handbook/server-environment ·
https://make.wordpress.org/security/2025/06/

WP↔PHP compatibility ceiling matters for testing (old WP + new PHP is unsupported):
WP 6.6 max PHP 8.3 · 6.7/6.8 max 8.4 · 6.9/7.0/7.1 max 8.5 · 7.2 max 8.6.
Source: https://make.wordpress.org/core/handbook/references/php-compatibility-and-wordpress-versions/

### Database
MariaDB ≈ 61% of WP databases, MySQL ≈ 39%. Top versions: MariaDB 10.11 ~20%,
MariaDB 11.8 ~17%, MySQL 8.0 ~12%, MySQL 5.7 ~11%, MariaDB 11.4 ~11%, MySQL 8.4 ~10%,
MariaDB 10.6 ~7.5%. Only ~57% meet the MariaDB 10.11+ / MySQL 8.4+ recommendation.
MySQL 8.0 EOL April 2026, MariaDB 10.6 EOL 6 July 2026, MySQL 5.7 EOL Oct 2023 —
yet together they are ~30% of sites. MariaDB 10.11 supported to Feb 2028,
11.4 to May 2029, 11.8 to June 2028; MySQL 8.4 LTS to 2032.
Sources: https://wordpress.org/about/stats ·
https://socketjournal.com/mariadb-vs-mysql-wordpress/ ·
https://wpdeveloper.ca/blog/wordpress-versions

### Page builders (where the links actually live)
Elementor on ~31–33% of WP sites, WPBakery ~7–8%, Divi ~5.5%, Beaver Builder ~1%.
Storage differs and decides whether a fix is even possible:
- **Gutenberg:** HTML + block comments in `post_content`. Editable, but dynamic
  blocks (Query Loop, Navigation) store only attributes — links render at runtime.
- **Elementor:** JSON tree in `_elementor_data` postmeta; `post_content` holds a
  stripped HTML copy. Editing `post_content` does **nothing** to the rendered page;
  you must edit the JSON (escaped URLs inside it) and clear Elementor's CSS cache.
- **Divi 4:** shortcodes in `post_content`; **Divi 5:** block-like format.
- **Beaver Builder:** `_fl_builder_data` postmeta + HTML copy in `post_content`.
- **WPBakery:** shortcodes in `post_content`.
Sources: https://www.gravitykit.com/wordpress-page-builder-market-share-2026/ ·
https://wppoland.com/en/gutenberg-vs-elementor-divi-2026-page-builder-comparison/ ·
https://smartwp.com/best-wordpress-page-builders/

---

## 2. Minimum requirements — recommendation

| Layer | Floor (declare) | Recommended (warn below) | Reasoning |
|---|---|---|---|
| PHP | **7.4** | 8.3+ | 7.4+8.0+8.1 ≈ 26% of sites; an agency maintenance tool that refuses to install on a quarter of client sites fails its job. Cost is real but bounded: no enums/readonly/fibers/union types/`match`/named args; use WP core polyfills (`str_contains` etc. exist via core). Sunset rule: drop 7.4 when WP core does or its share falls under 5%. |
| WordPress | **6.4** | latest −1 (7.1/7.2) | Covers the overwhelming majority; gives `Requires Plugins` header era APIs (6.5+) almost — if a needed API is 6.5+, take 6.5 and lose little. Test floor + latest two majors; don't chase every 6.x. |
| MySQL | **5.7** (functional) | 8.4 | ~11% still on 5.7. Achievable only if we avoid window functions, CTEs, JSON functions and MySQL-8-only collations (`utf8mb4_0900_ai_ci` breaks MariaDB). Use `$wpdb->get_charset_collate()`, never hardcode collation. |
| MariaDB | **10.4** (functional) | 10.11+ | Same SQL discipline as above. MariaDB is the majority engine — test it as a first-class citizen, not an afterthought. |
| Memory | works at **128M** | 256M | PHP default 128M; shared hosts commonly 128–256M. Scan must chunk; never load all posts/links into memory. |
| Execution | works at **30s**/request | — | PHP default `max_execution_time` 30, shared hosting 60–120. Design every batch to finish in ≤15s wall-clock and resume. |
| Web server | Apache 2.4 / Nginx / LiteSpeed / OpenLiteSpeed | — | See §3. Never write `.htaccess` (see below). |
| Extensions | mysqli (core requires), json, mbstring, curl **or** streams | intl, dom | Link checking must work when curl is missing/disabled — WP HTTP API already falls back to streams; don't call curl directly. DOMDocument for HTML parsing; regex fallback if `dom` absent. |
| HTTPS | not required | required | Must handle http-only, mixed content, expired/self-signed certs as *findings*, not crashes. |

Declare in plugin header: `Requires at least: 6.4`, `Requires PHP: 7.4`. Note there
is **no header for maximum PHP** — "Tested up to" is a WP version, not PHP. Core
blocks activation below the PHP floor but never warns above a tested ceiling, so
new-PHP compatibility is entirely on our CI.
Source: https://compatnav.com/guides/check-plugin-php-version-compatibility/

**In-plugin environment panel (v1, cheap, high trust):** show PHP/WP/DB/server/
memory/execution/cron-loopback status with EOL warnings (PHP <8.3, MySQL <8.4,
MariaDB <10.11, WP not latest). This is itself a maintenance selling point and
pre-empts "your plugin broke my site" tickets — the report proves the stack state
before we touched anything.

---

## 3. Server differences that actually bite plugins

| | Apache 2.4 | Nginx | LiteSpeed Enterprise | OpenLiteSpeed |
|---|---|---|---|---|
| `.htaccess` | native, read per request (needs `AllowOverride`) | **ignored completely** | yes, most directives, auto-picked-up | rewrite rules only, **restart needed** |
| Permalinks | WP writes rewrite block | `try_files $uri $uri/ /index.php?$args;` in server block | like Apache | like Apache after restart |
| PHP | mod_php (rare now) or PHP-FPM via proxy | PHP-FPM | LSAPI | LSAPI |
| Page cache | plugin | FastCGI cache (purge needs wiring) | LSCache server-level | LSCache |
| Default read timeout | `Timeout` 60s stock (300s Debian/Ubuntu pkg) | `fastcgi_read_timeout` **60s** | own limits | own limits |

Sources: https://snghosting.com/blog/litespeed-vs-nginx-vs-apache ·
https://cloudsat.io/learn/wordpress-web-server-apache-nginx-openlitespeed ·
https://www.copahost.com/blog/default-timeouts/

**Design consequences:**
1. **Redirects in PHP, never `.htaccess`.** A redirect fix written to `.htaccess`
   silently does nothing on Nginx and needs a restart on OpenLiteSpeed. Use
   `template_redirect` with a DB lookup (cached). Also detect existing redirect
   managers (Yoast Premium, Rank Math, Redirection plugin) and warn/avoid
   double-redirects and loops.
2. **Timeout stack:** PHP `max_execution_time` 30s < Nginx/Apache 60s <
   Cloudflare ~100–125s (524). PHP-FPM `request_terminate_timeout` is off by
   default; when set it kills the worker (502). Any single web request doing scan
   work must self-limit to ~15s and checkpoint. `set_time_limit()` is often
   disabled/ignored on shared hosting — never rely on it.
3. **`php_value` in `.htaccess` 500s under PHP-FPM.** We never write it; but our
   diagnostics should recognise it as a pre-existing breakage cause.
4. **Authorization header** may not reach PHP on CGI/FPM setups (WP's rewrite block
   forwards it on Apache; Nginx needs explicit config) — affects REST API
   application passwords. Prefer admin-ajax/REST with cookie+nonce auth (admin
   context) over app passwords.
5. **Cache purge after a fix:** page may be served from LSCache/FastCGI/WP Rocket/
   Cloudflare long after we fix the link. Detect known cache plugins and call
   their purge API if present; otherwise tell the user plainly "purge your cache"
   in the fix confirmation. A fix that looks unapplied destroys trust.
6. **File permissions:** `FS_METHOD` may demand FTP credentials; uploads dir may
   be non-writable. Reports must generate to DB/download stream if writing a PDF
   file fails. Never assume `wp-content/uploads` writable.

## 4. Shared-hosting failure modes (design for these, not exceptions)

- **WP-Cron loopback failure** — the #1 silent killer. WP-Cron is traffic-triggered:
  an uncached page load fires a non-blocking loopback POST to `wp-cron.php`. It
  fails when: full-page cache/CDN serves everything (PHP never runs), low traffic,
  basic-auth staging (401), WAF/Cloudflare challenging the server's own IP, DNS
  resolving to CDN instead of origin, bad origin cert. Failure is silent.
  **Consequence:** scans must be drivable from the admin UI in chunks (AJAX
  batches) with cron as an accelerator, never the only engine. Show cron health
  in the environment panel; document `DISABLE_WP_CRON` + real server cron
  (`wp cron event run --due-now` every 5 min) for agency sites.
  Sources: https://babarilyas.com/wordpress-cron-not-running-on-shared-hosting/ ·
  https://naimur.tech/blog/wp-cron-is-not-a-cron
- **Disabled functions:** `exec, shell_exec, system, passthru, proc_open, popen`
  commonly disabled. No shelling out to curl/wget/grep — pure PHP + WP HTTP API.
  Source: https://servernet.cloud/en/docs/php-ini-directives-reference
- **`allow_url_fopen` off** on some hosts → WP HTTP API curl transport still works;
  if both transports fail, surface it as an environment finding, don't spin.
- **Outbound HTTP blocked/rate-limited:** link checking hundreds of URLs can trip
  host egress limits and Cloudflare bot rules on target sites (403 ≠ broken).
  Classify results: 404/410 = broken; 403/429/503/timeout = *unverifiable*,
  retry later, never auto-suggest removal. HEAD requests rejected by some
  servers → fall back to ranged GET. Cap concurrency, add delay, respect a
  per-scan request budget. Checking our own site's links via HTTP loopback can
  deadlock single-worker FPM pools and trip WAFs — resolve internal links from
  the DB/permalink structure first, HTTP-check only what DB can't answer.
- **Memory 128M + Elementor/WooCommerce active** leaves little headroom: stream
  query results (`$wpdb` with LIMIT chunks, `fields => ids`), free per batch.
- **Object cache:** default is per-request only. With Redis/Memcached drop-in,
  transients move out of `wp_options` and can be evicted/flushed at any time —
  expiration is a maximum, never a guarantee. **Queue state, scan progress and
  rollback data must live in custom tables/options, never transients.**
  Sources: https://www.wplegible.com/guides/what-is-a-transient-in-wordpress/ ·
  https://www.jbianqui.com/tutorials/web-development/headless-wordpress/object-cache-and-transients
- **Autoload bloat:** settings in one non-autoloaded option or custom table;
  never autoload scan data. Agencies inherit sites with 5MB+ autoload already.
- **Multisite:** per-site tables (`wp_2_posts`…), network activation fires the
  activation hook once, not per site — create per-site schema on
  `wp_initialize_site` and lazily on first run per site. `switch_to_blog()` is
  expensive (cache/option reload) — never loop it over a network in one request.
  Decide v1 scope: **per-site activation supported, network-wide dashboard
  deferred**; say so in the readme instead of half-supporting it.
  Sources: https://makewpfast.com/wordpress-multisite-performance-scaling/ ·
  https://openllm.wavise.com/blog/wordpress-multisite-network-development
- **Permalink structures:** plain (`?p=123`), pretty, subdirectory install
  (`example.com/blog/`), multisite subdir/subdomain, trailing-slash canonical
  redirects, www/non-www, http→https. Internal-link resolution and orphan
  detection must use `home_url()`/`get_permalink()` semantics, never string
  assumptions. A link to the non-canonical variant is a *redirect chain*
  finding, not broken.
- **Content shapes:** custom post types, WooCommerce products, attachment pages,
  menus/widgets/theme templates (links outside `post_content`), shortcode-rendered
  links, ACF fields, Yoast/Rank Math meta. Orphan detection that only scans
  `post_content` will false-positive pages linked from menus/builders — v1 must
  at minimum include menus + builder meta, and label confidence per finding.
- **Rollback integrity:** store before/after payload + post modified timestamp;
  if the post changed since the fix was queued, refuse and re-queue (optimistic
  locking). Create a WP revision on every content edit. Elementor fix = edit
  `_elementor_data` JSON + delete `_elementor_css` / regenerate; rollback must
  restore both.
- **Email:** `wp_mail` frequently broken/spam-foldered on shared hosting.
  Client report delivery = downloadable + copyable link first, email optional.
- **i18n/RTL, timezone:** reports use site timezone; dates stored UTC. Cheap now,
  painful later.

---

## 5. Test matrix — worth testing vs impossible/wasteful

### Tier A — every PR (fast, ~10–14 jobs)
| WP | PHP | DB | Server | Why |
|---|---|---|---|---|
| 6.4 (floor) | 7.4 (floor) | MariaDB 10.11 | Apache | oldest supported combo |
| 6.4 | 8.1 | MySQL 5.7 | Apache | legacy DB SQL check |
| 7.1 | 8.2 | MariaDB 10.11 | Apache | biggest real-world cluster, 8.2 dying |
| 7.1 | 8.3 | MariaDB 11.8 | Apache | modal modern stack |
| 7.2 (latest) | 8.3 | MySQL 8.4 | Apache | current recommended |
| 7.2 | 8.4 | MariaDB 11.4 | Apache | active-support PHP |
| 7.2 | 8.5 | MySQL 8.4 | Apache | newest common PHP |
| 7.1 | 8.3 | MariaDB 10.11 | **Nginx+FPM** | no-htaccess path, 60s timeout |
| 7.1 | 8.3 | MariaDB 10.11 | **OpenLiteSpeed** | LSCache + rewrite-restart behaviour |
| 7.1 | 8.3 | MariaDB 10.11 | Apache, **multisite** | per-site schema, network activation |
| 7.1 | 8.3 | MariaDB 10.11 | Apache, **128M / 30s / cron loopback blocked** | shared-hosting simulation |
| 7.1 | 8.3 | MariaDB 10.11 | Apache + **Elementor** fixture site | builder-meta fix + rollback |
| 7.1 | 8.3 | MariaDB 10.11 | Apache + **Redis object cache** | transient-eviction safety |

Plus static gates on every PR: `php -l` across 7.4/8.0/8.1/8.2/8.3/8.4/8.5,
PHPCompatibilityWP (`testVersion 7.4-8.5`), WPCS, Plugin Check, PHPStan.
Note PHPCompatibility stable (9.3.5) only knows up to PHP 7.4; 8.3/8.4 sniffs are
in the 10.x alpha — pin and verify, don't assume.
Source: https://digitalmatters.me/web-design/php-compatibility-check-wordpress/

### Tier B — nightly / pre-release
- PHP 8.6 on WP 7.2 (forward-compat smoke; allow-failure until 8.6 share >2%).
- WP trunk/nightly on PHP 8.3 (allow-failure; catches core API changes early).
- MySQL 5.7 + MariaDB 10.4 floor-DB full scan on a 5,000-post fixture.
- Divi 5, WPBakery, Beaver Builder fixture sites (fix + rollback each).
- WooCommerce fixture (products, shop/checkout orphan false-positives).
- Plain permalinks + subdirectory install + multisite-subdomain variants.
- Redis **and** Memcached; LiteSpeed Enterprise if a licence/host is available
  (else OpenLiteSpeed covers most behaviour; note the gap honestly).
- Large-site performance: 10k posts / 50k links scan under 128M, assert batch
  count, peak memory, and per-batch wall time in CI.

### Impossible / don't waste CI minutes
- WP 7.x on PHP ≤7.3 (core refuses), WP ≤6.6 on PHP 8.4+, WP ≤6.8 on PHP 8.5,
  WP ≤7.1 on PHP 8.6 — unsupported by core itself.
- PHP 5.x/7.0–7.3, MySQL 5.5/5.6, MariaDB <10.4: below floor; activation blocked
  or environment panel warns. No test budget.
- IIS/Windows, Caddy, lighttpd: vanishing share for agency WP; document
  "untested" rather than pretend.
- Every PHP patch version: branch-level testing is enough; hosts backport.

### Fixture sites (committed seeds, deterministic)
1. **Clean blog** — Gutenberg, pretty permalinks, known orphan + broken link set.
2. **Elementor agency site** — builder pages, header/footer templates, menus.
3. **Messy legacy** — plain permalinks, WPBakery shortcodes, http URLs, redirect
   chains, trailing-slash variants, IDN/unicode slugs, emoji in titles (utf8mb4).
4. **Big site** — generated 10k posts for performance/memory assertions.
Each fixture ships with an expected-findings manifest; CI asserts exact match.
That manifest is the contract Hamza's dogfooding then tries to break on real sites.

---

## 6. Automated CI (GitHub Actions + wp-env / Docker)

`@wordpress/env` (wp-env) is the official Docker environment: `.wp-env.json`
declares core/PHP version, plugins, constants, multisite; dev site :8888, tests
site :8889; same config runs locally and in CI. **Limitation:** wp-env is
Apache + MySQL only — Nginx/OpenLiteSpeed/MariaDB/Redis variants need a raw
Docker Compose job alongside it. Plan for both from day one.
Source: https://www.wpheka.com/wordpress-development-environment-wp-env/

```yaml
# .github/workflows/ci.yml  (sketch)
name: CI
on: [push, pull_request]
jobs:
  lint:            # php -l matrix 7.4..8.5, phpcs (WPCS+PHPCompatibilityWP),
                   # phpstan, plugin-check
  integration:     # wp-env matrix (Tier A Apache rows)
    strategy:
      fail-fast: false
      matrix:
        include:
          - { wp: '6.4', php: '7.4' }
          - { wp: '7.1', php: '8.2' }
          - { wp: '7.1', php: '8.3' }
          - { wp: '7.2', php: '8.3' }
          - { wp: '7.2', php: '8.4' }
          - { wp: '7.2', php: '8.5' }
          - { wp: '7.1', php: '8.3', multisite: true }
    env:
      WP_ENV_PHP_VERSION: ${{ matrix.php }}
      WP_ENV_CORE: https://wordpress.org/wordpress-${{ matrix.wp }}.zip
    steps: [checkout, setup-node, npm ci, wp-env start, phpunit integration]
  stack-variants:  # docker compose: nginx+fpm, openlitespeed, mariadb 10.11/11.8,
                   # mysql 5.7/8.4, redis — smoke + fixture scan assertions
  nightly:         # schedule: php 8.6, wp trunk, builder fixtures, big-site perf
```

Rules: matrix rows are *include*-listed (never full cross-product — 6 PHP × 4 WP
× 4 DB × 3 servers = 288 jobs of noise); every Tier A row maps to a real-world
cluster in §1; a red Tier A row blocks merge, nightly may fail loudly but not
block. Cache Docker images/composer; target <10 min PR feedback.

---

## 7. Manual dogfood checklist (run per Hamza site, record results)

Copy this table per site. First run on staging/clone if the site earns money;
Polluxury/Greenville-class sites get a backup + rollback test before any fix.

**A. Inventory (before installing)**
- [ ] Site Health → Info exported/saved: WP, PHP, DB engine+version, server
      software, memory limit, max execution, object cache, cron status
- [ ] Permalink structure, install type (root/subdir/multisite), https/www canonical
- [ ] Active builder/theme, SEO plugin, cache plugin, redirect manager, security plugin
- [ ] Post/page/CPT counts; rough size class (S <500, M <5k, L 5k+)
- [ ] Fresh backup taken and restore path known

**B. Install & environment panel**
- [ ] Activates clean, no PHP warnings in debug.log (`WP_DEBUG_LOG` on)
- [ ] Environment panel matches Site Health reality; EOL warnings correct
- [ ] Cron health verdict correct (compare: scheduled post / WP Crontrol)
- [ ] Admin UI: no console errors, works at mobile width, no admin-wide slowdown
      (check a non-plugin admin page load time before/after)

**C. Scan accuracy (the trust test)**
- [ ] Scan completes via UI batches without timeout/500; progress survives
      closing and reopening the tab mid-scan
- [ ] Spot-check 20 findings by hand: each truly broken/orphan/missing-link?
      Record false positives with cause (menu link? builder? 403? redirect?)
- [ ] Spot-check 10 known-good pages: any false "orphan" verdicts?
- [ ] External-link classification sane: 403/429 shown unverifiable, not broken
- [ ] Counts roughly match a second opinion (Screaming Frog free crawl or
      existing SEO plugin report) — investigate big deltas, don't average them

**D. Fix & rollback (one of each type, then a batch)**
- [ ] Internal-link insertion renders correctly logged-out, cache purged/prompted
- [ ] Broken-link fix on Gutenberg page; on Elementor/builder page if present
- [ ] Redirect fix works on this server type (esp. Nginx — no .htaccess)
- [ ] Rollback restores byte-identical content; WP revision created
- [ ] Editing the post between queue and apply → plugin refuses/re-queues
- [ ] Batch apply of 20 fixes: partial failure reports per-item, no silent skips

**E. Reports & lifecycle**
- [ ] Client report generates (PDF/download/link) with correct site name, dates
      in site timezone, before/after counts matching the queue
- [ ] Deactivate → site unaffected; reactivate → data intact
- [ ] Uninstall on a clone → tables/options removed per stated policy
- [ ] Plugin update over the top (zip upload) → migrations run, queue preserved

**F. Record** — one row per site in a tracking sheet:
`site | date | WP | PHP | DB | server | builder | posts | scan time | findings |
false+ | fixes applied | rollback ok | issues (link)` — this sheet, filled from
real sites, is the evidence base for raising floors or adding matrix rows later.

---

## 8. Decisions for Hamza (defaults chosen above, override consciously)

1. **PHP floor 7.4** (reach) vs 8.1 (modern syntax, drops ~19% of sites).
   Default: 7.4 — maintenance buyers inherit old sites.
2. **Multisite v1:** per-site only, network dashboard later. Default: yes.
3. **Redirect engine:** PHP `template_redirect`, never `.htaccess`. Default: yes.
4. **Scan engine:** UI-driven batches + optional cron accelerator; Action
   Scheduler only if queue complexity outgrows a custom table (it still rides
   WP-Cron, so it doesn't solve loopback failure by itself).
5. **Builder fix scope v1:** Gutenberg + Elementor editing; Divi/WPBakery/
   Beaver = detect-and-report-only until dogfood data says otherwise.
