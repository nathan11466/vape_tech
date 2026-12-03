<?php
/**
 * [merchant_field] and [merchant_name].
 *
 * These let an editor drop any single CSV value into a page, so two things
 * matter: values are escaped, since they come from scraped third-party sites;
 * and a key that does not resolve says so, because rendering nothing looks
 * exactly like an empty field and sends people hunting through the CSV.
 *
 *     php tests/test_fields.php
 */
error_reporting(E_ALL & ~E_DEPRECATED);
define('ABSPATH', '/tmp/');

$GLOBALS['meta'] = array();
$GLOBALS['titles'] = array();
$GLOBALS['current_id'] = 1;
$GLOBALS['shortcodes'] = array();
$GLOBALS['can_edit'] = true;

function get_post_meta($id, $key, $single = false) { return $GLOBALS['meta'][$id][$key] ?? ''; }
function update_post_meta($id, $k, $v) { $GLOBALS['meta'][$id][$k] = $v; return true; }
function get_the_ID() { return $GLOBALS['current_id']; }
function get_the_title($id = null) { return $GLOBALS['titles'][$id ?: $GLOBALS['current_id']] ?? ''; }
function get_permalink($id = null) { return 'https://vapingcheap.com/stores/brand/'; }
function get_post_type($id = null) { return 'merchant'; }
function esc_textarea($v) { return $v; }
function current_user_can($cap = '') { return $GLOBALS['can_edit']; }
function is_singular() { return true; }
function is_tax($t = '') { return false; }
function get_queried_object() { return null; }
function apply_filters($tag, $value) { return $value; }
function add_action() {}
function add_filter() {}
function add_shortcode($tag, $fn) { $GLOBALS['shortcodes'][$tag] = $fn; }
function do_shortcode($s) { return $s; }
function shortcode_exists($t) { return isset($GLOBALS['shortcodes'][$t]); }
function shortcode_atts($pairs, $atts, $sc = '') { return array_merge($pairs, (array) $atts); }
function wpautop($s) { return "<p>$s</p>"; }
function register_activation_hook() {}
function register_deactivation_hook() {}
function wp_next_scheduled($h) { return $GLOBALS['scheduled'][$h] ?? false; }
function wp_schedule_event($t, $r, $h) { $GLOBALS['scheduled'][$h] = $t; return true; }
function wp_unschedule_event($t, $h) { unset($GLOBALS['scheduled'][$h]); return true; }
function has_action($t, $f = false) { return false; }
function do_action() {}
function wp_get_post_terms($i, $t, $a = array()) { return array(); }
function delete_term_meta($i, $k) { return true; }
function update_term_meta($i, $k, $v) { return true; }

function register_taxonomy() {}
function register_post_meta() {}
function register_post_type() {}
function post_type_exists() { return false; }
function taxonomy_exists() { return false; }
function delete_post_meta($i, $k) { return true; }
function current_time($f) { return date($f); }
function term_exists() { return false; }
function wp_insert_term() { return array('term_id' => 1); }
function is_wp_error($t) { return false; }
function home_url($p = '') { return 'https://vapingcheap.com' . $p; }
function esc_html($v) { return htmlspecialchars((string) $v, ENT_QUOTES); }
function esc_attr($v) { return htmlspecialchars((string) $v, ENT_QUOTES); }
function esc_url($v) { return (string) $v; }
function esc_html__($v, $d = null) { return htmlspecialchars((string) $v, ENT_QUOTES); }
function esc_html_e($v, $d = null) { echo htmlspecialchars((string) $v, ENT_QUOTES); }
function esc_attr__($v, $d = null) { return $v; }
function __($v, $d = null) { return $v; }
function _e($v, $d = null) { echo $v; }
function _n($s, $p, $n, $d = null) { return $n === 1 ? $s : $p; }
function is_email($v) { return (bool) filter_var($v, FILTER_VALIDATE_EMAIL); }
function date_i18n($fmt) { return date($fmt); }
function wp_json_encode($v, $f = 0) { return json_encode($v, $f); }
function add_management_page() {}
function get_option($k, $d = false) { return $d; }
function delete_option($k) {}
function update_option($k, $v) { return true; }
function add_submenu_page() {}
function add_meta_box() {}
function selected($a, $b, $e = true) { return ''; }
function sanitize_hex_color($c) { return $c; }
function wp_nonce_field() {}
function submit_button() {}
function wp_verify_nonce() { return false; }
function get_posts() { return array(); }
function get_terms() { return array(); }
function get_term($id, $t = '') { return null; }
function get_term_by() { return false; }
function get_the_terms($id, $tax) { return false; }
function get_term_link($t) { return '#'; }
function get_term_meta($id, $k, $s = false) { return ''; }
function wp_insert_post() { return 1; }
function wp_update_post() { return 1; }
function wp_set_object_terms() {}
function sanitize_title($v) { return strtolower(preg_replace('/[^a-z0-9]+/i', '-', $v)); }
function sanitize_text_field($v) { return $v; }
function is_main_query() { return false; }
function is_404() { return false; }
function wp_safe_redirect() {}
function flush_rewrite_rules() {}
function wp_update_term() { return array('term_id' => 1); }
function has_post_thumbnail() { return false; }
function set_post_thumbnail() {}
function get_post() { return null; }
function wp_get_attachment_url() { return false; }
class WP_Error { function get_error_message() { return ''; } }
class WP_Query { public $posts = array(); function __construct($a = array()) {} }

