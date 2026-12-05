<?php
/**
 * Built-in SEO engine.
 *
 * @package Tawfeer
 */

if (!defined('ABSPATH')) {
    exit;
}

function tawfeer_seo_meta_boxes() {
    $screens = array('tawfeer_product', 'page', 'post');
    foreach ($screens as $screen) {
        add_meta_box('tawfeer_seo', 'إعدادات السيو', 'tawfeer_render_seo_meta_box', $screen, 'normal', 'default');
    }
}
add_action('add_meta_boxes', 'tawfeer_seo_meta_boxes');

function tawfeer_render_seo_meta_box($post) {
    wp_nonce_field('tawfeer_save_seo', 'tawfeer_seo_nonce');
    $title       = get_post_meta($post->ID, '_tawfeer_seo_title', true);
    $desc        = get_post_meta($post->ID, '_tawfeer_seo_desc', true);
    $robots      = get_post_meta($post->ID, '_tawfeer_seo_robots', true) ?: 'index';
    ?>
    <p>
        <label>Meta Title</label><br>
        <input type="text" class="widefat" name="_tawfeer_seo_title" value="<?php echo esc_attr($title); ?>">
    </p>
    <p>
        <label>Meta Description</label><br>
        <textarea class="widefat" rows="3" name="_tawfeer_seo_desc"><?php echo esc_textarea($desc); ?></textarea>
    </p>
    <p>
        <label>الفهرسة</label><br>
        <select name="_tawfeer_seo_robots">
            <option value="index" <?php selected($robots, 'index'); ?>>index</option>
            <option value="noindex" <?php selected($robots, 'noindex'); ?>>noindex</option>
        </select>
    </p>
    <?php
}

function tawfeer_save_seo_meta($post_id) {
    if (!isset($_POST['tawfeer_seo_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tawfeer_seo_nonce'])), 'tawfeer_save_seo')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    update_post_meta($post_id, '_tawfeer_seo_title', isset($_POST['_tawfeer_seo_title']) ? sanitize_text_field(wp_unslash($_POST['_tawfeer_seo_title'])) : '');
    update_post_meta($post_id, '_tawfeer_seo_desc', isset($_POST['_tawfeer_seo_desc']) ? sanitize_textarea_field(wp_unslash($_POST['_tawfeer_seo_desc'])) : '');
    update_post_meta($post_id, '_tawfeer_seo_robots', isset($_POST['_tawfeer_seo_robots']) ? sanitize_key(wp_unslash($_POST['_tawfeer_seo_robots'])) : 'index');
}
add_action('save_post', 'tawfeer_save_seo_meta');

function tawfeer_document_title($title) {
    if (is_front_page()) {
        $s = tawfeer_get_settings();
        if (!empty($s['seo_home_title'])) {
            return $s['seo_home_title'];
        }
    }
    if (is_singular()) {
        $custom = get_post_meta(get_queried_object_id(), '_tawfeer_seo_title', true);
        if ($custom) {
            return $custom;
        }
        if (is_singular('tawfeer_product')) {
            $id    = get_queried_object_id();
            $price = tawfeer_money(tawfeer_get_product_price($id));
            return get_the_title($id) . ' — ' . $price . ' | توفير';
        }
    }
    if (is_tax('product_cat')) {
        $term = get_queried_object();
        return $term->name . ' | متجر توفير';
    }
    return $title;
}
add_filter('pre_get_document_title', 'tawfeer_document_title');

function tawfeer_output_seo_tags() {
    $s        = tawfeer_get_settings();
    $title    = wp_get_document_title();
    $desc     = $s['seo_home_desc'];
    $robots   = 'index,follow';
    $url      = home_url('/');
    $image    = !empty($s['seo_og_image']) ? wp_get_attachment_image_url((int) $s['seo_og_image'], 'full') : tawfeer_logo_url();
    $keywords = $s['seo_home_keywords'];

    if (is_singular()) {
        $id = get_queried_object_id();
        $custom_desc = get_post_meta($id, '_tawfeer_seo_desc', true);
        if ($custom_desc) {
            $desc = $custom_desc;
        } elseif (has_excerpt($id)) {
            $desc = get_the_excerpt($id);
        } elseif (is_singular('tawfeer_product')) {
            $desc = get_the_title($id) . ' بسعر ' . tawfeer_money(tawfeer_get_product_price($id)) . ' من متجر توفير — توصيل البرامون.';
        }
        $robots_meta = get_post_meta($id, '_tawfeer_seo_robots', true);
        if ($robots_meta === 'noindex') {
            $robots = 'noindex,nofollow';
        }
        $url = get_permalink($id);
        $thumb = get_the_post_thumbnail_url($id, 'large');
        if ($thumb) {
            $image = $thumb;
        }
    } elseif (is_tax('product_cat')) {
        $term = get_queried_object();
        $desc = $term->description ?: ('تسوق قسم ' . $term->name . ' من متجر توفير بتوصيل لباب البيت في البرامون.');
        $url  = get_term_link($term);
        $image = tawfeer_get_cat_thumb($term->term_id, 'medium');
    }

    echo '<meta name="description" content="' . esc_attr(wp_strip_all_tags($desc)) . '">' . "\n";
    if ($keywords && is_front_page()) {
        echo '<meta name="keywords" content="' . esc_attr($keywords) . '">' . "\n";
    }
    echo '<meta name="robots" content="' . esc_attr($robots) . '">' . "\n";
    echo '<link rel="canonical" href="' . esc_url($url) . '">' . "\n";

    echo '<meta property="og:locale" content="ar_EG">' . "\n";
    echo '<meta property="og:type" content="' . (is_singular('tawfeer_product') ? 'product' : 'website') . '">' . "\n";
    echo '<meta property="og:title" content="' . esc_attr($title) . '">' . "\n";
    echo '<meta property="og:description" content="' . esc_attr(wp_strip_all_tags($desc)) . '">' . "\n";
    echo '<meta property="og:url" content="' . esc_url($url) . '">' . "\n";
    echo '<meta property="og:site_name" content="توفير">' . "\n";
    echo '<meta property="og:image" content="' . esc_url($image) . '">' . "\n";

    echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
    echo '<meta name="twitter:title" content="' . esc_attr($title) . '">' . "\n";
    echo '<meta name="twitter:description" content="' . esc_attr(wp_strip_all_tags($desc)) . '">' . "\n";
    echo '<meta name="twitter:image" content="' . esc_url($image) . '">' . "\n";

    tawfeer_output_schema();
}
add_action('wp_head', 'tawfeer_output_seo_tags', 1);

