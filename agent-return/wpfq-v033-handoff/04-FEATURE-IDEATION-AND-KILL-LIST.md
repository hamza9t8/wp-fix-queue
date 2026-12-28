# 04 — Feature Ideation, Safe Search-Replace Engine Spec & Kill List

**Scoring Formula:** `Total (/125) = Agency Pain (1–5) × Willingness to Pay (1–5) × Build Ease (1–5)`  
*(Grounded in Reddit `r/WordPress` / `r/webdev` maintenance discussions, WP Umbrella/MainWP/ManageWP reviews, and `v0.3.3` architecture.)*

---

## 1. Ranked Feature Matrix (Build First → Defer → Kill)

| Rank | Feature | Pain (5) | WTP (5) | Ease (5) | **Score (/125)** | Decision |
| :---: | --- | :---: | :---: | :---: | :---: | --- |
| **1** | **Homescreen Cross-Site Priority Inbox** *(Command Center)* | 5 | 5 | 5 | **125** | **BUILD NOW (MVP Core)** |
| **2** | **Safe Builder-Aware Search & Replace** *(Single + Fleet + Rollback)* | 5 | 5 | 4 | **100** | **BUILD #1 DIFFERENTIATOR** |
| **3** | **Hybrid Scheduled Scan + Delta-Only Alerts** *(Push + Poll)* | 5 | 4 | 4 | **80** | **BUILD IN v0.4** |
| **4** | **White-Label Client Maintenance PDF/HTML Report** *(proves retainer!)* | 4 | 5 | 4 | **80** | **BUILD IN v0.4 (Retention!)** |
| **5** | **Uptime + SSL Expiry + Silent Form-Drop / Cron Health Check** | 5 | 4 | 3 | **60** | **BUILD LIGHT (HTTP + cron ping)** |
| **6** | **Vulnerability / CVE Badges** *(free WPVulnerability / Patchstack API `[CHECK TERMS]`)* | 4 | 4 | 3 | **48** | **v0.5 (Huge retainer-report win!)** |
| **7** | **Daily Admin Micro-Tools** *(404 log, PHP error-log tail, Admin/User audit, DB bloat count)* | 4 | 3 | 4 | **48** | **v0.5 (Low-COGS daily hook)** |
| **8** | **Team Roles + Agency White-Label Domain** | 3 | 4 | 3 | **36** | **v1.0 Agency Tier Upsell** |
| **9** | **Elementor `_elementor_data` Fixer** *(for Fix Queue items)* | 4 | 4 | 2 | **32** | **v0.4 (31–33% of WP market!)** |
| **10** | **Bulk Content Posting / Media Publishing from Portal** | 2 | 2 | 2 | **8** | **DEFER (Scope Trap — see §5)** |

---

## 2. Homescreen Command Center Spec (Priority Inbox, NOT Per-Site Silos!)

Opening the dashboard should answer **"What needs my attention in the next 10 minutes across ALL 47 sites?"** — zero clicking through 47 cards!

```
┌──────────────────────────────────────────────────────────────────────────────┐
│ [Sites: 47] [Up: 46 · 1 Alert!] [Updates: 23] [High Fixes: 14] [Stale: 2]   │
├──────────────────────────────────────────────────────────────────────────────┤
│ [+ Add Site (WPFQ1)]  [🔎 Fleet Search & Replace]  [▶ Run Due Scans]        │
├──────────────────────────────────────────────────────────────────────────────┤
│ PRIORITY INBOX (sorted by severity × site value)            [Filter: All ▾]  │
│  🔴 SITE DOWN / STUCK .MAINTENANCE   client-a.com (4m ago)   [Lift / Check]  │
│  🔴 14 BROKEN INTERNAL LINKS         polluxury.com           [Review & Fix]  │
│  🟠 3 VULNERABLE / MAJOR UPDATES     5 sites                 [Bulk Update]   │
│  🟠 CRON STALLED >48H                greenville.com          [Ping / Docs]   │
│  🟡 8 EXTERNAL 404 (HEAD+GET)        3 sites                 [Fix / Dismiss] │
│  🟢 22 LINK SUGGESTIONS              fleet-wide              [Batch Review]  │
├──────────────────────────────────────────────────────────────────────────────┤
│ FLEET TABLE (compact rows — expandable only when needed)                     │
│ Site          | Health | WP/PHP | Updates | High | Last Scan | Builder       │
└──────────────────────────────────────────────────────────────────────────────┘
```
**Key UX Law:** Every destructive button (`Bulk Update`, `Fleet Replace`, `Apply Fix`) opens a **Dry-Run / Diff Confirmation Drawer** showing exact targets + *"Auto-snapshot + Rollback enabled"* — **never** one-click blind mutation!

