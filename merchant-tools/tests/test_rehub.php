<?php
/**
 * The ReHub adapter.
 *
 * Every key it writes is read from the theme source. The risks are writing
 * to a site where ReHub's taxonomy is switched off, overwriting a store
 * field someone edited in ReHub, and letting the honesty gate slip -- a
 * "Verified" label on a store with no confirmed code would be the same
 * false claim the rest of the project refuses to make.
 *
 *     php tests/test_rehub.php
 */
error_reporting(E_ALL & ~E_DEPRECATED);
define('ABSPATH', '/tmp/');

$GLOBALS['taxes'] = array('dealstore');
$GLOBALS['meta'] = array();
$GLOBALS['term_meta'] = array();
$GLOBALS['terms'] = array();
$GLOBALS['titles'] = array();
$GLOBALS['assigned'] = array();
$GLOBALS['query_ids'] = array();
$GLOBALS['next_term'] = 70;

function taxonomy_exists($t) { return in_array($t, $GLOBALS['taxes'], true); }
function get_post_meta($id, $k, $s = false) { return $GLOBALS['meta'][$id][$k] ?? ''; }
function update_post_meta($id, $k, $v) { $GLOBALS['meta'][$id][$k] = $v; return true; }
function get_term_meta($id, $k, $s = false) { return $GLOBALS['term_meta'][$id][$k] ?? ''; }
function update_term_meta($id, $k, $v) { $GLOBALS['term_meta'][$id][$k] = $v; return true; }
function get_the_title($id = null) { return $GLOBALS['titles'][$id] ?? ''; }
function get_term($id, $tax = '') { return $GLOBALS['terms'][$id] ?? null; }
function get_term_by($f, $v, $tax = '') {
    foreach ($GLOBALS['terms'] as $t) { if ($f === 'name' && $t->name === $v) return $t; }
    return false;
}
function wp_insert_term($name, $tax, $a = array()) {
    $id = $GLOBALS['next_term']++;
    $GLOBALS['terms'][$id] = (object) array('term_id' => $id, 'name' => $name,
        // A real term always gets a slug, and the URL check below is
        // meaningless without one.
        'slug' => $a['slug'] ?? sanitize_title($name), 'taxonomy' => $tax);
    return array('term_id' => $id);
}
function wp_set_object_terms($id, $terms, $tax, $append = false) {
    $GLOBALS['assigned'][$id][$tax] = $terms;
}
// Honours posts_per_page and the _vc_rehub_run meta query, so the batching
// can actually be tested. It used to ignore every argument and return the
// same list, which is why a batch with no cursor looked fine here.
function get_posts($a = array()) {
    $ids = $GLOBALS['query_ids'];

    foreach ($a['meta_query'] ?? array() as $clause) {
        if (!is_array($clause) || ($clause['key'] ?? '') !== '_vc_rehub_run') {
            continue;
        }
        // The OR pair means: not marked for this run. Either clause alone
        // expresses it, so applying the '!=' one is enough.
        if (($clause['compare'] ?? '') === '!=') {
            $want = (string) $clause['value'];
            $ids = array_values(array_filter($ids, function ($id) use ($want) {
                return (string) ($GLOBALS['meta'][$id]['_vc_rehub_run'] ?? '') !== $want;
            }));
        }
    }

    $limit = (int) ($a['posts_per_page'] ?? -1);

    return $limit > 0 ? array_slice($ids, 0, $limit) : $ids;
}
function is_wp_error($t) { return $t instanceof WP_Error; }
function apply_filters($tag, $value) {
    foreach ($GLOBALS['filters'][$tag] ?? array() as $fn) { $value = $fn($value); }
    return $value;
}
function add_filter($t, $fn, $p = 10, $n = 1) { $GLOBALS['filters'][$t][] = $fn; }
$GLOBALS['options'] = array();
function add_action($t, $fn = null, $p = 10, $n = 1) { $GLOBALS['hooks'][$t][] = $fn; }
function add_submenu_page() {}
function current_user_can() { return true; }
function wp_verify_nonce() { return false; }
function wp_nonce_field() {}
function submit_button() {}
function esc_html($v) { return htmlspecialchars((string) $v, ENT_QUOTES); }
function esc_attr($v) { return $v; }
function esc_html__($v, $d = null) { return $v; }
function esc_html_e($v, $d = null) { echo $v; }
function __($v, $d = null) { return $v; }
function vc_merchant_post_types() { return array('merchant'); }
// Lives in wp-merchant-storepage.php, which this suite does not load. The
// adapter guards on function_exists, so the split is off without it.
function vc_storepage_split() { return !empty($GLOBALS['storepage_split']); }
function vc_merchant_import_meta_keys() {
    return array('display_brand_name', 'brand_name_official', 'alternative_brand_names',
                 'brand_url', 'brand_logo_url', 'coupon_intro');
}
function wp_update_term($id, $tax, $args) {
    if (!isset($GLOBALS['terms'][$id])) { return new WP_Error('x', 'no term'); }
    if (isset($args['name'])) { $GLOBALS['terms'][$id]->name = $args['name']; }
    if (isset($args['slug'])) { $GLOBALS['terms'][$id]->slug = $args['slug']; }
    return array('term_id' => $id);
}
function vc_merchant_coupon_shortcode($id = null) {
    return $GLOBALS['coupon_sc'] ?? '[coupon_deals brand="voopoo"]';
}
function _n($s, $p, $n, $d = null) { return $n === 1 ? $s : $p; }
function get_the_terms($id, $tax) {
    return $GLOBALS['object_terms'][$id][$tax] ?? false;
}
function get_option($k, $d = false) { return $GLOBALS['options'][$k] ?? $d; }
function update_option($k, $v) { $GLOBALS['options'][$k] = $v; return true; }
function delete_option($k) { unset($GLOBALS['options'][$k]); return true; }
function get_permalink($id = null) { return 'https://vapingcheap.com/stores/store-' . $id . '/'; }
function get_term_link($t) {
    $t = is_object($t) ? $t : ($GLOBALS['terms'][$t] ?? null);
    return $t ? 'https://vapingcheap.com/coupon-codes/' . sanitize_title($t->name) . '/' : new WP_Error();
}
function sanitize_title($v) { return strtolower(trim(preg_replace('/[^a-z0-9]+/i','-',$v),'-')); }
function is_singular() { return !empty($GLOBALS['is_singular']); }
function get_post_type($id = null) { return $GLOBALS['current_type'] ?? 'merchant'; }
function get_the_ID() { return $GLOBALS['current_id'] ?? 0; }
function flush_rewrite_rules() { $GLOBALS['flushed'] = ($GLOBALS['flushed'] ?? 0) + 1; }
function checked($a, $b = true, $e = true) { return ''; }
function wp_safe_redirect($url, $code = 302) { throw new Redirected($url, $code); }
class Redirected extends Exception {
    public $url, $code;
    function __construct($u, $c) { parent::__construct('r'); $this->url = $u; $this->code = $c; }
}
// Matches the real one: the post title, nothing else. It used to prefer a
// display_brand_name column; that column is gone, and a stub that kept the
// old chain would assert against behaviour the plugin no longer has.
function vc_merchant_display_name($id = null) {
    return get_the_title($id);
}
function vc_merchant_seo_title($id = null) { return vc_merchant_display_name($id) . ' Coupon Codes'; }
function vc_merchant_offer_mode($id = null) {
    return (string) get_post_meta($id, 'offer_display_mode', true);
}
function vc_merchant_headline_discount($id = null) {
    $offer = (string) get_post_meta($id, 'best_offer_summary', true);
    return preg_match('/(\d{1,2})\s*%/', $offer, $m) ? array($m[1] . '%', '') : array('', '');
}
class WP_Error {
    private $c, $m;
    function __construct($c = '', $m = '') { $this->c = $c; $this->m = $m; }
    function get_error_message() { return $this->m; }
    function get_error_code() { return $this->c; }
}

