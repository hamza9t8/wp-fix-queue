<?php
if (!defined('ABSPATH')) {
    exit;
}

class WPFQ_Admin
{
    const CAP = 'manage_options';

    public static function init()
    {
        add_action('admin_menu', array(__CLASS__, 'menu'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'assets'));
        add_action('wp_ajax_wpfq_scan_batch', array(__CLASS__, 'ajax_scan'));
        add_action('wp_ajax_wpfq_scan_start', array(__CLASS__, 'ajax_scan_start'));
        add_action('admin_post_wpfq_apply', array(__CLASS__, 'handle_apply'));
        add_action('admin_post_wpfq_rollback', array(__CLASS__, 'handle_rollback'));
        add_action('admin_post_wpfq_settings', array(__CLASS__, 'handle_settings'));
        add_action('admin_post_wpfq_rotate_key', array(__CLASS__, 'handle_rotate_key'));
        add_action('admin_post_wpfq_connect_portal', array(__CLASS__, 'handle_connect_portal'));
        add_action('admin_post_wpfq_check_updates', array(__CLASS__, 'handle_check_updates'));
        add_action('admin_post_wpfq_export_csv', array(__CLASS__, 'handle_export'));
    }

    public static function menu()
    {
        add_menu_page('WP Fix Queue', 'Fix Queue', self::CAP, 'wp-fix-queue', array(__CLASS__, 'page_queue'), 'dashicons-list-view', 58);
        add_submenu_page('wp-fix-queue', 'Fix Queue', 'Queue', self::CAP, 'wp-fix-queue', array(__CLASS__, 'page_queue'));
        add_submenu_page('wp-fix-queue', 'Redirects', 'Redirects', self::CAP, 'wpfq-redirects', array(__CLASS__, 'page_redirects'));
        add_submenu_page('wp-fix-queue', 'Environment & Settings', 'Environment & Settings', self::CAP, 'wpfq-settings', array(__CLASS__, 'page_settings'));
    }

    public static function assets($hook)
    {
        if (strpos($hook, 'wp-fix-queue') === false && strpos($hook, 'wpfq-') === false) {
            return;
        }
        wp_enqueue_style('wpfq-admin', WPFQ_URL . 'assets/admin.css', array(), WPFQ_VERSION);
        wp_enqueue_script('wpfq-admin', WPFQ_URL . 'assets/admin.js', array(), WPFQ_VERSION, true);
        wp_localize_script('wpfq-admin', 'WPFQ', array(
            'ajax'  => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wpfq_ajax'),
        ));
    }

    private static function guard_ajax()
    {
        if (!current_user_can(self::CAP) || !check_ajax_referer('wpfq_ajax', 'nonce', false)) {
            wp_send_json_error(array('message' => 'Not allowed.'), 403);
        }
    }

    public static function ajax_scan_start()
    {
        self::guard_ajax();
        WPFQ_Scanner::start();
        wp_send_json_success(array('phase' => 'collect'));
    }

    public static function ajax_scan()
    {
        self::guard_ajax();
        wp_send_json_success(WPFQ_Scanner::run_batch());
    }

    private static function notice_redirect($result)
    {
        $msg = is_wp_error($result) ? $result->get_error_message() : $result['message'];
        $type = is_wp_error($result) ? 'error' : 'success';
        wp_safe_redirect(add_query_arg(array(
            'page' => 'wp-fix-queue',
            'wpfq_notice' => rawurlencode($msg),
            'wpfq_type' => $type,
        ), admin_url('admin.php')));
        exit;
    }

    public static function handle_apply()
    {
        if (!current_user_can(self::CAP) || !check_admin_referer('wpfq_apply')) {
            wp_die('Not allowed.');
        }
        $item_id = isset($_POST['item_id']) ? (int) $_POST['item_id'] : 0;
        $action = isset($_POST['fix_action']) ? sanitize_key($_POST['fix_action']) : '';
        $new_url = isset($_POST['new_url']) ? esc_url_raw(wp_unslash($_POST['new_url'])) : '';
        self::notice_redirect(WPFQ_Fixes::apply($item_id, $action, array('new_url' => $new_url)));
    }

