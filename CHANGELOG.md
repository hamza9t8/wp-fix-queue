# Changelog

## 0.1.0 — dogfood
- Batched scanner: broken internal/external, external redirect/unverified, orphans, link suggestions
- Prioritized queue UI, filters, CSV export
- Fixes: add link, replace URL, unlink, PHP redirect; snapshot rollback with edit-conflict refusal
- Environment panel with EOL warnings
- Portal connector (dark): site key + read-only REST status/queue

## 0.1.1
- Portal command endpoint: POST /wpfq/v1/command (apply/rollback/scan_start, site-key auth, allowlisted)

## 0.1.2 — external audit fixes (Antigravity audit, verified)
- P0: wp_slash on fix/rollback + persisted-content hash; wrap_first_mention protects Gutenberg comments/tags/shortcodes/code; wp_safe_remote_* + scheme filter (SSRF); external redirects allowlisted per-row
- P1: &amp; URL variants in replace/unlink; subdirectory redirect paths; CURRENT_TIMESTAMP defaults; mbstring guard; CSV formula-injection guard; connector HTTPS + rate limit; post_types whitelist; scan resume button

## 0.1.3
- One-click portal connection card at top of queue page: enables connector, generates key, copyable WPFQ1 connection code
