# WP Fix Queue — Competitor Teardown

Date: 2026-12-28. Product under test: WordPress plugin — internal-link suggestions, orphan pages, broken links, prioritized fix queue, human approval + rollback, client maintenance reports.

Source quality note: vendor pages/help docs/forums = primary. Comparison/review sites in this niche are largely competitor SEO and affiliate content — their pricing tables are secondary, complaint summaries are "reported." Items flagged unverified below must not be quoted publicly without a live check. "Users beg for" has no public feature-request board for most tools; where inferred from complaints/gaps, it says so.

## The one-line verdict

Nobody owns the **fix queue** job. Internal-linking tools suggest links; SEO suites audit inside a bloated module stack; maintenance dashboards update/backup/report but don't fix content-level SEO debt. The gap is: one prioritized queue (broken + orphan + internal-link + redirect debt), human-approved one-click fixes with rollback, priced flat, light on the server, with a client report that proves the work. Every incumbent fails at least two of: relevance, approval workflow, rollback, server load, pricing sanity, reporting.

---

## 1. Link Whisper — in-editor suggestions plugin

**Does:** AI/semantic link suggestions in editor (inbound + outbound), orphan finder, broken-link/404 report, keyword auto-link rules, bulk insertion, URL changer, GSC clicks report. Free = suggestions you copy-paste manually; Premium one-click/bulk writes links into content (survive cancellation). Sources: https://linkwhisper.com/pricing/ · https://testedintelligence.com/link-whisper/

**Pricing:** annual only, all features every tier, metered AI credits: Starter $97/yr 1 site/2,000 credits; Growth $197 3 sites; Pro $297 10 sites; Agency $497 50 sites. 14-day refund on initial licence only — renewals excluded. Constant coupons, renewal at full price. https://linkwhisper.com/pricing/

**Complaints:** (1) Suggestion quality — irrelevant targets, weak/generic anchors, keyword-matching not semantics, too many links/paragraph; can't auto-approve blindly (Reddit summaries via https://www.techbusy.org/brands/link-whisper/). (2) Paywall anger — free "completely useless"; a reviewer paid ~$50 for AI analysis then found automation needed a second licence: https://wordpress.org/support/topic/charging-twice-for-site-analysis-and-plugin-functions/ (3) Support/refunds — activation failures, 5-day no-response on paid plan, renewal refund refusals: https://wordpress.org/support/topic/disappointed-with-my-recent-experience-with-linkwhisper/ (4) Undismissable admin banners, review begging: https://wordpress.org/support/plugin/link-whisper/reviews/?filter=2 (5) AI credit burn report (16.4M tokens/24h, older, unverified today): https://wordpress.org/support/topic/link-whisper-ai-tool-used-16414829-tokens-in-24-hours-2/

**Performance:** heaviest of the linking tools on-server. "Over 150 autoload wp_options… does not clean up on uninstall," ~10 custom tables (wpil_*), full scans on your hosting CPU/MySQL; 5k–20k-post sites risk admin lag/DB spikes. No independent benchmark — magnitude unverified. https://wordpress.org/support/topic/over-150-autoload-wp-options/ · https://www.blogmojo.com/wordpress-database-tables/

**Begged for (inferred):** truly semantic relevance + natural anchors; bulk approval for large archives (one-by-one dies at 3,000+ posts); unmetered/rollover credits or BYO API key; monthly billing; renewal refunds; clean uninstall.

**Lesson for us:** relevance + bulk approval queue is the product. Metered AI credits + renewal-refund refusal = trust poison. Clean uninstall is a feature.

## 2. Internal Link Juicer (ILJ) — keyword-rule auto-linker

**Does:** assign keywords per target post; auto-links matching phrases at render time. Caps, blacklist/whitelist, anchor variation. Pro: category/tag/ACF/builder linking, external/affiliate targets, silos, WP-CLI. No AI suggestions, no real orphan/broken reporting, no GSC. **Links are not written into content — deactivate and every link disappears.** https://wordpress.org/plugins/internal-links/

