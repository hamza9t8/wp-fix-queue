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
        $hash = get_option('wpfq_site_key_hash');
        $provided = $request->get_header('x-wpfq-key');
        if (!$hash || !$provided || !hash_equals($hash, hash('sha256', $provided))) {
            return new WP_Error('wpfq_bad_key', 'Invalid site key.', array('status' => 401));
        }
        return true;
    }

    public static function status()
    {
        return array(
            'site_url'    => home_url(),
            'site_name'   => get_bloginfo('name'),
            'environment' => WPFQ_Environment::report(),
            'counts'      => WPFQ_DB::counts(),
            'last_scan'   => get_option('wpfq_last_scan'),
        );
    }

    public static function queue($request)
    {
        global $wpdb;
        $status = sanitize_key($request->get_param('status') ?: 'open');
        $limit = min(200, max(1, (int) ($request->get_param('limit') ?: 100)));
        $rows = $wpdb->get_results($wpdb->prepare(
            'SELECT id, type, status, priority, post_id, source_url, target_url, anchor_text, created_at, updated_at
             FROM ' . WPFQ_DB::items_table() . ' WHERE status = %s ORDER BY priority DESC, id ASC LIMIT %d',
            $status,
            $limit
        ));
        return array('items' => $rows);
    }
}
