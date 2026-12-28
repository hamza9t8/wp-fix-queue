<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Fix engine. Every content-changing fix snapshots the full post_content
 * before/after into the log; rollback restores it only if nobody edited the
 * post since (hash check), otherwise it refuses and explains. A WP revision
 * is also created by wp_update_post as a second safety net.
 *
 * Builder note (v0.1): edits post_content. Elementor pages store content in
 * _elementor_data; those are detected and flagged, not silently no-oped.
 */
class WPFQ_Fixes
{
    public static function apply($item_id, $action, $params = array())
    {
        $item = WPFQ_DB::get_item($item_id);
        if (!$item) {
            return new WP_Error('wpfq_missing', 'Queue item not found.');
        }
        if ($item->status === 'applied') {
            return new WP_Error('wpfq_done', 'Already applied. Roll back first if you want to redo it.');
        }

        switch ($action) {
            case 'dismiss':
                WPFQ_DB::set_status($item_id, 'dismissed');
                WPFQ_DB::log($item_id, 'dismiss', $item->post_id, '', '', null);
                return array('message' => 'Dismissed. It will not reappear on rescan.');

            case 'unlink':
                return self::edit_content($item, 'unlink', function ($content) use ($item) {
                    return self::remove_link($content, $item->target_url);
                });

            case 'replace_url':
                $new = isset($params['new_url']) ? esc_url_raw($params['new_url']) : '';
                if ($new === '') {
                    return new WP_Error('wpfq_url', 'Provide the replacement URL.');
                }
                return self::edit_content($item, 'replace_url', function ($content) use ($item, $new) {
                    foreach (array_unique(array($item->target_url, esc_attr($item->target_url), (string) wp_parse_url($item->target_url, PHP_URL_PATH))) as $variant) {
                        if ($variant === '' || $variant === '/') { continue; }
                        $content = str_replace(
                            array('href="' . $variant . '"', "href='" . $variant . "'"),
                            array('href="' . esc_attr($new) . '"', "href='" . esc_attr($new) . "'"),
                            $content
                        );
                    }
                    return $content;
                });

            case 'add_link':
                return self::edit_content($item, 'add_link', function ($content) use ($item) {
                    return self::wrap_first_mention($content, $item->anchor_text, $item->target_url);
                });

            case 'create_redirect':
                $target = isset($params['new_url']) ? esc_url_raw($params['new_url']) : '';
                if ($target === '') {
                    return new WP_Error('wpfq_url', 'Provide the redirect target URL.');
                }
                $path = trim((string) wp_parse_url($item->target_url, PHP_URL_PATH), '/');
                $ok = WPFQ_Redirects::add($path, $target, 301);
                if (is_wp_error($ok)) {
                    return $ok;
                }
                WPFQ_DB::set_status($item_id, 'applied');
                WPFQ_DB::log($item_id, 'create_redirect', $item->post_id, '', '', array('source_path' => $path));
                return array('message' => 'Redirect created: /' . $path . '/ → ' . $target);

            default:
                return new WP_Error('wpfq_action', 'Unknown fix action.');
        }
    }

    private static function edit_content($item, $action, $transform)
    {
        $post = get_post($item->post_id);
        if (!$post) {
            return new WP_Error('wpfq_post', 'Source post no longer exists.');
        }
        if (get_post_meta($post->ID, '_elementor_edit_mode', true) === 'builder' || get_post_meta($post->ID, '_elementor_data', true)) {
            return new WP_Error('wpfq_builder', 'This page is built with Elementor; content lives in builder data, so this fix would not show. Edit it in Elementor for now (builder-aware fixes are on the roadmap). Item left open.');
        }
        $before = $post->post_content;
        if (preg_match('/<(iframe|script|style|form)\b/i', $before) && !current_user_can('unfiltered_html')) {
            return new WP_Error('wpfq_kses', 'This post contains embed/script/form markup and the current context lacks unfiltered_html; saving could strip it. Apply this fix as a super admin in wp-admin instead.');
        }
        $after = call_user_func($transform, $before);
        if ($after === $before) {
            return new WP_Error('wpfq_noop', 'Nothing changed — the link or phrase was not found in the current content. Rescan to refresh the queue.');
        }
        $result = wp_update_post(array('ID' => $post->ID, 'post_content' => wp_slash($after)), true);
        if (is_wp_error($result)) {
            return $result;
        }
        WPFQ_DB::set_status($item->id, 'applied');
        clean_post_cache($post->ID);
        $persisted = get_post_field('post_content', $post->ID, 'raw');
        WPFQ_DB::log($item->id, $action, $post->ID, $before, $persisted, array('before_content' => $before));
        self::purge_caches($post->ID);
        return array('message' => 'Fix applied to "' . get_the_title($post) . '". Rollback is available in the queue.');
    }