require __DIR__ . '/../wp-merchant-fields.php';

$fail = 0;
function check($label, $cond, $detail = '') {
    global $fail;
    if ($cond) { echo "PASS: $label\n"; }
    else { echo "FAIL: $label" . ($detail ? " -- $detail" : '') . "\n"; $fail++; }
}
function field($atts) {
    return call_user_func($GLOBALS['shortcodes']['merchant_field'], $atts);
}
function merchant_name($atts = array()) {
    return call_user_func($GLOBALS['shortcodes']['merchant_name'], $atts);
}

$GLOBALS['titles'][1] = 'VooPoo';
$GLOBALS['titles'][2] = 'Element Vape';
$GLOBALS['meta'][1] = array(
    'display_brand_name' => 'VooPoo',
    'free_shipping_info' => 'Free shipping over $75',
    'best_offer_summary' => '15% off sitewide',
    'restricted_states'  => 'Utah|Vermont',
);
$GLOBALS['meta'][2] = array(
    'display_brand_name' => 'Element Vape',
    'free_shipping_info' => 'Free shipping over $50',
);
$GLOBALS['current_id'] = 1;

/* -------------------------------------------------------------------------
 * Both shortcodes are registered
 * ---------------------------------------------------------------------- */

check('[merchant_field] is registered', isset($GLOBALS['shortcodes']['merchant_field']));
check('[merchant_name] is registered', isset($GLOBALS['shortcodes']['merchant_name']));

/* -------------------------------------------------------------------------
 * Reading a value
 * ---------------------------------------------------------------------- */

check('a field renders its value',
    field(array('key' => 'free_shipping_info')) === 'Free shipping over $75',
    field(array('key' => 'free_shipping_info')));

check('an empty field renders nothing',
    field(array('key' => 'why_code_not_work')) === '',
    field(array('key' => 'why_code_not_work')));

check('no key renders nothing', field(array()) === '');

/* -------------------------------------------------------------------------
 * The name is the post title, not meta
 *
 * key="brand_name" is the obvious thing to try and used to silently produce
 * nothing, which is indistinguishable from an empty column.
 * ---------------------------------------------------------------------- */

// Hard-coded rather than read from vc_section_virtual_fields(): a test that
// asks the code what to expect cannot notice the code being emptied, which is
// exactly the regression that matters here.
$aliases = array('brand_name', 'display_brand_name', 'name', 'title');
foreach ($aliases as $alias) {
    check("key=\"$alias\" resolves to the store name",
        field(array('key' => $alias)) === 'VooPoo',
        field(array('key' => $alias)));
}
check('the alias list still holds every expected key',
    vc_section_virtual_fields() == $aliases,
    json_encode(vc_section_virtual_fields()));

check('[merchant_name] renders the store name', merchant_name() === 'VooPoo', merchant_name());

// The post title IS the public name. A display_brand_name column used to
// outrank it, which is how a legal entity could reach a page on whichever
// row that override was left blank. Setting it now must change nothing.
$GLOBALS['meta'][1]['display_brand_name'] = 'VooPoo Official';
check('a stray display_brand_name no longer outranks the post title',
    merchant_name() === 'VooPoo', merchant_name());
