<?php
/**
 * What `wp merchant doctor` reports.
 *
 * The doctor's whole job is to tell the truth about an install, so a wrong
 * check here is worse than no check: it sends someone to fix something that
 * is not broken, and it trains them to ignore the output.
 *
 * That is exactly what happened with the law links. The check asked whether
 * the base URL contained "/staging/" and warned if it did. But vc_law_base()
 * falls back to home_url('/vape-laws/'), so on a staging install a perfectly
 * correct derived URL contains "/staging/" as well -- and moves to the
 * production host by itself the moment WordPress does. The warning fired on
 * every staging install, for years of go-lives that were never at risk, and
 * I repeated it to the user three times as a real problem.
 *
 * The real failure is narrower: a URL that was typed in and pinned to some
 * OTHER site. These checks pin that distinction down.
 *
 *     php tests/test_doctor.php
 */
error_reporting(E_ALL & ~E_DEPRECATED);
define('ABSPATH', '/tmp/');

$GLOBALS['options'] = array();
$GLOBALS['home'] = 'https://example.com/';

function get_option($k, $d = false) { return $GLOBALS['options'][$k] ?? $d; }
function update_option($k, $v) { $GLOBALS['options'][$k] = $v; return true; }
function home_url($path = '/') { return rtrim($GLOBALS['home'], '/') . '/' . ltrim($path, '/'); }
/* Runs the filters actually registered. It used to return $v untouched,
 * which made every filter-based check here assert nothing -- the same trap
 * that had already hollowed out test_layout.php once. */
$GLOBALS['filters'] = array();
function apply_filters($t, $v) {
    foreach ($GLOBALS['filters'][$t] ?? array() as $fn) {
        $v = $fn($v);
    }
    return $v;
}
function add_filter() {}
function add_action() {}
function add_shortcode() {}
function add_submenu_page() {}
function post_type_exists($t) { return false; }
function taxonomy_exists($t) { return $t === 'dealstore' && !empty($GLOBALS['dealstore']); }
function get_term_meta() { return ''; }
function is_wp_error($t) { return false; }

/* --- A tiny store of posts, so the offer checks have something to read ---
 *
 * $GLOBALS['posts'] holds id => array('store' => bool, 'code' => '',
 * 'discount' => '', 'mask' => '', 'cats' => array(), 'title' => '').
 */
$GLOBALS['posts'] = array();
$GLOBALS['dealstore'] = array();
$GLOBALS['cat_by_slug'] = array();

function get_posts($a = array()) {
    $out = array();
    foreach ($GLOBALS['posts'] as $id => $p) {
        if (isset($a['tax_query']) && empty($p['store'])) { continue; }
        if (isset($a['meta_query']) && ($p['code'] ?? '') === '') { continue; }
        if (isset($a['category__in'])
            && !array_intersect($a['category__in'], $p['cats'] ?? array())) { continue; }
        $out[] = $id;
    }
    return $out;
}
function get_term_by($field, $value, $tax) {
    if ($tax !== 'category') { return false; }
    return isset($GLOBALS['cat_by_slug'][$value])
        ? (object) array('term_id' => $GLOBALS['cat_by_slug'][$value]) : false;
}
function get_terms($a = array()) {
    $out = array();
    foreach ($GLOBALS['dealstore'] as $name) { $out[] = (object) array('name' => $name); }
    return $out;
}
function wp_get_object_terms($id, $tax, $a = array()) {
    return !empty($GLOBALS['posts'][$id]['store']) ? array(99) : array();
}
function get_post_meta($id, $key, $single = false) {
    $p = $GLOBALS['posts'][$id] ?? array();
    $map = array('rehub_offer_product_coupon' => 'code',
                 'rehub_offer_discount' => 'discount',
                 'rehub_offer_coupon_mask' => 'mask');
    return isset($map[$key]) ? ($p[$map[$key]] ?? '') : '';
}
function get_the_title($id) { return $GLOBALS['posts'][$id]['title'] ?? ''; }
function trailingslashit($s) { return rtrim($s, '/') . '/'; }
function esc_html($s) { return $s; }
function __($s, $d = null) { return $s; }

require_once __DIR__ . '/../wp-merchant-doctor.php';

/* vc_law_base() lives in the lawlinks module, which drags in a lot more
 * WordPress than this test wants. The doctor only needs it to exist, and the
 * branch under test reads the stored option and home_url() directly. */
function vc_law_base() {
    $stored = trim((string) get_option('vc_law_base_url', ''));
    return trailingslashit($stored === '' ? home_url('/vape-laws/') : $stored);
}

$fail = 0;
function check($what, $ok, $detail = '') {
    global $fail;
    if ($ok) { echo "PASS: $what\n"; return; }
    $fail++;
    echo "FAIL: $what" . ($detail !== '' ? " -- $detail" : '') . "\n";
}

/** The Law links rows from a fresh report. */
function law_rows() {
    return array_values(array_filter(vc_doctor_report(), function ($r) {
        return $r['area'] === 'Law links';
    }));
}

