<?php
/**
 * Plugin Name: SoftZor USA - Legacy 410 Guard & Smart Dev Indexing
 * Description: Permanently removes legacy /listing/ URLs (410 Gone), sets correct Global B2B titles, and prevents staging/coming-soon indexing automatically.
 * Version: 1.1.2
 * Author: Antigravity
 */

if (!defined('ABSPATH')) {
    exit;
}

// =========================================================================
// 1. PERMANENT GUARD: Any legacy /listing/ URL returns 410 Gone immediately
// =========================================================================
$softzor_request_uri = $_SERVER['REQUEST_URI'] ?? '';
$softzor_path = parse_url($softzor_request_uri, PHP_URL_PATH);

if (!empty($softzor_path) && preg_match('#^/listings?(?:/|$)#i', $softzor_path)) {
    status_header(410);
    header('HTTP/1.1 410 Gone');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: public, max-age=86400');
    echo "410 Gone: Legacy listing resource removed permanently.";
    exit;
}

// Permanent 301 redirect: legacy blog category /category/e-commerce-uk/ -> EN software category
if (!empty($softzor_path) && preg_match('#^/category/e-commerce-uk(?:/|$)#i', $softzor_path)) {
    status_header(301);
    header('Location: ' . esc_url_raw(home_url('/software-category/ecommerce-software/')), true, 301);
    header('Cache-Control: public, max-age=86400');
    exit;
}

// =========================================================================
// 2. GLOBAL SEO TITLES & DESCRIPTION (SOFTZOR USA / GLOBAL STANDARD)
// =========================================================================
add_filter('pre_get_document_title', function ($title) {
    if (is_front_page() || is_home()) {
        return 'SoftZor — B2B Software Directory & SaaS Reviews';
    }
    return $title;
}, 9999);

add_filter('rank_math/frontend/title', function ($title) {
    if (is_front_page() || is_home()) {
        return 'SoftZor — B2B Software Directory & SaaS Reviews';
    }
    return $title;
}, 9999);

add_filter('rank_math/frontend/description', function ($desc) {
    if (is_front_page() || is_home()) {
        return 'Discover, compare, and choose top-rated B2B software and SaaS platforms for your business with in-depth feature breakdowns and expert reviews.';
    }
    return $desc;
}, 9999);

// =========================================================================
// 3. SMART DEV MODE: Auto-detect Coming Soon / Staging mode
// =========================================================================
/**
 * Checks whether the site is in Coming Soon / Maintenance mode.
 * When SeedProd is disabled and blog_public is enabled, this automatically
 * returns false, allowing full Google indexing without code changes.
 */
function softzor_is_coming_soon_or_dev() {
    // Check WordPress native "Discourage search engines from indexing this site"
    if (get_option('blog_public') === '0') {
        return true;
    }

    // Check SeedProd Coming Soon / Maintenance mode settings (stored as JSON string)
    $seedprod_raw = get_option('seedprod_settings');
    $seedprod = is_string($seedprod_raw) ? json_decode($seedprod_raw, true) : (is_array($seedprod_raw) ? $seedprod_raw : []);

    if (!empty($seedprod['enable_coming_soon_mode']) || !empty($seedprod['enable_maintenance_mode'])) {
        return true;
    }

    return false;
}

// Intercept robots.txt when in coming-soon/dev mode before SeedProd or template loads
if ($softzor_path === '/robots.txt') {
    if (softzor_is_coming_soon_or_dev()) {
        status_header(200);
        header('HTTP/1.1 200 OK');
        header('Content-Type: text/plain; charset=utf-8');
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-cache, must-revalidate');
        echo "User-agent: *\nDisallow: /\n";
        exit;
    }
}

// Send HTTP header X-Robots-Tag when in coming-soon/dev mode
add_action('send_headers', function () {
    if (softzor_is_coming_soon_or_dev()) {
        header('X-Robots-Tag: noindex, nofollow, noarchive');
    }
});

