<?php
/**
 * Self-update from the public GitHub repo, with pre-update backup + rollback.
 *
 * - Checks the version header on GitHub main (cached 6h).
 * - Shows the standard WordPress "update available" prompt.
 * - Downloads the repo zipball; source-selection extracts the plugin folder.
 * - Before installing, zips the current plugin folder into
 *   uploads/wpfq-backups/ so the previous version can be restored from
 *   Fix Queue > Environment & Settings if anything goes wrong.
 */

if (!defined('ABSPATH')) {
    exit;
}

class WPFQ_Updater
{
    const REPO = 'hamza9t8/wp-fix-queue';
    const RAW_HEADER = 'https://raw.githubusercontent.com/hamza9t8/wp-fix-queue/main/wp-fix-queue/wp-fix-queue.php';
    const ZIPBALL = 'https://codeload.github.com/hamza9t8/wp-fix-queue/zip/refs/heads/main';

    public static function init()
    {
        add_filter('pre_set_site_transient_update_plugins', array(__CLASS__, 'check_update'));
        add_filter('plugins_api', array(__CLASS__, 'plugin_info'), 10, 3);
        add_filter('upgrader_source_selection', array(__CLASS__, 'fix_source'), 10, 4);
        add_filter('upgrader_pre_install', array(__CLASS__, 'backup_before'), 10, 2);
        add_action('admin_post_wpfq_rollback_plugin', array(__CLASS__, 'handle_rollback'));
    }

    private static function basename()
    {
        return plugin_basename(WPFQ_FILE);
    }

    public static function remote_version($force = false)
    {
        if ($force) {
            delete_transient('wpfq_remote_version');
            delete_transient('wpfq_changelog');
        }
        $cached = get_transient('wpfq_remote_version');
        if ($cached) {
            return $cached;
        }
        $res = wp_remote_get(self::RAW_HEADER . '?t=' . time(), array('timeout' => 10, 'headers' => array('Cache-Control' => 'no-cache')));
        if (is_wp_error($res) || wp_remote_retrieve_response_code($res) !== 200) {
            return null;
        }
        if (!preg_match('/^\s*\*\s*Version:\s*([0-9.]+)/m', wp_remote_retrieve_body($res), $m)) {
            return null;
        }
        set_transient('wpfq_remote_version', $m[1], 15 * MINUTE_IN_SECONDS);
        return $m[1];
    }

    public static function check_update($transient)
    {
        if (empty($transient->checked)) {
            return $transient;
        }
        $remote = self::remote_version();
        if ($remote && version_compare($remote, WPFQ_VERSION, '>')) {
            $transient->response[self::basename()] = (object) array(
                'slug'        => 'wp-fix-queue',
                'plugin'      => self::basename(),
                'new_version' => $remote,
                'url'         => 'https://github.com/' . self::REPO,
                'package'     => self::ZIPBALL,
                'tested'      => '7.2',
                'requires_php' => '7.4',
            );
        } else {
            $transient->no_update[self::basename()] = (object) array(
                'slug'        => 'wp-fix-queue',
                'plugin'      => self::basename(),
                'new_version' => WPFQ_VERSION,
                'url'         => 'https://github.com/' . self::REPO,
                'package'     => '',
            );
        }
        return $transient;
    }

    public static function plugin_info($result, $action, $args)
    {
        if ($action !== 'plugin_information' || empty($args->slug) || $args->slug !== 'wp-fix-queue') {
            return $result;
        }
        $remote = self::remote_version();
        return (object) array(
            'name'          => 'WP Fix Queue',
            'slug'          => 'wp-fix-queue',
            'version'       => $remote ?: WPFQ_VERSION,
            'author'        => 'Hamza Ali',
            'homepage'      => 'https://github.com/' . self::REPO,
            'download_link' => self::ZIPBALL,
            'sections'      => array(
                'description' => 'Fix queue for WordPress sites, controlled from one portal. Updates come from the public GitHub repo; the previous version is backed up automatically before every update and can be restored from Fix Queue settings.',
                'changelog'   => self::changelog_html(),
            ),
        );
    }

    /** Release notes from the repo CHANGELOG, shown in View version details. */
    public static function changelog_html()
    {
        $cached = get_transient('wpfq_changelog');
        if ($cached) {
            return $cached;
        }
        $res = wp_remote_get('https://raw.githubusercontent.com/hamza9t8/wp-fix-queue/main/CHANGELOG.md?t=' . time(), array('timeout' => 10));
        if (is_wp_error($res) || wp_remote_retrieve_response_code($res) !== 200) {
            return '<p>See github.com/hamza9t8/wp-fix-queue for release notes.</p>';
        }
        $html = '';
        foreach (explode("\n", wp_remote_retrieve_body($res)) as $line) {
            $line = trim($line);
            if (strpos($line, '## ') === 0) {
                $html .= '<h4>' . esc_html(substr($line, 3)) . '</h4>';
            } elseif (strpos($line, '- ') === 0) {
                $html .= '<p>' . esc_html(substr($line, 2)) . '</p>';
            }
        }
        set_transient('wpfq_changelog', $html, HOUR_IN_SECONDS);
        return $html;
    }

