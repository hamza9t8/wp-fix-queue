<?php
/**
 * Plugin Name: WP Fix Queue
 * Plugin URI: https://github.com/hamza9t8/wp-fix-queue
 * Description: One prioritized queue for broken links, orphan pages and internal-link fixes. Human-approved, rollback-safe, flat and light. Portal-ready connector included.
 * Version: 0.3.0
 * Author: Hamza Ali
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wp-fix-queue
 * Requires at least: 6.4
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) {
    exit;
}

define('WPFQ_VERSION', '0.3.0');
define('WPFQ_FILE', __FILE__);
define('WPFQ_DIR', plugin_dir_path(__FILE__));
define('WPFQ_URL', plugin_dir_url(__FILE__));
define('WPFQ_DB_VERSION', '1');

require_once WPFQ_DIR . 'includes/class-wpfq-db.php';
require_once WPFQ_DIR . 'includes/class-wpfq-environment.php';
require_once WPFQ_DIR . 'includes/class-wpfq-scanner.php';
require_once WPFQ_DIR . 'includes/class-wpfq-fixes.php';
require_once WPFQ_DIR . 'includes/class-wpfq-redirects.php';
require_once WPFQ_DIR . 'includes/class-wpfq-connector.php';
require_once WPFQ_DIR . 'includes/class-wpfq-updater.php';
require_once WPFQ_DIR . 'includes/class-wpfq-manager.php';
require_once WPFQ_DIR . 'includes/class-wpfq-admin.php';

register_activation_hook(__FILE__, array('WPFQ_DB', 'activate'));
register_deactivation_hook(__FILE__, array('WPFQ_DB', 'deactivate'));

add_action('plugins_loaded', function () {
    WPFQ_DB::maybe_upgrade();
    WPFQ_Redirects::init();
    WPFQ_Connector::init();
WPFQ_Updater::init();
    if (is_admin()) {
        WPFQ_Admin::init();
    }
});