    public static function rollback($item_id)
    {
        global $wpdb;
        $item = WPFQ_DB::get_item($item_id);
        if (!$item || $item->status !== 'applied') {
            return new WP_Error('wpfq_state', 'Only applied fixes can be rolled back.');
        }
        $log = $wpdb->get_row($wpdb->prepare(
            'SELECT * FROM ' . WPFQ_DB::log_table() . ' WHERE item_id = %d AND action != %s ORDER BY id DESC LIMIT 1',
            $item_id,
            'rollback'
        ));
        if (!$log) {
            return new WP_Error('wpfq_log', 'No rollback record found.');
        }
        $payload = json_decode((string) $log->rollback_payload, true);

        if ($log->action === 'create_redirect' && !empty($payload['source_path'])) {
            WPFQ_Redirects::remove($payload['source_path']);
            WPFQ_DB::set_status($item_id, 'open');
            WPFQ_DB::log($item_id, 'rollback', $item->post_id, '', '', null);
            return array('message' => 'Redirect removed.');
        }

        $post = get_post($log->post_id);
        if (!$post || !isset($payload['before_content'])) {
            return new WP_Error('wpfq_post', 'Cannot roll back: post or snapshot missing.');
        }
        if (hash('sha256', $post->post_content) !== $log->after_hash) {
            return new WP_Error('wpfq_conflict', 'This post was edited after the fix was applied. Rolling back would erase those edits, so it was refused. Restore manually from post revisions if needed.');
        }
        $result = wp_update_post(array('ID' => $post->ID, 'post_content' => wp_slash($payload['before_content'])), true);
        if (is_wp_error($result)) {
            return $result;
        }
        WPFQ_DB::set_status($item_id, 'open');
        WPFQ_DB::log($item_id, 'rollback', $post->ID, $post->post_content, $payload['before_content'], null);
        self::purge_caches($post->ID);
        return array('message' => 'Rolled back. Item is open again.');
    }

    public static function remove_link($content, $url)
    {
        foreach (array_unique(array($url, esc_attr($url), htmlentities($url, ENT_QUOTES, 'UTF-8'), (string) wp_parse_url($url, PHP_URL_PATH))) as $variant) {
            if ($variant === '' || $variant === '/') { continue; }
            $pattern = '/<a\s[^>]*href\s*=\s*["\']' . preg_quote($variant, '/') . '["\'][^>]*>(.*?)<\/a>/is';
            $content = preg_replace($pattern, '$1', $content);
        }
        return $content;
    }

    /** Wrap first plain-text mention outside links/headings/tags/comments/shortcodes. */
    public static function wrap_first_mention($content, $phrase, $url)
    {
        if ($phrase === '') {
            return $content;
        }
        $protected = '/(<!--.*?-->|<(?:a|h[1-6]|script|style|code|pre|button|textarea|select|option|svg)\b[^>]*>.*?<\/(?:a|h[1-6]|script|style|code|pre|button|textarea|select|option|svg)>|<[^>]+>|\[[^\]]+\])/is';
        $parts = preg_split($protected, $content, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (!is_array($parts)) {
            return $content;
        }
        foreach ($parts as $i => $part) {
            if ($part === '' || $part[0] === '<' || $part[0] === '[') {
                continue;
            }
            $done = preg_replace_callback(
                '/(?<!\w)(' . preg_quote($phrase, '/') . ')(?!\w)/iu',
                function ($m) use ($url) {
                    return '<a href="' . esc_url($url) . '">' . $m[1] . '</a>';
                },
                $part,
                1,
                $count
            );
            if ($count) {
                $parts[$i] = $done;
                return implode('', $parts);
            }
        }
        return $content;
    }

    private static function purge_caches($post_id)
    {
        clean_post_cache($post_id);
        // Best-effort integration with common cache plugins; absence is fine.
        if (function_exists('rocket_clean_post')) {
            rocket_clean_post($post_id);
        }
        if (function_exists('w3tc_flush_post')) {
            w3tc_flush_post($post_id);
        }
        if (has_action('litespeed_purge_post')) {
            do_action('litespeed_purge_post', $post_id);
        }
        if (function_exists('wp_cache_post_change')) {
            wp_cache_post_change($post_id);
        }
    }
}
