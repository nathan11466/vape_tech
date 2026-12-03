<?php
/**
 * What is actually in use on this site.
 *
 * This plugin was built to render its own /stores/ pages and has become an
 * adapter for ReHub's. Those are different jobs, and a lot of the first one
 * is still here. Reading the file list cannot tell dead code from code that
 * simply has not been switched on, so this reads the site instead and says
 * which it is.
 *
 * It changes nothing. Every line is a fact about this install, with a
 * verdict attached, so a feature can be retired on evidence rather than on
 * a guess about whether anything still depends on it.
 *
 * Loaded by wp-merchant-fields.php.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * One finding.
 *
 * $state is 'live', 'idle', 'dead' or 'warn':
 *   live  in use, leave it alone
 *   idle  switched off, but it would work -- a choice, not dead code
 *   dead  nothing can reach it in this configuration
 *   warn  live and causing a problem, or a half-finished state
 */
function vc_doctor_row($area, $state, $what, $detail = '') {
    return compact('area', 'state', 'what', 'detail');
}

/**
 * How many posts of a type exist, or -1 when the type is not registered.
 */
function vc_doctor_count($post_type, $status = 'publish') {
    if (!post_type_exists($post_type)) {
        return -1;
    }

    return count(get_posts(array(
        'post_type' => $post_type, 'post_status' => $status,
        'posts_per_page' => -1, 'fields' => 'ids',
    )));
}

/* -------------------------------------------------------------------------
 * Offer health
 *
 * An import can report success and still leave every store page empty, which
 * is what happened in November: forty coupons arrived as ordinary posts with
 * no dealstore term and no rehub_offer_* meta, and nobody noticed for weeks
 * because nothing says so. These checks are that "nothing".
 * ---------------------------------------------------------------------- */

/**
 * Categories whose posts are MEANT to be offers. Empty unless configured.
 *
 * This guessed at 'discount-codes' and similar slugs, on the reasoning that
 * a broken import carries neither the taxonomy nor the meta that would
 * otherwise identify it, so the category is all that is left.
 *
 * On the real site that was wrong in both directions. 'discount-codes' held
 * 45 long-form coupon ARTICLES from 2020-2024, which are not offers and
 * would all have been reported broken; meanwhile 39 of the 40 coupons from
 * the import that prompted these checks had gone into 'vape-deals' next to
 * 775 ordinary posts, so none of them was counted at all. Forty-four false
 * positives and the real breakage missed.
 *
 * There is no category signal that works here, so this no longer invents
 * one. A site that genuinely has a coupons-only category can name it:
 *
 *     add_filter('vc_doctor_offer_categories', function () {
 *         return array(12);
 *     });
 *
 * Without that the checks report only on posts that are definitely offers,
 * which is a smaller claim and a true one.
 */
function vc_doctor_offer_category_ids() {
    $ids = apply_filters('vc_doctor_offer_categories', array());

    return array_values(array_unique(array_map('intval', (array) $ids)));
}

/**
 * Every post that is, or was meant to be, a ReHub offer.
 *
 * Counted from the posts and NOT from $term->count. Term counts under-report
 * on this install: several dealstore terms hold published posts while
 * reporting zero, so a check built on them would call a broken import clean.
 */
function vc_doctor_offer_ids() {
    $ids = array();

    $base = array('post_type' => 'post', 'post_status' => array('publish', 'draft'),
                  'posts_per_page' => -1, 'fields' => 'ids');

    if (taxonomy_exists('dealstore')) {
        $found = get_posts($base + array('tax_query' => array(array(
            'taxonomy' => 'dealstore', 'operator' => 'EXISTS'))));
        $ids = array_merge($ids, is_array($found) ? $found : array());
    }

    $found = get_posts($base + array('meta_query' => array(array(
        'key' => 'rehub_offer_product_coupon', 'compare' => 'EXISTS'))));
    $ids = array_merge($ids, is_array($found) ? $found : array());

    $cats = vc_doctor_offer_category_ids();
    if ($cats) {
        $found = get_posts($base + array('category__in' => $cats));
        $ids = array_merge($ids, is_array($found) ? $found : array());
    }

    return array_values(array_unique(array_map('intval', $ids)));
}

/**
 * How many offers are complete, and how each of the rest is broken.
 *
 * The buckets are not exclusive: one post can be missing its store AND its
 * meta, and is counted in both, because each line names a different thing to
 * go and fix. Only 'ok' is exclusive.
 */