$GLOBALS['meta'][1]['display_brand_name'] = '';
check('and the title is used when it is absent, as before',
    merchant_name() === 'VooPoo', merchant_name());

/* -------------------------------------------------------------------------
 * Escaping
 *
 * These values are scraped from third-party sites, so they are untrusted.
 * ---------------------------------------------------------------------- */

$GLOBALS['meta'][1]['free_shipping_info'] = '<script>alert(1)</script> over $75';
$escaped = field(array('key' => 'free_shipping_info'));
check('a field value is escaped',
    strpos($escaped, '<script>') === false && strpos($escaped, '&lt;script&gt;') !== false,
    $escaped);

$GLOBALS['titles'][1] = 'Vape "Quotes" & <b>Bold</b>';
$GLOBALS['meta'][1]['display_brand_name'] = '';
$escaped_name = merchant_name();
check('the store name is escaped too',
    strpos($escaped_name, '<b>') === false && strpos($escaped_name, '&lt;b&gt;') !== false,
    $escaped_name);
$GLOBALS['titles'][1] = 'VooPoo';
$GLOBALS['meta'][1]['display_brand_name'] = 'VooPoo';
$GLOBALS['meta'][1]['free_shipping_info'] = 'Free shipping over $75';

/* -------------------------------------------------------------------------
 * before / after wrappers
 * ---------------------------------------------------------------------- */

check('before and after wrap the value',
    field(array('key' => 'free_shipping_info', 'before' => 'Shipping: ', 'after' => ' (verified)'))
        === 'Shipping: Free shipping over $75 (verified)',
    field(array('key' => 'free_shipping_info', 'before' => 'Shipping: ', 'after' => ' (verified)')));

check('before and after are omitted when the field is empty',
    field(array('key' => 'why_code_not_work', 'before' => 'Note: ', 'after' => '!')) === '');

check('before and after are escaped as well',
    strpos(field(array('key' => 'free_shipping_info', 'before' => '<i>')), '<i>') === false);

/* -------------------------------------------------------------------------
 * Targeting another merchant
 * ---------------------------------------------------------------------- */

check('id="" reads a different merchant',
    field(array('key' => 'free_shipping_info', 'id' => 2)) === 'Free shipping over $50',
    field(array('key' => 'free_shipping_info', 'id' => 2)));
check('id="" also switches the store name',
    merchant_name(array('id' => 2)) === 'Element Vape', merchant_name(array('id' => 2)));

/* -------------------------------------------------------------------------
 * An unresolvable key must be visible, not silent
 * ---------------------------------------------------------------------- */

$GLOBALS['can_edit'] = true;
$typo = field(array('key' => 'free_shiping_info'));
check('a typo warns an editor rather than rendering nothing',
    strpos($typo, 'unknown key') !== false && strpos($typo, 'free_shiping_info') !== false, $typo);

$GLOBALS['can_edit'] = false;
check('but a visitor never sees the warning',
    field(array('key' => 'free_shiping_info')) === '',
    field(array('key' => 'free_shiping_info')));
$GLOBALS['can_edit'] = true;

/* -------------------------------------------------------------------------
 * It must not become a way to read arbitrary post meta
 * ---------------------------------------------------------------------- */

$GLOBALS['meta'][1]['_secret_internal'] = 'should never render';
$GLOBALS['can_edit'] = false;
check('a key outside the importer columns reads nothing',
    strpos(field(array('key' => '_secret_internal')), 'should never render') === false,
    field(array('key' => '_secret_internal')));
$GLOBALS['can_edit'] = true;
check('and warns an editor that it is not a known key',
    strpos(field(array('key' => '_secret_internal')), 'unknown key') !== false);

// Every declared key must actually be reachable, or the editor panel offers
// shortcodes that render nothing.
$all_keys = vc_merchant_import_meta_keys();
// Guard against a vacuous pass: an empty column list would make the sweep
// below assert nothing at all.
check('the importer declares a substantial column list',
    count($all_keys) > 30, count($all_keys) . ' keys');

$unreachable = array();
foreach ($all_keys as $key) {
    $GLOBALS['meta'][1][$key] = 'probe-value';
    if (strpos(field(array('key' => $key)), 'probe-value') === false
        && !in_array($key, vc_section_virtual_fields(), true)) {
        $unreachable[] = $key;
    }
    unset($GLOBALS['meta'][1][$key]);
}
check('every importer column is reachable by [merchant_field]',
    empty($unreachable), implode(', ', array_slice($unreachable, 0, 5)));