require __DIR__ . '/../wp-merchant-rehub.php';

$fail = 0;
function check($l, $c, $d = '') {
    global $fail;
    if ($c) echo "PASS: $l\n"; else { echo "FAIL: $l" . ($d ? " -- $d" : '') . "\n"; $fail++; }
}

function store($id, $extra = array()) {
    // A store's name is its post title now, so a fixture that names a store
    // sets the title. The 'name' key below exists because a dozen cases pass
    // a different name in to check which one the code picks up; it used to be
    // display_brand_name, which is no longer a column at all.
    $GLOBALS['titles'][$id] = array_key_exists('name', $extra) ? $extra['name'] : 'VooPoo';
    unset($extra['name']);
    $GLOBALS['meta'][$id] = array_merge(array(
        'brand_url'          => 'https://voopoo.com',
        'brand_logo_url'     => 'https://cdn.x.com/voopoo.png',
        'coupon_intro'       => 'VooPoo run frequent sitewide sales.',
        'best_ways_to_save'  => 'Sign up for the newsletter.',
        'best_offer_summary' => '20% off sitewide',
        'offer_display_mode' => 'verified_code',
        'restricted_states'  => 'Utah|Vermont',
    ), $extra);
    return $id;
}

/* -------------------------------------------------------------------------
 * It must refuse to act when ReHub's taxonomy is switched off
 * ---------------------------------------------------------------------- */

$GLOBALS['taxes'] = array();
check('the adapter reports ReHub as absent when the taxonomy is off',
    !vc_rehub_active());
$err = vc_rehub_sync_merchant(store(1));
check('and syncing returns an error rather than writing anything',
    is_wp_error($err) && $err->get_error_code() === 'vc_rehub_absent');
check('with a message naming the theme option to switch on',
    strpos($err->get_error_message(), 'Enable Affiliate Store taxonomy') !== false,
    $err->get_error_message());
check('and no store term was created', empty($GLOBALS['terms']));
$GLOBALS['taxes'] = array('dealstore');

/* -------------------------------------------------------------------------
 * A clean sync
 * ---------------------------------------------------------------------- */

$id = store(10);
$res = vc_rehub_sync_merchant($id);
check('a sync succeeds', !is_wp_error($res), is_wp_error($res) ? $res->get_error_message() : '');

$term_id = $res['term_id'];
check('a dealstore term is created from the display name',
    $GLOBALS['terms'][$term_id]->name === 'VooPoo');
check('the term id is remembered on the merchant',
    (int) get_post_meta($id, 'rehub_dealstore_term_id', true) === $term_id);
check('the merchant post is assigned to its own store term',
    in_array($term_id, $GLOBALS['assigned'][$id]['dealstore'] ?? array(), true));

// The term fields, under ReHub's own key names.
check('brand_url is written', get_term_meta($term_id, 'brand_url', true) === 'https://voopoo.com');
check('brandimage gets the logo',
    get_term_meta($term_id, 'brandimage', true) === 'https://cdn.x.com/voopoo.png');
check('brand_heading gets the SEO title',
    get_term_meta($term_id, 'brand_heading', true) === 'VooPoo Coupon Codes');
check('brand_short_description prefers coupon_intro',
    strpos(get_term_meta($term_id, 'brand_short_description', true), 'frequent sitewide') !== false);
check('brand_second_description gets the savings text',
    get_term_meta($term_id, 'brand_second_description', true) === 'Sign up for the newsletter.');

// The offer meta, on the post.
check('rehub_offer_discount gets the headline figure',
    get_post_meta($id, 'rehub_offer_discount', true) === '20%',
    get_post_meta($id, 'rehub_offer_discount', true));