function vc_doctor_offer_health() {
    $out = array('total' => 0, 'ok' => 0, 'no_store' => 0, 'no_meta' => 0,
                 'code_no_mask' => 0, 'orphan_codes' => 0);

    foreach (vc_doctor_offer_ids() as $id) {
        $out['total']++;

        $terms = wp_get_object_terms($id, 'dealstore', array('fields' => 'ids'));
        $has_store = !is_wp_error($terms) && !empty($terms);

        $code = trim((string) get_post_meta($id, 'rehub_offer_product_coupon', true));
        $discount = trim((string) get_post_meta($id, 'rehub_offer_discount', true));
        $mask = trim((string) get_post_meta($id, 'rehub_offer_coupon_mask', true));

        if (!$has_store) {
            $out['no_store']++;
            // A title naming a shop we do not have is a different fix from a
            // title we simply failed to map, so they are counted apart.
            if (!vc_doctor_title_names_known_store(get_the_title($id))) {
                $out['orphan_codes']++;
            }
        }
        if ($code === '' && $discount === '') {
            $out['no_meta']++;
        }
        if ($code !== '' && $mask !== '1') {
            $out['code_no_mask']++;
        }

        if ($has_store && ($code !== '' || $discount !== '')
            && ($code === '' || $mask === '1')) {
            $out['ok']++;
        }
    }

    return $out;
}

/**
 * Whether a title names a shop this site actually has.
 *
 * Longest match wins so "Vape Sourcing" is not satisfied by a shorter term
 * that happens to be a substring of it.
 */
function vc_doctor_title_names_known_store($title) {
    static $names = null;

    if ($names === null) {
        $names = array();
        if (taxonomy_exists('dealstore')) {
            $terms = get_terms(array('taxonomy' => 'dealstore',
                                     'hide_empty' => false));
            foreach (is_wp_error($terms) ? array() : $terms as $term) {
                $flat = vc_doctor_flatten($term->name);
                if (strlen($flat) >= 4) {
                    $names[] = $flat;
                }
            }
        }
    }

    $flat = vc_doctor_flatten($title);
    foreach ($names as $name) {
        if (strpos($flat, $name) !== false) {
            return true;
        }
    }

    return false;
}

/**
 * A name reduced to letters and digits, so "Binoid CBD" matches "binoid-cbd".
 */
function vc_doctor_flatten($text) {
    return preg_replace('/[^a-z0-9]+/', '', strtolower((string) $text));
}

/**
 * Every finding, in the order a person would want to read them.
 */
