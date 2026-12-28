# 03 — Competitor Teardown: Fleet Managers & Search-Replace Plugins

**Scope:** Live official pricing pages scraped **2026-12-29** (`mainwp.com`, `managewp.com`, `wp-umbrella.com`, `infinitewp.com`) + live web verification of **AdminWP** and **Better Search Replace Pro**. Secondary/forum items are explicitly flagged.

---

## 1. Master Comparison Matrix (Dec 2026 Live Pricing)

| Platform | Hosting Model | Live Pricing (Dec 2026) | 10 Sites / Yr | 100 Sites / Yr | Has Prioritized Content Fix Queue? | Has Safe Builder-Aware Search & Replace + Rollback? | Primary Agency Complaint |
| --- | --- | --- | ---: | ---: | :---: | :---: | --- |
| **MainWP** | Self-hosted WP dashboard | **Free Core** · Pro **`$149/yr`** *(reg `$199/yr`)* · **`$29/mo`** · **`$599` LTD** `[LIVE]` | `$0–$149` *(+ dashboard host)* | `$149` *(+ beefy VPS host)* | **No** (basic BLC extension only) | **No** | Self-host maintenance, extension fatigue, lag past 100–200 sites |
| **ManageWP** *(GoDaddy)* | Cloud SaaS | Free base · Add-ons per site: Backups `$2`, Uptime `$1`, Security `$1`, Perf `$1`, Reports `$1`, White-Label `$1`, Vuln `$2` *(or 25-site bundles `$25`–`$75` each; `$150` mega-bundle/25?)* `[LIVE]` | **`$60–$960`** *(depends on add-ons)* | **`$300–$1,500+`** *(add-on tax)* | **No** | **No** | GoDaddy stagnation, add-on cost explosion, rigid PDF reports, clone bugs |
| **WP Umbrella** | Cloud SaaS (EU) | **`€1.99 / $2.19` per site/mo** *(all-in; BF was `€1.59/$1.75`)* · add-ons `$2–$2.49/site/mo` `[LIVE]` | **`$262.80/yr`** | **`$2,628/yr`** | **No** | **No** | Linear per-site tax hits hard at 50–200 sites; younger ecosystem |
| **InfiniteWP** | Self-hosted standalone PHP panel | Free base (10 sites) · **Starter `$147/yr` (10)** · **Freelancer `$197–$247/yr` (20) / `$347/yr` (50)** · **Agency `$397–$447/yr` (100/Unlim)** · **Enterprise `$597–$647/yr`** `[LIVE]` | `$147/yr` | `$397–$447/yr` | **No** *(has legacy BLC add-on)* | **No** | Dated UI, complex manual PHP setup, slow feature velocity |
| **AdminWP** | *(No prominent fleet manager found)* | Closest live match: **WP Adminify** (admin UI customizer: up to `~$174.50/yr` promo agency / `$799` LTD `[SEARCH]`) | N/A | N/A | **No** | **No** | UI tweaks conflict with page builders *(different category — single-site UI)* |
| **Better Search Replace (Free / Pro)** | On-site WP plugin (WP Engine / Delicious Brains) | Free on `wp.org` (700k+ installs) · Pro annual tiered `[SEARCH — exact 2026 Pro $ not scraped; verify live]` | Per-site/dev license | Dev license | **No** | **Partial** (serialized OK, **NO 1-click rollback**, no Elementor CSS regen!) | Dry-run lacks inline diff; Elementor cache mismatch; no Undo; no regex |

---

## 2. Deep-Dive Teardowns & Real Agency Complaints

### 1. MainWP (`mainwp.com`)
- **Live Pricing:** Free Essentials (updates, backups, uptime). **Pro:** `$149/yr` promo (`$199/yr` reg), `$29/mo`, or **`$599` Lifetime** — **unlimited sites**, 35+ add-ons `[LIVE]`.
- **Agency Pain (Verified Reviews / Forums):**
  - **You run & secure the hub:** If your self-hosted dashboard site is hacked or goes down, your keys to 100 client sites are exposed/down.
  - **Extension fatigue:** Configuring, updating, and debugging 15–30 separate add-ons feels cluttered.
  - **Database/timeout lag at 100–200+ sites:** Requires an optimized VPS (adds `$20–$80/mo` hidden cost!).
- **Our Wedge:** **Zero self-hosting** + **one cohesive Priority Fix Queue** (no 30-extension maze) + **built-in Safe Builder-Aware Search & Replace**.

