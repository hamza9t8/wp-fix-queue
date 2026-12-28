<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Storage. Queue + rollback state lives in custom tables, never transients
 * (object-cache eviction must not lose fix history). Schema is deliberately
 * MySQL 5.7 / MariaDB 10.4 safe: no window functions, CTEs, JSON functions
 * or MySQL-8-only collations.
 */
class WPFQ_DB
{
    public static function items_table()
    {
        global $wpdb;
        return $wpdb->prefix . 'wpfq_items';
    }

    public static function log_table()
    {
        global $wpdb;
        return $wpdb->prefix . 'wpfq_log';
    }

    public static function redirects_table()
    {
        global $wpdb;
        return $wpdb->prefix . 'wpfq_redirects';
    }

    public static function activate()
    {
        self::create_tables();
        if (!get_option('wpfq_settings')) {
            add_option('wpfq_settings', self::default_settings(), '', 'no');
        }
        if (!get_option('wpfq_site_key_hash')) {
            // Connector is off until the owner enables it; key exists so the
            // portal phase needs no migration.
            add_option('wpfq_site_key_hash', '', '', 'no');
        }
        update_option('wpfq_db_version', WPFQ_DB_VERSION, false);
    }

    public static function deactivate()
    {
        // Intentionally keep data: deactivation is not uninstall.
        wp_clear_scheduled_hook('wpfq_scheduled_scan');
    }

    public static function maybe_upgrade()
    {
        if (get_option('wpfq_db_version') !== WPFQ_DB_VERSION) {
            self::create_tables();
            update_option('wpfq_db_version', WPFQ_DB_VERSION, false);
        }
    }

    public static function default_settings()
    {
        return array(
            'post_types'        => array('post', 'page'),
            'check_external'    => 1,
            'safe_domains'      => '',
            'connector_enabled' => 0,
            'portal_url'        => '',
            'delete_on_uninstall' => 0,
        );
    }

    public static function settings()
    {
        $saved = get_option('wpfq_settings', array());
        return array_merge(self::default_settings(), is_array($saved) ? $saved : array());
    }

    private static function create_tables()
    {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset = $wpdb->get_charset_collate();
        $items = self::items_table();
        $log = self::log_table();
        $redirects = self::redirects_table();

        dbDelta("CREATE TABLE $items (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            fingerprint char(64) NOT NULL DEFAULT '',
            type varchar(32) NOT NULL DEFAULT '',
            status varchar(20) NOT NULL DEFAULT 'open',
            priority int(11) NOT NULL DEFAULT 50,
            post_id bigint(20) unsigned NOT NULL DEFAULT 0,
            source_url text NULL,
            target_url text NULL,
            anchor_text varchar(255) NOT NULL DEFAULT '',
            detail longtext NULL,
            created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
            updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
            PRIMARY KEY  (id),
            UNIQUE KEY fingerprint (fingerprint),
            KEY status_type (status, type),
            KEY post_id (post_id)
        ) $charset;");

        dbDelta("CREATE TABLE $log (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            item_id bigint(20) unsigned NOT NULL DEFAULT 0,
            action varchar(32) NOT NULL DEFAULT '',
            post_id bigint(20) unsigned NOT NULL DEFAULT 0,
            before_hash char(64) NOT NULL DEFAULT '',
            after_hash char(64) NOT NULL DEFAULT '',
            rollback_payload longtext NULL,
            user_id bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
            PRIMARY KEY  (id),
            KEY item_id (item_id)
        ) $charset;");

        dbDelta("CREATE TABLE $redirects (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            source_path varchar(255) NOT NULL DEFAULT '',
            target_url text NULL,
            status_code int(11) NOT NULL DEFAULT 301,
            hits bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
            PRIMARY KEY  (id),
            UNIQUE KEY source_path (source_path)
        ) $charset;");
    }

    /** Insert or refresh a finding. Dismissed/applied items are never resurrected by a rescan. */
    public static function upsert_item($type, $priority, $post_id, $source_url, $target_url, $anchor, $detail)
    {
        global $wpdb;
        $fingerprint = hash('sha256', implode('|', array($type, $post_id, $source_url, $target_url, $anchor)));
        $now = current_time('mysql');
        $existing = $wpdb->get_row($wpdb->prepare(
            'SELECT id, status FROM ' . self::items_table() . ' WHERE fingerprint = %s',
            $fingerprint
        ));
        if ($existing) {
            if ($existing->status === 'open') {
                $wpdb->update(self::items_table(), array(
                    'priority'   => $priority,
                    'detail'     => wp_json_encode($detail),
                    'updated_at' => $now,
                ), array('id' => $existing->id));
            }
            return (int) $existing->id;
        }
        $wpdb->insert(self::items_table(), array(
            'fingerprint' => $fingerprint,
            'type'        => $type,
            'status'      => 'open',
            'priority'    => $priority,
            'post_id'     => $post_id,
            'source_url'  => $source_url,
            'target_url'  => $target_url,
            'anchor_text' => $anchor,
            'detail'      => wp_json_encode($detail),
            'created_at'  => $now,
            'updated_at'  => $now,
        ));
        return (int) $wpdb->insert_id;
    }

    public static function get_item($id)
    {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . self::items_table() . ' WHERE id = %d', $id));
    }

    public static function set_status($id, $status)
    {
        global $wpdb;
        return $wpdb->update(self::items_table(), array(
            'status'     => $status,
            'updated_at' => current_time('mysql'),
        ), array('id' => $id));
    }

    public static function counts()
    {
        global $wpdb;
        $rows = $wpdb->get_results(
            'SELECT type, status, COUNT(*) AS n FROM ' . self::items_table() . ' GROUP BY type, status'
        );
        $out = array();
        foreach ($rows as $r) {
            $out[$r->type][$r->status] = (int) $r->n;
        }
        return $out;
    }

    public static function log($item_id, $action, $post_id, $before, $after, $payload)
    {
        global $wpdb;
        $wpdb->insert(self::log_table(), array(
            'item_id'          => $item_id,
            'action'           => $action,
            'post_id'          => $post_id,
            'before_hash'      => $before ? hash('sha256', $before) : '',
            'after_hash'       => $after ? hash('sha256', $after) : '',
            'rollback_payload' => $payload ? wp_json_encode($payload) : null,
            'user_id'          => get_current_user_id(),
            'created_at'       => current_time('mysql'),
        ));
        return (int) $wpdb->insert_id;
    }
}