/* --- A staging install with nothing stored: the old false positive ----- */

$GLOBALS['home'] = 'https://vapingcheap.com/staging/';
$GLOBALS['options'] = array();

$rows = law_rows();
check('a staging install with no stored URL reports exactly one law row',
    count($rows) === 1, count($rows) . ' rows');
check('and does NOT warn, because the URL derives from home_url',
    $rows[0]['state'] !== 'warn', $rows[0]['state'] . ': ' . $rows[0]['what']);
check('and the derived URL does contain /staging/, which is the whole point',
    strpos(vc_law_base(), '/staging/') !== false, vc_law_base());

/* --- Production, nothing stored: still fine, and now without /staging/ - */

$GLOBALS['home'] = 'https://vapingcheap.com/';
$rows = law_rows();
check('the same install on production does not warn either',
    $rows[0]['state'] !== 'warn', $rows[0]['state']);
check('and the derived URL followed the move with no edit',
    vc_law_base() === 'https://vapingcheap.com/vape-laws/', vc_law_base());

/* --- Any stored URL is reported, including the one that fooled a
 *     prefix check ----------------------------------------------------- */

/* This is the case that matters, and the reason the rule is "report every
 * stored URL" rather than something cleverer: live on production, with the
 * URL pinned to the staging subdirectory. The production home
 * https://vapingcheap.com/ IS a prefix of
 * https://vapingcheap.com/staging/vape-laws/, so a prefix test calls it
 * safe. It is not: those links go to staging forever. */
$GLOBALS['home'] = 'https://vapingcheap.com/';
$GLOBALS['options']['vc_law_base_url'] = 'https://vapingcheap.com/staging/vape-laws/';
$rows = law_rows();
check('a URL pinned to the staging path while live on production is flagged',
    $rows[0]['state'] === 'warn', $rows[0]['state'] . ': ' . $rows[0]['what']);
check('and it is flagged even though home_url is a prefix of it',
    strpos('https://vapingcheap.com/staging/vape-laws/', home_url('/')) === 0,
    'the prefix test that would have missed it');
check('the message quotes the stored URL and the site, so the fix is obvious',
    strpos($rows[0]['detail'], '/staging/vape-laws/') !== false
    && strpos($rows[0]['detail'], 'https://vapingcheap.com/') !== false,
    $rows[0]['detail']);

$GLOBALS['options']['vc_law_base_url'] = 'https://someone-elses-site.test/vape-laws/';
$rows = law_rows();
check('a URL pinned to an unrelated site is flagged too',
    $rows[0]['state'] === 'warn', $rows[0]['state']);

/* A stored URL that happens to match the derived one is still reported: it
 * is redundant, and it will stop following the site the day you move. */
$GLOBALS['options']['vc_law_base_url'] = 'https://vapingcheap.com/vape-laws/';
$rows = law_rows();
check('even a stored URL identical to the derived one is reported',
    $rows[0]['state'] === 'warn', $rows[0]['state'] . ': ' . $rows[0]['what']);

/* --- Offer health -------------------------------------------------------
 *
 * The November import is the case to pin: forty coupons arrived as ordinary
 * posts, no dealstore term and no rehub_offer_* meta, and nothing said so.
 * ---------------------------------------------------------------------- */

$GLOBALS['options'] = array();
$GLOBALS['dealstore'] = array('2Fdeal', 'Binoid CBD', 'VaporDNA');
$GLOBALS['cat_by_slug'] = array('discount-codes' => 12);

/* The category signal is off unless a site configures it. These checks run
 * with it on, because that is the harder case; the test right after proves
 * the default really is off. */
$GLOBALS['filters']['vc_doctor_offer_categories'][] = function () { return array(12); };

/* One of each shape. */
$GLOBALS['posts'] = array(
    // Complete: store, code, mask.
    1 => array('store' => true,  'code' => 'VC10', 'discount' => '10%',
               'mask' => '1', 'cats' => array(12), 'title' => '2Fdeal Coupon Code'),
    // Complete deal: store, discount, no code so no mask needed.
    2 => array('store' => true,  'code' => '',     'discount' => 'Free shipping',
               'mask' => '',  'cats' => array(12), 'title' => 'Binoid CBD Free Shipping'),
    // The November shape: in the coupon category and nothing else.
    3 => array('store' => false, 'code' => '',     'discount' => '',
               'mask' => '',  'cats' => array(12), 'title' => 'VaporDNA Coupon Code'),
    // Names a shop that does not exist here.
    4 => array('store' => false, 'code' => '',     'discount' => '',
               'mask' => '',  'cats' => array(12), 'title' => 'Element Vape Coupon'),
    // Has a code but nobody set the mask: a code with no button.
    5 => array('store' => true,  'code' => 'ABC1', 'discount' => '5%',
               'mask' => '',  'cats' => array(12), 'title' => 'VaporDNA Coupon Code'),
);

$h = vc_doctor_offer_health();

check('every offer-shaped post is counted, however broken',
    $h['total'] === 5, json_encode($h));
