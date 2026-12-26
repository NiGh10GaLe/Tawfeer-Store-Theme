<?php
/**
 * Tawfeer theme bootstrap.
 *
 * @package Tawfeer
 */

if (!defined('ABSPATH')) {
    exit;
}

define('TAWFEER_VERSION', '1.6.53');
define('TAWFEER_DIR', get_template_directory());
define('TAWFEER_URI', get_template_directory_uri());

require_once TAWFEER_DIR . '/inc/helpers.php';
require_once TAWFEER_DIR . '/inc/store-hours.php';
require_once TAWFEER_DIR . '/inc/post-types.php';
require_once TAWFEER_DIR . '/inc/meta-boxes.php';
require_once TAWFEER_DIR . '/inc/admin-settings.php';
require_once TAWFEER_DIR . '/inc/media-optimizer.php';
require_once TAWFEER_DIR . '/inc/cart-checkout-ajax.php';
require_once TAWFEER_DIR . '/inc/product-feed.php';
require_once TAWFEER_DIR . '/inc/arabic-search.php';
require_once TAWFEER_DIR . '/inc/auth.php';
require_once TAWFEER_DIR . '/inc/email-mailer.php';
require_once TAWFEER_DIR . '/inc/orders-admin.php';
require_once TAWFEER_DIR . '/inc/seo-engine.php';

/**
 * Theme setup.
 */
function tawfeer_setup() {
    load_theme_textdomain('tawfeer', TAWFEER_DIR . '/languages');

    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', array('search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script'));
    add_theme_support('custom-logo', array(
        'height'      => 120,
        'width'       => 120,
        'flex-height' => true,
        'flex-width'  => true,
    ));

    // Soft fit (no hard crop) — keep full image, letterbox inside the box.
    add_image_size('tawfeer_product', 400, 400, false);
    add_image_size('tawfeer_cat', 128, 128, false);

    register_nav_menus(array(
        'primary' => __('القائمة الرئيسية', 'tawfeer'),
    ));
}
add_action('after_setup_theme', 'tawfeer_setup');

/**
 * Register customer role and flush rewrites on theme switch.
 */
function tawfeer_activate_role() {
    add_role(
        'tawfeer_customer',
        __('عميل توفير', 'tawfeer'),
        array('read' => true)
    );
    tawfeer_register_post_types();
    flush_rewrite_rules();
}
add_action('after_switch_theme', 'tawfeer_activate_role');

/**
 * Ensure category archives query products.
 */
function tawfeer_taxonomy_query($query) {
    if (is_admin() || !$query->is_main_query()) {
        return;
    }
    if ($query->is_tax('product_cat')) {
        $feed = tawfeer_product_feed_args(0, 1, tawfeer_feed_request_sort(), tawfeer_feed_request_seed());
        foreach (array('post_type', 'posts_per_page', 'orderby', 'tawfeer_price_sort') as $key) {
            if (isset($feed[$key])) {
                $query->set($key, $feed[$key]);
            }
        }
    }
}
add_action('pre_get_posts', 'tawfeer_taxonomy_query');

/**
 * Enqueue front assets.
 */
