<?php
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}
$settings = get_option('wpfq_settings', array());
if (empty($settings['delete_on_uninstall'])) {
    return; // Keep queue/history unless the owner opted into deletion.
}
global $wpdb;
foreach (array('wpfq_items', 'wpfq_log', 'wpfq_redirects') as $t) {
    $wpdb->query('DROP TABLE IF EXISTS ' . $wpdb->prefix . $t); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- table name from prefix only
}
foreach (array('wpfq_settings', 'wpfq_db_version', 'wpfq_site_key_hash', 'wpfq_scan_state', 'wpfq_last_scan') as $opt) {
    delete_option($opt);
}