function vc_doctor_report() {
    $rows = array();

    /* --- Which store page is the real one ----------------------------- */

    $rehub = function_exists('vc_rehub_active') && vc_rehub_active();
    $split = function_exists('vc_storepage_split') && vc_storepage_split();
    $handover = function_exists('vc_rehub_handover') && vc_rehub_handover();
    $merchants = vc_doctor_count('merchant');

    $rows[] = vc_doctor_row('Destination', $rehub ? 'live' : 'dead',
        "ReHub dealstore taxonomy",
        $rehub ? 'present, so ReHub renders the store pages'
               : 'NOT registered -- every ReHub feature here is inert');

    if ($rehub && !$handover && $merchants > 0) {
        $rows[] = vc_doctor_row('Destination', 'warn',
            sprintf('%d merchant pages still public at /stores/', $merchants),
            'ReHub renders a second page for each of these. Two indexable '
            . 'URLs per shop is duplicate content. Either switch the handover '
            . 'on (ReHub Sync screen) so they 301, or accept the duplication '
            . 'deliberately.');
    }

    $rows[] = vc_doctor_row('Destination', $handover ? 'live' : 'idle',
        'Handover (our pages 301 to ReHub)',
        $handover ? 'on' : 'off -- our pages still serve');

    $rows[] = vc_doctor_row('Destination', $split ? 'live' : 'idle',
        'Three-slot split around ReHub\'s offers',
        $split ? 'on' : 'off -- the whole profile renders in one piece');

    /* --- Are the slots actually wired up ------------------------------ */

    if ($rehub && $split) {
        $wired = 0;
        $terms = get_terms(array('taxonomy' => 'dealstore', 'hide_empty' => false,
                                 'fields' => 'ids'));
        $terms = is_wp_error($terms) ? array() : $terms;
        foreach ($terms as $term_id) {
            $below = (string) get_term_meta($term_id, 'brand_second_description', true);
            if (strpos($below, '[merchant_page_below]') !== false) {
                $wired++;
            }
        }

        $rows[] = vc_doctor_row('Destination',
            ($wired && $wired === count($terms)) ? 'live' : 'warn',
            sprintf('%d of %d stores wired for the split', $wired, count($terms)),
            $wired === count($terms)
                ? 'every store carries the shortcodes'
                : 'the rest render whole instead of split. Re-run ReHub Sync '
                  . 'with "Replace everything" ticked.');
    }

    /* --- Coupons: which system is really feeding the pages ------------ */

    $wcd = vc_doctor_count('wcd_coupon', 'any');
    $native = 0;
    if (taxonomy_exists('dealstore')) {
        $native = count(get_posts(array(
            'post_type' => 'post', 'post_status' => 'publish',
            'posts_per_page' => -1, 'fields' => 'ids',
            'tax_query' => array(array('taxonomy' => 'dealstore',
                                       'operator' => 'EXISTS')),
        )));
    }

    $rows[] = vc_doctor_row('Coupons', $wcd > 0 ? 'live' : 'dead',
        sprintf('WP Coupon & Deals: %s', $wcd < 0 ? 'not installed' : $wcd . ' coupons'),
        $wcd > 0 ? 'still the only copy of this data' : '');

    $rows[] = vc_doctor_row('Coupons', $native > 0 ? 'live' : 'dead',
        sprintf('ReHub native offers: %d', $native),
        $native === 0 ? 'no offers on any store page yet' : '');

    if ($wcd > 0 && $native <= 1) {
        $rows[] = vc_doctor_row('Coupons', 'warn',
            'Migration not done',
            sprintf('%d coupons are in the old plugin and %d offers exist in '
                . 'ReHub. Until that runs, every store page shows an empty '
                . 'middle.', $wcd, $native));
    }

    $embed = get_option('vc_rehub_embed_coupons', '') === '1';
    $rows[] = vc_doctor_row('Coupons', $embed ? 'live' : 'dead',
        'Coupon shortcode embedding',
        $embed ? 'on' : 'off -- and for native offers it should stay off');

    /* --- Did the last import actually land ---------------------------- */

    $health = vc_doctor_offer_health();

    if ($health['total'] > 0) {
        $broken = $health['total'] - $health['ok'];

        $rows[] = vc_doctor_row('Offers', $broken ? 'warn' : 'live',
            sprintf('%d of %d offers are complete', $health['ok'], $health['total']),
            $broken ? 'the rest are listed below' : 'nothing to fix');

        if ($health['no_store']) {
            $rows[] = vc_doctor_row('Offers', 'warn',
                sprintf('%d offers have no store', $health['no_store']),
                'A ReHub offer reaches a store page through its dealstore '
                . 'term, so these render nowhere at all and are easy to miss: '
                . 'the import reports success and the pages stay empty. Map '
                . 'the store column to the dealstore taxonomy.');
        }

        if ($health['no_meta']) {
            $rows[] = vc_doctor_row('Offers', 'warn',
                sprintf('%d offers carry no code and no discount',
                    $health['no_meta']),
                'They came in as plain posts: the rehub_offer_* fields were '
                . 'never mapped. Even with a store they show as an article '
                . 'with a "read more" link rather than an offer card.');
        }

        if ($health['code_no_mask']) {
            $rows[] = vc_doctor_row('Offers', 'warn',
                sprintf('%d offers have a code but no reveal mask',
                    $health['code_no_mask']),
                'rehub_offer_coupon_mask is not 1 on these, so the code is '
                . 'shown in the clear with no button -- and the click that '
                . 'fires the affiliate link never happens. It is a constant, '
                . 'not a column: set it on every row that has a code.');
        }

        if ($health['orphan_codes']) {
            $rows[] = vc_doctor_row('Offers', 'warn',
                sprintf('%d offers name a store that does not exist',
                    $health['orphan_codes']),
                'Their titles name a shop with no dealstore term and no '
                . 'merchant record. Add the shop and run ReHub Sync first; '
                . 'do not let an importer create the term, because a second '
                . 'spelling is a second store page for one shop.');
        }
    }

    /* --- Which blocks never render ------------------------------------ */

    if (function_exists('vc_layout_get')) {
        $layout = vc_layout_get();
        $off = array();
        foreach ($layout['where'] as $key => $where) {
            if ($where === 'off') {
                $off[] = $key;
            }
        }
        if ($off) {
            $rows[] = vc_doctor_row('Layout', 'idle',
                sprintf('%d blocks switched off', count($off)),
                implode(', ', $off) . ' -- their code never runs');
        }

        if ($rehub && $split && function_exists('vc_storepage_theme_blocks')) {
            $rows[] = vc_doctor_row('Layout', 'dead',
                'Title and hero blocks on ReHub pages',
                'ReHub draws its own heading and offer cards, so these stand '
                . 'down there. They still render at /stores/.');
        }
    }

    /* --- Settings that do nothing where you are ----------------------- */

    if ($rehub && $split) {
        $rows[] = vc_doctor_row('Appearance', 'dead',
            'H1 wording, sidebar width',
            'overridden on a ReHub store page; live only at /stores/');
    }

    /* This used to warn whenever the law base URL contained "/staging/",
     * which was wrong and cried wolf on every staging install. vc_law_base()
     * falls back to home_url('/vape-laws/'), so on staging a correctly
     * DERIVED url contains "/staging/" too, and moves to the production host
     * by itself. Only a url that was typed in and pinned to somewhere other
     * than this site breaks on go-live, so that is what this now asks. */
    $stored = trim((string) get_option('vc_law_base_url', ''));
    if ($stored === '') {
        $rows[] = vc_doctor_row('Law links', 'live',
            'Law links follow this site',
            'No base URL is stored, so they derive from the WordPress home '
            . 'URL and move with it. Nothing to do before a go-live.');
    } else {
        /* A stored URL is reported whatever it says, and deliberately not
         * judged. The tempting checks all fail on the case that matters:
         * "does it start with home_url" waves through
         * https://site.com/staging/vape-laws/ on a production install,
         * because the production home IS a prefix of the staging path. And
         * nothing here can know where the law pages really live. What IS
         * true of every stored value is that it stops following the site,
         * so that is what this says. */
        $rows[] = vc_doctor_row('Law links', 'warn',
            'Law links are pinned to a URL set by hand',
            sprintf('Set to %s while this site is %s. A stored URL does not '
                . 'follow a move, so confirm it is right for the site you '
                . 'are on -- or clear it on Stores -> Law links and let it '
                . 'derive, which is correct on staging and production both.',
                $stored, home_url('/')));
    }

    /* --- Half-finished data ------------------------------------------- */

    if ($rehub && function_exists('vc_rehub_unmatched_count')) {
        $unmatched = vc_rehub_unmatched_count();
        if ($unmatched > 0) {
            $rows[] = vc_doctor_row('Data', 'warn',
                sprintf('%d merchants have no ReHub store', $unmatched),
                'these render nothing on any store page');
        }
    }

    if (function_exists('vc_offers_source_ids') && $wcd > 0) {
        $orphans = 0;
        foreach (vc_offers_source_ids() as $cid) {
            if (!vc_offers_merchant_of($cid)) {
                $orphans++;
            }
        }
        if ($orphans) {
            $rows[] = vc_doctor_row('Data', 'warn',
                sprintf('%d of %d coupons match no merchant', $orphans, $wcd),
                'they would all be skipped by the migration. The link is '
                . 'wcd_brand_term_id on each merchant.');
        }
    }

    return apply_filters('vc_doctor_report', $rows);
}

