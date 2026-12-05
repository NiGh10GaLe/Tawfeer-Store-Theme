<?php
/**
 * Shared helpers.
 *
 * @package Tawfeer
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Default store settings.
 */
function tawfeer_default_settings() {
    return array(
        'logo_id'            => 0,
        'brand_primary'      => '#1a4d56',
        'brand_accent'       => '#c4783a',
        'phone'              => '01027589392',
        'whatsapp'           => '01027589392',
        'copyright_text'     => '© {year} توفير',
        'country'            => 'مصر',
        'governorate'        => 'الدقهلية',
        'village'            => 'البرامون',
        'shipping_fee'       => 20,
        'shipping_note'      => 'التوصيل داخل قرية البرامون والمناطق التابعة لها مثل كفر البرامون وسرسو البرامون — رسوم التوصيل 20 ج.م',
        'orders_email'       => 'orders@tawfeer-eg.com',
        'smtp_host'          => '',
        'smtp_port'          => '587',
        'smtp_encryption'    => 'tls',
        'smtp_user'          => '',
        'smtp_pass'          => '',
        'smtp_from_email'    => 'orders@tawfeer-eg.com',
        'smtp_from_name'     => 'متجر توفير',
        'seo_home_title'     => 'توفير | مواد غذائية ومنظفات بتوصيل لباب البيت — البرامون',
        'seo_home_desc'      => 'اطلب مواد غذائية ومنظفات وورقيات من متجر توفير ويوصلك الأوردر لحد باب البيت داخل البرامون والدقهلية.',
        'seo_home_keywords'  => 'توفير, بقالة البرامون, مواد غذائية, منظفات, توصيل البرامون',
        'seo_og_image'       => 0,
    );
}

/**
 * Get merged settings.
 */
function tawfeer_get_settings() {
    $saved = get_option('tawfeer_settings', array());
    if (!is_array($saved)) {
        $saved = array();
    }
    return wp_parse_args($saved, tawfeer_default_settings());
}

/**
 * Format money in EGP.
 */
function tawfeer_money($amount) {
    $amount = (float) $amount;
    return number_format_i18n($amount, 2) . ' ج.م';
}

/**
 * Normalize Egyptian mobile to 11 digits starting with 01.
 */
function tawfeer_normalize_phone($phone) {
    $phone = preg_replace('/\D+/', '', (string) $phone);
    if (strpos($phone, '2001') === 0) {
        $phone = substr($phone, 2);
    } elseif (strpos($phone, '201') === 0 && strlen($phone) === 12) {
        $phone = '0' . substr($phone, 2);
    } elseif (strpos($phone, '1') === 0 && strlen($phone) === 10) {
        $phone = '0' . $phone;
    }
    return $phone;
}

/**
 * Validate Egyptian phone.
 */
function tawfeer_is_valid_phone($phone) {
    $phone = tawfeer_normalize_phone($phone);
    return (bool) preg_match('/^01[0125][0-9]{8}$/', $phone);
}

/**
 * Product price helpers.
 */
function tawfeer_get_product_price($product_id) {
    $sale = get_post_meta($product_id, '_tawfeer_sale_price', true);
    $base = get_post_meta($product_id, '_tawfeer_price', true);
    if ($sale !== '' && is_numeric($sale) && (float) $sale > 0) {
        return (float) $sale;
    }
    return (float) $base;
}

function tawfeer_get_product_base_price($product_id) {
    return (float) get_post_meta($product_id, '_tawfeer_price', true);
}

function tawfeer_product_in_stock($product_id) {
    $stock = get_post_meta($product_id, '_tawfeer_in_stock', true);
    return $stock === '' || $stock === '1' || $stock === 1 || $stock === true;
}

/**
 * Cart session key.
 */
function tawfeer_cart_session_key() {
    if (!session_id()) {
        if (!headers_sent()) {
            session_start();
        }
    }
    if (empty($_SESSION['tawfeer_cart']) || !is_array($_SESSION['tawfeer_cart'])) {
        $_SESSION['tawfeer_cart'] = array();
    }
    return 'tawfeer_cart';
}

function tawfeer_get_cart() {
    tawfeer_cart_session_key();
    return isset($_SESSION['tawfeer_cart']) && is_array($_SESSION['tawfeer_cart'])
        ? $_SESSION['tawfeer_cart']
        : array();
}

function tawfeer_set_cart($cart) {
    tawfeer_cart_session_key();
    $_SESSION['tawfeer_cart'] = is_array($cart) ? $cart : array();
}

/**
 * Build cart lines with product data.
 */