check('rehub_offer_product_url gets the destination',
    get_post_meta($id, 'rehub_offer_product_url', true) === 'https://voopoo.com');
check('rehub_offer_disclaimer carries the exclusions',
    strpos(get_post_meta($id, 'rehub_offer_disclaimer', true), 'Utah, Vermont') !== false,
    get_post_meta($id, 'rehub_offer_disclaimer', true));

/* -------------------------------------------------------------------------
 * The honesty gate must survive the crossing
 *
 * ReHub's own "verified" label is a public claim. A store with no confirmed
 * code must not acquire one.
 * ---------------------------------------------------------------------- */

check('a verified_code store gets the Verified label',
    get_post_meta($id, 'rehub_offer_verify_label', true) === 'Verified',
    get_post_meta($id, 'rehub_offer_verify_label', true));

$deal = store(11, array('offer_display_mode' => 'best_deal'));
vc_rehub_sync_merchant($deal);
check('a best_deal store gets "Best deal", not "Verified"',
    get_post_meta($deal, 'rehub_offer_verify_label', true) === 'Best deal',
    get_post_meta($deal, 'rehub_offer_verify_label', true));

$none = store(12, array('offer_display_mode' => 'no_code_confirmed'));
vc_rehub_sync_merchant($none);
check('a store with no confirmed code gets NO verified label at all',
    get_post_meta($none, 'rehub_offer_verify_label', true) === '',
    get_post_meta($none, 'rehub_offer_verify_label', true));

// A threshold is not a discount, and must not cross as one.
$thresh = store(13, array('best_offer_summary' => 'Free shipping over $49'));
vc_rehub_sync_merchant($thresh);
check('a threshold does not cross as a discount figure',
    get_post_meta($thresh, 'rehub_offer_discount', true) === '',
    get_post_meta($thresh, 'rehub_offer_discount', true));

/* -------------------------------------------------------------------------
 * Work done on the ReHub side must not be destroyed
 * ---------------------------------------------------------------------- */

$hand = store(20);
$res = vc_rehub_sync_merchant($hand);
$t = $res['term_id'];
update_term_meta($t, 'brand_short_description', 'Hand-written by an editor in ReHub.');
update_post_meta($hand, 'rehub_offer_disclaimer', 'Hand-written disclaimer.');

$r = vc_rehub_sync_merchant($hand);
check('a hand-edited store field survives a re-sync',
    get_term_meta($t, 'brand_short_description', true) === 'Hand-written by an editor in ReHub.',
    get_term_meta($t, 'brand_short_description', true));
check('and a hand-edited offer field survives too',
    get_post_meta($hand, 'rehub_offer_disclaimer', true) === 'Hand-written disclaimer.');
check('and the sync reports that it left them alone',
    ($r['kept'] ?? 0) >= 2, json_encode($r));

vc_rehub_sync_merchant($hand, true);
check('but overwrite=true does replace it, when asked explicitly',
    strpos(get_term_meta($t, 'brand_short_description', true), 'frequent sitewide') !== false,
    get_term_meta($t, 'brand_short_description', true));

/* -------------------------------------------------------------------------
 * Matching, and not duplicating
 * ---------------------------------------------------------------------- */

$before = count($GLOBALS['terms']);
vc_rehub_sync_merchant($id);
check('re-syncing does not create a second term for the same store',
    count($GLOBALS['terms']) === $before, count($GLOBALS['terms']) . " vs $before");

// An explicit term link overrides the name match.
$odd = store(30, array('name' => 'Totally Different Name'));
$GLOBALS['terms'][500] = (object) array('term_id' => 500, 'name' => 'VooPoo Global',
    'taxonomy' => 'dealstore');
update_post_meta($odd, 'rehub_dealstore_term_id', 500);
$res = vc_rehub_sync_merchant($odd);
check('an explicit term link beats the name match',
    $res['term_id'] === 500, (string) $res['term_id']);

// A store with no name at all cannot be synced.
$GLOBALS['titles'][40] = '';
$GLOBALS['meta'][40] = array();
check('a merchant with no name is refused rather than creating a blank store',
    is_wp_error(vc_rehub_sync_merchant(40)));

/* -------------------------------------------------------------------------
 * The logo comes through the shared filter
 * ---------------------------------------------------------------------- */

// Its own store name: reusing "VooPoo" would match the term created above,
// which already has a logo, and the no-overwrite rule would rightly keep it.
$nologo = store(50, array('brand_logo_url' => '', 'name' => 'Logoless Store'));
$GLOBALS['filters']['vc_merchant_logo_url'][] = function ($url) {
    return $url !== '' ? $url : 'https://cdn.x.com/from-coupon-plugin.png';
};
$res = vc_rehub_sync_merchant($nologo);
check('a logo held by the coupon plugin reaches ReHub',
    get_term_meta($res['term_id'], 'brandimage', true) === 'https://cdn.x.com/from-coupon-plugin.png',
    get_term_meta($res['term_id'], 'brandimage', true));
$GLOBALS['filters']['vc_merchant_logo_url'] = array();

/* -------------------------------------------------------------------------
 * Batching
 * ---------------------------------------------------------------------- */

$GLOBALS['query_ids'] = array();
for ($i = 100; $i < 112; $i++) { $GLOBALS['query_ids'][] = store($i); }
$batch = vc_rehub_sync_batch(5);
check('a batch stops at the limit', $batch['stores'] === 5, json_encode($batch));
check('and reports what is left', $batch['remaining'] === 7, json_encode($batch));

$GLOBALS['query_ids'][] = 40;  // the unnamed one
$batch = vc_rehub_sync_batch(0);
check('a batch collects errors instead of aborting',
    count($batch['errors']) === 1, json_encode($batch['errors']));