/* -------------------------------------------------------------------------
 * Derived values, as shortcodes
 *
 * Several quick-facts cells are computed when the page renders -- a threshold
 * pulled out of prose, a state count, the nationwide wording -- so they were
 * only ever visible inside the table and could not be put into a sentence.
 * ---------------------------------------------------------------------- */

function fact($atts) {
    return call_user_func($GLOBALS['shortcodes']['merchant_fact'], $atts);
}

$GLOBALS['meta'][1] = array(
    'display_brand_name'        => 'VooPoo',
    'free_shipping_info'        => 'Free shipping on orders over $75 within the US.',
    'return_policy_summary'     => 'Returns accepted within 30 days of delivery.',
    'age_verification_required' => '21+',
    'ships_to_terms'            => 'United States|Texas|Utah',
    'shipping_confidence'       => 'stated',
    'restricted_states'         => 'Utah|Vermont',
    'do_they_id_on_delivery'    => 'Yes, signature required',
);

check('[merchant_fact] is registered', isset($GLOBALS['shortcodes']['merchant_fact']));

check('a threshold pulled out of prose is reachable',
    fact(array('key' => 'free_shipping_over')) === '$75',
    fact(array('key' => 'free_shipping_over')));
check('a returns window pulled out of prose is reachable',
    fact(array('key' => 'returns')) === '30 days', fact(array('key' => 'returns')));
check('the ships-to summary is reachable',
    fact(array('key' => 'ships_to')) === '2 states', fact(array('key' => 'ships_to')));
check('the exclusion list is reachable, comma-joined',
    fact(array('key' => 'cannot_ship_to')) === 'Utah, Vermont',
    fact(array('key' => 'cannot_ship_to')));

check('show="label" gives the cell label',
    fact(array('key' => 'ships_to', 'show' => 'label')) === 'Ships to',
    fact(array('key' => 'ships_to', 'show' => 'label')));
check('show="both" gives label and value',
    fact(array('key' => 'returns', 'show' => 'both')) === 'Returns: 30 days',
    fact(array('key' => 'returns', 'show' => 'both')));
check('before and after wrap it',
    fact(array('key' => 'returns', 'before' => 'You get ', 'after' => ' to change your mind.'))
        === 'You get 30 days to change your mind.',
    fact(array('key' => 'returns', 'before' => 'You get ', 'after' => ' to change your mind.')));

// The assumed-coverage wording must carry through to the shortcode, not just
// the table -- a sentence must not state a number the merchant never gave.
$GLOBALS['meta'][1]['shipping_confidence'] = 'assumed';
check('assumed coverage renders the nationwide wording, not a count',
    fact(array('key' => 'ships_to')) === 'US nationwide*',
    fact(array('key' => 'ships_to')));
$GLOBALS['meta'][1]['shipping_confidence'] = 'stated';

// A fact this store has no data for renders nothing, silently.
$GLOBALS['meta'][1]['age_verification_required'] = 'not stated';
check('a fact with no data renders nothing, even for an editor',
    fact(array('key' => 'age_required')) === '', fact(array('key' => 'age_required')));

// A typo must be visible, like the field shortcode.
$GLOBALS['can_edit'] = true;
check('an unknown fact key warns an editor',
    strpos(fact(array('key' => 'shipz_to')), 'unknown key') !== false,
    fact(array('key' => 'shipz_to')));
$GLOBALS['can_edit'] = false;
check('but a visitor never sees that warning',
    fact(array('key' => 'shipz_to')) === '');
$GLOBALS['can_edit'] = true;

check('no key renders nothing', fact(array()) === '');

// Every key the editor panel advertises must actually resolve when the data
// is there, or the panel offers shortcodes that do nothing.
$advertised = array_keys(vc_merchant_fact_keys());
check('the editor panel advertises the keys the rows actually produce',
    count(array_diff(array_keys(vc_merchant_fact_rows(1)), $advertised)) === 0,
    json_encode(array_diff(array_keys(vc_merchant_fact_rows(1)), $advertised)));

/* --- The derived offer figures ---------------------------------------- */

