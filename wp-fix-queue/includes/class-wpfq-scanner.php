<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Batched, resumable scanner. Driven by admin AJAX batches (works even when
 * WP-Cron loopback is broken by cache/basic-auth/WAF); cron is only an
 * accelerator in later versions. Each batch is sized for 128M / 30s hosts.
 *
 * Finding types: broken_internal, broken_external, external_unverified,
 * external_redirect, orphan, link_suggestion.
 * External 403/429/timeout is "unverified", never "broken" — bot-blocking
 * false positives are the #1 complaint against incumbent checkers.
 */
class WPFQ_Scanner
{
    const BATCH_POSTS = 50;
    const BATCH_EXTERNAL = 15;
    const MAX_EXTERNAL = 2000;

    public static function start()
    {
        $settings = WPFQ_DB::settings();
        $state = array(
            'phase'       => 'collect',
            'offset'      => 0,
            'scanned'     => 0,
            'inbound'     => array(),   // post_id => internal inbound link count
            'posts'       => array(),   // post_id => array(title,url)
            'external'    => array(),   // url => array(post_id, anchor)
            'suggest_idx' => 0,
            'started'     => time(),
            'post_types'  => $settings['post_types'],
        );
        update_option('wpfq_scan_state', $state, false);
        return $state;
    }

    public static function state()
    {
        $s = get_option('wpfq_scan_state');
        return is_array($s) ? $s : null;
    }

    /** Run one batch. Returns progress array for the UI. */
    public static function run_batch()
    {
        $state = self::state();
        if (!$state) {
            $state = self::start();
        }
        switch ($state['phase']) {
            case 'collect':
                $state = self::collect_batch($state);
                break;
            case 'external':
                $state = self::external_batch($state);
                break;
            case 'orphans':
                $state = self::orphan_pass($state);
                break;
            case 'suggest':
                $state = self::suggest_batch($state);
                break;
        }
        update_option('wpfq_scan_state', $state, false);
        return array(
            'phase'   => $state['phase'],
            'scanned' => $state['scanned'],
            'done'    => $state['phase'] === 'done',
            'counts'  => WPFQ_DB::counts(),
        );
    }

    private static function collect_batch($state)
    {
        $query = new WP_Query(array(
            'post_type'      => $state['post_types'],
            'post_status'    => 'publish',
            'posts_per_page' => self::BATCH_POSTS,
            'offset'         => $state['offset'],
            'orderby'        => 'ID',
            'order'          => 'ASC',
            'no_found_rows'  => false,
        ));
        $state['total'] = (int) $query->found_posts;
        $home_host = preg_replace('/^www\./i', '', (string) wp_parse_url(home_url(), PHP_URL_HOST));

        foreach ($query->posts as $post) {
            $state['scanned']++;
            $state['posts'][$post->ID] = array(
                'title' => get_the_title($post),
                'url'   => get_permalink($post),
            );
            foreach (self::extract_links($post->post_content) as $link) {
                $url = $link['url'];
                if ($url === '' || $url[0] === '#' || preg_match('/^(mailto|tel|javascript|data|ftp):/i', $url)) {
                    continue;
                }
                $absolute = self::absolutize($url, get_permalink($post));
                $host = preg_replace('/^www\./i', '', (string) wp_parse_url($absolute, PHP_URL_HOST));
                if ($host === $home_host) {
                    $target_id = url_to_postid($absolute);
                    if ($target_id) {
                        if ($target_id !== $post->ID) {
                            $state['inbound'][$target_id] = isset($state['inbound'][$target_id]) ? $state['inbound'][$target_id] + 1 : 1;
                        }
                    } elseif (self::looks_like_content_path($absolute)) {
                        WPFQ_DB::upsert_item('broken_internal', 90, $post->ID, get_permalink($post), $absolute, $link['anchor'], array(
                            'note' => 'Internal link target does not resolve to any post or page.',
                        ));
                    }
                } else {
                    if (count($state['external']) < self::MAX_EXTERNAL && !isset($state['external'][$absolute])) {
                        $state['external'][$absolute] = array('post_id' => $post->ID, 'anchor' => $link['anchor']);
                    }
                }
            }
        }
        $state['offset'] += self::BATCH_POSTS;
        if ($state['offset'] >= $state['total'] || empty($query->posts)) {
            $settings = WPFQ_DB::settings();
            $state['phase'] = !empty($settings['check_external']) && $state['external'] ? 'external' : 'orphans';
        }
        return $state;
    }

    private static function external_batch($state)
    {
        $settings = WPFQ_DB::settings();
        $safe = array_filter(array_map('trim', explode("\n", (string) $settings['safe_domains'])));
        $batch = array_slice($state['external'], 0, self::BATCH_EXTERNAL, true);
        foreach ($batch as $url => $info) {
            unset($state['external'][$url]);
            $host = wp_parse_url($url, PHP_URL_HOST);
            if (in_array($host, $safe, true)) {
                continue;
            }
            $result = self::check_url($url);
            $source = get_permalink($info['post_id']);
            if ($result['class'] === 'broken') {
                WPFQ_DB::upsert_item('broken_external', 80, $info['post_id'], $source, $url, $info['anchor'], $result);
            } elseif ($result['class'] === 'redirect') {
                WPFQ_DB::upsert_item('external_redirect', 30, $info['post_id'], $source, $url, $info['anchor'], $result);
            } elseif ($result['class'] === 'unverified') {
                WPFQ_DB::upsert_item('external_unverified', 20, $info['post_id'], $source, $url, $info['anchor'], $result);
            }
        }
        if (empty($state['external'])) {
            $state['phase'] = 'orphans';
        }
        return $state;
    }

