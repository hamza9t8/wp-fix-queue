# 06 — Multi-Tenant SaaS Portal Architecture (Scale to 100 Sites/User · 1,000 Users)

**Target Scale:** `1,000` paying accounts × `50–100` sites avg = **`50,000–100,000` connected WordPress sites**.  
**Core Rule:** **Zero backup/media storage, zero site admin passwords in the portal, Ed25519 signed commands + replay protection on every write.**

---

## 1. Production Tech Stack

```mermaid
flowchart TB
    U["Agency Owner / Team<br/>(Next.js App Router + RBAC)"] --> API["Portal API & Auth<br/>(TypeScript / Better Auth)"]
    API --> PG[("PostgreSQL + RLS<br/>(Neon / Supabase / RDS)")]
    API --> Q["Redis + BullMQ Workers<br/>(or Cloudflare Queues)<br/>Per-Host IP Semaphores"]
    API --> KMS["Key Encryption (AES-256-GCM)<br/>KMS / Envelope Master Key"]
    Q -->|Ed25519-Signed POST /command| WP["Client WP Sites<br/>(50k–100k Plugins)"]
    WP -->|Signed Push Summary<br/>POST /api/ingest/scan| API
    P["Paddle Billing Webhooks"] --> API
    Q -->|Delta Alerts Only| N["Resend / Slack / Telegram"]
    Q -->|PDF Reports| R2[("Cloudflare R2<br/>Reports Only <200KB")]
```

| Layer | Technology | Why It Scales Cleanly |
| --- | --- | --- |
| **Web + API** | **Next.js (App Router) + TypeScript** | Fast DX, SSR priority inbox, shared Zod schemas between UI, API, and workers. |
| **Worker Fleet** | **Dedicated Node.js / Bun Workers + BullMQ (Redis)** | Handles jittered scheduled scans, fleet Search & Replace batches, retries, **per-host IP concurrency locks**, and dead-letter queue — decoupled from web request timeouts! |
| **Database** | **PostgreSQL (PgBouncer pooled)** + **Row-Level Security** | Strict `org_id` tenant isolation; partial indexes on `status='open'` power sub-50ms Priority Inbox queries across 100k sites. |
| **Secret Storage** | **Envelope AES-256-GCM** (per-site key + Ed25519 private key in KMS/Fly/AWS Secrets) | Compromise of DB dump ≠ compromise of 100k client WordPress sites! |
| **PDF Reports** | **`@react-pdf/renderer`** → **Cloudflare R2** (`$0` egress) | Crisp client reports `<200KB` without headless Chromium RAM spikes. |
| **Billing / Auth** | **Paddle Billing** + **Better Auth** (Org/Team RBAC) | Pakistan-compatible Day 1; zero per-MAU tax. |

---

## 2. Cryptographic Signed Command Protocol (Ed25519 + Replay Protection)

Replace `v0.3.3`'s static bearer-key-only `POST /wpfq/v1/command` with **mutual authentication** *before* onboarding paying agencies:

### Handshake & Key Model
1. **Per-Site Bearer Key (`X-WPFQ-Key`):** Still identifies the site and authorizes read-only endpoints (`GET /status`, `GET /queue`). Stored **SHA-256 hashed** on WP site, **AES-256-GCM encrypted** in portal DB.
2. **Portal Signing Keypair (Ed25519):** Portal holds **private key** (in KMS, rotated every 90–180 days using `kid` key IDs!). During `WPFQ1` handshake, plugin stores **portal's public key(s)** (`wpfq_portal_pubkeys` option — supports overlap during rotation!).
3. **Every `POST /wpfq/v1/command` Carries:**
```json
{
  "kid": "k_2027_01",
  "command_id": "cmd_01JXYZ99ABCD...",
  "site_id": "site_8821",
  "action": "sr_apply",
  "args": { "job_id": "sr_42", "batch": 1 },
  "issued_at": 1798498800,
  "expires_at": 1798498860,
  "nonce": "3f9a1c8e72b0..."
}
```
Header: `X-WPFQ-Signature: base64(ed25519_sign(privkey, canonical_json_bytes))`

### Verification Rules Inside WP Plugin (`class-wpfq-connector.php`)
1. Verify HTTPS (`is_ssl()`), `connector_enabled === 1`, AND valid `X-WPFQ-Key` (`hash_equals`).
2. Verify `kid` exists in stored trusted `wpfq_portal_pubkeys`.
3. Verify `sodium_crypto_sign_verify_detached( $sig, $raw_body, $pubkey )` *(note: `ext-sodium` bundled in PHP 7.2+; add explicit warning in Environment panel if a rare host stripped it, with opt-in HMAC-SHA256 fallback keyed to a separate `signing_secret` — NEVER reuse the bearer key!)*.
4. **Replay Protection:** Reject if `abs( time() - $issued_at ) > 120` OR `time() > $expires_at` OR `command_id` already exists in **`wpfq_commands_seen`** table (pruned after 24h via cron).
5. **Immutable Audit Log:** Both plugin (`wpfq_log`) AND portal (`audit_events`: `org_id, user_id, site_id, command_id, action, payload_hash, before_hash, after_hash, result, ip, ts`) record every write permanently!