check('[merchant_discount] is registered', isset($GLOBALS['shortcodes']['merchant_discount']));
check('[merchant_offer_label] is registered', isset($GLOBALS['shortcodes']['merchant_offer_label']));

$GLOBALS['meta'][1]['best_offer_summary'] = '20% off everything sitewide';
$GLOBALS['meta'][1]['offer_display_mode'] = 'verified_code';
check('the headline discount is reachable',
    call_user_func($GLOBALS['shortcodes']['merchant_discount'], array()) === '20%',
    call_user_func($GLOBALS['shortcodes']['merchant_discount'], array()));
check('the offer label follows the same gate as the badge',
    call_user_func($GLOBALS['shortcodes']['merchant_offer_label'], array()) === 'Verified Code',
    call_user_func($GLOBALS['shortcodes']['merchant_offer_label'], array()));

// A threshold is not a discount, and must not become the headline.
$GLOBALS['meta'][1]['best_offer_summary'] = 'Free shipping over $49';
check('a threshold is not rendered as the headline discount',
    call_user_func($GLOBALS['shortcodes']['merchant_discount'], array()) === '',
    call_user_func($GLOBALS['shortcodes']['merchant_discount'], array()));
check('and a fallback can be supplied for that case',
    call_user_func($GLOBALS['shortcodes']['merchant_discount'],
        array('fallback' => 'Deals available')) === 'Deals available');

/* -------------------------------------------------------------------------
 * {token} syntax in page content
 *
 * Headings and SEO templates use {brand}, so {display_brand_name} is the
 * obvious thing to try in a body. It did nothing, which is a trap of my own
 * making -- content now understands both syntaxes.
 * ---------------------------------------------------------------------- */

$GLOBALS['titles'][1] = 'VooPoo';
$GLOBALS['meta'][1] = array(
    'display_brand_name' => 'VooPoo',
    'brand_url'          => 'https://voopoo.com',
    'best_offer_summary' => '20% off sitewide',
    'last_checked_text'  => 'Checked 8 October 2026',
    'top_offer_type'     => 'Sitewide code',
    'coupon_intro'       => 'VooPoo run frequent sitewide sales.',
    'free_shipping_info' => 'Free shipping on orders over $75.',
    'why_code_not_work'  => '',
);
$GLOBALS['current_id'] = 1;

check('a field token resolves',
    vc_merchant_expand_tokens('Shop at {display_brand_name} today.') === 'Shop at VooPoo today.',
    vc_merchant_expand_tokens('Shop at {display_brand_name} today.'));

check('every token the user tried resolves',
    vc_merchant_expand_tokens('{brand_url} {best_offer_summary} {last_checked_text} {top_offer_type} {coupon_intro}')
        === 'https://voopoo.com 20% off sitewide Checked 8 October 2026 Sitewide code VooPoo run frequent sitewide sales.',
    vc_merchant_expand_tokens('{brand_url} {best_offer_summary} {last_checked_text} {top_offer_type} {coupon_intro}'));

check('{brand} works in content as well as in headings',
    vc_merchant_expand_tokens('{brand} deals') === 'VooPoo deals');

check('a derived fact is reachable as a token',
    vc_merchant_expand_tokens('Ships free over {fact_free_shipping_over}.')
        === 'Ships free over $75.',
    vc_merchant_expand_tokens('Ships free over {fact_free_shipping_over}.'));

// A name that is not a field at all must survive as typed for an editor, so
// the mistake is visible to the person who can fix it. Two earlier choices
// of example -- brand_dot_com, then 2nd_display_name -- have since become
// real fields, which is why this one is deliberately nonsense.
check('an unknown token is left exactly as typed',
    vc_merchant_expand_tokens('{no_such_field_anywhere}') === '{no_such_field_anywhere}',
    vc_merchant_expand_tokens('{no_such_field_anywhere}'));
check('and so is a made-up one next to a real one',
    vc_merchant_expand_tokens('{no_such_field_anywhere} at {display_brand_name}')
        === '{no_such_field_anywhere} at VooPoo',
    vc_merchant_expand_tokens('{no_such_field_anywhere} at {display_brand_name}'));

check('a blank field resolves to nothing rather than showing the token',
    trim(vc_merchant_expand_tokens('{why_code_not_work}')) === '',
    vc_merchant_expand_tokens('{why_code_not_work}'));