    public static function handle_rollback()
    {
        if (!current_user_can(self::CAP) || !check_admin_referer('wpfq_rollback')) {
            wp_die('Not allowed.');
        }
        $item_id = isset($_POST['item_id']) ? (int) $_POST['item_id'] : 0;
        self::notice_redirect(WPFQ_Fixes::rollback($item_id));
    }

    public static function handle_settings()
    {
        if (!current_user_can(self::CAP) || !check_admin_referer('wpfq_settings')) {
            wp_die('Not allowed.');
        }
        $types = isset($_POST['post_types']) ? array_values(array_intersect(array_map('sanitize_key', (array) wp_unslash($_POST['post_types'])), array_keys(get_post_types(array('public' => true))))) : array('post', 'page');
        $settings = array(
            'post_types'          => $types ? $types : array('post', 'page'),
            'check_external'      => !empty($_POST['check_external']) ? 1 : 0,
            'safe_domains'        => isset($_POST['safe_domains']) ? sanitize_textarea_field(wp_unslash($_POST['safe_domains'])) : '',
            'connector_enabled'   => !empty($_POST['connector_enabled']) ? 1 : 0,
            'portal_url'          => isset($_POST['portal_url']) ? esc_url_raw(wp_unslash($_POST['portal_url'])) : '',
            'delete_on_uninstall' => !empty($_POST['delete_on_uninstall']) ? 1 : 0,
        );
        update_option('wpfq_settings', $settings, false);
        wp_safe_redirect(add_query_arg(array('page' => 'wpfq-settings', 'wpfq_notice' => rawurlencode('Settings saved.'), 'wpfq_type' => 'success'), admin_url('admin.php')));
        exit;
    }

    public static function handle_rotate_key()
    {
        if (!current_user_can(self::CAP) || !check_admin_referer('wpfq_rotate_key')) {
            wp_die('Not allowed.');
        }
        $key = WPFQ_Connector::rotate_key();
        // Shown once via transient tied to this user; never stored in plaintext.
        set_transient('wpfq_new_key_' . get_current_user_id(), $key, 300);
        wp_safe_redirect(add_query_arg(array('page' => 'wpfq-settings'), admin_url('admin.php')));
        exit;
    }

    /** One-click portal connection: enable connector + fresh key + copyable code. */
    public static function handle_connect_portal()
    {
        if (!current_user_can(self::CAP) || !check_admin_referer('wpfq_connect_portal')) {
            wp_die('Not allowed.');
        }
        $settings = WPFQ_DB::settings();
        $settings['connector_enabled'] = 1;
        update_option('wpfq_settings', $settings, false);
        $key = WPFQ_Connector::rotate_key();
        $code = 'WPFQ1.' . base64_encode(wp_json_encode(array(
            'name' => get_bloginfo('name'),
            'url'  => home_url(),
            'key'  => $key,
        )));
        set_transient('wpfq_connect_code_' . get_current_user_id(), $code, 600);
        wp_safe_redirect(add_query_arg(array('page' => 'wp-fix-queue'), admin_url('admin.php')));
        exit;
    }

    public static function handle_check_updates()
    {
        if (!current_user_can(self::CAP) || !check_admin_referer('wpfq_check_updates')) {
            wp_die('Not allowed.');
        }
        $remote = WPFQ_Updater::remote_version(true);
        delete_site_transient('update_plugins');
        wp_safe_redirect(add_query_arg(array('page' => 'wpfq-settings', 'wpfq_notice' => rawurlencode('Checked GitHub just now. Latest: ' . ($remote ?: 'unknown') . ', installed: ' . WPFQ_VERSION . '.')), admin_url('admin.php')));
        exit;
    }

