# 02 — Prioritized Fix List & WordPress.org Submission Readiness

**Target:** Clean `v0.3.4` (dogfood-safe) → `v0.4.0` (WP.org-submittable + portal-ready). Every item lists exact `file:line` in `hamza9t8/wp-fix-queue` (`3231c95`).

---

## 1. P0 Critical Fixes (Must Ship Before Fleet-Wide Updates or Charging Anyone)

### P0-1 · Fix `.maintenance` Permanent-Brick Bug (`class-wpfq-manager.php:94-103`)
- **Risk:** PHP `Error`/`TypeError`, OOM, or `max_execution_time` timeout mid-upgrade bypasses `catch (Exception $e)` and leaves `.maintenance` stuck on disk forever.
- **Patch:**
```php
private static function in_maintenance($fn)
{
    $file = ABSPATH . '.maintenance';
    $token = time();
    if (file_put_contents($file, '<?php $upgrading = ' . $token . '; ?>') === false) {
        return new WP_Error('wpfq_fs_maint', 'Could not create .maintenance file.');
    }
    $cleaned = false;
    $cleanup = function () use ($file, $token, &$cleaned) {
        if ($cleaned || !file_exists($file)) { return; }
        $raw = @file_get_contents($file);
        if ($raw !== false && strpos($raw, (string) $token) !== false) {
            @unlink($file);
        }
        $cleaned = true;
    };
    register_shutdown_function($cleanup);
    try {
        $result = $fn();
    } catch (Throwable $e) { // PHP 7.0+ catches Fatal/TypeError too
        $result = new WP_Error('wpfq_update_exception', $e->getMessage());
    } finally {
        $cleanup();
    }
    return $result;
}
```
Also pre-check `WP_Filesystem()` (`get_filesystem_method() === 'direct'`) before calling `in_maintenance()`, and validate `$result === false` inside `update_core()` + `delete_site_transient('update_core')`.

### P0-2 · Fix `reconcile()` Timezone Double-Shift + Invisible `resolved` Status (`class-wpfq-scanner.php:267-278`, `class-wpfq-admin.php:248`)
- **Risk:** `date() + gmt_offset` double-shifts non-UTC servers, either leaving dead findings open forever or falsely resolving brand-new findings instantly. Also skips checking `MAX_EXTERNAL` overflow.
- **Patch:**
  1. In `start()`, store `'started_mysql' => current_time('mysql')` and `'external_capped' => false` (set `true` if `count($state['external']) >= self::MAX_EXTERNAL`).
  2. In `reconcile()`, skip external types if `$state['external_capped']` or `!$settings['check_external']`, and compare directly against `$state['started_mysql']` (same timezone source as `upsert_item()`!).
  3. Add `'resolved'` to the status filter tab array in `class-wpfq-admin.php:248` (`array('open', 'applied', 'resolved', 'dismissed')`).

### P0-3 · Fix `WPFQ_Updater::remote_version()` Cache Bypass (`class-wpfq-updater.php:37-51`)
- **Risk:** On up-to-date sites, `$cached > WPFQ_VERSION` is `false`, so every check ignores the transient and hammers GitHub (`raw.githubusercontent.com`) synchronously!
- **Patch:**
```php
public static function remote_version($force = false)
{
    if (!$force) {
        $cached = get_transient('wpfq_remote_version');
        if (is_array($cached) && isset($cached['version'])) {
            return $cached['version'];
        }
    }
    $res = wp_remote_get(self::RAW_HEADER, array('timeout' => 8));
    if (is_wp_error($res) || wp_remote_retrieve_response_code($res) !== 200) {
        // Negative-cache failures for 5 min so GitHub outages don't stall wp-admin.
        set_transient('wpfq_remote_version', array('version' => WPFQ_VERSION), 5 * MINUTE_IN_SECONDS);
        return null;
    }
    if (!preg_match('/^\s*\*\s*Version:\s*([0-9.]+)/m', wp_remote_retrieve_body($res), $m)) {
        return null;
    }
    set_transient('wpfq_remote_version', array('version' => $m[1]), 15 * MINUTE_IN_SECONDS);
    return $m[1];
}
```
Also: **remove `wp_update_plugins()` / `wp_update_themes()`** from synchronous `GET /wpfq/v1/status` (`class-wpfq-manager.php:43-44`) — read transients by default; refresh only when `?refresh=1`!