/* -------------------------------------------------------------------------
 * The maps must only name keys the theme actually reads
 * ---------------------------------------------------------------------- */

$theme_term_keys = array('brand_heading', 'brand_short_description', 'brand_url',
                         'cashback_notice', 'brand_second_description', 'brandimage');
$unknown = array_diff(array_keys(vc_rehub_term_map()), $theme_term_keys);
check('every store field written is one ReHub defines',
    empty($unknown), implode(', ', $unknown));

$theme_offer_keys = array('rehub_offer_btn_text', 'rehub_offer_coupon_date',
    'rehub_offer_coupon_mask', 'rehub_offer_disclaimer', 'rehub_offer_discount',
    'rehub_offer_logo_url', 'rehub_offer_name', 'rehub_offer_product_coupon',
    'rehub_offer_product_desc', 'rehub_offer_product_price',
    'rehub_offer_product_price_old', 'rehub_offer_product_thumb',
    'rehub_offer_product_url', 'rehub_offer_shortcode_generate',
    'rehub_offer_verify_label');
$unknown = array_diff(array_keys(vc_rehub_offer_map()), $theme_offer_keys);
check('every offer field written is one ReHub defines',
    empty($unknown), implode(', ', $unknown));

/* -------------------------------------------------------------------------
 * The handover
 *
 * Our store pages and ReHub's are two URLs for the same shop. Handing over
 * must redirect rather than delete -- 404ing 112 pages would throw away
 * whatever links and ranking they have -- and every internal link has to
 * agree with where the page actually is.
 * ---------------------------------------------------------------------- */

$GLOBALS['options'] = array();
$h = store(200);
$res = vc_rehub_sync_merchant($h);
$hterm = $res['term_id'];

check('handover is off by default', !vc_rehub_handover());
check('and a link points at our own page while it is off',
    strpos(vc_merchant_permalink($h), '/stores/') !== false, vc_merchant_permalink($h));

$GLOBALS['options']['vc_rehub_handover'] = '1';
check('handover reads as on once set', vc_rehub_handover());
check('and every link now points at the ReHub store',
    strpos(vc_merchant_permalink($h), '/coupon-codes/voopoo/') !== false,
    vc_merchant_permalink($h));

// A store with nowhere to go must keep its own URL rather than link nowhere.
$GLOBALS['titles'][201] = 'Never Synced';
$GLOBALS['titles'][201] = 'Never Synced';
$GLOBALS['meta'][201] = array();
check('an unsynced store keeps its own URL rather than linking nowhere',
    strpos(vc_merchant_permalink(201), '/stores/') !== false,
    vc_merchant_permalink(201));

// With ReHub absent the switch must be inert, however the option is set.
$GLOBALS['taxes'] = array();
check('handover is inert when ReHub is not installed', !vc_rehub_handover());
check('so links fall back to our own pages',
    strpos(vc_merchant_permalink($h), '/stores/') !== false);
$GLOBALS['taxes'] = array('dealstore');

/* --- The redirect ------------------------------------------------------ */

function fire_redirect() {
    foreach ($GLOBALS['hooks']['template_redirect'] ?? array() as $fn) {
        try { $fn(); } catch (Redirected $r) { return array($r->url, $r->code); }
    }
    return null;
}

$GLOBALS['is_singular'] = true;
$GLOBALS['current_id'] = $h;
$GLOBALS['current_type'] = 'merchant';
$r = fire_redirect();
check('a handed-over store page 301s to its ReHub store',
    $r && $r[1] === 301 && strpos($r[0], '/coupon-codes/voopoo/') !== false, json_encode($r));

$GLOBALS['current_id'] = 201;
check('a store with no ReHub store is NOT redirected',
    fire_redirect() === null);

$GLOBALS['current_id'] = $h;
$GLOBALS['current_type'] = 'post';
check('an unrelated post type is never redirected', fire_redirect() === null);
$GLOBALS['current_type'] = 'merchant';

$GLOBALS['is_singular'] = false;
check('an archive is never redirected', fire_redirect() === null);
$GLOBALS['is_singular'] = true;

$GLOBALS['options']['vc_rehub_handover'] = '';
check('nothing is redirected while handover is off', fire_redirect() === null);
$GLOBALS['options']['vc_rehub_handover'] = '1';

/* --- Noindex and sitemap, as belt and braces -------------------------- */

function robots_now() {
    $r = array('index' => 'index', 'follow' => 'follow');
    foreach ($GLOBALS['filters']['rank_math/frontend/robots'] ?? array() as $fn) {
        $r = $fn($r);
    }
    return $r;
}
$rb = robots_now();
check('a handed-over page is noindexed even if the redirect fails',
    ($rb['index'] ?? '') === 'noindex', json_encode($rb));
check('but still followed, so link equity moves on',
    ($rb['follow'] ?? '') === 'follow', json_encode($rb));

$GLOBALS['options']['vc_rehub_handover'] = '';
check('and it is indexable again once handover is off',
    (robots_now()['index'] ?? '') === 'index');
$GLOBALS['options']['vc_rehub_handover'] = '1';

$types = array('merchant' => true, 'post' => true);
foreach ($GLOBALS['filters']['wp_sitemaps_post_types'] ?? array() as $fn) {
    $types = $fn($types);
}
check('handed-over pages leave the sitemap',
    !isset($types['merchant']) && isset($types['post']), json_encode(array_keys($types)));

/* --- The guard against handing over too early ------------------------- */

$GLOBALS['query_ids'] = array($h, 201);
check('unmatched stores are counted before handover is allowed',
    vc_rehub_unmatched_count() === 1, (string) vc_rehub_unmatched_count());

$GLOBALS['query_ids'] = array($h);
check('and the count is zero once everything is synced',
    vc_rehub_unmatched_count() === 0, (string) vc_rehub_unmatched_count());

