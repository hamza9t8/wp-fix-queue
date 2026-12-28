<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Redirects run in PHP (template_redirect), never .htaccess:
 * .htaccess is ignored on Nginx and needs a restart on OpenLiteSpeed.
 */
class WPFQ_Redirects
{
    public static function init()
    {
        add_action('template_redirect', array(__CLASS__, 'maybe_redirect'), 1);
    }

    public static function add($source_path, $target_url, $code = 301)
    {
        global $wpdb;
        $source_path = trim($source_path, '/');
        if ($source_path === '') {
            return new WP_Error('wpfq_path', 'Source path is empty.');
        }
        $existing = $wpdb->get_var($wpdb->prepare(
            'SELECT id FROM ' . WPFQ_DB::redirects_table() . ' WHERE source_path = %s',
            $source_path
        ));
        if ($existing) {
            $wpdb->update(WPFQ_DB::redirects_table(), array('target_url' => $target_url, 'status_code' => $code), array('id' => $existing));
            return true;
        }
        $wpdb->insert(WPFQ_DB::redirects_table(), array(
            'source_path' => $source_path,
            'target_url'  => $target_url,
            'status_code' => $code,
            'created_at'  => current_time('mysql'),
        ));
        return true;
    }

    public static function remove($source_path)
    {
        global $wpdb;
        return $wpdb->delete(WPFQ_DB::redirects_table(), array('source_path' => trim($source_path, '/')));
    }

    public static function all()
    {
        global $wpdb;
        return $wpdb->get_results('SELECT * FROM ' . WPFQ_DB::redirects_table() . ' ORDER BY source_path ASC');
    }

    public static function maybe_redirect()
    {
        if (is_admin()) {
            return;
        }
        global $wpdb;
        $path = isset($_SERVER['REQUEST_URI']) ? wp_parse_url(sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])), PHP_URL_PATH) : '';
        $path = trim((string) $path, '/');
        $home_path = trim((string) wp_parse_url(home_url(), PHP_URL_PATH), '/');
        if ($home_path !== '' && strpos($path, $home_path . '/') === 0) {
            $path = substr($path, strlen($home_path) + 1);
        }
        if ($path === '') {
            return;
        }
        // Only act on 404s so a redirect can never shadow real content.
        if (!is_404()) {
            return;
        }
        $row = $wpdb->get_row($wpdb->prepare(
            'SELECT * FROM ' . WPFQ_DB::redirects_table() . ' WHERE source_path = %s',
            $path
        ));
        if ($row) {
            $wpdb->query($wpdb->prepare(
                'UPDATE ' . WPFQ_DB::redirects_table() . ' SET hits = hits + 1 WHERE id = %d',
                $row->id
            ));
            $target_host = wp_parse_url($row->target_url, PHP_URL_HOST);
            $allow = function ($hosts) use ($target_host) {
                if ($target_host) {
                    $hosts[] = $target_host;
                }
                return $hosts;
            };
            add_filter('allowed_redirect_hosts', $allow);
            wp_safe_redirect($row->target_url, (int) $row->status_code);
            remove_filter('allowed_redirect_hosts', $allow);
            exit;
        }
    }
}