// Immediate header fallback in case send_headers is bypassed by early template exit (SeedProd)
if (!headers_sent() && softzor_is_coming_soon_or_dev()) {
    header('X-Robots-Tag: noindex, nofollow, noarchive');
}

// Inject meta tag in wp_head
add_action('wp_head', function () {
    if (softzor_is_coming_soon_or_dev()) {
        echo '<meta name="robots" content="noindex, nofollow, noarchive">' . "\n";
    }
}, -9999);

// =========================================================================
// 4. SERVICE PAGES, BLOG CATEGORIES & RSS FEED INDEXING HYGIENE
// =========================================================================
function softzor_get_service_noindex_slugs() {
    return ['login', 'profile', 'register', 'reset-password', 'compare'];
}

function softzor_is_service_noindex_page() {
    return is_page(softzor_get_service_noindex_slugs())
        || is_page_template([
            'page-login.php',
            'page-profile.php',
            'page-register.php',
            'page-reset-password.php',
            'page-compare.php',
        ]);
}

// Rank Math frontend robots directives
add_filter('rank_math/frontend/robots', function ($robots) {
    if (softzor_is_service_noindex_page()) {
        $robots['index'] = 'noindex';
        $robots['follow'] = 'nofollow';
    } elseif (is_category()) {
        $robots['index'] = 'noindex';
        $robots['follow'] = 'follow';
    }
    return $robots;
}, 999);

// Exclude service pages and blog categories from Rank Math XML sitemaps
add_filter('rank_math/sitemap/entry', function ($url, $type, $object) {
    if ($type === 'post' && is_object($object) && isset($object->post_type, $object->post_name)) {
        if ($object->post_type === 'page' && in_array($object->post_name, softzor_get_service_noindex_slugs(), true)) {
            return false;
        }
    }
    if ($type === 'term' && is_object($object) && isset($object->taxonomy) && $object->taxonomy === 'category') {
        return false;
    }
    return $url;
}, 20, 3);

add_filter('rank_math/sitemap/exclude_taxonomy', function ($exclude, $type) {
    if ($type === 'category') {
        return true;
    }
    return $exclude;
}, 20, 2);

// Remove RSS discovery <link rel="alternate"> tags from <head>
add_action('init', function () {
    remove_action('wp_head', 'feed_links', 2);
    remove_action('wp_head', 'feed_links_extra', 3);
}, 20);

// Send X-Robots-Tag HTTP headers (runs after query parsing, before feeds & template redirects)
add_action('template_redirect', function () {
    if (headers_sent()) {
        return;
    }
    if (is_feed()) {
        header('X-Robots-Tag: noindex, nofollow', true);
    } elseif (softzor_is_service_noindex_page()) {
        header('X-Robots-Tag: noindex, nofollow', true);
    } elseif (is_category()) {
        header('X-Robots-Tag: noindex, follow', true);
    }
}, 1);