    public static function check_url($url)
    {
        $scheme = strtolower((string) wp_parse_url($url, PHP_URL_SCHEME));
        if ($scheme !== 'http' && $scheme !== 'https') {
            return array('class' => 'unverified', 'code' => 0, 'note' => 'Non-HTTP scheme skipped.');
        }
        $args = array('timeout' => 8, 'redirection' => 0, 'user-agent' => 'WP Fix Queue link check; ' . home_url());
        $resp = wp_safe_remote_head($url, $args);
        if (is_wp_error($resp) || wp_remote_retrieve_response_code($resp) === 405) {
            $args['limit_response_size'] = 1024;
            $resp = wp_safe_remote_get($url, $args);
        }
        if (is_wp_error($resp)) {
            return array('class' => 'unverified', 'code' => 0, 'note' => $resp->get_error_message());
        }
        $code = (int) wp_remote_retrieve_response_code($resp);
        if ($code === 404 || $code === 410) {
            // Confirm with GET: many CDNs/retailers answer HEAD differently.
            $args['limit_response_size'] = 1024;
            $get = wp_safe_remote_get($url, $args);
            if (!is_wp_error($get)) {
                $gcode = (int) wp_remote_retrieve_response_code($get);
                if ($gcode >= 200 && $gcode < 400) {
                    return array('class' => $gcode >= 300 ? 'redirect' : 'ok', 'code' => $gcode, 'location' => wp_remote_retrieve_header($get, 'location'), 'note' => 'HEAD said ' . $code . ' but GET returns ' . $gcode . '.');
                }
                $code = $gcode ?: $code;
            }
            if ($code === 404 || $code === 410) {
                return array('class' => 'broken', 'code' => $code, 'note' => 'Target returns ' . $code . ' (HEAD+GET confirmed).');
            }
            return array('class' => 'unverified', 'code' => $code, 'note' => 'Unusual status ' . $code . '; verify manually.');
        }
        if ($code >= 300 && $code < 400) {
            return array('class' => 'redirect', 'code' => $code, 'location' => wp_remote_retrieve_header($resp, 'location'), 'note' => 'Target redirects; update the link to the final URL.');
        }
        if ($code === 403 || $code === 429 || $code >= 500 || $code === 0) {
            return array('class' => 'unverified', 'code' => $code, 'note' => 'Blocked or unreachable from this server (bot protection is common). Verify manually before removing.');
        }
        if ($code >= 200 && $code < 300) {
            return array('class' => 'ok', 'code' => $code);
        }
        return array('class' => 'unverified', 'code' => $code, 'note' => 'Unusual status ' . $code . '; verify manually.');
    }

    private static function orphan_pass($state)
    {
        $front = (int) get_option('page_on_front');
        $posts_page = (int) get_option('page_for_posts');
        foreach ($state['posts'] as $id => $info) {
            if ($id === $front || $id === $posts_page) {
                continue;
            }
            $inbound = isset($state['inbound'][$id]) ? $state['inbound'][$id] : 0;
            if ($inbound === 0) {
                WPFQ_DB::upsert_item('orphan', 70, $id, '', $info['url'], $info['title'], array(
                    'note' => 'No internal links point to this page. Search engines and visitors can only find it via sitemap/menu.',
                    'inbound' => 0,
                ));
            }
        }
        $state['phase'] = 'suggest';
        $state['targets'] = self::suggestion_targets($state);
        return $state;
    }

    /** Orphans + underlinked pages are suggestion targets. */
    private static function suggestion_targets($state)
    {
        $targets = array();
        foreach ($state['posts'] as $id => $info) {
            $inbound = isset($state['inbound'][$id]) ? $state['inbound'][$id] : 0;
            if ($inbound <= 1) {
                $phrase = self::keyphrase($info['title']);
                if ($phrase !== '') {
                    $targets[] = array('id' => $id, 'url' => $info['url'], 'title' => $info['title'], 'phrase' => $phrase);
                }
            }
        }
        return $targets;
    }

