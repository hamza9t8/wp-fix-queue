# Dogfood checklist (per site)

Copy this per site. Real failures here beat assumptions — log everything, even "felt slow/confusing".

## Site
- URL / host / plan:
- Environment panel screenshot or copy (PHP, WP, DB, server, memory, cron):

## Install
- [ ] Zip uploads and activates without error
- [ ] No PHP warnings in wp-admin / error log
- [ ] Menu + queue page load fast, mobile wp-admin usable

## Scan
- [ ] Scan completes; note posts count + wall time + batches
- [ ] Spot-check 20 findings: true / false positive (log false ones with URL)
- [ ] Spot-check 10 known-good pages: anything wrongly flagged?
- [ ] External unverified list: how many are really fine (bot-blocked)?

## Fixes (one of each type the site has)
- [ ] Add internal link → check live page, anchor natural?
- [ ] Replace URL → live check
- [ ] Unlink → text preserved, layout intact?
- [ ] Create redirect → old URL 301s, hit counter moves
- [ ] Roll back each → content exactly restored?
- [ ] Edit a post after fix, then rollback → correctly refused?
- [ ] Elementor/builder page fix → clear flag, no silent no-op?
- [ ] Cache: fix visible to logged-out visitor without manual purge?

## Lifecycle
- [ ] Deactivate → site fine, data kept
- [ ] Reactivate → queue intact
- [ ] Rescan → dismissed/applied items do not resurrect
- [ ] CSV export opens clean

## Verdict
- Would you run this on a client site? What blocks you?
- Top 3 annoyances / missing features:
