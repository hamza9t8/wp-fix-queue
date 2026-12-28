<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Environment report: the "will it behave on this host?" panel.
 * Also the data the portal will collect per site in phase 2.
 */
class WPFQ_Environment
{
    public static function report()
    {
        global $wpdb, $wp_version;
        $db_version = method_exists($wpdb, 'db_version') ? $wpdb->db_version() : '';
        $db_flavor = (stripos((string) $db_version, 'maria') !== false || self::is_mariadb()) ? 'MariaDB' : 'MySQL';
        $server = isset($_SERVER['SERVER_SOFTWARE']) ? sanitize_text_field(wp_unslash($_SERVER['SERVER_SOFTWARE'])) : 'unknown';

        $report = array(
            'php'            => PHP_VERSION,
            'wordpress'      => $wp_version,
            'db_flavor'      => $db_flavor,
            'db_version'     => $db_version,
            'server'         => $server,
            'memory_limit'   => ini_get('memory_limit'),
            'max_execution'  => (int) ini_get('max_execution_time'),
            'permalink'      => get_option('permalink_structure') ? get_option('permalink_structure') : 'plain',
            'multisite'      => is_multisite(),
            'cron_disabled'  => defined('DISABLE_WP_CRON') && DISABLE_WP_CRON,
            'object_cache'   => wp_using_ext_object_cache(),
            'https'          => is_ssl(),
            'plugin_version' => WPFQ_VERSION,
            'builder'        => self::builder(),
            'theme'          => wp_get_theme()->get('Name'),
        );
        $report['warnings'] = self::warnings($report);
        return $report;
    }

    public static function builder()
    {
        if (defined('ELEMENTOR_VERSION')) return 'Elementor ' . ELEMENTOR_VERSION;
        if (defined('ET_BUILDER_VERSION') || function_exists('et_setup_theme')) return 'Divi';
        $theme = wp_get_theme();
        $slug = strtolower($theme->get_template());
        if (strpos($slug, 'flatsome') !== false) return 'Flatsome';
        if (strpos($slug, 'kadence') !== false) return 'Kadence';
        if (defined('FL_BUILDER_VERSION')) return 'Beaver Builder';
        if (defined('BRICKS_VERSION')) return 'Bricks';
        return wp_is_block_theme() ? 'Block theme (Gutenberg)' : 'Classic/Gutenberg';
    }

    private static function is_mariadb()
    {
        global $wpdb;
        $v = $wpdb->get_var('SELECT VERSION()');
        return $v && stripos($v, 'mariadb') !== false;
    }

    public static function warnings($r)
    {
        $w = array();
        if (version_compare($r['php'], '8.3', '<')) {
            $w[] = sprintf('PHP %s is below the recommended 8.3+ (security support). The plugin works, the host should upgrade.', $r['php']);
        }
        if ($r['db_flavor'] === 'MySQL' && version_compare($r['db_version'], '8.4', '<')) {
            $w[] = sprintf('MySQL %s is end-of-life. Recommend 8.4 LTS.', $r['db_version']);
        }
        if ($r['db_flavor'] === 'MariaDB' && version_compare($r['db_version'], '10.11', '<')) {
            $w[] = sprintf('MariaDB %s is old. Recommend 10.11+ LTS.', $r['db_version']);
        }
        if ($r['max_execution'] > 0 && $r['max_execution'] < 30) {
            $w[] = 'max_execution_time under 30s: scans run in small batches, but large sites will need more batches.';
        }
        if ($r['cron_disabled']) {
            $w[] = 'WP-Cron is disabled: scheduled scans need a real server cron hitting wp-cron.php, or run scans manually.';
        }
        if (!$r['https']) {
            $w[] = 'Site is not on HTTPS. Fix before connecting the portal.';
        }
        return $w;
    }
}
