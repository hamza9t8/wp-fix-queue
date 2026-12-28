<?php
// Run: wp eval-file tests/smoke.php  (inside a throwaway WP install)
function ok($label, $cond) { echo ($cond ? "PASS" : "FAIL") . " $label\n"; if (!$cond) { $GLOBALS['fail'] = 1; } }
$GLOBALS['fail'] = 0;

// Fixture: orphan target, linker mentioning its keyphrase, broken internal + external.
$orphan = wp_insert_post(array('post_title' => 'Siding Cost Calculator Guide', 'post_status' => 'publish', 'post_content' => 'Everything about siding costs.'));
$linker = wp_insert_post(array('post_title' => 'Home Exterior Tips', 'post_status' => 'publish',
    'post_content' => 'Use a siding cost calculator before budgeting. Old page: <a href="' . home_url('/no-such-page-here/') . '">gone</a>. Dead ext: <a href="https://example.com/this-page-does-not-exist-404-wpfq">dead</a>. Good: <a href="' . get_permalink($orphan) . '">calculator</a> wait that links it.'));
$lonely = wp_insert_post(array('post_title' => 'Vinyl Siding Colors', 'post_status' => 'publish', 'post_content' => 'Colors nobody links to.'));
wp_update_post(array('ID' => $linker, 'post_content' => 'Use a siding cost calculator before budgeting. Old page: <a href="' . home_url('/no-such-page-here/') . '">gone</a>. Dead ext: <a href="https://example.com/this-page-does-not-exist-404-wpfq">dead</a>.'));

WPFQ_Scanner::start();
for ($i = 0; $i < 20; $i++) {
    $p = WPFQ_Scanner::run_batch();
    if ($p['done']) break;
}
ok('scan completes', $p['done']);
$counts = WPFQ_DB::counts();
echo json_encode($counts) . "\n";
ok('broken_internal found', !empty($counts['broken_internal']['open']));
ok('orphan found', !empty($counts['orphan']['open']));
ok('link_suggestion found', !empty($counts['link_suggestion']['open']));

global $wpdb;
$sug = $wpdb->get_row("SELECT * FROM " . WPFQ_DB::items_table() . " WHERE type='link_suggestion' AND status='open' ORDER BY id ASC LIMIT 1");
if ($sug) {
    $r = WPFQ_Fixes::apply($sug->id, 'add_link');
    ok('add_link applies', !is_wp_error($r));
    $content = get_post_field('post_content', $sug->post_id);
    ok('link now in content', strpos($content, $sug->target_url) !== false);
    $r = WPFQ_Fixes::rollback($sug->id);
    ok('rollback works', !is_wp_error($r));
    $content = get_post_field('post_content', $sug->post_id);
    ok('link removed by rollback', strpos($content, $sug->target_url) === false);
}
$bi = $wpdb->get_row("SELECT * FROM " . WPFQ_DB::items_table() . " WHERE type='broken_internal' AND status='open' LIMIT 1");
if ($bi) {
    $r = WPFQ_Fixes::apply($bi->id, 'create_redirect', array('new_url' => home_url('/')));
    ok('redirect created', !is_wp_error($r));
    $r = WPFQ_Fixes::rollback($bi->id);
    ok('redirect rollback', !is_wp_error($r));
    $r = WPFQ_Fixes::apply($bi->id, 'unlink');
    ok('unlink applies', !is_wp_error($r));
    ok('anchor text kept', strpos(get_post_field('post_content', $bi->post_id), 'gone') !== false);
}
// Rescan must not resurrect applied/dismissed.
WPFQ_Scanner::start();
for ($i = 0; $i < 20; $i++) { $p = WPFQ_Scanner::run_batch(); if ($p['done']) break; }
$counts2 = WPFQ_DB::counts();
ok('applied stays applied after rescan', !empty($counts2['broken_internal']['applied']));

$env = WPFQ_Environment::report();
ok('environment report', !empty($env['php']) && !empty($env['wordpress']));
$key = WPFQ_Connector::rotate_key();
ok('site key generated + hashed', strpos($key, 'wpfq_') === 0 && get_option('wpfq_site_key_hash') === hash('sha256', $key));

echo $GLOBALS['fail'] ? "SMOKE FAILED\n" : "SMOKE ALL PASS\n";

// v0.1.2 audit regressions
$g = '<!-- wp:image {"alt":"siding cost calculator"} --><p>Try a siding cost calculator today.</p>';
$out = WPFQ_Fixes::wrap_first_mention($g, 'siding cost calculator', 'https://example.com/x/');
ok('wrap skips Gutenberg comment', strpos($out, '<!-- wp:image {"alt":"siding cost calculator"} -->') !== false && substr_count($out, '<a href=') === 1);
$img = '<img alt="siding cost calculator" src="x.jpg"><p>siding cost calculator</p>';
$out = WPFQ_Fixes::wrap_first_mention($img, 'siding cost calculator', 'https://example.com/x/');
ok('wrap skips img attribute', strpos($out, '<img alt="siding cost calculator"') !== false && substr_count($out, '<a href=') === 1);
$amp = '<p><a href="https://example.com/?a=1&amp;b=2">x</a></p>';
ok('unlink handles &amp;', WPFQ_Fixes::remove_link($amp, 'https://example.com/?a=1&b=2') === '<p>x</p>');
ok('csv_safe prefixes formula', WPFQ_Admin::csv_safe('=cmd') === "'=cmd");
ok('ssrf scheme blocked', WPFQ_Scanner::check_url('ftp://127.0.0.1/')['class'] === 'unverified');
echo "AUDIT REGRESSIONS DONE\n";