**Pricing:** free Basic; Pro $69.99/yr 1 site, $149.99 5, $189.99 10, **$1,299/yr unlimited** (7× cliff — recurring gripe). https://www.agencyshed.com/review/internal-link-juicer

**Complaints:** (1) Reliability dominates low reviews — blank dashboard, index stuck at 0, rebuild doesn't save, links vanish, blacklisted posts still linked, freezes (~50% of sampled 1–3★). https://wordpress.org/support/plugin/internal-links/ (2) Manual labour doesn't scale — keywords on every post; no keywords = never linked; exact-match anchor over-optimisation. (3) Free tier too limited to evaluate Pro. (4) Multilingual breakage.

**Performance:** vendor claims zero frontend cost; independent benchmark: +238KB memory, +20 DB queries, +124 PHP files per frontend load (heavier than 97% of 13,293 plugins on queries/files), page-load delta ~nil on clean site; uncached sites re-run every view. Index-rebuild timeouts on big sites are the practical pain. https://www.pluginfind.com/plugins/internal-links/

**Begged for (inferred):** semantic suggestions instead of hand-written keywords; orphan/broken/anchor-overuse reports; GSC prioritisation; links written into content or export-on-uninstall; sane unlimited pricing; index rebuild with progress/errors.

**Lesson for us:** render-time links = hostage model, users hate it. Write real links into content, permanently. Reliability of the index (progress, errors, resumable) is a differentiator, not plumbing. 100k+ installs, 4.7★/539 reviews proves demand for boring auto-linking done simply.

## 3. LinkBoss — cloud SaaS interlinking

**Does:** cloud semantic bulk interlinking (~5,000 links/batch claimed), free audit (orphans, dead-ends, anchor cannibalisation, structure map), GSC analytics, silos, broken-link checker, generated-context links, snapshot/undo, MCP server. Links written into content. https://linkboss.io/pricing/

**Pricing:** credit-metered insertion (1 credit in-sentence, 2 generated); credits **expire, no rollover**. Free 50 one-time credits; Launch $99/yr 1 site/200 credits/mo; Scale $333/yr 3 sites; Agency $891/yr 10 sites; Dominator $4,941/yr 50 sites. 10 sites costs 3× Link Whisper Pro. https://linkboss.io/pricing/

**Complaints:** thin evidence (G2 4.9 but 5 reviews; PH 17) — treat glow as unproven. Negatives: setup complexity (ACF/sync/category import needs support hand-holding), occasional bugs/repetitive suggestions, credit-expiry anxiety, separate cloud dashboard (no in-editor flow, content synced to their servers). https://www.g2.com/products/linkboss/reviews · https://www.trustpilot.com/review/linkboss.io

**Performance:** lightest on your server architecturally (cloud NLP); no independent benchmark — vendor claim unverified. Risk = sync failure/API dependency; hard 25k URL cap.

**Begged for (inferred):** rollover/unmetered credits; cheaper multi-site; in-editor suggestions; self-serve onboarding.

**Lesson for us:** cloud offload solves server load but creates credit anxiety + data-sync trust cost. Our wedge: local, deterministic (non-AI) relevance scoring + approval queue, no credits, no sync. Free full audit is a good funnel pattern — copy the pattern, not the meter.

## 4. Broken Link Checker by AIOSEO — cloud scanner

**Does:** standalone SaaS-connected plugin (not in main AIOSEO), cloud scanning: internal/external/image/video links, inline replace-everywhere, unlink, bulk actions, redirect-chain cleanup, exclusions (wildcard/regex), scheduled rechecks, email reports. No orphan workflow, no link suggestions. https://aioseo.com/pricing-broken-link-checker/ · https://aioseo.com/docs/using-broken-link-checker-to-find-and-fix-broken-links-and-images/