/* -------------------------------------------------------------------------
 * Getting coupon cards onto a ReHub store page
 *
 * ReHub's store listing queries post_type => 'post' only, so neither the
 * coupon plugin's wcd_coupon posts nor our merchant posts can ever appear in
 * it. Both store descriptions do run through do_shortcode, which is the one
 * route in.
 * ---------------------------------------------------------------------- */

$GLOBALS['options'] = array();
$e = store(300, array('best_ways_to_save' => 'Sign up for the newsletter.'));

check('no coupon shortcode is embedded while the option is off',
    vc_rehub_coupon_embed($e) === '', vc_rehub_coupon_embed($e));

$res = vc_rehub_sync_merchant($e);
check('so the bottom description is just our savings text',
    get_term_meta($res['term_id'], 'brand_second_description', true)
        === 'Sign up for the newsletter.',
    get_term_meta($res['term_id'], 'brand_second_description', true));

$GLOBALS['options']['vc_rehub_embed_coupons'] = '1';
check('the shortcode is embedded once the option is on',
    strpos(vc_rehub_coupon_embed($e), '[coupon_deals') === 0, vc_rehub_coupon_embed($e));

$e2 = store(301, array('name' => 'Embed Store',
                       'best_ways_to_save' => 'Watch for seasonal sales.'));
$res2 = vc_rehub_sync_merchant($e2);
$desc = get_term_meta($res2['term_id'], 'brand_second_description', true);
check('the description keeps our text AND gains the shortcode',
    strpos($desc, 'Watch for seasonal sales.') !== false
    && strpos($desc, '[coupon_deals') !== false, $desc);
check('with the text first, so the cards sit below the prose',
    strpos($desc, 'Watch') < strpos($desc, '[coupon_deals'), $desc);

// A store with no savings text should still get the cards.
$e3 = store(302, array('name' => 'Bare Store', 'best_ways_to_save' => ''));
$res3 = vc_rehub_sync_merchant($e3);
check('a store with no prose still gets the coupon cards',
    strpos(get_term_meta($res3['term_id'], 'brand_second_description', true), '[coupon_deals') === 0,
    get_term_meta($res3['term_id'], 'brand_second_description', true));

// An unscoped shortcode would list every coupon on the site on every page.
$GLOBALS['coupon_sc'] = '';
$e4 = store(303, array('name' => 'No Brand Link'));
$res4 = vc_rehub_sync_merchant($e4);
check('a store with no coupon brand embeds nothing rather than an unscoped list',
    strpos(get_term_meta($res4['term_id'], 'brand_second_description', true), '[coupon_deals') === false,
    get_term_meta($res4['term_id'], 'brand_second_description', true));
unset($GLOBALS['coupon_sc']);

$GLOBALS['options']['vc_rehub_embed_coupons'] = '';

/* -------------------------------------------------------------------------
 * Editing a store here and re-syncing must reach ReHub
 *
 * The sync records what it wrote, so it can tell its own value from one an
 * editor changed. Without that it either refused to update anything, or
 * needed a flag that also wiped hand edits -- all or nothing.
 * ---------------------------------------------------------------------- */

$GLOBALS['options'] = array();
$u = store(400, array('name' => 'Update Me',
                      'coupon_intro' => 'First version of the intro.'));
$res = vc_rehub_sync_merchant($u);
$ut = $res['term_id'];
check('the first sync writes the intro',
    get_term_meta($ut, 'brand_short_description', true) === 'First version of the intro.');

// The whole point: edit here, re-sync, no flag.
$GLOBALS['meta'][$u]['coupon_intro'] = 'Second version, edited in the store editor.';
$res = vc_rehub_sync_merchant($u);
check('editing the store and re-syncing updates ReHub without any flag',
    get_term_meta($ut, 'brand_short_description', true)
        === 'Second version, edited in the store editor.',
    get_term_meta($ut, 'brand_short_description', true));
check('and nothing was reported as left alone',
    ($res['kept'] ?? 0) === 0, json_encode($res));

// But a value changed on the ReHub side is still protected.
update_term_meta($ut, 'brand_short_description', 'Reworded by hand in ReHub.');
$GLOBALS['meta'][$u]['coupon_intro'] = 'Third version from the pipeline.';
$res = vc_rehub_sync_merchant($u);
check('a value changed in ReHub is not replaced by a later sync',
    get_term_meta($ut, 'brand_short_description', true) === 'Reworded by hand in ReHub.',
    get_term_meta($ut, 'brand_short_description', true));
check('and that is reported rather than silent',
    ($res['kept'] ?? 0) >= 1, json_encode($res));

// Once overruled, the sync owns it again and later edits flow through.
vc_rehub_sync_merchant($u, true);
check('overwrite hands it back to the sync',
    get_term_meta($ut, 'brand_short_description', true) === 'Third version from the pipeline.');
$GLOBALS['meta'][$u]['coupon_intro'] = 'Fourth version.';
vc_rehub_sync_merchant($u);
check('and the next ordinary sync updates it again',
    get_term_meta($ut, 'brand_short_description', true) === 'Fourth version.',
    get_term_meta($ut, 'brand_short_description', true));

/* --- The decision itself ---------------------------------------------- */

check('an empty field is always writable',
    vc_rehub_may_write('', null, false) === true);
check('a value the sync wrote and nobody touched is writable',
    vc_rehub_may_write('abc', md5('abc'), false) === true);
check('a value changed since the sync wrote it is not',
    vc_rehub_may_write('changed', md5('abc'), false) === false);
check('a value that pre-dates the sync is not',
    vc_rehub_may_write('was already here', null, false) === false);
check('overwrite overrules all of that',
    vc_rehub_may_write('was already here', null, true) === true);

