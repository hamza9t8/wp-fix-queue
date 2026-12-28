<?php
/**
 * Site manager: updates + maintenance mode, driven from the portal.
 *
 * Every upgrade runs inside maintenance mode (.maintenance file, the same
 * mechanism WordPress core uses) and maintenance is always lifted again,
 * even on failure. WP Fix Queue self-update additionally keeps its
 * automatic pre-update backup (see WPFQ_Updater).
 */

if (!defined('ABSPATH')) {
    exit;
}

class WPFQ_Manager
{
    public static function maintenance_on()
    {
        $file = ABSPATH . '.maintenance';
        $content = '<?php $upgrading = ' . time() . '; ?>';
        return file_put_contents($file, $content) !== false;
    }

    public static function maintenance_off()
    {
        $file = ABSPATH . '.maintenance';
        if (file_exists($file)) {
            @unlink($file);
        }
        return !file_exists($file);
    }

    public static function maintenance_active()
    {
        return file_exists(ABSPATH . '.maintenance');
    }

    /** Available updates snapshot for status/portal. */
    public static function updates()
    {
        require_once ABSPATH . 'wp-admin/includes/update.php';
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
        wp_update_plugins();
        wp_update_themes();
        $plugins = array();
        $transient = get_site_transient('update_plugins');
        if ($transient && !empty($transient->response)) {
            $all = get_plugins();
            foreach ($transient->response as $file => $info) {
                $plugins[] = array(
                    'file'        => $file,
                    'name'        => isset($all[$file]['Name']) ? $all[$file]['Name'] : $file,
                    'version'     => isset($all[$file]['Version']) ? $all[$file]['Version'] : '',
                    'new_version' => isset($info->new_version) ? $info->new_version : '',
                );
            }
        }
        $themes = array();
        $tt = get_site_transient('update_themes');
        if ($tt && !empty($tt->response)) {
            foreach ($tt->response as $slug => $info) {
                $theme = wp_get_theme($slug);
                $themes[] = array(
                    'slug'        => $slug,
                    'name'        => $theme->exists() ? $theme->get('Name') : $slug,
                    'version'     => $theme->exists() ? $theme->get('Version') : '',
                    'new_version' => isset($info['new_version']) ? $info['new_version'] : '',
                );
            }
        }
        $core = get_core_updates();
        $core_update = null;
        if ($core && isset($core[0]->response) && $core[0]->response === 'upgrade') {
            $core_update = $core[0]->version;
        }
        $remote = WPFQ_Updater::remote_version();
        return array(
            'maintenance'       => self::maintenance_active(),
            'wpfq_version'      => WPFQ_VERSION,
            'wpfq_new_version'  => ($remote && version_compare($remote, WPFQ_VERSION, '>')) ? $remote : null,
            'plugins'           => $plugins,
            'themes'            => $themes,
            'core_new_version'  => $core_update,
        );
    }

    private static function upgrader_skin()
    {
        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        return new Automatic_Upgrader_Skin();
    }

    /** Run $fn inside maintenance mode; always lift it afterwards. */
    private static function in_maintenance($fn)
    {
        self::maintenance_on();
        register_shutdown_function(array(__CLASS__, 'maintenance_off'));
        try {
            $result = $fn();
        } catch (Throwable $e) {
            $result = new WP_Error('wpfq_update_exception', $e->getMessage());
        }
        self::maintenance_off();
        return $result;
    }

    public static function update_plugin($file)
    {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
        if (!validate_plugin($file) === true && validate_plugin($file) !== 0) {
            // validate_plugin returns 0 when valid.
            if (is_wp_error(validate_plugin($file))) {
                return new WP_Error('wpfq_bad_plugin', 'Plugin not found: ' . $file);
            }
        }
        $was_active = is_plugin_active($file);
        return self::in_maintenance(function () use ($file, $was_active) {
            $upgrader = new Plugin_Upgrader(self::upgrader_skin());
            $result = $upgrader->upgrade($file);
            if (is_wp_error($result)) {
                return $result;
            }
            if ($result === false) {
                return new WP_Error('wpfq_update_failed', 'Update failed for ' . $file . '. Check filesystem permissions / update source.');
            }
            if ($was_active && !is_plugin_active($file)) {
                activate_plugin($file);
            }
            delete_site_transient('update_plugins');
            return array('message' => 'Updated ' . $file . ' under maintenance mode; site live again.');
        });
    }

    public static function update_theme($slug)
    {
        $slug = sanitize_key($slug);
        if (!wp_get_theme($slug)->exists()) {
            return new WP_Error('wpfq_bad_theme', 'Theme not found: ' . $slug);
        }
        return self::in_maintenance(function () use ($slug) {
            $upgrader = new Theme_Upgrader(self::upgrader_skin());
            $result = $upgrader->upgrade($slug);
            if (is_wp_error($result)) {
                return $result;
            }
            if ($result === false) {
                return new WP_Error('wpfq_update_failed', 'Theme update failed for ' . $slug . '.');
            }
            delete_site_transient('update_themes');
            return array('message' => 'Updated theme ' . $slug . ' under maintenance mode; site live again.');
        });
    }

    public static function update_core()
    {
        require_once ABSPATH . 'wp-admin/includes/update.php';
        $updates = get_core_updates();
        if (!$updates || $updates[0]->response !== 'upgrade') {
            return new WP_Error('wpfq_no_core_update', 'No WordPress core update available.');
        }
        return self::in_maintenance(function () use ($updates) {
            require_once ABSPATH . 'wp-admin/includes/class-core-upgrader.php';
            $upgrader = new Core_Upgrader(self::upgrader_skin());
            $result = $upgrader->upgrade($updates[0]);
            if (is_wp_error($result)) {
                return $result;
            }
            return array('message' => 'WordPress core updated under maintenance mode; site live again.');
        });
    }
}