    public static function handle_export()
    {
        if (!current_user_can(self::CAP) || !check_admin_referer('wpfq_export')) {
            wp_die('Not allowed.');
        }
        global $wpdb;
        $rows = $wpdb->get_results('SELECT * FROM ' . WPFQ_DB::items_table() . ' ORDER BY priority DESC, id ASC', ARRAY_A);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=wp-fix-queue-' . gmdate('Y-m-d') . '.csv');
        $out = fopen('php://output', 'w');
        fputcsv($out, array('id', 'type', 'status', 'priority', 'post_id', 'source_url', 'target_url', 'anchor_text', 'created_at', 'updated_at'));
        foreach ($rows as $r) {
            fputcsv($out, array_map(array(__CLASS__, 'csv_safe'), array($r['id'], $r['type'], $r['status'], $r['priority'], $r['post_id'], $r['source_url'], $r['target_url'], $r['anchor_text'], $r['created_at'], $r['updated_at'])));
        }
        fclose($out);
        exit;
    }

    public static function csv_safe($v)
    {
        $v = (string) $v;
        return ($v !== '' && strpos("=+-@\t\r", $v[0]) !== false) ? "'" . $v : $v;
    }

    private static function notice()
    {
        if (!empty($_GET['wpfq_notice'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only
            $type = isset($_GET['wpfq_type']) && $_GET['wpfq_type'] === 'error' ? 'notice-error' : 'notice-success'; // phpcs:ignore
            echo '<div class="notice ' . esc_attr($type) . ' is-dismissible"><p>' . esc_html(sanitize_text_field(wp_unslash($_GET['wpfq_notice']))) . '</p></div>'; // phpcs:ignore
        }
    }

    public static function page_queue()
    {
        global $wpdb;
        $counts = WPFQ_DB::counts();
        $last = get_option('wpfq_last_scan');
        $status_filter = isset($_GET['status']) ? sanitize_key($_GET['status']) : 'open'; // phpcs:ignore
        $type_filter = isset($_GET['type']) ? sanitize_key($_GET['type']) : ''; // phpcs:ignore

        $where = array('status = %s');
        $args = array($status_filter);
        if ($type_filter) {
            $where[] = 'type = %s';
            $args[] = $type_filter;
        }
        $items = $wpdb->get_results($wpdb->prepare(
            'SELECT * FROM ' . WPFQ_DB::items_table() . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY priority DESC, id ASC LIMIT 200',
            $args
        ));

        $labels = array(
            'broken_internal' => 'Broken internal link',
            'broken_external' => 'Broken external link',
            'external_unverified' => 'External unverified',
            'external_redirect' => 'External redirect',
            'orphan' => 'Orphan page',
            'link_suggestion' => 'Link suggestion',
        );
        ?>
        <div class="wrap wpfq">
            <h1>WP Fix Queue</h1>
            <?php self::notice(); ?>
            <?php
            $wpfq_settings = WPFQ_DB::settings();
            $wpfq_connected = !empty($wpfq_settings['connector_enabled']) && get_option('wpfq_site_key_hash');
            $wpfq_code = get_transient('wpfq_connect_code_' . get_current_user_id());
            if ($wpfq_code) {
                delete_transient('wpfq_connect_code_' . get_current_user_id());
            }
            ?>
            <div class="wpfq-connect">
                <div>
                    <strong><?php echo $wpfq_connected ? 'Portal connector: ON' : 'Connect this site to your portal'; ?></strong>
                    <span><?php echo $wpfq_connected ? 'Generate a fresh connection code anytime to re-link. Old keys stop working.' : 'One click enables the connector and gives you a code to paste into the portal. No manual key copying.'; ?></span>
                </div>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <?php wp_nonce_field('wpfq_connect_portal'); ?>
                    <input type="hidden" name="action" value="wpfq_connect_portal">
                    <button class="button button-primary"><?php echo $wpfq_connected ? 'Generate new connection code' : 'Connect to portal'; ?></button>
                </form>
                <?php if ($wpfq_code) : ?>
                    <div class="wpfq-code-row">
                        <input type="text" readonly id="wpfq-connect-code" value="<?php echo esc_attr($wpfq_code); ?>" onclick="this.select()">
                        <button type="button" class="button" onclick="navigator.clipboard&&navigator.clipboard.writeText(document.getElementById('wpfq-connect-code').value);this.textContent='Copied'">Copy code</button>
                        <span>Paste this one code into the portal's Add site box. Shown once.</span>
                    </div>
                <?php endif; ?>
            </div>
            <div class="wpfq-cards">
                <?php foreach ($labels as $type => $label) : ?>
                    <a class="wpfq-card" href="<?php echo esc_url(add_query_arg(array('page' => 'wp-fix-queue', 'status' => 'open', 'type' => $type), admin_url('admin.php'))); ?>">
                        <strong><?php echo esc_html(isset($counts[$type]['open']) ? $counts[$type]['open'] : 0); ?></strong>
                        <span><?php echo esc_html($label); ?>s open</span>
                    </a>
                <?php endforeach; ?>
            </div>
            <p>
                <?php $scan_state = WPFQ_Scanner::state(); $resumable = $scan_state && $scan_state['phase'] !== 'done'; ?>
                <button class="button button-primary" id="wpfq-scan" data-resume="<?php echo $resumable ? '1' : '0'; ?>"><?php echo $resumable ? 'Resume scan' : 'Scan site now'; ?></button>
                <span id="wpfq-scan-status">
                    <?php echo $last ? esc_html('Last scan: ' . date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $last['finished']) . ' · ' . (int) $last['scanned'] . ' posts') : 'Never scanned yet.'; ?>
                </span>
                <a class="button" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=wpfq_export_csv'), 'wpfq_export')); ?>">Export CSV</a>
            </p>
            <p class="wpfq-filters">
                <?php foreach (array('open', 'applied', 'dismissed') as $s) : ?>
                    <a class="<?php echo $status_filter === $s ? 'current' : ''; ?>" href="<?php echo esc_url(add_query_arg(array('page' => 'wp-fix-queue', 'status' => $s, 'type' => $type_filter), admin_url('admin.php'))); ?>"><?php echo esc_html(ucfirst($s)); ?></a>
                <?php endforeach; ?>
                <?php if ($type_filter) : ?>
                    · <?php echo esc_html(isset($labels[$type_filter]) ? $labels[$type_filter] : $type_filter); ?>
                    <a href="<?php echo esc_url(add_query_arg(array('page' => 'wp-fix-queue', 'status' => $status_filter), admin_url('admin.php'))); ?>">(clear)</a>
                <?php endif; ?>
            </p>
            <?php if (!$items) : ?>
                <div class="wpfq-empty">
                    <p><strong>Nothing here.</strong> <?php echo $status_filter === 'open' ? 'Run a scan, or enjoy a clean queue.' : ''; ?></p>
                </div>
            <?php else : ?>
            <table class="widefat striped wpfq-table">
                <thead><tr><th>Priority</th><th>Issue</th><th>Where</th><th>Target / anchor</th><th>Fix</th></tr></thead>
                <tbody>
                <?php foreach ($items as $item) :
                    $detail = json_decode((string) $item->detail, true);
                    ?>
                    <tr>
                        <td><span class="wpfq-pri wpfq-pri-<?php echo $item->priority >= 80 ? 'high' : ($item->priority >= 50 ? 'med' : 'low'); ?>"><?php echo esc_html($item->priority); ?></span></td>
                        <td>
                            <strong><?php echo esc_html(isset($labels[$item->type]) ? $labels[$item->type] : $item->type); ?></strong>
                            <?php if (!empty($detail['note'])) : ?><br><span class="description"><?php echo esc_html($detail['note']); ?></span><?php endif; ?>
                        </td>
                        <td>
                            <?php if ($item->source_url) : ?><a href="<?php echo esc_url($item->source_url); ?>" target="_blank" rel="noopener"><?php echo esc_html(get_the_title($item->post_id) ?: $item->source_url); ?></a>
                            <?php elseif ($item->post_id) : ?><a href="<?php echo esc_url(get_permalink($item->post_id)); ?>" target="_blank" rel="noopener"><?php echo esc_html(get_the_title($item->post_id)); ?></a><?php endif; ?>
                            <?php if ($item->post_id) : ?><br><a href="<?php echo esc_url(get_edit_post_link($item->post_id)); ?>">Edit post</a><?php endif; ?>
                        </td>
                        <td>
                            <?php if ($item->target_url) : ?><a href="<?php echo esc_url($item->target_url); ?>" target="_blank" rel="noopener"><?php echo esc_html($item->target_url); ?></a><br><?php endif; ?>
                            <?php if ($item->anchor_text) : ?><span class="description">“<?php echo esc_html($item->anchor_text); ?>”</span><?php endif; ?>
                        </td>
                        <td class="wpfq-actions">
                            <?php if ($item->status === 'open') : ?>
                                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                    <?php wp_nonce_field('wpfq_apply'); ?>
                                    <input type="hidden" name="action" value="wpfq_apply">
                                    <input type="hidden" name="item_id" value="<?php echo esc_attr($item->id); ?>">
                                    <?php if ($item->type === 'link_suggestion') : ?>
                                        <button class="button button-primary" name="fix_action" value="add_link">Add link</button>
                                    <?php elseif ($item->type === 'orphan') : ?>
                                        <span class="description">Add internal links to this page (suggestions appear after scan), or dismiss if intentional.</span>
                                    <?php else : ?>
                                        <input type="url" name="new_url" placeholder="Replacement / redirect URL" class="wpfq-url">
                                        <button class="button" name="fix_action" value="replace_url">Replace URL</button>
                                        <?php if ($item->type === 'broken_internal') : ?>
                                            <button class="button" name="fix_action" value="create_redirect">Create redirect</button>
                                        <?php endif; ?>
                                        <button class="button" name="fix_action" value="unlink">Unlink</button>
                                    <?php endif; ?>
                                    <button class="button-link" name="fix_action" value="dismiss">Dismiss</button>
                                </form>
                            <?php elseif ($item->status === 'applied') : ?>
                                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                    <?php wp_nonce_field('wpfq_rollback'); ?>
                                    <input type="hidden" name="action" value="wpfq_rollback">
                                    <input type="hidden" name="item_id" value="<?php echo esc_attr($item->id); ?>">
                                    <button class="button">Roll back</button>
                                </form>
                            <?php else : ?>
                                <span class="description">Dismissed</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
        <?php
    }

    public static function page_redirects()
    {
        $rows = WPFQ_Redirects::all();
        ?>
        <div class="wrap wpfq"><h1>Redirects</h1><?php self::notice(); ?>
        <p class="description">Served by PHP on 404s only — works on Apache, Nginx and LiteSpeed, and can never shadow real content.</p>
        <?php if (!$rows) : ?><p>No redirects yet. Create one from a broken internal link in the queue.</p>
        <?php else : ?>
        <table class="widefat striped"><thead><tr><th>From</th><th>To</th><th>Code</th><th>Hits</th></tr></thead><tbody>
        <?php foreach ($rows as $r) : ?>
            <tr><td>/<?php echo esc_html($r->source_path); ?>/</td><td><?php echo esc_html($r->target_url); ?></td><td><?php echo esc_html($r->status_code); ?></td><td><?php echo esc_html($r->hits); ?></td></tr>
        <?php endforeach; ?>
        </tbody></table><?php endif; ?></div>
        <?php
    }

    public static function page_settings()
    {
        $settings = WPFQ_DB::settings();
        $env = WPFQ_Environment::report();
        $new_key = get_transient('wpfq_new_key_' . get_current_user_id());
        if ($new_key) {
            delete_transient('wpfq_new_key_' . get_current_user_id());
        }
        $types = get_post_types(array('public' => true), 'objects');
        ?>
        <div class="wrap wpfq"><h1>Environment &amp; Settings</h1><?php self::notice(); ?>
        <h2>Environment</h2>
        <table class="widefat striped wpfq-env"><tbody>
        <?php foreach (array('php' => 'PHP', 'wordpress' => 'WordPress', 'db_flavor' => 'Database', 'db_version' => 'Database version', 'server' => 'Server', 'memory_limit' => 'Memory limit', 'max_execution' => 'Max execution (s)', 'permalink' => 'Permalinks', 'https' => 'HTTPS', 'object_cache' => 'External object cache', 'cron_disabled' => 'WP-Cron disabled', 'multisite' => 'Multisite') as $k => $label) : ?>
            <tr><th><?php echo esc_html($label); ?></th><td><?php echo esc_html(is_bool($env[$k]) ? ($env[$k] ? 'yes' : 'no') : $env[$k]); ?></td></tr>
        <?php endforeach; ?>
        </tbody></table>
        <?php foreach ($env['warnings'] as $w) : ?>
            <div class="notice notice-warning inline"><p><?php echo esc_html($w); ?></p></div>
        <?php endforeach; ?>

        <h2>Settings</h2>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('wpfq_settings'); ?>
            <input type="hidden" name="action" value="wpfq_settings">
            <table class="form-table"><tbody>
                <tr><th>Scan post types</th><td>
                    <?php foreach ($types as $t) : if ($t->name === 'attachment') { continue; } ?>
                        <label><input type="checkbox" name="post_types[]" value="<?php echo esc_attr($t->name); ?>" <?php checked(in_array($t->name, $settings['post_types'], true)); ?>> <?php echo esc_html($t->labels->singular_name); ?></label><br>
                    <?php endforeach; ?>
                </td></tr>
                <tr><th>External links</th><td><label><input type="checkbox" name="check_external" value="1" <?php checked(!empty($settings['check_external'])); ?>> Check external links during scan (403/429 counts as unverified, never broken)</label></td></tr>
                <tr><th>Safe domains</th><td><textarea name="safe_domains" rows="3" class="large-text" placeholder="one domain per line — never flagged"><?php echo esc_textarea($settings['safe_domains']); ?></textarea></td></tr>
                <tr><th>Portal connector</th><td>
                    <label><input type="checkbox" name="connector_enabled" value="1" <?php checked(!empty($settings['connector_enabled'])); ?>> Enable connector (portal can read status + queue with the site key)</label><br>
                    <input type="url" name="portal_url" class="regular-text" placeholder="Portal URL (phase 2)" value="<?php echo esc_attr($settings['portal_url']); ?>">
                </td></tr>
                <tr><th>Uninstall</th><td><label><input type="checkbox" name="delete_on_uninstall" value="1" <?php checked(!empty($settings['delete_on_uninstall'])); ?>> Delete all Fix Queue data when the plugin is uninstalled</label></td></tr>
            </tbody></table>
            <?php submit_button('Save settings'); ?>
        </form>

        <h2>Plugin updates</h2>
        <p>Installed version <strong><?php echo esc_html(WPFQ_VERSION); ?></strong>. Updates are checked against the public GitHub repo and appear in Dashboard &rarr; Updates like any other plugin — one click, no zip uploads. Before every update the current version is backed up automatically.</p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin:8px 0">
            <?php wp_nonce_field('wpfq_check_updates'); ?>
            <input type="hidden" name="action" value="wpfq_check_updates">
            <?php submit_button('Check for updates now', 'secondary', '', false); ?>
            <span class="description">Bypasses the 15-minute cache and asks GitHub immediately.</span>
        </form>
        <?php $wpfq_backups = WPFQ_Updater::backups(); ?>
        <?php if ($wpfq_backups) : ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('wpfq_rollback_plugin'); ?>
                <input type="hidden" name="action" value="wpfq_rollback_plugin">
                <label>Roll back to previous version:
                    <select name="backup">
                        <?php foreach ($wpfq_backups as $b) : ?>
                            <option value="<?php echo esc_attr($b); ?>"><?php echo esc_html($b); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <?php submit_button('Roll back plugin', 'secondary', '', false); ?>
                <span class="description">Restores only the plugin files. Queue, settings, redirects and site key stay exactly as they are.</span>
            </form>
        <?php else : ?>
            <p class="description">No backup yet — one is created automatically before the first update.</p>
        <?php endif; ?>

        <h2>Site key</h2>
        <?php if ($new_key) : ?>
            <div class="notice notice-success inline"><p>New site key (shown once, copy it now): <code><?php echo esc_html($new_key); ?></code></p></div>
        <?php endif; ?>
        <p class="description">Used by the portal to read this site's queue. Stored here only as a hash. Rotating invalidates the old key immediately.</p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('wpfq_rotate_key'); ?>
            <input type="hidden" name="action" value="wpfq_rotate_key">
            <?php submit_button(get_option('wpfq_site_key_hash') ? 'Rotate site key' : 'Generate site key', 'secondary'); ?>
        </form>
        </div>
        <?php
    }
}
