# Changelog

## 0.1.0 — dogfood
- Batched scanner: broken internal/external, external redirect/unverified, orphans, link suggestions
- Prioritized queue UI, filters, CSV export
- Fixes: add link, replace URL, unlink, PHP redirect; snapshot rollback with edit-conflict refusal
- Environment panel with EOL warnings
- Portal connector (dark): site key + read-only REST status/queue

## 0.1.1
- Portal command endpoint: POST /wpfq/v1/command (apply/rollback/scan_start, site-key auth, allowlisted)