/* -------------------------------------------------------------------------
 * Which column the store name comes from
 *
 * The term name is the store's public name and what its URL was built from,
 * so changing the source must rename the term already linked -- matching by
 * name instead would leave an orphan behind for every store.
 * ---------------------------------------------------------------------- */

$GLOBALS['options'] = array();
$n = store(600, array(
    'name'                => 'VooPoo',
    'brand_name_official' => 'VooPoo Technology Co., Ltd',
));

// The default used to be a display_brand_name column that outranked the
// title. The title IS the public name now, so there is nothing to outrank it.
check('the default source is the post title',
    vc_rehub_store_name($n) === 'VooPoo', vc_rehub_store_name($n));

$res = vc_rehub_sync_merchant($n);
$nt = $res['term_id'];
check('the term is created with that name', $GLOBALS['terms'][$nt]->name === 'VooPoo');
$original_slug = $GLOBALS['terms'][$nt]->slug ?? '';

// Switch the source column.
$GLOBALS['options']['vc_rehub_name_source'] = 'brand_name_official';
check('the chosen column is used instead',
    vc_rehub_store_name($n) === 'VooPoo Technology Co., Ltd', vc_rehub_store_name($n));

$before = count($GLOBALS['terms']);
$res = vc_rehub_sync_merchant($n);
check('re-syncing renames the existing term',
    $GLOBALS['terms'][$nt]->name === 'VooPoo Technology Co., Ltd',
    $GLOBALS['terms'][$nt]->name);
check('rather than creating a second one',
    count($GLOBALS['terms']) === $before, count($GLOBALS['terms']) . " vs $before");
check('and it still resolves to the same term', $res['term_id'] === $nt);
check('and the rename is reported', ($res['renamed'] ?? 0) >= 1, json_encode($res));

// The URL must not move unless asked.
check('the store URL is left where it was',
    ($GLOBALS['terms'][$nt]->slug ?? '') === $original_slug,
    ($GLOBALS['terms'][$nt]->slug ?? '') . " vs $original_slug");

$GLOBALS['options']['vc_rehub_rename_slug'] = '1';
$GLOBALS['options']['vc_rehub_name_source'] = '';   // back to the title
vc_rehub_sync_merchant($n);
check('but it does move when that is switched on',
    ($GLOBALS['terms'][$nt]->slug ?? '') === 'voopoo',
    ($GLOBALS['terms'][$nt]->slug ?? ''));
$GLOBALS['options']['vc_rehub_rename_slug'] = '';

/* --- Falling back rather than skipping -------------------------------- */

$GLOBALS['options']['vc_rehub_name_source'] = 'brand_name_official';
$blank = store(601, array('name' => 'Has Display Only',
                          'brand_name_official' => ''));
check('a store with the chosen column blank falls back to the title',
    vc_rehub_store_name($blank) === 'Has Display Only', vc_rehub_store_name($blank));

$GLOBALS['options']['vc_rehub_name_source'] = '__post_title';
$GLOBALS['titles'][602] = 'Title Only Store';
$GLOBALS['meta'][602] = array();
check('the post title can be chosen explicitly',
    vc_rehub_store_name(602) === 'Title Only Store', vc_rehub_store_name(602));

$GLOBALS['options']['vc_rehub_name_source'] = 'alternative_brand_names';
$none = store(603, array('name' => '', 'alternative_brand_names' => ''));
$GLOBALS['titles'][603] = 'Fallback Title';
check('with every source blank it falls through to the title',
    vc_rehub_store_name($none) === 'Fallback Title', vc_rehub_store_name($none));

$GLOBALS['options'] = array();
check('an unset source returns to the default',
    vc_rehub_store_name($n) === 'VooPoo', vc_rehub_store_name($n));

/* --- The store sidebar -------------------------------------------------
 *
 * brand_short_description is the only free-content slot in ReHub's dealstore
 * sidebar, so the facts panel is appended to it. The risks are putting a
 * paragraph of policy prose into a 250px column, and inventing a row for a
 * field we have no value for.
 * -------------------------------------------------------------------- */

$GLOBALS['taxes'][] = 'ships_to';

function vc_section_meta($post_id, $key) {
    return trim((string) get_post_meta($post_id, $key, true));
}
function vc_destinations_nationwide_threshold() { return 45; }

/** A ships_to assignment: one country roll-up plus $n child terms. */
function assign_ships($post_id, $country, $n) {
    $terms = array((object) array('term_id' => 9000, 'name' => $country, 'parent' => 0));
    for ($i = 0; $i < $n; $i++) {
        $terms[] = (object) array('term_id' => 9100 + $i, 'name' => "State $i", 'parent' => 9000);
    }
    $GLOBALS['object_terms'][$post_id]['ships_to'] = $terms;
}

$s = store(700, array(
    'coupon_intro'        => 'Intro sentence.',
    'free_shipping_info'  => 'Free over $50',
    'payment_methods'     => 'Card, crypto',
    'last_checked_text'   => '24 Jul 2026',
));
assign_ships(700, 'United States', 48);

// Destinations block off, so the sidebar is the only place this is said.
function vc_layout_block_renders($block) {
    return !empty($GLOBALS['renders'][$block]);
}

$facts = vc_rehub_sidebar_facts(700);
check('a nationwide store is summarised, not listed state by state',
    strpos($facts, 'United States nationwide') !== false, $facts);
check('State 0 is not listed individually',
    strpos($facts, 'State 0') === false, $facts);
check('short policy fields become rows',
    strpos($facts, 'Free over $50') !== false
    && strpos($facts, 'Card, crypto') !== false, $facts);
check('the last-checked date is carried into the sidebar',
    strpos($facts, '24 Jul 2026') !== false, $facts);
check('a field we hold no value for produces no row',
    strpos($facts, 'Returns') === false, $facts);