function tawfeer_cart_details() {
    $cart  = tawfeer_get_cart();
    $items = array();
    $subtotal = 0;
    $count = 0;

    foreach ($cart as $product_id => $qty) {
        $product_id = (int) $product_id;
        $qty        = (int) $qty;
        if ($product_id <= 0 || $qty <= 0 || get_post_type($product_id) !== 'tawfeer_product') {
            continue;
        }
        if (!tawfeer_product_in_stock($product_id)) {
            continue;
        }

        $price = tawfeer_get_product_price($product_id);
        $line  = $price * $qty;
        $subtotal += $line;
        $count += $qty;

        $thumb = get_the_post_thumbnail_url($product_id, 'thumbnail');
        $items[] = array(
            'id'       => $product_id,
            'name'     => get_the_title($product_id),
            'qty'      => $qty,
            'price'    => $price,
            'line'     => $line,
            'unit'     => (string) get_post_meta($product_id, '_tawfeer_unit', true),
            'thumb'    => $thumb ? $thumb : '',
            'permalink'=> get_permalink($product_id),
        );
    }

    $settings = tawfeer_get_settings();
    $shipping = (float) $settings['shipping_fee'];
    $total    = $subtotal + ($count > 0 ? $shipping : 0);

    return array(
        'items'    => $items,
        'count'    => $count,
        'subtotal' => $subtotal,
        'shipping' => $count > 0 ? $shipping : 0,
        'total'    => $count > 0 ? $total : 0,
    );
}

/**
 * Page URL by slug with fallbacks.
 */
function tawfeer_get_page_url($slug) {
    $map = array(
        'checkout'  => array('checkout', 'اتمام-الطلب', 'إتمام-الطلب'),
        'my-orders' => array('my-orders', 'طلباتي'),
    );
    $slugs = isset($map[$slug]) ? $map[$slug] : array($slug);
    foreach ($slugs as $s) {
        $page = get_page_by_path($s);
        if ($page) {
            return get_permalink($page);
        }
    }
    return home_url('/' . $slugs[0] . '/');
}

/**
 * Next order number.
 */
function tawfeer_next_order_number() {
    $n = (int) get_option('tawfeer_order_seq', 1000);
    $n++;
    update_option('tawfeer_order_seq', $n, false);
    return $n;
}

/**
 * Order status labels.
 */
function tawfeer_order_statuses() {
    return array(
        'received'         => array('label' => 'تم استلام الطلب بنجاح', 'color' => '#0284c7'),
        'preparing'        => array('label' => 'بيتم التجهيز', 'color' => '#d97706'),
        'out_for_delivery' => array('label' => 'خرج للتوصيل', 'color' => '#6366f1'),
        'delivered'        => array('label' => 'تم التوصيل', 'color' => '#059669'),
    );
}

/**
 * Category thumbnail URL.
 */
function tawfeer_get_cat_thumb($term_id, $size = 'tawfeer_cat') {
    $id = (int) get_term_meta($term_id, '_tawfeer_cat_thumb', true);
    if ($id) {
        $url = wp_get_attachment_image_url($id, $size);
        if ($url) {
            return $url;
        }
    }
    return TAWFEER_URI . '/assets/images/main-logo.png';
}

/**
 * Render a Lucide icon placeholder (hydrated on the front end).
 *
 * @param string $name Lucide icon name (e.g. shopping-basket).
 * @param array  $args {
 *   @type string $class Extra CSS classes.
 *   @type int    $size  Pixel size (default 20).
 * }
 * @return string
 */
function tawfeer_icon($name, $args = array()) {
    $class = isset($args['class']) ? (string) $args['class'] : '';
    $size  = isset($args['size']) ? (int) $args['size'] : 20;
    if ($size <= 0) {
        $size = 20;
    }
    $classes = trim('tf-icon ' . $class);

    return sprintf(
        '<i data-lucide="%s" class="%s" width="%d" height="%d" aria-hidden="true"></i>',
        esc_attr($name),
        esc_attr($classes),
        $size,
        $size
    );
}

/**
 * Echo a Lucide icon.
 */
function tawfeer_the_icon($name, $args = array()) {
    echo tawfeer_icon($name, $args); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in tawfeer_icon().
}

/**
 * Logo URL.
 */
function tawfeer_logo_url() {
    $settings = tawfeer_get_settings();
    if (!empty($settings['logo_id'])) {
        $url = wp_get_attachment_image_url((int) $settings['logo_id'], 'full');
        if ($url) {
            return $url;
        }
    }
    if (has_custom_logo()) {
        $custom = get_theme_mod('custom_logo');
        $url    = wp_get_attachment_image_url((int) $custom, 'full');
        if ($url) {
            return $url;
        }
    }
    return TAWFEER_URI . '/assets/images/main-logo.png';
}