---

## 3. Safe Builder-Aware Search & Replace Engine Spec (KILLER WEDGE)

**Core Rule (Non-Negotiable):** **NEVER run raw SQL `UPDATE ... REPLACE()`.** Raw SQL destroys PHP serialization byte counts, breaks Elementor JSON escaped slashes (`\/`), and has zero undo!

### Pipeline (Works Per-Site AND Fleet-Wide)
1. **Scope Selector:** Choose tables/targets (`posts`, `postmeta`, `options`, `termmeta`, `comments`, or presets: *Content Only*, *URL Migration*, *Phone/Email/Brand Copy*, *Elementor/Gutenberg*).
2. **Phase A — Batched Dry-Run Preview (ZERO writes!):**
   - Returns **exact match count**, **affected row IDs**, and **20–50 inline diff snippets** (`before` → `after`, highlighted!) so the admin sees *exactly* what will change before approving!
   - Automatically detects & counts **3 encoding variants**:
     - Plain text / HTML: `https://old.com`
     - HTML-entity encoded: `a=1&amp;b=2`
     - JSON-escaped URLs: `https:\/\/old.com` *(critical for Elementor & Gutenberg attrs!)*
3. **Phase B — Safe Type-Aware Transformer (Pure PHP):**
   - **`is_serialized( $val )`:** Use `unserialize( $val, array( 'allowed_classes' => false ) )` *(prevents PHP Object Injection!!)* → **recursive walk** across arrays/strings → re-`serialize()` **only if changed**. *(Skip objects gracefully and flag them in preview as `manual_review` — never corrupt serialized class instances!)*
   - **Elementor (`_elementor_data` JSON):** `json_decode( $val, true )` → recursive string walk (matching plain URL + JSON-safe) → `wp_json_encode( $data, JSON_UNESCAPED_UNICODE )` → **slash with `wp_slash()`** before `update_post_meta()`! After batch completes, call `\Elementor\Plugin::$instance->files_manager->clear_cache();` + flush post/page caches!
   - **Gutenberg (`<!-- wp:... {...} -->`):** Parse block comment JSON attributes separately from innerHTML text nodes so attributes stay valid JSON and `innerHTML` never loses closing tags.
   - **Shortcodes (Divi / Flatsome / WPBakery):** Handle attribute-safe replacement; skip base64-encoded payloads if detected.
4. **Phase C — Row-Level Snapshot & Atomic 1-Click Rollback:**
   - Save every mutated row's **exact `(table, pk_col, pk_val, col_name, before_value, after_hash)`** inside new table `wpfq_sr_snapshots` (keyed by `job_id`).
   - One-click **Undo Job #42** restores every untouched row (checks `after_hash` first so later human edits are never silently overwritten!), then clears Elementor/page caches again!
   - **Retention:** Keep last 5 job snapshots (auto-prune or owner-triggered cleanup so DB stays lean).

---

## 4. Hybrid Scheduled Scans & Delta-Only Push Alerts