### P0-4 · Fix `uploads/wpfq-backups` Public Exposure & Rollback Safety (`class-wpfq-updater.php:145-208`)
- **Risk:** Apache 2.2 `Deny from all` is ignored on Nginx/OpenLiteSpeed, and timestamp-only filenames are trivially guessable.
- **Patch:**
  1. Write Apache 2.4 + 2.2 `.htaccess`:
     ```apache
     <IfModule mod_authz_core.c>
         Require all denied
     </IfModule>
     <IfModule !mod_authz_core.c>
         Deny from all
     </IfModule>
     ```
  2. Append a random 12-hex secret to backup filenames (`wp-fix-queue-0.3.3-20261229-040000-<rand>.zip`).
  3. Refuse update if `make_backup()` fails (filterable override for hosts lacking `ZipArchive`).
  4. In `handle_rollback()`, enforce strict regex + `realpath()` check inside `backup_dir()` + wrap `unzip_file()` in `WPFQ_Manager::in_maintenance()`.

### P0-5 · Fix `scan_start` REST Timeout + KSES Block + Connector Lockout (`class-wpfq-connector.php:58-67,120-127`, `class-wpfq-fixes.php:44,89`)
1. **`connector.php:120-127`:** Change `for ($i = 0; $i < 5; $i++)` to **1 batch max** (collect phase only!) and add `POST /wpfq/v1/command {command: "scan_step"}` so the portal drives batches without hitting 30s/100s timeouts.
2. **`connector.php:66`:** Call `delete_transient($rl_key)` on valid auth so transient count resets.
3. **`fixes.php:44`:** Skip `'/'` in `replace_url` variant matching (`if ($variant === '' || $variant === '/') { continue; }`).
4. **`fixes.php:89`:** When a fix is explicitly authorized via **signed portal command** (not arbitrary untrusted user), either (a) perform the fix using an allowlisted HTML transform while preserving existing `<iframe|script|style|form>` blocks verbatim, or (b) run `wp_set_current_user($admin_id)`? **Better & safer:** check whether the *diff* touches any `<iframe|script|style|form>` tag — if unchanged and caller passes verified `portal_authorized` context, call `kses_remove_filters()` *only for that single `wp_update_post()` call*, then immediately restore `kses_init_filters()` in `finally`!

### P0-6 · Stop Mutable `refs/heads/main` Self-Update (Before External Users!)
- Never pull `refs/heads/main` for real customer sites! Either **(a)** move to **WordPress.org** updates exclusively (recommended!), or **(b)** pin GitHub Updater to **immutable release tags** + SHA-256 verification inside your non-WP.org Pro/Dogfood build only.

---

## 2. P1 High Fixes (Before External Beta / WP.org)

| ID | File : Line | Fix Required |
| --- | --- | --- |
| **P1-1** | `class-wpfq-scanner.php:27-35,67` | Move scan graph (`posts`, `inbound`, `external`) out of single `wp_options` row into custom table `wpfq_scan_queue` (fixes 1 MB Redis/Memcached limit at 3k–10k posts). |
| **P1-2** | `class-wpfq-scanner.php:115-117` | Store **all** `post_id` occurrences per external URL (check HTTP **once**, create fix items for **all 25** posts linking to the dead URL). |
| **P1-3** | `class-wpfq-admin.php:189` | Add real pagination (`paged`, `LIMIT 50 OFFSET ...`, `COUNT(*)`) — currently items 201+ are unreachable! |
| **P1-4** | `class-wpfq-admin.php:138-144,413` | Update copy near `WPFQ1` connect code: clearly warn that pasting grants **updates + maintenance + fix execution**, not just read-only queue access. Also remove inline `onclick="..."` JS — move to `admin.js`. |
| **P1-5** | `class-wpfq-scanner.php:356` | Upgrade `keyphrase()` to Unicode (`/[^\p{L}\p{N}]+/u` + `mb_strtolower` fallback) so non-English sites work. |
| **P1-6** | `class-wpfq-redirects.php:21-38` & `admin.php:309` | Reject self-redirect loops (`$source_path === $target_path`); add Delete/Edit controls on Redirects screen. |
| **P1-7** | `uninstall.php:13` | Also delete `wpfq_remote_version`, `wpfq_connect_code_*`, `wpfq_new_key_*`, `wpfq_rl_*`, `wpfq_scheduled_scan` cron, and `uploads/wpfq-backups/` directory (when `delete_on_uninstall` is checked). |
| **P1-8** | `class-wpfq-admin.php:243,277` & `class-wpfq-manager.php:108` | Replace legacy `date_i18n()` → `wp_date()`; null-check `get_edit_post_link()`; simplify broken-looking `if (is_wp_error(validate_plugin($file)))`. |
| **P1-9** | `.github/workflows/ci.yml` *(missing)* | Add CI running `php -l` across PHP **7.4, 8.2, 8.3, 8.4**, PHPCS (`WordPress-Core`/`Extra` basics), and `tests/smoke.php` expanded for `&amp;`, Gutenberg JSON, `reconcile()` timezone, `.maintenance` Throwable, and KSES! |