// The whole point of the length cap: this field often holds a paragraph.
$long = str_repeat('Shipping is free on orders over fifty dollars. ', 5);
update_post_meta(700, 'free_shipping_info', $long);
$facts = vc_rehub_sidebar_facts(700);
check('a paragraph of prose is dropped rather than squeezed into the column',
    strpos($facts, 'Shipping is free on orders over fifty') === false, $facts);
check('and dropping it leaves the other rows intact',
    strpos($facts, 'Card, crypto') !== false, $facts);
update_post_meta(700, 'free_shipping_info', 'Free over $50');

// A store shipping to a handful of states: the count is the useful fact.
$few = store(701, array('coupon_intro' => 'Hi.'));
assign_ships(701, 'United States', 6);
check('a partial-coverage store reports how many states',
    strpos(vc_rehub_sidebar_facts($few), '6 states in United States') !== false,
    vc_rehub_sidebar_facts($few));

$one = store(702, array('coupon_intro' => 'Hi.'));
assign_ships(702, 'United States', 1);
check('one state is singular',
    strpos(vc_rehub_sidebar_facts($one), '1 state in United States') !== false,
    vc_rehub_sidebar_facts($one));

// No shipping data at all must not fabricate a row.
$bare = store(703, array('coupon_intro' => 'Hi.'));
check('a store with no ships_to terms gets no shipping row',
    vc_rehub_sidebar_facts($bare) === '', vc_rehub_sidebar_facts($bare));

check('a store with nothing to say produces no panel at all',
    vc_rehub_sidebar_facts(store(704)) === '', vc_rehub_sidebar_facts(704));

/* --- One fact, one place ----------------------------------------------
 *
 * The live page printed "Shipping details vary by order - check cart at
 * checkout" and "Major credit cards and standard checkout options accepted"
 * twice each: once in this panel and once in the policies table a screen
 * below. Each row now stands down when another block owns that subject.
 * -------------------------------------------------------------------- */

$GLOBALS['renders'] = array();
update_post_meta(700, 'return_policy_summary', 'Thirty days, unopened.');

$alone = vc_rehub_sidebar_facts(700);
check('with no other block rendering, the panel carries the facts',
    strpos($alone, 'Free over $50') !== false
    && strpos($alone, 'Card, crypto') !== false, $alone);

$GLOBALS['renders']['policies'] = true;
$with_policies = vc_rehub_sidebar_facts(700);
check('with the policies table on, shipping is not repeated here',
    strpos($with_policies, 'Free over $50') === false, $with_policies);
check('nor payment',
    strpos($with_policies, 'Card, crypto') === false, $with_policies);
check('nor returns',
    strpos($with_policies, 'Thirty days') === false, $with_policies);
check('but the last-checked date, which that table does not show, stays',
    strpos($with_policies, '24 Jul 2026') !== false, $with_policies);

$GLOBALS['renders']['info'] = true;
check('and with the merchant information panel on, that goes too',
    strpos(vc_rehub_sidebar_facts(700), '24 Jul 2026') === false,
    vc_rehub_sidebar_facts(700));

$GLOBALS['renders']['destinations'] = true;
check('with every owner rendering, the panel prints nothing at all',
    vc_rehub_sidebar_facts(700) === '', vc_rehub_sidebar_facts(700));

$GLOBALS['renders'] = array();
check('and it comes back when those blocks are switched off',
    vc_rehub_sidebar_facts(700) !== '');

/* --- One block owns where a store ships -------------------------------
 *
 * The destinations block states it in the body with a link per destination.
 * The sidebar saying it too made "where does this ship" the answer to three
 * questions on one page, which is what the complaint was about.
 * -------------------------------------------------------------------- */

$GLOBALS['renders']['destinations'] = true;
$with_block = vc_rehub_sidebar_facts(700);
check('with the destinations block on, the sidebar drops its ships-to row',
    strpos($with_block, 'nationwide') === false, $with_block);
check('but keeps the facts the destinations block does not cover',
    strpos($with_block, 'Card, crypto') !== false, $with_block);

$GLOBALS['renders']['destinations'] = false;
check('with that block off, the sidebar answers it again',
    strpos(vc_rehub_sidebar_facts(700), 'nationwide') !== false,
    vc_rehub_sidebar_facts(700));

/* The panel has to reach the sidebar, which means riding along with
 * brand_short_description -- a correct builder wired to nothing is the
 * failure mode this catches. */
/* --- The lower slot must not repeat what it renders -------------------
 *
 * With the split on, [merchant_page_below] renders the layout's blocks, and
 * the 'save' block emits best_ways_to_save. Writing that copy into the field
 * as well put "Best ways to save" on every store page twice: once as bare
 * prose and again under its heading.
 * -------------------------------------------------------------------- */

update_post_meta(700, 'best_ways_to_save', 'Stack the clearance tab with a code.');

$GLOBALS['storepage_split'] = false;
$unsplit = vc_rehub_term_map()['brand_second_description'](700);
check('unsplit, the field carries the copy itself',
    strpos($unsplit, 'Stack the clearance tab') !== false, $unsplit);
check('and no shortcode', strpos($unsplit, '[merchant_page_below]') === false);

$GLOBALS['storepage_split'] = true;
$splitv = vc_rehub_term_map()['brand_second_description'](700);
check('split, the field carries only the shortcode',
    strpos($splitv, '[merchant_page_below]') !== false, $splitv);
check('and NOT the copy the shortcode already renders',
    strpos($splitv, 'Stack the clearance tab') === false, $splitv);

// The same bug, conditional: with coupon_intro empty the sidebar fell back
// to brand_summary, which the 'about' block renders in the main column.
$bare = store(706, array('coupon_intro' => '',
    'brand_summary' => 'A Shenzhen reseller trading since 2015.'));