### 2. ManageWP (`managewp.com` — GoDaddy)
- **Live Pricing:** Free unlimited base (manual updates, monthly backup, basic checks). **Paid add-ons per site:** Backups `$2`, Uptime `$1`, Automated Security `$1`, Performance `$1`, Advanced Reports `$1`, White-Label `$1`, Vulnerability Protection `$2` (or bundles per 25 sites: `$25–$75/mo`) `[LIVE]`. *All core add-ons for 100 sites easily hits `$300–$600+/mo` = **`$3,600–$7,200/yr`!** (Check exact bundle calculator.)*
- **Agency Pain:** Post-GoDaddy **stagnation**, brutal add-on tax at scale, **rigid PDF reports**, flaky page-builder cloning/migrations leaving `.htaccess`/`wp-config` broken, and GoDaddy corporate distrust.
- **Our Wedge:** **Flat portfolio pricing** (`~10%` of ManageWP's full-bundle cost!) + **real SEO/content fix execution** (broken links, orphans, redirects, safe replace) — not just passive buttons!

### 3. WP Umbrella (`wp-umbrella.com`)
- **Live Pricing:** **`€1.99 / $2.19` per site/month** (10 sites = `$263/yr`; 50 sites = `$1,314/yr`; **100 sites = `$2,628/yr`**). Includes bulk safe updates w/ rollback, EU encrypted 50-day backups, Patchstack vuln monitoring (6h), 2FA, uptime, PHP errors, SSL, white-label reports `[LIVE]`. *(Note: optional add-ons `$2–$2.49/site/mo`.)*
- **Why Agencies Love It (Study This!):** Gorgeous modern UI, **free migration**, EU/GDPR trust, automatic update rollback, Patchstack integration, **100,000+ sites trusted (Dec 2026)**.
- **Where It Is Vulnerable:**
  1. **Brutal linear per-site pricing** — agencies managing 100+ low-retainer local sites pay **`$2,628+/yr`!**
  2. **Zero content-level SEO / link / redirect / search-replace execution.** It maintains *infrastructure*, not *content debt*.
- **Our Wedge:** **1/8th the price at 100 sites** (`~$299–$349/yr` flat vs **`$2,628/yr`**!) *by skipping heavy backup storage*, and **owning the Content Fix Queue + Safe Search & Replace** gap WP Umbrella ignores!

### 4. InfiniteWP (`infinitewp.com`)
- **Live Pricing:** Free panel (10 sites) · **Starter `$147/yr` (10 sites)** · **Freelancer `$197–$247/yr` (20) / `$347/yr` (50)** · **Agency `$397–$447/yr` (100/Unlim)** · **Enterprise `$597–$647/yr`** `[LIVE — page shows legacy + new pricing grids; verify exact checkout SKU]`.
- **Agency Pain:** Dated UI, painful standalone PHP/MySQL install & server upkeep, aggressive paywalling of modern features, slower innovation pace.
- **Our Wedge:** Modern SaaS command center + zero server install + cleaner maintenance UX.

### 5. AdminWP Clarification
- No mainstream multi-site WordPress management SaaS named **"AdminWP"** surfaced in Dec 2026 live search. The closest match is **WP Adminify** (`wpadminify.com` — single-site wp-admin UI customizer/white-labeler, not a fleet manager; promo agency `~$174.50/yr`, LTD `$799` `[SEARCH]`). `[FLAG: Ask Hamza if he meant a specific niche URL like adminwp.com / getadminwp.com so we inspect it directly.]`

### 6. Better Search Replace (Free / Pro) — The Hidden Goldmine Wedge!
- **Why existing Search & Replace plugins frustrate agencies (`[SEARCH-VERIFIED]`):**
  1. **No 1-Click Rollback:** BSR Pro only offers a *manual pre-run DB backup & re-import*. One typo on a live WooCommerce/agency site = scary full-DB restore!
  2. **The Elementor Cache/Sync Trap:** Users swap URLs/copy in DB, confirm matches updated, **yet the live Elementor page still shows old text/CSS** because `_elementor_css` / regenerated files weren't cleared!
  3. **No Inline Diff Preview:** Dry run prints *"14 tables, 87 cells changed"* — **you cannot inspect *which* sentences/URLs change before pulling the trigger!**
  4. **No Fleet-Wide Command:** Agencies changing a brand phone number, disclaimer, copyright, or affiliate URL across 40 client sites have to log into **40 wp-admin dashboards**, install BSR 40 times, run dry-run 40 times, clear Elementor 40 times, and clean up!
  5. **Regex & JSON-escaped slash traps:** Standard string replace misses `https:\/\/old.com` inside JSON (`_elementor_data`, Gutenberg block attrs) unless handled explicitly.

---

## 3. The Unfair Wedge (Why We Win Without Cloning ManageWP)

```
MainWP / InfiniteWP  =  Self-hosted infra + Extension sprawl + Zero content fix queue
ManageWP / Umbrella  =  Per-site billing ($2,628+/yr @ 100 sites) + Zero search-replace / link queue
BSR Pro              =  No fleet mode + No diff preview + No 1-click rollback + Elementor cache trap
─────────────────────────────────────────────────────────────────────────────────────────────────────
WP Fix Queue Hub     =  ONE cloud hub · FLAT portfolio pricing · ZERO media/backup storage tax
                        + Prioritized Content Fix Queue (broken links, orphans, redirects, suggestions)
                        + Builder-Safe Fleet Search & Replace (diff preview + JSON/serialized + 1-click undo)
                        + Maintenance-Mode Safe Updates (plugin/theme/core)
```
**Tagline:** *"WP Umbrella keeps the server alive. We fix everything broken inside your sites — across 100 sites, at one flat price, with Undo on every change."*