**Why WP-Cron alone fails:** On low-traffic sites or sites with `DISABLE_WP_CRON=true` (very common on Agency hosts!), hourly/12h WP-Cron fires **randomly or never**.
- **Winning Hybrid Model:**
  1. **Portal Scheduler (Primary Trigger):** Portal tracks `scan_interval_minutes` per site (e.g., `60`, `720`, `1440`, `10080`) with **random jitter** (`±15%` so 10,000 sites don't stampede at `:00`!). At due time, portal sends a **signed `scan_start` command**.
  2. **Plugin Push Callback (Optional Acceleration):** When a scan finishes (manual, WP-Cron, or portal-triggered), plugin pushes a **signed HMAC/Ed25519 summary payload** (`counts`, `new_items_delta`, `resolved_delta`, `environment`, `updates`) to `POST https://portal/api/ingest/scan`.
  3. **Delta-Only Alerts (Zero Fatigue!):** Notify email/Slack/Telegram **ONLY** when:
     - New `broken_internal` or confirmed `broken_external` appears,
     - Site returns non-200 / SSL `< 14 days` / `.maintenance` stuck `> 10 min`,
     - Security/CVE update or PHP fatal spike detected, OR
     - Weekly/monthly digest summary. *(Never alert on `unverified` 403/429s!)*

---

## 5. Candid Red-Team on Content Posting from Portal

Hamza asked: *"posting new content to sites from portal (single + bulk?)"*
- **Verdict: DEFER to v1.5+ (Score: 8/125).** Here's why:
  - Agencies write content in **Google Docs, Notion, or wp-admin Gutenberg** — nobody abandons their editor for a bare portal textarea.
  - Bulk posting across dozens of sites triggers **SEO spam/PBN concerns** (Google helpful-content/scaled-abuse risk + hurts WP.org brand positioning with legit agencies!).
  - Media syncing, featured images, Yoast/RankMath meta fields, Kadence/Elementor layouts, and custom taxonomies create **10× support burden** with low extra WTP!
  - **Only narrow exception worth testing later:** *Bulk Push of Standard Legal Pages / Announcements* (Privacy Policy, Terms, Seasonal Banner) across a client fleet as a **Draft only** — never auto-publish!

---

## 6. Daily Admin Micro-Tools (High Signal, Low Cost — v0.5)
From `r/WordPress` agency pain threads:
1. **Silent Failure Watch:** Last WP-Cron run age (`>24h = warning`) + test contact-form/wp_mail health ping (solves #1 agency retainer nightmare: silently dropped leads!).
2. **404 Spike Monitor:** Top 20 real 404 paths (excluding bot junk like `/.env`, `/wp-login.php`) with 1-click **"Create PHP Redirect"**!
3. **Admin User & Role Audit:** Alert instantly if a new `administrator` user appears unexpectedly (lightweight zero-COGS security signal!).
4. **DB Bloat Snapshot:** Expired transients + revision count + autoloaded `wp_options` total MB (`>1MB = warning`!) with human-approved cleanup.
5. **Read-Only PHP `error_log` Tail:** Last 30 fatal/warning lines inside Environment panel (zero SSH needed!).

---

## 7. Ruthless Kill List (Do NOT Build in Year 1)

| Killed Feature | Why It Kills Us |
| --- | --- |
| **Full Site Backups / Cloud Storage / Cloning** | Brutal R2/S3 storage & egress COGS (destroys flat pricing!), huge restore-failure support liability, and **UpdraftPlus / WPVivid / host daily backups** already exist free. *(Only keep tiny plugin-file pre-update zip + DB row snapshots!)* |
| **Full WAF / Malware Removal Service** | High liability, constant signature arms race, enterprise competitors (Wordfence/Sucuri/MalCare/Patchstack). Link out or integrate CVE alerts only. |
| **Built-In AI Article Writer / AI Credits** | Violates Hamza's non-AI wedge, burns COGS, triggers credit-anxiety 1-star reviews. |
| **Generic CRM / Invoicing / Client Tickets** | Plutio / Agency Handy bloat trap — takes 2 years, loses focus. |
| **Visual Screenshot Diffing (SaaS Headless Browsers)** | Playwright fleet costs destroy margins at `$99–$349/yr`! Save as an optional paid add-on at v2+. |