    /** Repo zipball contains wp-fix-queue/ inside a wrapper folder; unwrap it. */
    public static function fix_source($source, $remote_source, $upgrader, $hook_extra)
    {
        $is_ours = (!empty($hook_extra['plugin']) && $hook_extra['plugin'] === self::basename())
            || (!empty($hook_extra['plugins']) && in_array(self::basename(), (array) $hook_extra['plugins'], true))
            || basename(rtrim($source, '/')) === 'wp-fix-queue-main';
        if (!$is_ours) {
            return $source;
        }
        global $wp_filesystem;
        $inner = trailingslashit($source) . 'wp-fix-queue';
        if (!$wp_filesystem->is_dir($inner)) {
            return new WP_Error('wpfq_bad_package', 'Update package did not contain the wp-fix-queue folder.');
        }
        $dest = trailingslashit($remote_source) . 'wp-fix-queue';
        if ($wp_filesystem->exists($dest)) {
            $wp_filesystem->delete($dest, true);
        }
        if (!$wp_filesystem->move($inner, $dest)) {
            return new WP_Error('wpfq_move_failed', 'Could not prepare the update package.');
        }
        return $dest;
    }

    public static function backup_dir()
    {
        $up = wp_upload_dir();
        return trailingslashit($up['basedir']) . 'wpfq-backups';
    }

    /** Zip the current plugin folder before WordPress replaces it. */
    public static function backup_before($response, $hook_extra)
    {
        $is_ours = (!empty($hook_extra['plugin']) && $hook_extra['plugin'] === self::basename())
            || (!empty($hook_extra['plugins']) && in_array(self::basename(), (array) $hook_extra['plugins'], true));
        if (!$is_ours) {
            return $response;
        }
        self::make_backup();
        return $response;
    }

    public static function make_backup()
    {
        if (!class_exists('ZipArchive')) {
            return false;
        }
        $dir = self::backup_dir();
        wp_mkdir_p($dir);
        // Protect backups from direct web access.
        if (!file_exists($dir . '/index.html')) {
            file_put_contents($dir . '/index.html', '');
        }
        if (!file_exists($dir . '/.htaccess')) {
            file_put_contents($dir . '/.htaccess', "Deny from all\n");
        }
        $file = $dir . '/wp-fix-queue-' . WPFQ_VERSION . '-' . gmdate('Ymd-His') . '-' . wp_generate_password(8, false) . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($file, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return false;
        }
        $base = plugin_dir_path(WPFQ_FILE);
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->isFile()) {
                $zip->addFile($f->getPathname(), 'wp-fix-queue/' . substr($f->getPathname(), strlen($base)));
            }
        }
        $zip->close();
        // Keep the 3 newest backups.
        $all = glob($dir . '/wp-fix-queue-*.zip') ?: array();
        sort($all);
        while (count($all) > 3) {
            @unlink(array_shift($all));
        }
        return $file;
    }

    public static function backups()
    {
        $all = glob(self::backup_dir() . '/wp-fix-queue-*.zip') ?: array();
        rsort($all);
        return array_map('basename', $all);
    }

    /** Restore a backup zip over the plugin folder. */
    public static function handle_rollback()
    {
        if (!current_user_can('install_plugins') || !check_admin_referer('wpfq_rollback_plugin')) {
            wp_die('Not allowed.');
        }
        $name = isset($_POST['backup']) ? sanitize_file_name(wp_unslash($_POST['backup'])) : '';
        $file = self::backup_dir() . '/' . $name;
        if (realpath($file) && strpos(realpath($file), realpath(self::backup_dir())) !== 0) {
            $file = '';
        }
        $ok = false;
        if ($name && file_exists($file)) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            WP_Filesystem();
            $result = unzip_file($file, WP_PLUGIN_DIR);
            $ok = !is_wp_error($result);
            if ($ok) {
                delete_transient('wpfq_remote_version');
            }
        }
        wp_safe_redirect(add_query_arg(array(
            'page' => 'wpfq-settings',
            'wpfq_msg' => rawurlencode($ok ? 'Rolled back to ' . $name . '. Everything else untouched.' : 'Rollback failed; current version left as-is.'),
        ), admin_url('admin.php')));
        exit;
    }
}
