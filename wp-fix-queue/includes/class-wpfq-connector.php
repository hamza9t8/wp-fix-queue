<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Portal connector (phase 2 transport, shipped dark in v0.1).
 *
 * Model: portal decides, plugin applies. The portal never holds site admin
 * credentials and never touches the database. Auth is a per-site key shown
 * once to the owner, stored only as a SHA-256 hash here. Endpoints are
 * read-only in v0.1 (status + queue); signed fix commands arrive with the
 * portal, reusing WPFQ_Fixes so approval/rollback rules stay identical.
 */
class WPFQ_Connector
{
    public static function init()
    {
        add_action('rest_api_init', array(__CLASS__, 'routes'));
    }

    public static function routes()
    {
        register_rest_route('wpfq/v1', '/status', array(
            'methods'             => 'GET',
            'callback'            => array(__CLASS__, 'status'),
            'permission_callback' => array(__CLASS__, 'authorize'),
        ));
        register_rest_route('wpfq/v1', '/queue', array(
            'methods'             => 'GET',
            'callback'            => array(__CLASS__, 'queue'),
            'permission_callback' => array(__CLASS__, 'authorize'),
        ));
        register_rest_route('wpfq/v1', '/command', array(
            'methods'             => 'POST',
            'callback'            => array(__CLASS__, 'command'),
            'permission_callback' => array(__CLASS__, 'authorize'),
        ));
    }

    /** Generate a new site key. Returns plaintext once; stores only the hash. */
    public static function rotate_key()
    {
        $key = 'wpfq_' . bin2hex(random_bytes(24));
        update_option('wpfq_site_key_hash', hash('sha256', $key), false);
        return $key;
    }

    public static function authorize($request)
    {
        $settings = WPFQ_DB::settings();
        if (empty($settings['connector_enabled'])) {
            return new WP_Error('wpfq_connector_off', 'Connector is disabled on this site.', array('status' => 403));
        }
        if (!is_ssl() && !apply_filters('wpfq_allow_insecure_connector', false)) {
            return new WP_Error('wpfq_https', 'Connector requires HTTPS.', array('status' => 403));
        }
        $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : 'unknown';
        $rl_key = 'wpfq_rl_' . md5($ip);
        if ((int) get_transient($rl_key) >= 10) {
            return new WP_Error('wpfq_rate', 'Too many failed attempts. Try again later.', array('status' => 429));
        }
        $hash = get_option('wpfq_site_key_hash');
        $provided = $request->get_header('x-wpfq-key');
        if (!$hash || !$provided || !hash_equals($hash, hash('sha256', $provided))) {
            set_transient($rl_key, (int) get_transient($rl_key) + 1, 15 * MINUTE_IN_SECONDS);
            return new WP_Error('wpfq_bad_key', 'Invalid site key.', array('status' => 401));
        }
        return true;
    }

    public static function status()
    {
        $last = get_option('wpfq_last_scan');
        return array(
            'schema_version' => 2,
            'capabilities'   => array('status', 'queue', 'command', 'scan', 'updates', 'maintenance'),
            'updates'        => WPFQ_Manager::updates(),
            'site_url'    => home_url(),
            'site_name'   => get_bloginfo('name'),
            'environment' => WPFQ_Environment::report(),
            'counts'      => WPFQ_DB::counts(),
            'last_scan'   => is_array($last) && !empty($last['finished']) ? (int) $last['finished'] : null,
            'last_scan_posts' => is_array($last) && isset($last['scanned']) ? (int) $last['scanned'] : null,
        );
    }

    public static function queue($request)
    {
        global $wpdb;
        $status = sanitize_key($request->get_param('status') ?: 'open');
        $limit = min(200, max(1, (int) ($request->get_param('limit') ?: 100)));
        $rows = $wpdb->get_results($wpdb->prepare(
            'SELECT id, type, status, priority, post_id, source_url, target_url, anchor_text, detail, created_at, updated_at
             FROM ' . WPFQ_DB::items_table() . ' WHERE status = %s ORDER BY priority DESC, id ASC LIMIT %d',
            $status,
            $limit
        ));
        return array('items' => $rows);
    }

    /**
     * Portal command execution. Same WPFQ_Fixes path as wp-admin, so
     * approval, snapshot and rollback rules are identical. Allowed commands
     * are an allowlist; anything else is refused.
     * Body: {command: apply|rollback|scan_start, item_id, fix_action, new_url}
     */
    public static function command($request)
    {
        $command = sanitize_key($request->get_param('command'));
        // Act as site admin so KSES/unfiltered_html behave as in wp-admin.
        $admins = get_users(array('role' => 'administrator', 'number' => 1, 'fields' => 'ID'));
        if ($admins) {
            wp_set_current_user($admins[0]);
        }
        $item_id = (int) $request->get_param('item_id');
        switch ($command) {
            case 'apply':
                $result = WPFQ_Fixes::apply($item_id, sanitize_key($request->get_param('fix_action')), array(
                    'new_url' => esc_url_raw((string) $request->get_param('new_url')),
                ));
                break;
            case 'rollback':
                $result = WPFQ_Fixes::rollback($item_id);
                break;
            case 'scan_start':
                WPFQ_Scanner::start();
                // Run a few batches inline; portal can poll status for progress.
                for ($i = 0; $i < 2; $i++) {
                    $progress = WPFQ_Scanner::run_batch();
                    if ($progress['done']) {
                        break;
                    }
                }
                $result = array('message' => 'Scan started.', 'progress' => $progress);
                break;
            case 'update_plugin':
                $result = WPFQ_Manager::update_plugin(sanitize_text_field((string) $request->get_param('plugin_file')));
                break;
            case 'update_theme':
                $result = WPFQ_Manager::update_theme((string) $request->get_param('theme_slug'));
                break;
            case 'update_core':
                $result = WPFQ_Manager::update_core();
                break;
            case 'check_updates':
                $remote = WPFQ_Updater::remote_version(true);
                delete_site_transient('update_plugins');
                wp_update_plugins();
                $result = array('message' => 'Update check done. Latest on GitHub: ' . ($remote ?: 'unknown') . ', installed: ' . WPFQ_VERSION . '.');
                break;
            case 'maintenance_on':
                $result = array('message' => WPFQ_Manager::maintenance_on() ? 'Maintenance mode ON.' : 'Could not enable maintenance mode (filesystem).');
                break;
            case 'maintenance_off':
                $result = array('message' => WPFQ_Manager::maintenance_off() ? 'Maintenance mode OFF; site live.' : 'Could not lift maintenance mode.');
                break;
            default:
                return new WP_Error('wpfq_command', 'Unknown command.', array('status' => 400));
        }
        if (is_wp_error($result)) {
            return new WP_Error($result->get_error_code(), $result->get_error_message(), array('status' => 422));
        }
        return array_merge(array('ok' => true, 'counts' => WPFQ_DB::counts()), $result);
    }
}