    private static function suggest_batch($state)
    {
        $targets = isset($state['targets']) ? $state['targets'] : array();
        $slice = array_slice($targets, $state['suggest_idx'], 10);
        foreach ($slice as $target) {
            $candidates = get_posts(array(
                'post_type'      => $state['post_types'],
                'post_status'    => 'publish',
                'posts_per_page' => 5,
                's'              => $target['phrase'],
                'post__not_in'   => array($target['id']),
                'fields'         => 'ids',
            ));
            foreach ($candidates as $candidate_id) {
                $content = get_post_field('post_content', $candidate_id);
                if (stripos($content, $target['url']) !== false) {
                    continue; // already links there
                }
                if (preg_match('/(?<!\w)' . preg_quote($target['phrase'], '/') . '(?!\w)/i', wp_strip_all_tags($content))) {
                    WPFQ_DB::upsert_item('link_suggestion', 50, $candidate_id, get_permalink($candidate_id), $target['url'], $target['phrase'], array(
                        'note' => 'This page mentions "' . $target['phrase'] . '" without linking to "' . $target['title'] . '".',
                        'target_post_id' => $target['id'],
                    ));
                    break; // one suggestion per target per scan keeps the queue readable
                }
            }
        }
        $state['suggest_idx'] += 10;
        if ($state['suggest_idx'] >= count($targets)) {
            $state['phase'] = 'done';
            $state['finished'] = time();
            update_option('wpfq_last_scan', array('finished' => time(), 'scanned' => $state['scanned']), false);
            self::reconcile($state);
        }
        return $state;
    }

    /** Close open findings not seen in this scan; they were fixed or gone. */
    private static function reconcile($state)
    {
        global $wpdb;
        if (empty($state['started'])) {
            return;
        }
        $since = gmdate('Y-m-d H:i:s', $state['started'] - (get_option('gmt_offset') * HOUR_IN_SECONDS));
        // current_time('mysql') is site-local; started is unix. Convert:
        $since = date('Y-m-d H:i:s', $state['started'] + (get_option('gmt_offset') * HOUR_IN_SECONDS));
        $wpdb->query($wpdb->prepare(
            "UPDATE " . WPFQ_DB::items_table() . " SET status='resolved', updated_at=%s WHERE status='open' AND updated_at < %s",
            current_time('mysql'),
            $since
        ));
    }

    public static function extract_links($content)
    {
        $links = array();
        if (preg_match_all('/<a\s[^>]*href\s*=\s*["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/is', (string) $content, $m, PREG_SET_ORDER)) {
            foreach ($m as $match) {
                $links[] = array(
                    'url'    => html_entity_decode(trim($match[1]), ENT_QUOTES, 'UTF-8'),
                    'anchor' => function_exists('mb_substr') ? mb_substr(trim(wp_strip_all_tags($match[2])), 0, 200) : substr(trim(wp_strip_all_tags($match[2])), 0, 200),
                );
            }
        }
        return $links;
    }

    private static function absolutize($url, $base = '')
    {
        if (preg_match('#^https?://#i', $url)) {
            return $url;
        }
        if (strpos($url, '//') === 0) {
            return (is_ssl() ? 'https:' : 'http:') . $url;
        }
        if ($url !== '' && $url[0] !== '/' && $base) {
            // Relative to the source post URL, not home root.
            $base_path = preg_replace('#[^/]*$#', '', (string) wp_parse_url($base, PHP_URL_PATH));
            $path = $base_path . $url;
            $parts = array();
            foreach (explode('/', $path) as $seg) {
                if ($seg === '..') { array_pop($parts); }
                elseif ($seg !== '.' && $seg !== '') { $parts[] = $seg; }
            }
            return home_url('/' . implode('/', $parts) . (substr($url, -1) === '/' ? '/' : ''));
        }
        return home_url('/' . ltrim($url, '/'));
    }

    /** Avoid flagging archives/feeds/files as broken content links. */
    private static function looks_like_content_path($url)
    {
        $path = trim((string) wp_parse_url($url, PHP_URL_PATH), '/');
        // Subdirectory installs: strip the home path so /blog/wp-admin/ is
        // recognised as wp-admin, not content.
        $home_path = trim((string) wp_parse_url(home_url(), PHP_URL_PATH), '/');
        if ($home_path !== '' && strpos($path, $home_path . '/') === 0) {
            $path = substr($path, strlen($home_path) + 1);
        }
        if ($path === '') {
            return false;
        }
        if (preg_match('/\.(jpg|jpeg|png|gif|webp|svg|pdf|zip|mp4|mp3|css|js|xml|txt)$/i', $path)) {
            return false;
        }
        $skip = array('wp-admin', 'wp-content', 'wp-includes', 'wp-json', 'feed', 'search', 'author', 'tag', 'category', 'page', 'cart', 'checkout', 'my-account');
        $first = explode('/', $path)[0];
        if (in_array($first, $skip, true) || preg_match('/^\d{4}$/', $first)) {
            return false;
        }
        // Attachment / uploads paths are files, not content.
        if (strpos($path, 'wp-content/uploads') !== false) {
            return false;
        }
        return true;
    }

    private static function keyphrase($title)
    {
        $stop = array('the', 'a', 'an', 'and', 'or', 'of', 'to', 'in', 'for', 'on', 'with', 'your', 'you', 'how', 'what', 'why', 'is', 'are', 'best', 'guide');
        $words = preg_split('/[^a-z0-9]+/i', strtolower((string) $title), -1, PREG_SPLIT_NO_EMPTY);
        $words = array_values(array_diff($words, $stop));
        if (count($words) < 2) {
            return '';
        }
        return implode(' ', array_slice($words, 0, 3));
    }
}