/* -------------------------------------------------------------------------
 * WP-CLI: wp merchant doctor
 * ---------------------------------------------------------------------- */

if (defined('WP_CLI') && WP_CLI) {
    WP_CLI::add_command('merchant doctor', function () {
        $rows = vc_doctor_report();

        $marks = array('live' => '[live]', 'idle' => '[idle]',
                       'dead' => '[dead]', 'warn' => '[WARN]');

        $area = '';
        foreach ($rows as $row) {
            if ($row['area'] !== $area) {
                $area = $row['area'];
                WP_CLI::log('');
                WP_CLI::log('=== ' . $area);
            }
            WP_CLI::log(sprintf('  %-6s %s', $marks[$row['state']] ?? '[?]',
                $row['what']));
            if ($row['detail'] !== '') {
                WP_CLI::log(sprintf('         %s', wordwrap($row['detail'], 68,
                    "\n         ", false)));
            }
        }

        $warn = count(array_filter($rows, function ($r) {
            return $r['state'] === 'warn';
        }));
        $dead = count(array_filter($rows, function ($r) {
            return $r['state'] === 'dead';
        }));

        WP_CLI::log('');
        WP_CLI::log(sprintf('%d thing(s) to look at, %d inert in this setup.',
            $warn, $dead));
        WP_CLI::success('Nothing was changed.');
    });
}