$GLOBALS['storepage_split'] = false;
check('unsplit, the sidebar may fall back to the About copy',
    strpos(vc_rehub_term_map()['brand_short_description']($bare),
        'Shenzhen reseller') !== false);

$GLOBALS['storepage_split'] = true;
$side = vc_rehub_term_map()['brand_short_description']($bare);
check('split, it does NOT repeat the About copy in the sidebar',
    strpos($side, 'Shenzhen reseller') === false, $side);
check('and still carries the sidebar shortcode',
    strpos($side, '[merchant_page_sidebar]') !== false, $side);

$GLOBALS['storepage_split'] = true;
$map = vc_rehub_term_map();
$short = $map['brand_short_description'](700);
check('the sidebar slot carries the intro sentence first',
    strpos($short, 'Intro sentence.') === 0, substr($short, 0, 40));
check('and the sidebar shortcode after it, not panel HTML frozen at sync time',
    strpos($short, '[merchant_page_sidebar]') !== false
    && strpos($short, 'vc-store-facts') === false, $short);

// Term meta is not run through wp_kses on the way out, and these values are
// merchant-entered, so the panel escapes them itself.
update_post_meta(700, 'payment_methods', 'Card <script>x</script>');
check('a value is escaped, not passed through as markup',
    strpos(vc_rehub_sidebar_facts(700), '<script>') === false,
    vc_rehub_sidebar_facts(700));
update_post_meta(700, 'payment_methods', 'Card, crypto');

// The shortcode renders nothing for a store with no facts and no side
// blocks, so an empty sidebar costs an unresolved shortcode and no markup.
$plain = store(705, array('coupon_intro' => 'Only an intro.'));
check('a store with no facts still gets its intro first',
    strpos($map['brand_short_description']($plain), 'Only an intro.') === 0,
    $map['brand_short_description']($plain));

/* --- Batching has to make progress ------------------------------------
 *
 * The batch took the first N merchants every time, with no record of what
 * it had done, so pressing Sync again re-synced the same 25 and the
 * remaining count could never be reached. The only way through 112 stores
 * was to type a batch size larger than the catalogue, which defeats the
 * point of batching on a host that times out.
 * -------------------------------------------------------------------- */

$GLOBALS['options'] = array();
$GLOBALS['query_ids'] = array();
$GLOBALS['meta'] = array();
$GLOBALS['terms'] = array();
$GLOBALS['titles'] = array();

for ($i = 1; $i <= 10; $i++) {
    $id = 800 + $i;
    $GLOBALS['query_ids'][] = $id;
    $GLOBALS['titles'][$id] = 'Store ' . $i;
    $GLOBALS['titles'][$id] = 'Store ' . $i;
    $GLOBALS['meta'][$id] = array(
                                  'brand_url' => 'https://s' . $i . '.example');
}

$seen = array();
$passes = 0;
do {
    $r = vc_rehub_sync_batch(3, false);
    $passes++;
    foreach ($GLOBALS['query_ids'] as $id) {
        if (($GLOBALS['meta'][$id]['_vc_rehub_run'] ?? '') !== '') {
            $seen[$id] = ($seen[$id] ?? 0) + 0; // touched at least once
        }
    }
    if ($passes > 20) { break; }
} while ($r['remaining'] > 0);

check('a batch of 3 over 10 stores finishes in four presses',
    $passes === 4, $passes . ' presses');
check('and the last press reports nothing remaining',
    $r['remaining'] === 0, $r['remaining']);
check('every store was reached',
    count($seen) === 10, count($seen) . ' of 10');

// Each press must move forward, not repeat the first batch.
$GLOBALS['options'] = array();
foreach ($GLOBALS['query_ids'] as $id) { unset($GLOBALS['meta'][$id]['_vc_rehub_run']); }

$first = vc_rehub_sync_batch(3, false);
$marked_after_one = array_values(array_filter($GLOBALS['query_ids'], function ($id) {
    return ($GLOBALS['meta'][$id]['_vc_rehub_run'] ?? '') !== '';
}));
check('the first press does three stores', count($marked_after_one) === 3,
    count($marked_after_one));
check('and reports seven remaining', $first['remaining'] === 7, $first['remaining']);

$second = vc_rehub_sync_batch(3, false);
$marked_after_two = array_values(array_filter($GLOBALS['query_ids'], function ($id) {
    return ($GLOBALS['meta'][$id]['_vc_rehub_run'] ?? '') !== '';
}));
check('the second press does three DIFFERENT stores, not the same three',
    count($marked_after_two) === 6, count($marked_after_two));
check('and the count goes down', $second['remaining'] === 4, $second['remaining']);

// Finishing a run clears the token, so the next press starts a fresh pass.
vc_rehub_sync_batch(0, false);
check('a finished run clears its token',
    get_option('vc_rehub_run', '') === '', get_option('vc_rehub_run', ''));
$fresh = vc_rehub_sync_batch(3, false);
check('so a later press starts over rather than finding nothing to do',
    $fresh['stores'] === 3, $fresh['stores']);

// A store that errors must be marked too, or it blocks everything behind it.
$GLOBALS['options'] = array();
foreach ($GLOBALS['query_ids'] as $id) { unset($GLOBALS['meta'][$id]['_vc_rehub_run']); }
$GLOBALS['titles'][801] = '';
$GLOBALS['titles'][801] = '';

$runs = 0;
do {
    $r = vc_rehub_sync_batch(3, false);
    $runs++;
} while ($r['remaining'] > 0 && $runs <= 20);
check('a store that cannot be synced does not block the rest',
    $runs === 4, $runs . ' presses');

echo "\n";
if ($fail) { echo "$fail check(s) FAILED\n"; exit(1); }
echo "All ReHub adapter checks passed.\n";