check('Title Case is accepted, since that is how a spreadsheet reads',
    vc_merchant_expand_tokens('{Display_Brand_Name}') === 'VooPoo',
    vc_merchant_expand_tokens('{Display_Brand_Name}'));

check('content with no braces is returned untouched',
    vc_merchant_expand_tokens('Plain text only.') === 'Plain text only.');

// --- Square brackets --------------------------------------------------
//
// Square brackets are shortcode syntax, so a field name typed in them was
// handed to do_shortcode, found to be no shortcode at all, and printed
// raw. "[brand_dot_com] [brand_url]" went out that way on 112 live store
// pages. The two bracket styles are impossible to keep straight while
// writing, so a known field name in either now resolves.

check('a field name in square brackets resolves too',
    vc_merchant_expand_tokens('Visit [brand_dot_com] today.') === 'Visit voopoo.com today.',
    vc_merchant_expand_tokens('Visit [brand_dot_com] today.'));

check('both bracket styles in one line',
    vc_merchant_expand_tokens('{display_brand_name} at [brand_dot_com]')
        === 'VooPoo at voopoo.com',
    vc_merchant_expand_tokens('{display_brand_name} at [brand_dot_com]'));

// A registered shortcode must survive untouched even if its name happens
// to match a field -- eating somebody else's shortcode would break their
// plugin, not ours.
$GLOBALS['shortcodes']['brand_dot_com'] = true;
check('a registered shortcode of the same name is left alone',
    vc_merchant_expand_tokens('[brand_dot_com]') === '[brand_dot_com]',
    vc_merchant_expand_tokens('[brand_dot_com]'));
unset($GLOBALS['shortcodes']['brand_dot_com']);

check('a real shortcode is never touched',
    vc_merchant_expand_tokens('[coupon_deals brand="VooPoo"]')
        === '[coupon_deals brand="VooPoo"]');

check('square brackets in ordinary prose survive',
    vc_merchant_expand_tokens('Sizes [small] and [large] only.')
        === 'Sizes [small] and [large] only.');

// --- A name with spaces in it ------------------------------------------

check('a token name with spaces resolves',
    vc_merchant_expand_tokens('{Display Brand Name}') === 'VooPoo',
    vc_merchant_expand_tokens('{Display Brand Name}'));

// --- What a visitor sees vs what an editor sees ------------------------
//
// An unresolved token shown to a shopper is worse than a gap: the page
// reads as broken and the claim it was meant to make is missing anyway.
// The editor still needs to see it, because they are the one who can fix
// the typo.

$GLOBALS['can_edit'] = false;
check('a visitor never sees an unresolved token',
    trim(vc_merchant_expand_tokens('{not_a_field_at_all}')) === '',
    vc_merchant_expand_tokens('{not_a_field_at_all}'));
check('nor one in square brackets that is not a field',
    vc_merchant_expand_tokens('[not_a_field_at_all]') === '[not_a_field_at_all]',
    'a non-field in square brackets is prose or a shortcode, not ours to strip');
check('the rest of the sentence survives for a visitor',
    vc_merchant_expand_tokens('Shop {not_a_field} at {display_brand_name}.')
        === 'Shop  at VooPoo.',
    vc_merchant_expand_tokens('Shop {not_a_field} at {display_brand_name}.'));

$GLOBALS['can_edit'] = true;
check('an editor still sees it, so the typo is fixable',
    vc_merchant_expand_tokens('{not_a_field_at_all}') === '{not_a_field_at_all}');

// Values are escaped, because they come from scraped sites.
$GLOBALS['meta'][1]['coupon_intro'] = '<script>alert(1)</script>';
check('a token value is escaped',
    strpos(vc_merchant_expand_tokens('{coupon_intro}'), '<script>') === false
    && strpos(vc_merchant_expand_tokens('{coupon_intro}'), '&lt;script&gt;') !== false,
    vc_merchant_expand_tokens('{coupon_intro}'));
$GLOBALS['meta'][1]['coupon_intro'] = 'VooPoo run frequent sitewide sales.';

// Braces that are not tokens must not be mangled.
check('CSS or code in a body is left alone',
    vc_merchant_expand_tokens('.a { color: red; }') === '.a { color: red; }',
    vc_merchant_expand_tokens('.a { color: red; }'));