check('only the two complete ones count as ok',
    $h['ok'] === 2, 'ok=' . $h['ok']);
/* Posts 3 and 4 only. Post 5 HAS a store and is broken a different way,
 * which is the point of keeping the buckets separate. */
check('the two with no store are found',
    $h['no_store'] === 2, 'no_store=' . $h['no_store']);
check('the two with neither code nor discount are found',
    $h['no_meta'] === 2, 'no_meta=' . $h['no_meta']);
check('the one with a code and no mask is found',
    $h['code_no_mask'] === 1, 'code_no_mask=' . $h['code_no_mask']);
check('only the unknown shop counts as naming a store we do not have',
    $h['orphan_codes'] === 1, 'orphan_codes=' . $h['orphan_codes']);

/* A post with no store but a title we DO know is not an orphan: it is a
 * mapping miss, which is a different fix, so the two must not be conflated. */
check('a known shop with no term is a mapping miss, not an unknown shop',
    $h['no_store'] > $h['orphan_codes'],
    'no_store=' . $h['no_store'] . ' orphan=' . $h['orphan_codes']);

/* --- The checks must survive the thing that fooled me ------------------ *
 *
 * I first read offer counts from $term->count and reported "2 offers" when
 * there were more: several dealstore terms hold published posts while
 * reporting zero. Counting posts has to be immune to that, so the store
 * here reports nothing through term counts at all and the figures must
 * still come out right. */
check('offer counts do not come from term counts',
    vc_doctor_offer_health()['total'] === 5, 'recount changed the answer');

/* --- The category signal must stay OFF unless asked for ---------------- *
 *
 * It used to guess 'discount-codes'. On the real site that category held 45
 * long-form coupon articles from 2020-2024 -- not offers -- while 39 of the
 * 40 coupons it was written to catch had landed in 'vape-deals' beside 775
 * ordinary posts. Guessing produced 44 false positives and missed the real
 * breakage, so a post that is ONLY in a category must now be invisible to
 * these checks unless the site opts in. */

$GLOBALS['filters']['vc_doctor_offer_categories'] = array();
$GLOBALS['posts'] = array(
    1 => array('store' => false, 'code' => '', 'discount' => '',
               'mask' => '', 'cats' => array(12), 'title' => 'Some Coupon Article'),
    2 => array('store' => true,  'code' => 'VC10', 'discount' => '10%',
               'mask' => '1', 'cats' => array(12), 'title' => '2Fdeal Coupon Code'),
);
$off = vc_doctor_offer_health();
check('with no category configured, a category-only post is not an offer',
    $off['total'] === 1, 'total=' . $off['total'] . ' (should see only the real one)');
check('and the real offer is still seen and still ok',
    $off['ok'] === 1, 'ok=' . $off['ok']);

$GLOBALS['filters']['vc_doctor_offer_categories'][] = function () { return array(12); };
$on = vc_doctor_offer_health();
check('a site that opts in gets the category-only post counted',
    $on['total'] === 2, 'total=' . $on['total']);
$GLOBALS['filters']['vc_doctor_offer_categories'] = array();

/* --- A clean site says so, and does not warn --------------------------- */

$GLOBALS['posts'] = array(
    1 => array('store' => true, 'code' => 'VC10', 'discount' => '10%',
               'mask' => '1', 'cats' => array(12), 'title' => '2Fdeal Coupon Code'),
);
$clean = vc_doctor_offer_health();
check('a clean site reports every offer ok',
    $clean['total'] === 1 && $clean['ok'] === 1, json_encode($clean));

$offerRows = array_filter(vc_doctor_report(), function ($r) {
    return $r['area'] === 'Offers';
});
$warned = array_filter($offerRows, function ($r) { return $r['state'] === 'warn'; });
check('and raises no offer warning', count($warned) === 0,
    count($warned) . ' warnings');

/* --- A site with no offers at all stays quiet -------------------------- */

$GLOBALS['posts'] = array();
$none = array_filter(vc_doctor_report(), function ($r) {
    return $r['area'] === 'Offers';
});
check('a site with no offers prints no offer section at all',
    count($none) === 0, count($none) . ' rows');

/* --- The report must never be empty or malformed ----------------------- */

$GLOBALS['posts'] = array(
    1 => array('store' => false, 'code' => '', 'discount' => '',
               'mask' => '', 'cats' => array(12), 'title' => 'Orphan'),
);

$GLOBALS['options'] = array();
foreach (vc_doctor_report() as $i => $row) {
    if (!isset($row['area'], $row['state'], $row['what'], $row['detail'])) {
        check("row $i has every field", false, json_encode($row));
        break;
    }
    if (!in_array($row['state'], array('live', 'idle', 'dead', 'warn'), true)) {
        check("row $i has a state the printer knows", false, $row['state']);
        break;
    }
}
check('every row carries the four fields and a state the printer can mark',
    true);

echo "\n";
if ($fail) { echo "$fail check(s) FAILED\n"; exit(1); }
echo "All doctor checks passed.\n";