// One-time idempotent DB & cache cleanup migration
// Note: category-sitemap.xml stays excluded and is_category() remains noindex, follow
// to keep crawl budget focused on the core URLs. Once Guides/Comparisons have enough
// articles, indexing can be enabled for those categories specifically.
add_action('init', function () {
    $migration_version = '2026_12_21_v3';
    if (wp_installing() || get_option('softzor_seo_cleanup_version') === $migration_version) {
        return;
    }

    update_option('softzor_seo_cleanup_version', $migration_version, true);

    // Set Rank Math robots meta to noindex, nofollow for service pages
    foreach (softzor_get_service_noindex_slugs() as $slug) {
        $page = get_page_by_path($slug, OBJECT, 'page');
        if ($page instanceof WP_Post) {
            update_post_meta($page->ID, 'rank_math_robots', ['noindex', 'nofollow']);
        }
    }

    // Delete legacy e-commerce-uk blog category (posts move to default category, URLs unchanged)
    $uk_term = get_term_by('slug', 'e-commerce-uk', 'category');
    if ($uk_term && !is_wp_error($uk_term)) {
        wp_delete_term((int) $uk_term->term_id, 'category');
    }

    // Mark uncategorised/uncategorized blog category as noindex, follow in Rank Math
    foreach (['uncategorised', 'uncategorized'] as $cat_slug) {
        $cat = get_term_by('slug', $cat_slug, 'category');
        if ($cat && !is_wp_error($cat)) {
            update_term_meta((int) $cat->term_id, 'rank_math_robots', ['noindex', 'follow']);
        }
    }

    // Replace Cyrillic Rank Math breadcrumb labels in DB with English equivalents
    $rm_general = get_option('rank-math-options-general');
    if (is_array($rm_general)) {
        $rm_label_defaults = [
            'breadcrumbs_home_label'    => 'Home',
            'breadcrumbs_404_label'     => '404 Error: page not found',
            'breadcrumbs_search_format' => 'Results for %s',
            'breadcrumbs_archive_format' => 'Archives for %s',
        ];
        $rm_updated = false;
        foreach ($rm_label_defaults as $opt_key => $english_val) {
            if (
                isset($rm_general[$opt_key])
                && is_string($rm_general[$opt_key])
                && preg_match('/[\x{0400}-\x{04FF}]/u', $rm_general[$opt_key])
            ) {
                $rm_general[$opt_key] = $english_val;
                $rm_updated = true;
            }
        }
        if ($rm_updated) {
            update_option('rank-math-options-general', $rm_general);
        }
    }

    // Create clean EN blog categories (Guides as default, Comparisons for roundups)
    $guides_id = 0;
    $guides_term = get_term_by('slug', 'guides', 'category');
    if ($guides_term && !is_wp_error($guides_term)) {
        $guides_id = (int) $guides_term->term_id;
    } else {
        $inserted_guides = wp_insert_term('Guides', 'category', [
            'slug'        => 'guides',
            'description' => 'In-depth B2B software buying guides, tutorials, and implementation playbooks.',
        ]);
        if (!is_wp_error($inserted_guides) && isset($inserted_guides['term_id'])) {
            $guides_id = (int) $inserted_guides['term_id'];
        }
    }

    $comparisons_id = 0;
    $comparisons_term = get_term_by('slug', 'comparisons', 'category');
    if ($comparisons_term && !is_wp_error($comparisons_term)) {
        $comparisons_id = (int) $comparisons_term->term_id;
    } else {
        $inserted_comparisons = wp_insert_term('Comparisons', 'category', [
            'slug'        => 'comparisons',
            'description' => 'Side-by-side B2B software comparisons and curated top-tool roundups.',
        ]);
        if (!is_wp_error($inserted_comparisons) && isset($inserted_comparisons['term_id'])) {
            $comparisons_id = (int) $inserted_comparisons['term_id'];
        }
    }

    // Make Guides the default category so future posts never land in Uncategorised
    if ($guides_id > 0) {
        update_option('default_category', $guides_id);
    }

    // Reassign existing posts that are only in uncategorised/uncategorized to Comparisons
    $uncat_ids = [];
    foreach (['uncategorised', 'uncategorized'] as $cat_slug) {
        $cat = get_term_by('slug', $cat_slug, 'category');
        if ($cat && !is_wp_error($cat)) {
            $uncat_ids[] = (int) $cat->term_id;
        }
    }
    if ($comparisons_id > 0 && !empty($uncat_ids)) {
        $uncat_posts = get_posts([
            'post_type'      => 'post',
            'post_status'    => ['publish', 'draft', 'pending', 'future', 'private'],
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'category__in'   => $uncat_ids,
        ]);
        foreach ($uncat_posts as $pid) {
            $current_cats = array_map('intval', wp_get_post_categories($pid));
            if (empty(array_diff($current_cats, $uncat_ids))) {
                wp_set_post_categories($pid, [$comparisons_id], false);
            }
        }
    }

    // Invalidate Rank Math sitemap cache (file & DB transients)
    if (class_exists('\RankMath\Sitemap\Cache')) {
        \RankMath\Sitemap\Cache::invalidate_storage();
    }

    global $wpdb;
    $like_sitemap = $wpdb->esc_like('_transient_sitemap_') . '%';
    $like_timeout = $wpdb->esc_like('_transient_timeout_sitemap_') . '%';
    $wpdb->query(
        $wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
            $like_sitemap,
            $like_timeout
        )
    );

    // Purge LiteSpeed Cache if active
    do_action('litespeed_purge_all');
}, 99);