**Pricing:** sites + links/month meter: Free 250 links/1 site; Starter $4.99/mo 1,000; Plus $9.99 3 sites/10k; Premium $29.99 10 sites/50k; Elite $49.99 100 sites/500k. Billing interval at checkout unverified; free external-link entitlement conflicts between WP.org and docs — flag. https://aioseo.com/pricing-broken-link-checker/

**Complaints:** (1) "Free" needs account + often a credit card; support says card enables auto-upgrade on quota exceed — the #1 anger theme: https://wordpress.org/support/topic/makes-you-provide-cc-info/ (2) False positives — working links (55 to own homepage in one report) stay "broken" after recheck: https://wordpress.org/support/topic/many-reported-broken-links-are-not-broken/ (3) Quota opacity — quota fell 1,000→735 during a stuck scan of ~466 links (single report). (4) Polarised 3.8/5, 59 five-star vs 23 one-star: works if connected, onboarding alienates. https://plugintracker.dev/plugins/broken-link-checker-seo/reviews

**Performance:** cloud scan avoids local PHP-worker death; "zero impact" is vendor claim, no independent benchmark. Local index/cache tables still exist; changelog shows duplicate-row/stuck-scan fixes. Bot-blocked 401/403/429 pollute Broken report and burn quota. (Do not confuse with WPMU DEV's old local checker and its wp_blc_links host-ban history — different product.)

**Begged for:** truly free scan, no card, no auto-upgrade; usable free quota (250 links < one small blog with menus/images); "blocked/unverified" triage separate from broken, without quota burn; undo/history for bulk actions (competitor-sourced, unverified); transparent quota accounting.

**Lesson for us:** broken-link checking is a trust product: false positives + card wall + quota burn = 1-stars. Separate *broken* / *redirected* / *blocked-unverified* states, never auto-charge, show exactly what was checked and when. Local checking must be throttled/background or it gets hosts banned — the classic failure mode.

## 5. Rank Math (AI Link Genius, PRO)

**Does:** broadest in-suite system: internal/external audit (broken 4xx/5xx, redirects, timeouts, nofollow, robots-blocked), orphan-post filter, bulk update with preview/snapshots/rollback, keyword→URL maps with auto-link on publish, in-editor AI suggestions, export, REST API. Non-AI parts work in PRO; AI variations need separate Content AI subscription. https://rankmath.com/kb/how-to-do-link-audit/ · https://rankmath.com/blog/ai-link-genius/

**Pricing:** PRO $107.88/yr renewal, unlimited personal sites (client sites excluded); Business $335.88/yr ~100 client sites; Agency $779.88/yr ~500. Content AI separate from ~$6.99/mo; PRO includes 15-day AI trial that auto-converts. https://rankmath.com/pricing/

**Complaints:** (1) AI trial/billing surprise + cancellation/refund fights — top 1-star theme: https://wordpress.org/support/plugin/seo-by-rank-math/reviews/?filter=1 (2) Support/chatbot deflection. (3) Module bloat, overwhelming UI, unwanted AI prompts. (4) Link Genius: suggestions need review, over-linking risk, learning curve. Overall still 4.8/5 ~7,500 reviews — these are minority but loud.

**Performance:** audit of 9,683 URLs/23,299 links took ~20 min background; five Link Genius tables, 23,471 audit rows on a 2,253-post site; shared hosting struggles at 1,000+ posts (hands-on review). 403 bot-blocks (Perplexity/ChatGPT/Instagram) appear broken, no domain auto-exclusion. General Rank Math DB bloat reports (millions of postmeta rows) compound the reputation. https://gauravtiwari.org/rank-math-ai-link-genius/

**Begged for:** keyword-map positive scoping (category/post-type/date — exclusions exist, positive scoping unverified); domain safe-list for 403s; scheduled email audit digest; historical link-health graphs; WP-CLI; transparent AI cost per action.

**Lesson for us:** Rank Math proves audit+orphan+bulk+rollback belongs in one place — and proves users resent it arriving as one module in a bloated suite with a billing trap. A focused, light, no-trial-trap tool is the counter-position. Steal the digest/graph/WP-CLI wishlist.

## 6. Yoast SEO Premium — editorial assistant

**Does:** in-editor internal-link suggestions (prominent-words), orphaned-content workout (improve/remove/hide), cornerstone workout, redirect manager. **No broken-link scanner, no 404 monitor, no bulk/automatic insertion** in Free or Premium. https://yoast.com/help/how-to-use-the-yoast-seo-premium-orphaned-content-workout/ · https://plugincompare.com/plugins/yoast-seo/

**Pricing:** $118.80/yr **per site** (rose from $99 Jul 2025); no unlimited-personal tier; 10 sites ≈ $1,188/yr. https://fruitpunch.ai/review/yoast-seo-premium

**Complaints:** per-site agency cost; free-admin upsell/ad bloat ("Stop the bloat"); basics (redirects, internal linking, orphan finder) paywalled; false orphans from stale index (support: reset indexables, re-run optimization); orphan definition reportedly requires incoming **and** outgoing links — stricter than standard, inflates lists (verify current version); prominent-word suggestions semantically wrong sometimes ("apple pie" → Apple Inc., competitor-sourced). https://wordpress.org/support/topic/yoast-showing-orphan-content/

**Performance:** frontend small; admin/editor analysis can slow saves on large sites/budget hosting (anecdotal 4s→20–30s); indexable tables grow with every object type, stale rows accumulate; initial indexing CPU spike reported (single test). Shortcode/builder content parsing blind spots → wrong counts. https://github.com/Yoast/wordpress-seo/issues/16207

**Begged for (documented absence):** broken-link scanner + 404 monitor; bulk insertion across old posts; keyword-rule autolinking; orphan-fix queue with suggested sources; structure visualisation + trends; cheaper multi-site licensing; less upsell.

**Lesson for us:** Yoast's orphan *workout* (guided improve/remove/hide decisions) is the right UX shape — a queue of decisions, not a report. Per-site pricing at $118.80 is the resentment we price against.

## 7. MainWP — self-hosted maintenance, flat price

**Does:** free GPL Dashboard (your WP install) + Child per site. Core free unlimited: bulk/safe updates with rollback, built-in backups (since 6.4, to your S3/GDrive/Dropbox/SFTP), uptime, activity log, REST/WP-CLI/MCP. Pro: 30+ add-ons incl. Pro Reports, White Label, Team Control, Staging, Lighthouse. https://mainwp.com/

**Pricing:** **flat, no per-site fees**: Core free; Pro $29/mo, $199/yr, or **$599 lifetime**, unlimited sites. Hidden costs: dashboard hosting, backup storage, maintaining another WP install. https://mainwp.com/managewp-vs-mainwp/

**Complaints:** you-are-the-host learning curve; child disconnects (esp. same/shared server); scale pain — 230+ site agency: v6 sync slow, 500 errors until CPU/RAM added; Updates pages load full dataset for 300+ sites, browser freezes/PHP timeouts, staff confirm no server-side pagination until major rework; Network Activity can blow up DB. Counterpoint: 330-site user fine on dedicated server. https://community.mainwp.com/t/pagination-issues-still-unresolved-after-years/10291

**Performance/trust:** sizing: shared ≤30 sites, VPS >100; dashboard down = updates/backups/uptime all stop; WP-Cron lateness without real cron. Data stays on your server (trust upside); Child CVE history serious/recent (unauth object injection ≤6.2.1 CVSS 8.8 Oct 2026, auth bypass <6.1.2) — fleets that don't update Child are exposed.

**Begged for:** server-side pagination; reconnect-all (shipped 6.4.2); scoped backups; backup details in Pro Reports; staging/production marking; monitoring-only client mode.

**Client reports:** Pro Reports (Pro only) needs second Child Reports plugin per site, activity kept 100 days default (yearly reports need retention raised; nothing before install date). Deepest customisation (tokens, visual editor, edit PHP templates) but developer-shaped; conditional text needs PHP filters. PDF/email, no client portal. https://docs.mainwp.com/add-ons/agency/pro-reports-extension-overview

**Lesson for us:** flat/unlimited + lifetime option is beloved and proven at $199/yr/$599 — our pricing anchor. But self-hosted dashboard = support burden + scale ceiling; a per-site plugin with exportable reports avoids owning their infrastructure. Report data must exist from day one (no empty first report).

## 8. ManageWP (GoDaddy) — hosted, per-add-on per-site

**Does:** hosted dashboard, Worker plugin. Free core unlimited: bulk updates, 1-click login, monthly cloud backup (90 days), basic reports. Paid add-ons automate: premium backups (required for safe-update rollback), 60s uptime, security/performance, Advanced Reports, White Label, SEO ranking, Link Monitor (10k links/day), vulnerability protection. **No public API/CLI/MCP** — standout gap vs rivals. https://managewp.com/features/white-label/

**Pricing:** per-site per-add-on, billed in arrears: Backups/Vuln $2/site/mo; Uptime/Security/Performance/Reports/White Label/SEO/Link Monitor $1 each; bundles cap at 100 sites, all-in-one $150/mo. Realistic stack $5/site/mo, full menu ~$9. Cheapest start, hardest to predict. https://managewpalternatives.com/managewp-pricing

**Complaints:** post-GoDaddy stagnation is the story (Trustpilot 2.4 vs WP.org 92/100): support decay, bugs unfixed for years, clones/migrations "rarely work," updates crashing at 90 sites, false disconnects, billing confusion, billed after cancel, late payment disables everything for hours, dated UI, reporting "difficult to make attractive to the end customer." https://uk.trustpilot.com/review/managewp.com · https://www.capterra.co.uk/software/210350/managewp

**Performance/trust:** hosted (no server burden) but disconnects/hanging updates/failing clones are the performance story; Worker CVEs incl. unauth stored XSS via MWP-Key; phishing impersonation target; GoDaddy ownership itself drives churn to WP Umbrella.

**Begged for (inferred, no public roadmap):** API/CLI/MCP; reliable clone/migrate; reporting overhaul; trustworthy disconnect alerting; bug-fix pace over new paid add-ons.

**Client reports:** free = watermarked, from ManageWP email; Advanced $1/site = white-label, scheduled, bulk. Sections only show data for add-ons paid on that site; reports hang on "Generating" when a section lacks data or GA disconnects (their own troubleshooting doc); no template-code access. https://managewp.com/guide/client-report/

**Lesson for us:** à-la-carte per-site metering + watermarked free reports + stagnation = churn machine. Include reporting in base price, never watermark, never gate report sections behind add-ons. A report that hangs on missing data is worse than no report — always render, mark "no data" explicitly.

## 9. WP Umbrella — hosted, one flat per-site price

**Does:** hosted dashboard (France/EU), plugin per site, everything core in base: safe updates + auto-rollback with before/after screenshots, encrypted incremental backups (50-day retention), Patchstack vuln checks 6-hourly, hardening, uptime/PageSpeed/SSL/PHP-error monitoring, broken-link checks, white-label reports, unlimited team, API + MCP. Claims 100k+ sites/5k agencies (vendor). https://wp-umbrella.com/pricing/

**Pricing:** €1.99/site/mo flat, no tiers, no per-seat, pro-rata, 14-day trial no card, yearly −10%. Add-ons: Security €2/site, Hourly Backups €2.49/site. Predictable but linear forever; base+security at 100 sites = priciest of the three. No free plan.

**Complaints:** happiest users of the three (G2 4.9/135, support most-praised). Narrower: backup/restore reliability + silent connection loss stopping backups; slow backups/server load (competitor test, pre-speedup, unverified now); malware/firewall behind Security upsell; bulk-update-all-at-once caution; no export.

**Performance/trust:** backup lock-in — only their France servers, 50 days, no own-storage option, **no backup-failure alerts** (vendor tells you to check yourself); plugin CVEs (CSRF, unauth LFI ≤2.17.0); Cloudflare bot modes block sync → false "site down." EU/GDPR + human support = trust upside. https://support.wp-umbrella.com/en/articles/29-faqs-about-wp-umbrella-backup-feature

**Begged for (public Canny):** clone/migration + staging — requested Nov 2023, still contested whether fully shipped late 2026 (conflicting sources, unverified); broken-link checker was #1 voted (shipped — validates our wedge); selective restore; export. https://wp-umbrella.canny.io/features-request/p/cloning-and-migration-from-an-existing-backup

**Client reports:** included, white-label, 30+ languages, drag-ordered PDF sections, manual work entries **with time spent**, scheduled. Limits: default sender is their no-reply (must change for true white-label); activity retention ~30 days (secondary source); GA4-only analytics section.

**Lesson for us:** the modern bar: everything-included base, no-card trial, human support, reports included. Per-site linear pricing is the opening for flat agency pricing. Broken-link checking being their #1 requested feature proves maintenance buyers want content fixes inside the care-plan workflow — that's our queue.

---

## Feature gap map

### v0.1 — prove the queue (dogfood on Hamza's sites)
- Site scan (background, batched, resumable, progress + errors visible): posts/pages (+ CPTs), internal links in/out, orphan detection (zero incoming internal links — standard definition, stated in UI), broken internal links, redirect chains.
- **Prioritized fix queue**: one list, sorted by impact (broken > orphan with traffic potential > low internal-link count), each item = one decision: Approve / Edit / Dismiss (with reason, remembered).
- Internal-link suggestions: deterministic relevance (title/heading/keyword overlap, category/tag affinity — no AI, no credits), suggested anchor from target title/heading, insertion point preview in context. Human approves every link. Links written into content permanently.
- Broken-link fixes: replace URL everywhere / unlink / create redirect — each previewed, each reversible.
- **Rollback**: every applied fix logged with before/after; one-click undo per fix and per batch. (Rank Math has snapshots; AIOSEO reportedly lacks undo — we make it headline.)
- External broken-link check: throttled, cached, three states (broken / redirected / blocked-unverified), domain safe-list, never counts 403 bot-blocks as broken.
- Light footprint: no autoload bloat, indexed tables, batched cron with server-load guard, clean uninstall (option: keep or remove data), works PHP 8.x/MySQL/Apache/Nginx matrix tested.
- Export queue + fix log (CSV). No account, no card, no cloud sync.

### v0.2 — agency value
- Client maintenance report: fixes applied, orphans rescued, broken links cleared, before/after counts; white-label (logo/colours), PDF + email, scheduled; always renders (explicit "no data" states); data from day one; manual work entries with time.
- GSC integration (optional, BYO): prioritize orphans/broken by impressions/clicks; weekly email digest (new broken, orphan movement, fixes done).
- Anchor-overuse + over-linking guards (max links/post, anchor diversity warnings).
- Keyword→URL rules with positive scoping (category/post-type/date) + exclusions — the control Rank Math users beg for.
- Multi-site rollup via export/import or lightweight hub view (no self-hosted dashboard burden); WP-CLI commands; historical link-health graph.
- Redirect manager basics (404 log → suggested redirect target → approve).

### v1 — moat
- Publish guard: pre-publish checks (orphan risk, broken links in draft, internal-link minimum, redirect on slug change).
- Scheduled re-scans + regression alerts ("3 new broken links since Tuesday") with one-click queue.
- Care-plan mode: per-client site groups, report templates, team roles (technician vs approver), client approval link for fixes (no login).
- API/MCP surface (ManageWP's gap; MainWP/Umbrella already ship it — table stakes by v1).
- Image/alt-text + media-link checks; builder-content parsing (Elementor/Divi) done properly — Yoast's blind spot.

## Anti-features (do not build / do not do)
- **No AI credits, no metered anything** (Link Whisper/LinkBoss/AIOSEO resentment). Deterministic scoring; BYO-key only if ever.
- **No render-time links** (ILJ hostage model). Real links in content, survive uninstall/cancel.
- **No auto-apply without approval** as default; no blind bulk auto-linking (suggestion-quality complaints everywhere). Bulk = bulk *review*, fast keyboard-driven approve/reject.
- **No card-wall free tier, no auto-converting trial, no auto-upgrade on quota** (AIOSEO/Rank Math 1-star factories).
- **No watermarked reports, no add-on-gated report sections** (ManageWP).
- **No module-suite bloat / upsell banners / review begging** (Yoast/Link Whisper admin anger). One job, quiet admin.
- **No cloud sync of client content** in v0.x (LinkBoss trust cost); local-first, export everything.
- **No per-site linear pricing cliff** (ILJ $189→$1,299; Yoast $118.80/site; Umbrella linear forever).
- **No silent failures**: scans, backups-of-state, reports must alert on failure (Umbrella's no-failure-alert gap). Progress, errors, last-run timestamps visible.
- **No DB/autoload bloat, no dirty uninstall** (Link Whisper). Publish our footprint numbers.
- **No fake "orphan" definition games** (Yoast incoming+outgoing). State definitions in UI.
- Not a backup/security/uptime suite — integrate/report alongside MainWP/Umbrella, don't fight them head-on in v0.x.

## Pricing / packaging lessons
- Anchors buyers already accept: MainWP Pro $199/yr or $599 lifetime unlimited; Link Whisper $97–497/yr by sites; ILJ $69.99–189.99/yr; Umbrella €1.99/site/mo all-in; Yoast $118.80/site/yr (resented); ManageWP $5/site/mo realistic stack (resented at scale).
- Flat beats per-site for agencies once fleet >10; per-site linear is the churn opening. Founding test already set: $99 solo (10 sites) / $199 agency (50 sites) lifetime + $49–79/yr Plus — sits under MainWP lifetime, above ILJ entry, credible.
- Everything-included base (Umbrella) beats à-la-carte (ManageWP) and credit meters (LinkBoss/AIOSEO). Report included, never watermarked.
- Refund policy is marketing: 14-day initial-only + renewal refusal (Link Whisper) vs Umbrella no-card trial. Offer no-card trial / generous refund, say renewal price upfront, lock founding renewals.
- Free tier must be genuinely usable to evaluate (ILJ/AIOSEO complaint) but not the whole product: free = scan + queue + limited approvals; paid = unlimited fixes, reports, scheduling, multi-site.
- Lifetime works in this niche (MainWP $599) because COGS ≈ 0 local plugin — but pair with yearly Plus for updates/support sustainability; AppSumo later needs ≤$49 differentiated SKU (fewer sites, no white-label) to protect founding pricing.
- Support responsiveness is Umbrella's #1 praised feature and ManageWP/Link Whisper's #1 complaint — budget support as a feature, publish response times.

## Unverified — check live before quoting
Link Whisper install count (30k WP.org vs 50k vendor) and current credit-burn behaviour; ILJ trial auto-convert terms; LinkBoss performance/review authenticity; AIOSEO free external-link entitlement + checkout billing interval + undo absence; Rank Math keyword-map positive scoping; Yoast current orphan definition; ManageWP bundle-exclusion details and >100-site pricing; WP Umbrella migration/staging ship status, €180 malware-removal fee, backup speed post-2026; MainWP resource-spike figures and competitor safe-update test.