### Reverse Direction (Plugin Push → Portal)
- On scan completion or fatal `.maintenance`/admin-user event, plugin POSTs signed summary using its **own** per-site secret (`HMAC-SHA256(site_secret, raw_body + '.' + ts)`) to `POST https://portal/api/ingest/event`. Portal validates timestamp (`±120s`) + HMAC + site ID.

---

## 3. Core Portal PostgreSQL Tables (Key Slice)

- `orgs` (`id, name, plan_tier, site_limit, seat_limit, paddle_sub_id, white_label_json`)
- `org_members` (`org_id, user_id, role: owner|admin|editor|viewer`)
- `sites` (`id, org_id, url, host_ip, name, site_key_enc, pubkey_kid, scan_interval_min, next_scan_at, last_scan_at, health_status, wp_version, php_version, builder, pending_updates_count, open_high_count, stale_maint_alert`)
- `site_findings_summary` (`site_id, fingerprint, type, status, priority, post_id, source_url, target_url, anchor_text, detail_json, updated_at`) — *indexed `(org_id, status, priority DESC)` for instant Priority Inbox!*
- `commands` (`id, org_id, site_id, actor_user_id, action, args_json, status: queued|sent|done|failed|dead, attempts, response_json, created_at, finished_at`)
- `fleet_sr_jobs` (`id, org_id, find_str, replace_str, mode, status: dry_run|approved|running|done|rolled_back, site_ids_json`)
- `alert_rules` & `audit_events` *(append-only)*

---

## 4. What Breaks at **100 Sites/User** and **1,000 Users (100,000 Sites)** — & Exact Fixes

| Failure Mode | Trigger Scale | Why It Breaks | Exact Architectural Fix |
| --- | --- | --- | --- |
| **Shared-Host IP Self-DDoS** | **100 sites/user** | Agencies put 30–80 client sites on *one* reseller cPanel/LiteSpeed IP! Firing 50 parallel scans/updates hits CPU/NPROC limits → `503`s & ModSecurity bans! | Resolve `host_ip` (cached) and enforce **BullMQ concurrency semaphore = max 2 active jobs per `host_ip`**! |
| **Thundering-Herd Cron Stampede** | **1,000 users (100k sites)** | Hourly scans firing at `:00` = **1,667 requests/sec** spike hammering portal + workers. | **Jittered scheduling:** assign deterministic random offset (`hash(site_id) % interval`) + spread across full 60-min window (~28 sites/sec steady load!). |
| **Priority Inbox Query Slowdown** | **100k sites × ~50 findings = 5M rows** | Live cross-site `GROUP BY` / `ORDER BY` over unindexed JSON scans kills Postgres CPU. | Materialize rollup counters (`open_high_count`, `pending_updates_count`) on `sites` table on every scan ingest; index `site_findings_summary(org_id, status, priority DESC)` + paginate inbox at 50 rows! |
| **Stuck `.maintenance` Site Outage** | Any scale | Host kills PHP worker mid-upgrade leaving `.maintenance` on disk. | Portal schedules a **+3 min post-update health probe** (`GET /`). If `503` + `"Briefly unavailable"`, fire emergency alert + **1-click retry `maintenance_off` + manual FTP instructions**! |
| **Bulk Update Domino Breakage** | **100 sites/user** | Updating Elementor/WooCommerce on 60 sites simultaneously breaks all 60 at once if a release is buggy! | **Canary Rollout Mode:** Update **1 site first** → verify HTTP 200 + zero new PHP fatal + visual/title check → **wait for human click** (or auto-halt fleet if canary fails!). |
| **Broken/Deactivated Plugin Noise** | **100k sites** | 10% churned/dead sites retrying every hour wastes 10k jobs/hr. | **Exponential backoff:** 3 consecutive failures → `6h → 24h → paused (needs attention)` + email owner once! |
| **Support Queue Explosion** | **1,000 users** | Weird shared hosts, firewall blocks, old PHP. | Pre-flight **Environment & Firewall Self-Test** inside plugin + copyable diagnostic bundle + automated docs for Cloudflare WAF allowlisting of portal egress IPs! |

### Portal Infra Cost Estimate (10k vs 100k Connected Sites) `[ESTIMATE — verify live vendor pricing]`
- **10,000 sites (~200–300 agencies):** 1–2 small app/worker nodes (`$40–$80/mo`), managed Postgres (`$25–$60/mo`), Redis (`$10–$20/mo`), Resend (`$20/mo`), R2 (`<$5/mo`) → **`~$100–$185/mo`**.
- **100,000 sites (~1,000–2,000 agencies):** 3–6 scaled workers (`$180–$350/mo`), dedicated Postgres + read replica (`$200–$450/mo`), Redis cluster (`$40–$80/mo`), Resend/SES (`$60–$150/mo`), R2 + monitoring (`$25–$50/mo`) → **`~$500–$1,100/mo`** *(`$0.005–$0.011 / site / mo` — **95%+ gross software margin before support!**)*.