check('a token inside a shortcode attribute resolves',
    vc_merchant_expand_tokens('[foo name="{display_brand_name}"]')
        === '[foo name="VooPoo"]',
    vc_merchant_expand_tokens('[foo name="{display_brand_name}"]'));

// Every importer column must be reachable as a token, or the syntax is
// inconsistent with the shortcode.
$missing = array();
foreach (vc_merchant_import_meta_keys() as $key) {
    if (!array_key_exists($key, vc_merchant_token_map(1))) {
        $missing[] = $key;
    }
}
check('every importer column is reachable as a token',
    empty($missing), implode(', ', array_slice($missing, 0, 5)));

/* -------------------------------------------------------------------------
 * brand_dot_com — the bare domain
 *
 * Useful as link text: "voopoo.com" reads better in a table cell or an
 * anchor than "https://www.voopoo.com/". Derived from brand_url when blank,
 * so all 112 stores have it without waiting on a re-import.
 * ---------------------------------------------------------------------- */

check('a plain domain is left as it is', vc_bare_domain('voopoo.com') === 'voopoo.com');
check('the scheme is dropped', vc_bare_domain('https://voopoo.com') === 'voopoo.com');
check('www. is dropped', vc_bare_domain('https://www.voopoo.com/') === 'voopoo.com');
check('a path, query and trailing slash are dropped',
    vc_bare_domain('https://www.voopoo.com/shop?a=1') === 'voopoo.com');
check('a subdomain that is not www is kept',
    vc_bare_domain('https://shop.voopoo.co.uk/x') === 'shop.voopoo.co.uk',
    vc_bare_domain('https://shop.voopoo.co.uk/x'));
check('case is normalised and a trailing dot dropped',
    vc_bare_domain('https://WWW.VooPoo.com.') === 'voopoo.com',
    vc_bare_domain('https://WWW.VooPoo.com.'));
check('a protocol-relative URL works',
    vc_bare_domain('//voopoo.com/x') === 'voopoo.com');
check('an empty value gives nothing', vc_bare_domain('') === '');
check('a host with no dot is refused rather than guessed at',
    vc_bare_domain('http://localhost:8080/') === '', vc_bare_domain('http://localhost:8080/'));
check('text that is not a URL gives nothing',
    vc_bare_domain('not a url') === '', vc_bare_domain('not a url'));

/* --- It reaches the field, token and shortcode paths ------------------ */

$GLOBALS['meta'][1] = array(
    'display_brand_name' => 'VooPoo',
    'brand_url'          => 'https://www.voopoo.com/',
    'brand_dot_com'      => '',
);
$GLOBALS['current_id'] = 1;

check('a blank brand_dot_com is derived from brand_url',
    vc_section_meta(1, 'brand_dot_com') === 'voopoo.com',
    vc_section_meta(1, 'brand_dot_com'));
check('and reaches [merchant_field]',
    field(array('key' => 'brand_dot_com')) === 'voopoo.com',
    field(array('key' => 'brand_dot_com')));
check('and reaches the {token} syntax',
    vc_merchant_expand_tokens('Shop at {brand_dot_com}') === 'Shop at voopoo.com',
    vc_merchant_expand_tokens('Shop at {brand_dot_com}'));

// A value in the column must win over the derivation.
$GLOBALS['meta'][1]['brand_dot_com'] = 'voopoo.co.uk';
check('a value in the column beats the derivation',
    vc_section_meta(1, 'brand_dot_com') === 'voopoo.co.uk');
$GLOBALS['meta'][1]['brand_dot_com'] = '';

// Nothing to derive from must give nothing, not a guess.
$GLOBALS['meta'][1]['brand_url'] = '';
check('with no brand_url it derives nothing rather than inventing a domain',
    vc_section_meta(1, 'brand_dot_com') === '',
    vc_section_meta(1, 'brand_dot_com'));
$GLOBALS['meta'][1]['brand_url'] = 'https://www.voopoo.com/';

// Derivation must not leak into unrelated fields.
check('an unrelated blank field is still blank',
    vc_section_meta(1, 'why_code_not_work') === '');
check('and the importer carries the column so it survives a re-import',
    in_array('brand_dot_com', vc_merchant_import_meta_keys(), true));

echo "\n";
if ($fail) { echo "$fail check(s) FAILED\n"; exit(1); }
echo "All field shortcode checks passed.\n";