---

## 3. WordPress.org Submission Readiness Checklist (What Reviewers WILL Reject)

| WP.org Rule / Guideline | Current Status | Exact Rejection Trigger & Fix |
| --- | :---: | --- |
| **Guideline 4 & 8: No External Self-Updater** | **AUTO-REJECT** | `wp-fix-queue.php:42` loads `WPFQ_Updater::init()` unconditionally (pulls updates from GitHub). **MUST strip `class-wpfq-updater.php` & all GitHub update references from the WP.org release zip!** *(Use a build script `scripts/build-wporg.py` that omits `class-wpfq-updater.php`, wraps `class_exists('WPFQ_Updater')` checks, and removes the "Plugin updates" GitHub block from `admin.php`.)* |
| **`Stable tag` == `Version`** | **AUTO-REJECT** | `wp-fix-queue.php` says `0.3.3`, **`readme.txt:7` says `0.1.2`!** Must match identically. |
| **Guideline 5/6: SaaS / External Services Disclosure** | **PASS (update for push)** | `readme.txt` already includes `== External services ==`. Once push/portal URL goes live, add **exact portal URL, Privacy Policy URL, Terms URL, and what data leaves the site**. |
| **Guideline 1/4: GPL + No Obfuscation / Upsell Nagging** | **PASS** | Clean readable PHP, GPL-2.0-or-later, zero tracking, dark-by-default connector! |
| **Localization (`i18n`) & Plugin Check (PCP)** | **WARN / FIX** | `Text Domain: wp-fix-queue` declared, **0 strings wrapped** in `__()` / `esc_html__()`, missing `load_plugin_textdomain()`. Run official **Plugin Check (PCP)** plugin locally and resolve every `ERROR`. |
| **WP.org `readme.txt` Polish** | **PARTIAL** | Add `== Frequently Asked Questions ==`, `== Screenshots ==` descriptions, upgrade notice, and full changelog. Keep `Tags:` ≤ 5 tags. |
| **Assets Needed in `/assets/` (SVN)** | **MISSING** | Create `icon-128x128.png`, `icon-256x256.png`, `banner-772x250.png`, `banner-1544x500.png`, and `screenshot-1.png` … `screenshot-5.png` (clean UI screenshots: Queue, Fix Preview, Rollback, Redirects, Environment Panel). |
| **Security Review Focus (WP.org Security Team)** | **MUST FIX** | Fix P0-1 (`Throwable`/shutdown `.maintenance`), P0-4 (backups `.htaccess` + random suffix + `realpath`), and document `POST /command` strictly opt-in + signed Ed25519 commands! |
| **Dual-Distribution Build Strategy** | **RECOMMENDED** | Keep **one codebase**: GitHub Actions builds **two zips** per tag: (1) `wp-fix-queue-wporg.zip` (NO GitHub updater, WP.org directory updates, `readme.txt` clean), (2) `wp-fix-queue-dogfood.zip` (optional tagged-release updater for Hamza's own sites). |
