<?php
/**
 * Product grid feed: shared query, sorting, markup, and infinite-scroll AJAX.
 *
 * @package Tawfeer
 */

if (!defined('ABSPATH')) {
    exit;
}

define('TAWFEER_PRODUCTS_PER_PAGE', 40);

/**
 * Sort options shown next to the grid title, keyed by URL value.
 *
 * @return array<string,string>
 */
function tawfeer_feed_sort_options() {
    return array(
        'random'     => 'عشوائي',
        'newest'     => 'الأحدث',
        'price_asc'  => 'السعر: من الأقل للأعلى',
        'price_desc' => 'السعر: من الأعلى للأقل',
    );
}

/**
 * Sanitize a sort key, falling back to random.
 *
 * @param mixed $sort Raw value.
 * @return string
 */
function tawfeer_feed_sanitize_sort($sort) {
    $sort = sanitize_key((string) $sort);
    return array_key_exists($sort, tawfeer_feed_sort_options()) ? $sort : 'random';
}

/**
 * Sort requested in the current URL.
 *
 * @return string
 */
function tawfeer_feed_request_sort() {
    return tawfeer_feed_sanitize_sort(isset($_GET['sort']) ? wp_unslash($_GET['sort']) : ''); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

/**
 * Sanitize a search phrase.
 *
 * @param mixed $q Raw value.
 * @return string
 */
function tawfeer_feed_sanitize_search($q) {
    return trim(mb_substr(sanitize_text_field((string) $q), 0, 80));
}

/**
 * Search phrase in the current URL (?q=).
 *
 * @return string
 */
function tawfeer_feed_request_search() {
    return tawfeer_feed_sanitize_search(isset($_GET['q']) ? wp_unslash($_GET['q']) : ''); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

/**
 * Random seed for the current request: reused from the URL so later pages follow the same shuffle.
 *
 * @return int
 */
function tawfeer_feed_request_seed() {
    static $seed = null;
    if ($seed === null) {
        $seed = isset($_GET['seed']) ? absint($_GET['seed']) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ($seed < 1 || $seed > 2147483647) {
            $seed = wp_rand(1, 999999);
        }
    }
    return $seed;
}

/**
 * Ordering args for a sort key.
 *
 * @param string $sort Sort key.
 * @param int    $seed Random seed.
 * @return array
 */
function tawfeer_feed_order_args($sort, $seed) {
    switch ($sort) {
        case 'newest':
            // ID tie-break keeps page boundaries stable when products share a publish date.
            return array('orderby' => array('date' => 'DESC', 'ID' => 'DESC'));
        case 'price_asc':
            return array('orderby' => 'ID', 'tawfeer_price_sort' => 'ASC');
        case 'price_desc':
            return array('orderby' => 'ID', 'tawfeer_price_sort' => 'DESC');
        default:
            // Seeded so every page of the same feed draws from one stable shuffle.
            return array('orderby' => 'RAND(' . (int) $seed . ')');
    }
}

/**
 * Query args for one page of products, optionally limited to a category (and its children).
 *
 * @param int    $term_id product_cat term ID, 0 for all products.
 * @param int    $paged   1-based page number.
 * @param string $sort    Sort key.
 * @param int    $seed    Random seed.
 * @param string $search  Search phrase, '' for none.
 * @return array
 */
function tawfeer_product_feed_args($term_id = 0, $paged = 1, $sort = 'random', $seed = 1, $search = '') {
    $sort = tawfeer_feed_sanitize_sort($sort);
    $args = array_merge(
        array(
            'post_type'      => 'tawfeer_product',
            'post_status'    => 'publish',
            'posts_per_page' => TAWFEER_PRODUCTS_PER_PAGE,
            'paged'          => max(1, (int) $paged),
        ),
        tawfeer_feed_order_args($sort, $seed)
    );

    if ($search !== '') {
        $args['s'] = $search;
        // Search results default to best match (title hits first) instead of a shuffle.
        if ($sort === 'random') {
            $args['orderby'] = 'relevance';
        }
    }

    if ($term_id) {
        $args['tax_query'] = array(
            array(
                'taxonomy'         => 'product_cat',
                'field'            => 'term_id',
                'terms'            => (int) $term_id,
                'include_children' => true,
            ),
        );
    }

    return $args;
}

/**
 * Order by the effective price (sale price when set, else base price).
 *
 * @param array    $clauses Query clauses.
 * @param WP_Query $query   Query.
 * @return array
 */
function tawfeer_feed_price_clauses($clauses, $query) {
    $dir = $query->get('tawfeer_price_sort');
    if ($dir !== 'ASC' && $dir !== 'DESC') {
        return $clauses;
    }
    global $wpdb;
    $clauses['join'] .= " LEFT JOIN {$wpdb->postmeta} tf_price ON (tf_price.post_id = {$wpdb->posts}.ID AND tf_price.meta_key = '_tawfeer_price')";
    $clauses['join'] .= " LEFT JOIN {$wpdb->postmeta} tf_sale ON (tf_sale.post_id = {$wpdb->posts}.ID AND tf_sale.meta_key = '_tawfeer_sale_price')";
    $clauses['orderby'] = "COALESCE(NULLIF(CAST(tf_sale.meta_value AS DECIMAL(12,2)), 0), CAST(tf_price.meta_value AS DECIMAL(12,2)), 0) {$dir}, {$wpdb->posts}.ID {$dir}";
    return $clauses;
}
add_filter('posts_clauses', 'tawfeer_feed_price_clauses', 10, 2);

/**
 * Render the product cards of a query (expects the loop not yet started).
 *
 * @param WP_Query $query Products query.
 */
function tawfeer_render_product_cards($query) {
    while ($query->have_posts()) {
        $query->the_post();
        get_template_part('template-parts/product-card');
    }
    wp_reset_postdata();
}

/**
 * Sort dropdown for the section head. Works as a plain GET form without JS.
 *
 * @param WP_Query $query Products query (hidden when there is nothing to sort).
 */
function tawfeer_render_sort_control($query) {
    $search = tawfeer_feed_request_search();
    if ($search === '' && (int) $query->found_posts < 2) {
        return;
    }
    $current = tawfeer_feed_request_sort();
    ?>
    <form class="tf-sort" method="get" action="" autocomplete="off" data-tf-sort>
        <label class="tf-sort__label" for="tf-sort-select">
            <?php tawfeer_the_icon('arrow-up-down', array('size' => 16)); ?>
            <span>ترتيب</span>
        </label>
        <span class="tf-sort__field<?php echo $current !== 'random' ? ' is-custom' : ''; ?>">
            <span class="tf-sort__trigger" aria-hidden="true">
                <?php tawfeer_the_icon('arrow-up-down', array('size' => 18)); ?>
            </span>
            <select id="tf-sort-select" name="sort" class="tf-sort__select" aria-label="ترتيب المنتجات">
                <?php foreach (tawfeer_feed_sort_options() as $key => $label) : ?>
                    <?php if ($key === 'random') : ?>
                        <option value="random" data-label="<?php echo esc_attr($label); ?>" data-search-label="الأنسب للبحث" <?php selected($current, $key); ?>><?php echo esc_html($search !== '' ? 'الأنسب للبحث' : $label); ?></option>
                    <?php else : ?>
                        <option value="<?php echo esc_attr($key); ?>" <?php selected($current, $key); ?>><?php echo esc_html($label); ?></option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
            <?php tawfeer_the_icon('chevron-down', array('size' => 16)); ?>
        </span>
        <noscript><button type="submit" class="tf-btn tf-btn--ghost">تطبيق</button></noscript>
    </form>
    <?php
}

/**
 * Render the full feed: grid, infinite-scroll status, and fallback pagination.
 *
 * @param WP_Query $query      Products query for the current page.
 * @param int      $term_id    Category the feed is filtered by, 0 for all.
 * @param string   $base_url   URL of page 1 of this feed (sort is appended as ?sort=).
 * @param string   $empty_html Markup shown when there are no products.
 * @param bool     $paginate   Output crawlable page links (archives only).
 */
function tawfeer_render_product_feed($query, $term_id, $base_url, $empty_html, $paginate = false) {
    $sort      = tawfeer_feed_request_sort();
    $seed      = tawfeer_feed_request_seed();
    $search    = tawfeer_feed_request_search();
    $paged     = max(1, (int) $query->get('paged'));
    $max_pages = (int) $query->max_num_pages;
    ?>
    <div class="tf-feed"
        data-tf-feed
        data-term="<?php echo esc_attr((string) (int) $term_id); ?>"
        data-sort="<?php echo esc_attr($sort); ?>"
        data-seed="<?php echo esc_attr((string) $seed); ?>"
        data-q="<?php echo esc_attr($search); ?>"
        data-base-url="<?php echo esc_url($base_url); ?>"
        data-page="<?php echo esc_attr((string) $paged); ?>"
        data-max-pages="<?php echo esc_attr((string) $max_pages); ?>">
        <p class="tf-feed__summary" data-tf-feed-summary <?php echo $search === '' ? 'hidden' : ''; ?>>
            <?php echo esc_html(tawfeer_feed_search_summary((int) $query->found_posts, $search)); ?>
        </p>
        <div class="tf-grid" data-tf-feed-grid>
            <?php
            if ($query->have_posts()) {
                tawfeer_render_product_cards($query);
            } elseif ($search !== '') {
                echo tawfeer_feed_no_results_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            } else {
                echo $empty_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            }
            ?>
        </div>
        <div class="tf-feed__status" aria-live="polite">
            <div class="tf-feed__loader" data-tf-feed-loader hidden>
                <span class="tf-feed__spinner" aria-hidden="true"></span>
                <span>جاري تحميل المزيد...</span>
            </div>
            <button type="button" class="tf-btn tf-btn--ghost tf-feed__more" data-tf-feed-more hidden>عرض المزيد</button>
            <p class="tf-feed__end tf-muted" data-tf-feed-end hidden>تم عرض كل المنتجات</p>
        </div>
        <div class="tf-feed__sentinel" data-tf-feed-sentinel aria-hidden="true"></div>
        <?php if ($paginate && $search === '') : ?>
            <div class="tf-pagination">
                <?php
                $add_args = $sort === 'random' ? array('seed' => $seed) : array('sort' => $sort);
                the_posts_pagination(array('add_args' => $add_args));
                ?>
            </div>
        <?php endif; ?>
    </div>
    <?php
}

/**
 * Result count line, e.g. "12 نتيجة للبحث عن «مكرونة»".
 *
 * @param int    $found  Matches.
 * @param string $search Phrase.
 * @return string
 */
function tawfeer_feed_search_summary($found, $search) {
    if ($search === '') {
        return '';
    }
    if ($found === 0) {
        return 'لا توجد نتائج للبحث عن «' . $search . '»';
    }
    $noun = $found === 1 ? 'نتيجة واحدة' : ($found === 2 ? 'نتيجتان' : $found . ' نتيجة');
    return $noun . ' للبحث عن «' . $search . '»';
}

/**
 * Grid placeholder when a search matches nothing.
 *
 * @return string
 */
function tawfeer_feed_no_results_html() {
    return '<div class="tf-empty tf-empty--page tf-feed__no-results"><i data-lucide="search-x" class="tf-icon tf-empty__icon" width="40" height="40" aria-hidden="true"></i><p class="tf-muted">مفيش منتجات مطابقة. جرّب كلمة تانية أو اكتب جزء من اسم المنتج.</p></div>';
}

/**
 * Search box that filters the product grid below it (within the current category, if any).
 *
 * @param WP_Term|null $term     Current category.
 * @param string       $base_url Feed page-1 URL (no-JS form target).
 */
function tawfeer_render_feed_search($term, $base_url) {
    $search      = tawfeer_feed_request_search();
    $sort        = tawfeer_feed_request_sort();
    $placeholder = $term instanceof WP_Term ? 'ابحث في ' . $term->name . '...' : 'ابحث في كل المنتجات...';
    ?>
    <form class="tf-feed-search" method="get" action="<?php echo esc_url($base_url); ?>" role="search" autocomplete="off" data-tf-feed-search>
        <span class="tf-feed-search__icon" aria-hidden="true"><?php tawfeer_the_icon('search', array('size' => 20)); ?></span>
        <input type="search" name="q" class="tf-feed-search__input" value="<?php echo esc_attr($search); ?>" placeholder="<?php echo esc_attr($placeholder); ?>" aria-label="<?php echo esc_attr($placeholder); ?>" maxlength="80" enterkeyhint="search">
        <?php if ($sort !== 'random') : ?>
            <input type="hidden" name="sort" value="<?php echo esc_attr($sort); ?>">
        <?php endif; ?>
        <button type="button" class="tf-feed-search__clear" data-tf-feed-search-clear aria-label="مسح البحث" <?php echo $search === '' ? 'hidden' : ''; ?>>
            <?php tawfeer_the_icon('x', array('size' => 16)); ?>
        </button>
    </form>
    <?php
}

/**
 * AJAX: one page of products for the feed (next page on scroll, or page 1 after a sort change).
 *
 * Public read-only data, so no nonce: cached pages may carry an expired one.
 */
function tawfeer_ajax_load_products() {
    // phpcs:disable WordPress.Security.NonceVerification.Recommended
    $term_id = isset($_GET['term']) ? absint($_GET['term']) : 0;
    $page    = isset($_GET['page']) ? max(1, absint($_GET['page'])) : 1;
    $sort    = tawfeer_feed_sanitize_sort(isset($_GET['sort']) ? wp_unslash($_GET['sort']) : '');
    $seed    = tawfeer_feed_request_seed();
    $search  = tawfeer_feed_sanitize_search(isset($_GET['q']) ? wp_unslash($_GET['q']) : '');
    // phpcs:enable

    if ($term_id) {
        $term = get_term($term_id, 'product_cat');
        if (!$term instanceof WP_Term) {
            wp_send_json_error(array('message' => 'قسم غير صالح'), 400);
        }
    }

    $query = new WP_Query(tawfeer_product_feed_args($term_id, $page, $sort, $seed, $search));

    ob_start();
    if ($query->have_posts()) {
        tawfeer_render_product_cards($query);
    } elseif ($page === 1 && $search !== '') {
        echo tawfeer_feed_no_results_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }
    $html = ob_get_clean();

    wp_send_json_success(array(
        'html'      => $html,
        'page'      => $page,
        'max_pages' => (int) $query->max_num_pages,
        'found'     => (int) $query->found_posts,
        'summary'   => tawfeer_feed_search_summary((int) $query->found_posts, $search),
        'seed'      => $seed,
    ));
}
add_action('wp_ajax_tawfeer_load_products', 'tawfeer_ajax_load_products');
add_action('wp_ajax_nopriv_tawfeer_load_products', 'tawfeer_ajax_load_products');