function tawfeer_output_schema() {
    $s = tawfeer_get_settings();

    if (is_front_page()) {
        $schema = array(
            '@context'    => 'https://schema.org',
            '@type'       => 'GroceryStore',
            'name'        => 'توفير',
            'url'         => home_url('/'),
            'telephone'   => $s['phone'],
            'image'       => tawfeer_logo_url(),
            'address'     => array(
                '@type'           => 'PostalAddress',
                'addressLocality' => $s['village'],
                'addressRegion'   => $s['governorate'],
                'addressCountry'  => 'EG',
            ),
            'areaServed'  => $s['village'] . '، ' . $s['governorate'],
            'currenciesAccepted' => 'EGP',
            'paymentAccepted'    => 'Cash',
        );
        echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . "\n";
    }

    if (is_singular('tawfeer_product')) {
        $id = get_queried_object_id();
        $schema = array(
            '@context' => 'https://schema.org',
            '@type'    => 'Product',
            'name'     => get_the_title($id),
            'image'    => get_the_post_thumbnail_url($id, 'large') ?: tawfeer_logo_url(),
            'offers'   => array(
                '@type'         => 'Offer',
                'priceCurrency' => 'EGP',
                'price'         => tawfeer_get_product_price($id),
                'availability'  => tawfeer_product_in_stock($id) ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                'url'           => get_permalink($id),
            ),
        );
        echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . "\n";
    }

    if (is_tax('product_cat') || is_singular('tawfeer_product')) {
        $items = array(
            array('@type' => 'ListItem', 'position' => 1, 'name' => 'الرئيسية', 'item' => home_url('/')),
        );
        if (is_tax('product_cat')) {
            $term = get_queried_object();
            $items[] = array('@type' => 'ListItem', 'position' => 2, 'name' => $term->name, 'item' => get_term_link($term));
        } else {
            $terms = get_the_terms(get_queried_object_id(), 'product_cat');
            if ($terms && !is_wp_error($terms)) {
                $term = $terms[0];
                $items[] = array('@type' => 'ListItem', 'position' => 2, 'name' => $term->name, 'item' => get_term_link($term));
            }
            $items[] = array('@type' => 'ListItem', 'position' => count($items) + 1, 'name' => get_the_title(), 'item' => get_permalink());
        }
        $breadcrumb = array(
            '@context'        => 'https://schema.org',
            '@type'           => 'BreadcrumbList',
            'itemListElement' => $items,
        );
        echo '<script type="application/ld+json">' . wp_json_encode($breadcrumb, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . "\n";
    }
}

function tawfeer_sitemap_rewrite() {
    add_rewrite_rule('^sitemap\.xml$', 'index.php?tawfeer_sitemap=1', 'top');
}
add_action('init', 'tawfeer_sitemap_rewrite');

function tawfeer_sitemap_query_var($vars) {
    $vars[] = 'tawfeer_sitemap';
    return $vars;
}
add_filter('query_vars', 'tawfeer_sitemap_query_var');

function tawfeer_render_sitemap() {
    if (!get_query_var('tawfeer_sitemap')) {
        return;
    }

    header('Content-Type: application/xml; charset=UTF-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>';
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

    $urls = array(home_url('/'));

    $pages = get_posts(array('post_type' => 'page', 'post_status' => 'publish', 'numberposts' => -1));
    foreach ($pages as $page) {
        $urls[] = get_permalink($page);
    }

    $terms = get_terms(array('taxonomy' => 'product_cat', 'hide_empty' => false));
    if (!is_wp_error($terms)) {
        foreach ($terms as $term) {
            $urls[] = get_term_link($term);
        }
    }

    $products = get_posts(array(
        'post_type'   => 'tawfeer_product',
        'post_status' => 'publish',
        'numberposts' => -1,
        'meta_query'  => array(
            'relation' => 'OR',
            array('key' => '_tawfeer_in_stock', 'compare' => 'NOT EXISTS'),
            array('key' => '_tawfeer_in_stock', 'value' => '0', 'compare' => '!='),
        ),
    ));
    foreach ($products as $product) {
        $urls[] = get_permalink($product);
    }

    foreach (array_unique($urls) as $u) {
        echo '<url><loc>' . esc_url($u) . '</loc></url>';
    }
    echo '</urlset>';
    exit;
}
add_action('template_redirect', 'tawfeer_render_sitemap');

function tawfeer_robots_txt($output, $public) {
    if (!$public) {
        return $output;
    }
    $output .= "\nSitemap: " . home_url('/sitemap.xml') . "\n";
    return $output;
}
add_filter('robots_txt', 'tawfeer_robots_txt', 10, 2);