function tawfeer_enqueue_assets() {
    $settings = tawfeer_get_settings();

    wp_enqueue_style(
        'tawfeer-fonts',
        'https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap',
        array(),
        null
    );

    wp_enqueue_style(
        'tawfeer-main',
        TAWFEER_URI . '/assets/css/main.css',
        array('tawfeer-fonts'),
        TAWFEER_VERSION
    );

    $primary = !empty($settings['brand_primary']) ? $settings['brand_primary'] : '#1a4d56';
    $accent  = !empty($settings['brand_accent']) ? $settings['brand_accent'] : '#c4783a';
    $css     = ':root{--brand-primary:' . esc_attr($primary) . ';--brand-accent:' . esc_attr($accent) . ';}';
    wp_add_inline_style('tawfeer-main', $css);

    wp_enqueue_script(
        'embla-carousel',
        'https://cdn.jsdelivr.net/npm/embla-carousel@8.5.2/embla-carousel.umd.js',
        array(),
        '8.5.2',
        true
    );

    // Lucide Icons — MIT, ~26k GitHub stars. Pinned version for stability.
    wp_enqueue_script(
        'lucide-icons',
        'https://cdn.jsdelivr.net/npm/lucide@0.469.0/dist/umd/lucide.min.js',
        array(),
        '0.469.0',
        true
    );

    wp_enqueue_script(
        'tawfeer-app',
        TAWFEER_URI . '/assets/js/app.js',
        array('embla-carousel', 'lucide-icons'),
        TAWFEER_VERSION,
        true
    );

    $store_open = tawfeer_is_store_open();
    wp_localize_script('tawfeer-app', 'tawfeerData', array(
        'ajaxUrl'       => admin_url('admin-ajax.php'),
        'nonce'         => wp_create_nonce('tawfeer_cart'),
        'currency'      => 'ج.م',
        'checkoutUrl'   => tawfeer_get_page_url('checkout'),
        'ordersUrl'     => tawfeer_get_page_url('my-orders'),
        'loginUrl'      => tawfeer_get_page_url('login'),
        'registerUrl'   => tawfeer_get_page_url('register'),
        'accountUrl'    => tawfeer_get_page_url('account'),
        'orderUrl'      => tawfeer_get_page_url('order'),
        'homeUrl'       => home_url('/'),
        'storeOpen'     => $store_open,
        'storeMessage'  => tawfeer_store_closed_message(),
        'storeHours'    => tawfeer_store_hours()['label'],
        'i18n'          => array(
            'added'       => __('تمت الإضافة', 'tawfeer'),
            'emptyCart'   => __('السلة فارغة', 'tawfeer'),
            'shipping'    => __('رسوم التوصيل', 'tawfeer'),
            'total'       => __('الإجمالي', 'tawfeer'),
            'checkout'    => __('إتمام الطلب', 'tawfeer'),
            'items'       => __('أصناف', 'tawfeer'),
            'searchEmpty' => __('لا توجد نتائج', 'tawfeer'),
            'error'       => __('حدث خطأ، حاول مرة أخرى', 'tawfeer'),
            'storeClosed' => tawfeer_store_closed_message(),
        ),
    ));
}
add_action('wp_enqueue_scripts', 'tawfeer_enqueue_assets');

/**
 * Mark body when store ordering is closed.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function tawfeer_body_class_store_hours($classes) {
    if (!tawfeer_is_store_open()) {
        $classes[] = 'tf-store-closed';
    }
    return $classes;
}
add_filter('body_class', 'tawfeer_body_class_store_hours');

/**
 * Admin assets.
 */
function tawfeer_admin_assets($hook) {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    $need   = false;

    if ($screen && in_array($screen->id, array('edit-product_cat', 'tawfeer_product', 'tawfeer_order', 'toplevel_page_tawfeer-settings'), true)) {
        $need = true;
    }
    if (strpos((string) $hook, 'tawfeer') !== false) {
        $need = true;
    }

    if (!$need) {
        return;
    }

    wp_enqueue_media();
    wp_enqueue_style('wp-color-picker');
    wp_enqueue_script(
        'tawfeer-admin',
        TAWFEER_URI . '/assets/js/admin.js',
        array('jquery', 'wp-color-picker'),
        TAWFEER_VERSION,
        true
    );

    $tab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : '';
    $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
    wp_localize_script(
        'tawfeer-admin',
        'tawfeerAdmin',
        array(
            'skipWebpOnPage' => ($page === 'tawfeer-settings' && $tab === 'seo'),
        )
    );
}
add_action('admin_enqueue_scripts', 'tawfeer_admin_assets');

/**
 * Body classes.
 */
function tawfeer_body_classes($classes) {
    $classes[] = 'tawfeer-theme';
    if (is_page_template('page-checkout.php') || is_page('checkout') || is_page('اتمام-الطلب')) {
        $classes[] = 'tawfeer-checkout';
    }
    return $classes;
}
add_filter('body_class', 'tawfeer_body_classes');

/**
 * Disable Gutenberg for products/orders/pages to keep Classic Editor UX.
 */
add_filter('use_block_editor_for_post_type', function ($use, $post_type) {
    if (in_array($post_type, array('tawfeer_product', 'tawfeer_order', 'page', 'post'), true)) {
        return false;
    }
    return $use;
}, 10, 2);