// =========================================================================
// 5. BREADCRUMBS & JSON-LD HYGIENE (ENGLISH LABELS, NO HIDDEN CATEGORIES)
// =========================================================================

// Force English labels in Rank Math breadcrumbs
add_filter('rank_math/frontend/breadcrumb/strings', function ($strings) {
    $strings['home'] = 'Home';
    $fallbacks = [
        'error404'       => '404 Error: page not found',
        'search_format'  => 'Results for %s',
        'archive_format' => 'Archives for %s',
    ];
    foreach ($fallbacks as $key => $english_val) {
        if (!empty($strings[$key]) && is_string($strings[$key]) && preg_match('/[\x{0400}-\x{04FF}]/u', $strings[$key])) {
            $strings[$key] = $english_val;
        }
    }
    return $strings;
}, 99);

// Exclude uncategorised / uncategorized / e-commerce-uk from Rank Math breadcrumbs
add_filter('rank_math/frontend/breadcrumb/items', function ($crumbs) {
    if (!is_array($crumbs)) {
        return $crumbs;
    }
    return array_values(array_filter($crumbs, function ($crumb) {
        $label = isset($crumb[0]) ? strtolower(trim((string) $crumb[0])) : '';
        $url   = isset($crumb[1]) ? (string) $crumb[1] : '';
        if ($url !== '' && preg_match('#/category/(?:uncategorised|uncategorized|e-commerce-uk)(?:/|$)#i', $url)) {
            return false;
        }
        if ($label !== '' && in_array($label, ['uncategorised', 'uncategorized'], true)) {
            return false;
        }
        return true;
    }));
}, 99);

// Belt-and-suspenders: clean hidden categories and Cyrillic home label in Rank Math JSON-LD BreadcrumbList
add_filter('rank_math/json_ld', function ($data) {
    if (empty($data['BreadcrumbList']['itemListElement']) || !is_array($data['BreadcrumbList']['itemListElement'])) {
        return $data;
    }

    $cleaned = [];
    foreach ($data['BreadcrumbList']['itemListElement'] as $entry) {
        $item_id   = '';
        $item_name = '';
        if (isset($entry['item']) && is_array($entry['item'])) {
            $item_id   = isset($entry['item']['@id']) ? (string) $entry['item']['@id'] : '';
            $item_name = isset($entry['item']['name']) ? (string) $entry['item']['name'] : '';
        } elseif (isset($entry['item']) && is_string($entry['item'])) {
            $item_id = $entry['item'];
        }
        if ($item_name === '' && isset($entry['name'])) {
            $item_name = (string) $entry['name'];
        }

        if ($item_id !== '' && preg_match('#/category/(?:uncategorised|uncategorized|e-commerce-uk)(?:/|$)#i', $item_id)) {
            continue;
        }
        if ($item_name !== '' && in_array(strtolower(trim($item_name)), ['uncategorised', 'uncategorized'], true)) {
            continue;
        }

        $pos = isset($entry['position']) ? (int) $entry['position'] : 0;
        if ($pos === 1 && $item_name !== '' && preg_match('/[\x{0400}-\x{04FF}]/u', $item_name)) {
            if (isset($entry['item']) && is_array($entry['item'])) {
                $entry['item']['name'] = 'Home';
            } else {
                $entry['name'] = 'Home';
            }
        }

        $cleaned[] = $entry;
    }

    foreach ($cleaned as $idx => &$entry) {
        $entry['position'] = (string) ($idx + 1);
    }
    unset($entry);

    $data['BreadcrumbList']['itemListElement'] = $cleaned;
    return $data;
}, 99);
