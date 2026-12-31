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
    return tawfeer_hours_default_settings() + array(
        'logo_id'            => 0,
        'brand_primary'      => '#4e8707',
        'brand_accent'       => '#d56c07',
        'logo_name_first'    => '#d56c07',
        'logo_name_second'   => '#4e8707',
        'brand_bg'           => '#f4efe6',
        'brand_surface'      => '#ffffff',
        'brand_ink'          => '#14262b',
        'brand_muted'        => '#5b6b70',
        'brand_line'         => '#e4ddd2',
        'on_brand'           => '#ffffff',
        'footer_bg'          => '#12343a',
        'footer_text'        => '#ffffff',
        'topbar_bg'          => '#4e8707',
        'topbar_text'        => '#ffffff',
        'whatsapp_color'     => '#25d366',
        'success_color'      => '#059669',
        'danger_color'       => '#b91c1c',
        'status_received'    => '#0284c7',
        'status_preparing'   => '#d97706',
        'status_delivery'    => '#6366f1',
        'status_delivered'   => '#059669',
        'phone'              => '01027589392',
        'whatsapp'           => '01027589392',
        'copyright_text'     => '© {year} توفير',
        'country'            => 'مصر',
        'governorate'        => 'الدقهلية',
        'village'            => 'البرامون',
        'shipping_fee'       => 20,
        'topbar_enabled'     => 1,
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
        'media_optimize_enabled'   => 1,
        'media_convert_webp'       => 1,
        'media_size_threshold_kb'  => 512,
        'media_webp_quality'       => 90,
        'media_max_dimension'      => 2048,
    );
}

/**
 * Storefront color settings and the CSS variables they control.
 *
 * @return array<string, array{var:string,label:string,hint:string}>
 */
function tawfeer_color_fields() {
    return array(
        'brand_primary'    => array(
            'var'   => '--brand-primary',
            'label' => 'اللون الأساسي',
            'hint'  => 'الأزرار الأساسية، العناوين، والروابط.',
        ),
        'brand_accent'     => array(
            'var'   => '--brand-accent',
            'label' => 'اللون الثانوي',
            'hint'  => 'الأسعار، شارات الخصم، وأزرار التمييز.',
        ),
        'logo_name_first'  => array(
            'var'   => '--logo-name-first',
            'label' => 'لون كلمة توفير في الهيدر',
            'hint'  => '',
        ),
        'logo_name_second' => array(
            'var'   => '--logo-name-second',
            'label' => 'لون كلمة البرامون في الهيدر',
            'hint'  => '',
        ),
        'brand_bg'         => array(
            'var'   => '--brand-bg',
            'label' => 'خلفية الصفحة',
            'hint'  => '',
        ),
        'brand_surface'    => array(
            'var'   => '--brand-surface',
            'label' => 'خلفية البطاقات والنوافذ',
            'hint'  => '',
        ),
        'brand_ink'        => array(
            'var'   => '--brand-ink',
            'label' => 'لون النص الأساسي',
            'hint'  => '',
        ),
        'brand_muted'      => array(
            'var'   => '--brand-muted',
            'label' => 'لون النص الثانوي',
            'hint'  => '',
        ),
        'brand_line'       => array(
            'var'   => '--brand-line',
            'label' => 'لون الحدود',
            'hint'  => '',
        ),
        'on_brand'         => array(
            'var'   => '--on-brand',
            'label' => 'لون النص فوق الأزرار الملونة',
            'hint'  => '',
        ),
        'topbar_bg'        => array(
            'var'   => '--topbar-bg',
            'label' => 'خلفية الشريط العلوي',
            'hint'  => '',
        ),
        'topbar_text'      => array(
            'var'   => '--topbar-text',
            'label' => 'لون نص الشريط العلوي',
            'hint'  => '',
        ),
        'footer_bg'        => array(
            'var'   => '--footer-bg',
            'label' => 'خلفية الفوتر',
            'hint'  => '',
        ),
        'footer_text'      => array(
            'var'   => '--footer-text',
            'label' => 'لون نص الفوتر',
            'hint'  => '',
        ),
        'whatsapp_color'   => array(
            'var'   => '--brand-whatsapp',
            'label' => 'لون زر واتساب',
            'hint'  => '',
        ),
        'success_color'    => array(
            'var'   => '--brand-success',
            'label' => 'لون رسائل النجاح',
            'hint'  => '',
        ),
        'danger_color'     => array(
            'var'   => '--brand-danger',
            'label' => 'لون رسائل الخطأ',
            'hint'  => '',
        ),
        'status_received'  => array(
            'var'   => '--status-received',
            'label' => 'لون حالة تم الاستلام',
            'hint'  => '',
        ),
        'status_preparing' => array(
            'var'   => '--status-preparing',
            'label' => 'لون حالة التجهيز',
            'hint'  => '',
        ),
        'status_delivery'  => array(
            'var'   => '--status-delivery',
            'label' => 'لون حالة خرج للتوصيل',
            'hint'  => '',
        ),
        'status_delivered' => array(
            'var'   => '--status-delivered',
            'label' => 'لون حالة تم التوصيل',
            'hint'  => '',
        ),
    );
}

/**
 * Resolve one store color from settings, falling back to the default.
 *
 * @param string $key Color setting key.
 * @return string
 */
function tawfeer_setting_color($key) {
    $settings = tawfeer_get_settings();
    $defaults = tawfeer_default_settings();
    $color    = isset($settings[$key]) ? sanitize_hex_color($settings[$key]) : '';
    if ($color) {
        return $color;
    }
    return isset($defaults[$key]) ? $defaults[$key] : '#000000';
}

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
 * Sort product categories by their saved order; categories without an order (0) go last, oldest first.
 *
 * @param WP_Term[] $terms Categories.
 */
function tawfeer_sort_cats(&$terms) {
    if (!is_array($terms)) {
        return;
    }
    usort($terms, function ($a, $b) {
        $oa = (int) get_term_meta($a->term_id, '_tawfeer_cat_order', true);
        $ob = (int) get_term_meta($b->term_id, '_tawfeer_cat_order', true);
        if ($oa > 0 && $ob > 0 && $oa !== $ob) {
            return $oa <=> $ob;
        }
        if (($oa > 0) !== ($ob > 0)) {
            return $oa > 0 ? -1 : 1;
        }
        return (int) $a->term_id <=> (int) $b->term_id;
    });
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
            'id'        => $product_id,
            'name'      => tawfeer_plain_text(get_the_title($product_id)),
            'qty'       => $qty,
            'price'     => $price,
            'line'      => $line,
            'unit'      => (string) get_post_meta($product_id, '_tawfeer_unit', true),
            'thumb'     => $thumb ? $thumb : '',
            'thumb_html'=> tawfeer_product_image($product_id, 'thumbnail', array(
                'sizes' => '56px',
                'alt'   => get_the_title($product_id),
            )),
            'permalink' => get_permalink($product_id),
        );
    }

    $settings = tawfeer_get_settings();
    $shipping = (float) $settings['shipping_fee'];
    $total    = $subtotal + ($count > 0 ? $shipping : 0);

    return array(
        'items'          => $items,
        'count'          => $count,
        'subtotal'       => $subtotal,
        'shipping'       => $count > 0 ? $shipping : 0,
        'total'          => $count > 0 ? $total : 0,
        'store_open'     => tawfeer_is_store_open(),
        'store_message'  => tawfeer_store_closed_message(),
        'store_hours'    => tawfeer_store_hours()['label'],
    );
}

/**
 * Page URL by slug with fallbacks.
 */
function tawfeer_get_page_url($slug) {
    $map = array(
        'checkout'  => array('checkout', 'اتمام-الطلب', 'إتمام-الطلب'),
        'my-orders' => array('my-orders', 'طلباتي'),
        'login'     => array('login', 'تسجيل-الدخول'),
        'register'  => array('register', 'انشاء-حساب', 'إنشاء-حساب'),
        'order'     => array('order', 'تفاصيل-الطلب'),
        'account'   => array('account', 'حسابي', 'تعديل-حسابي'),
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
 * Order details URL.
 *
 * @param string|int $order_number Order number.
 * @return string
 */
function tawfeer_get_order_url($order_number) {
    return add_query_arg('order', rawurlencode((string) $order_number), tawfeer_get_page_url('order'));
}

/**
 * Get current customer's order by order number.
 *
 * @param string|int $order_number Order number.
 * @return WP_Post|null
 */
function tawfeer_get_customer_order_by_number($order_number) {
    if (!is_user_logged_in()) {
        return null;
    }
    $order_number = sanitize_text_field((string) $order_number);
    if ($order_number === '') {
        return null;
    }
    $orders = get_posts(array(
        'post_type'      => 'tawfeer_order',
        'post_status'    => 'publish',
        'posts_per_page' => 1,
        'meta_query'     => array(
            'relation' => 'AND',
            array(
                'key'   => '_tawfeer_order_number',
                'value' => $order_number,
            ),
            array(
                'key'   => '_tawfeer_customer_id',
                'value' => get_current_user_id(),
            ),
        ),
    ));
    return !empty($orders) ? $orders[0] : null;
}

/**
 * Get order post by public order number.
 *
 * @param string|int $order_number Order number.
 * @return WP_Post|null
 */
function tawfeer_get_order_by_number($order_number) {
    $order_number = sanitize_text_field((string) $order_number);
    if ($order_number === '') {
        return null;
    }
    $orders = get_posts(array(
        'post_type'              => 'tawfeer_order',
        'post_status'            => 'publish',
        'posts_per_page'         => 1,
        'no_found_rows'          => true,
        'update_post_meta_cache' => true,
        'meta_key'               => '_tawfeer_order_number',
        'meta_value'             => $order_number,
    ));
    return !empty($orders) ? $orders[0] : null;
}

/**
 * Build WhatsApp chat URL for an order (admin number from settings).
 *
 * @param int $order_id Order post ID.
 * @return string Empty when WhatsApp number or order is missing.
 */
function tawfeer_get_order_whatsapp_url($order_id) {
    $order_id = (int) $order_id;
    if ($order_id <= 0 || get_post_type($order_id) !== 'tawfeer_order') {
        return '';
    }

    $settings = tawfeer_get_settings();
    $wa_phone = !empty($settings['whatsapp']) ? $settings['whatsapp'] : $settings['phone'];
    $wa       = function_exists('tawfeer_order_whatsapp_number')
        ? tawfeer_order_whatsapp_number($wa_phone)
        : preg_replace('/\D+/', '', (string) $wa_phone);

    if ($wa === '') {
        return '';
    }
    if (strpos($wa, '0') === 0) {
        $wa = '2' . $wa;
    }

    $order_no = (string) get_post_meta($order_id, '_tawfeer_order_number', true);
    $name     = tawfeer_plain_text(get_post_meta($order_id, '_tawfeer_first_name', true) . ' ' . get_post_meta($order_id, '_tawfeer_last_name', true));
    $phone    = (string) get_post_meta($order_id, '_tawfeer_phone', true);
    $address  = tawfeer_plain_text(get_post_meta($order_id, '_tawfeer_address', true));
    $notes    = tawfeer_plain_text(get_post_meta($order_id, '_tawfeer_notes', true));
    $village  = tawfeer_plain_text(get_post_meta($order_id, '_tawfeer_village', true));
    $gov      = tawfeer_plain_text(get_post_meta($order_id, '_tawfeer_governorate', true));
    $subtotal = (float) get_post_meta($order_id, '_tawfeer_subtotal', true);
    $shipping = (float) get_post_meta($order_id, '_tawfeer_shipping', true);
    $total    = (float) get_post_meta($order_id, '_tawfeer_total', true);
    $items    = tawfeer_get_order_items($order_id);
    $site     = tawfeer_plain_text(get_bloginfo('name', 'display'));

    $lines = array(
        'طلب جديد من ' . $site,
        'رقم الطلب: #' . $order_no,
        'الاسم: ' . $name,
        'الموبايل: ' . $phone,
        'العنوان: ' . $address,
    );
    if ($notes !== '') {
        $lines[] = 'ملاحظات: ' . $notes;
    }
    if ($village !== '' || $gov !== '') {
        $lines[] = 'الموقع: ' . trim($village . ($village && $gov ? '، ' : '') . $gov);
    }
    $lines[] = '────────';
    $lines[] = 'المنتجات:';
    foreach ($items as $item) {
        $line_total = isset($item['line']) ? (float) $item['line'] : ((float) $item['price'] * (int) $item['qty']);
        $lines[]    = '• ' . $item['name'] . ' × ' . (int) $item['qty'] . ' = ' . tawfeer_money($line_total);
    }
    $lines[] = '────────';
    $lines[] = 'المجموع: ' . tawfeer_money($subtotal);
    $lines[] = 'التوصيل: ' . tawfeer_money($shipping);
    $lines[] = 'الإجمالي: ' . tawfeer_money($total);
    $lines[] = 'الدفع: عند الاستلام';

    // Real line breaks → %0A so WhatsApp shows each field on its own line.
    $text = implode("\n", $lines);

    return 'https://api.whatsapp.com/send?phone=' . rawurlencode($wa) . '&text=' . rawurlencode($text);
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
 * Normalize a single order line item for storage/display.
 *
 * @param array $item Raw item.
 * @return array
 */
function tawfeer_normalize_order_item($item) {
    if (!is_array($item)) {
        return array(
            'id'    => 0,
            'name'  => '',
            'qty'   => 0,
            'price' => 0,
            'line'  => 0,
            'unit'  => '',
        );
    }
    return array(
        'id'    => isset($item['id']) ? (int) $item['id'] : 0,
        'name'  => isset($item['name']) ? tawfeer_plain_text($item['name']) : '',
        'qty'   => isset($item['qty']) ? (int) $item['qty'] : 0,
        'price' => isset($item['price']) ? (float) $item['price'] : 0,
        'line'  => isset($item['line']) ? (float) $item['line'] : 0,
        'unit'  => isset($item['unit']) ? tawfeer_plain_text($item['unit']) : '',
    );
}

/**
 * Turn stored text (which may hold HTML entities like &#8211;) into plain text for messages.
 *
 * @param mixed $text Raw text.
 * @return string
 */
function tawfeer_plain_text($text) {
    $text = wp_strip_all_tags((string) $text);
    return trim(html_entity_decode($text, ENT_QUOTES, 'UTF-8'));
}

/**
 * Prepare cart items for durable order storage (no HTML).
 *
 * @param array $items Cart detail items.
 * @return array
 */
function tawfeer_prepare_order_items_for_storage($items) {
    if (!is_array($items)) {
        return array();
    }
    $out = array();
    foreach ($items as $item) {
        $normalized = tawfeer_normalize_order_item($item);
        if ($normalized['qty'] <= 0 || $normalized['name'] === '') {
            continue;
        }
        $out[] = $normalized;
    }
    return $out;
}

/**
 * Repair legacy broken JSON that included unescaped thumb_html.
 *
 * @param string $raw Raw meta string.
 * @return array
 */
function tawfeer_repair_order_items_json($raw) {
    $items = array();
    if (!is_string($raw) || $raw === '') {
        return $items;
    }
    if (preg_match_all('/\{"id":(\d+),"name":"(.*?)","qty":(\d+),"price":([\d.]+),"line":([\d.]+),"unit":"(.*?)"/u', $raw, $matches, PREG_SET_ORDER)) {
        foreach ($matches as $row) {
            $items[] = tawfeer_normalize_order_item(array(
                'id'    => $row[1],
                'name'  => wp_unslash(stripcslashes($row[2])),
                'qty'   => $row[3],
                'price' => $row[4],
                'line'  => $row[5],
                'unit'  => wp_unslash(stripcslashes($row[6])),
            ));
        }
    }
    return $items;
}

/**
 * Get order line items (supports array meta + legacy JSON).
 *
 * @param int $order_id Order post ID.
 * @return array
 */
function tawfeer_get_order_items($order_id) {
    $raw = get_post_meta((int) $order_id, '_tawfeer_items', true);

    if (is_array($raw)) {
        return tawfeer_prepare_order_items_for_storage($raw);
    }

    if (!is_string($raw) || $raw === '') {
        return array();
    }

    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        return tawfeer_prepare_order_items_for_storage($decoded);
    }

    // Legacy broken payloads with HTML thumbnails.
    $repaired = tawfeer_repair_order_items_json($raw);
    if (!empty($repaired)) {
        // Persist clean array so future reads are stable.
        update_post_meta((int) $order_id, '_tawfeer_items', $repaired);
    }
    return $repaired;
}

/**
 * Order status labels.
 */
function tawfeer_order_statuses() {
    return array(
        'received'         => array('label' => 'تم استلام الطلب بنجاح', 'short' => 'تم الاستلام', 'color' => tawfeer_setting_color('status_received')),
        'preparing'        => array('label' => 'بيتم التجهيز', 'short' => 'التجهيز', 'color' => tawfeer_setting_color('status_preparing')),
        'out_for_delivery' => array('label' => 'خرج للتوصيل', 'short' => 'خرج للتوصيل', 'color' => tawfeer_setting_color('status_delivery')),
        'delivered'        => array('label' => 'تم التوصيل', 'short' => 'تم التوصيل', 'color' => tawfeer_setting_color('status_delivered')),
    );
}

/**
 * Category thumbnail attachment ID.
 */
function tawfeer_get_cat_thumb_id($term_id) {
    return (int) get_term_meta((int) $term_id, '_tawfeer_cat_thumb', true);
}

/**
 * Category thumbnail URL.
 */
function tawfeer_get_cat_thumb($term_id, $size = 'tawfeer_cat') {
    $id = tawfeer_get_cat_thumb_id($term_id);
    if ($id) {
        $url = wp_get_attachment_image_url($id, $size);
        if ($url) {
            return $url;
        }
    }
    return TAWFEER_URI . '/assets/images/main-logo.png';
}

/**
 * Responsive attachment <img> with srcset/sizes (WordPress native).
 *
 * @param int    $attachment_id Attachment ID.
 * @param string $size          Image size.
 * @param array  $attr          img attributes.
 * @return string
 */
function tawfeer_attachment_image($attachment_id, $size = 'medium', $attr = array()) {
    $attachment_id = (int) $attachment_id;
    if ($attachment_id <= 0 || !wp_attachment_is_image($attachment_id)) {
        return '';
    }

    $attr = wp_parse_args($attr, array(
        'loading'  => 'lazy',
        'decoding' => 'async',
    ));

    return wp_get_attachment_image($attachment_id, $size, false, $attr);
}

/**
 * Product featured image HTML with srcset.
 *
 * @param int    $product_id Product post ID.
 * @param string $size       Image size.
 * @param array  $attr       img attributes.
 * @return string
 */
function tawfeer_product_image($product_id, $size = 'tawfeer_product', $attr = array()) {
    $product_id = (int) $product_id;
    $thumb_id   = $product_id ? get_post_thumbnail_id($product_id) : 0;

    if (!$thumb_id) {
        $attr = wp_parse_args($attr, array(
            'alt'      => get_the_title($product_id),
            'loading'  => 'lazy',
            'decoding' => 'async',
        ));
        return sprintf(
            '<img src="%s" alt="%s" loading="%s" decoding="%s"%s%s>',
            esc_url(TAWFEER_URI . '/assets/images/main-logo.png'),
            esc_attr($attr['alt']),
            esc_attr($attr['loading']),
            esc_attr($attr['decoding']),
            !empty($attr['class']) ? ' class="' . esc_attr($attr['class']) . '"' : '',
            !empty($attr['sizes']) ? ' sizes="' . esc_attr($attr['sizes']) . '"' : ''
        );
    }

    if (empty($attr['alt'])) {
        $attr['alt'] = get_the_title($product_id);
    }

    return tawfeer_attachment_image($thumb_id, $size, $attr);
}

/**
 * Category image HTML with srcset.
 *
 * @param int    $term_id Term ID.
 * @param string $size    Image size.
 * @param array  $attr    img attributes.
 * @return string
 */
function tawfeer_cat_image($term_id, $size = 'tawfeer_cat', $attr = array()) {
    $term_id = (int) $term_id;
    $thumb_id = tawfeer_get_cat_thumb_id($term_id);
    $term     = $term_id ? get_term($term_id) : null;
    $alt      = ($term && !is_wp_error($term)) ? $term->name : '';

    $attr = wp_parse_args($attr, array(
        'alt'      => $alt,
        'loading'  => 'lazy',
        'decoding' => 'async',
        'sizes'    => '56px',
    ));

    $html = tawfeer_attachment_image($thumb_id, $size, $attr);
    if ($html) {
        return $html;
    }

    return sprintf(
        '<img src="%s" alt="%s" width="56" height="56" loading="%s" decoding="%s"%s>',
        esc_url(TAWFEER_URI . '/assets/images/main-logo.png'),
        esc_attr($attr['alt']),
        esc_attr($attr['loading']),
        esc_attr($attr['decoding']),
        !empty($attr['class']) ? ' class="' . esc_attr($attr['class']) . '"' : ''
    );
}

/**
 * Site logo HTML with srcset when from media library.
 *
 * @param array $attr img attributes.
 * @return string
 */
function tawfeer_logo_image($attr = array()) {
    $settings = tawfeer_get_settings();
    $logo_id  = !empty($settings['logo_id']) ? (int) $settings['logo_id'] : 0;
    if (!$logo_id && has_custom_logo()) {
        $logo_id = (int) get_theme_mod('custom_logo');
    }

    $attr = wp_parse_args($attr, array(
        'alt'      => get_bloginfo('name', 'display'),
        'loading'  => 'eager',
        'decoding' => 'async',
        'sizes'    => '52px',
    ));

    $html = tawfeer_attachment_image($logo_id, 'full', $attr);
    if ($html) {
        return $html;
    }

    return sprintf(
        '<img src="%s" alt="%s" width="52" height="52" loading="%s" decoding="%s"%s>',
        esc_url(tawfeer_logo_url()),
        esc_attr($attr['alt']),
        esc_attr($attr['loading']),
        esc_attr($attr['decoding']),
        !empty($attr['class']) ? ' class="' . esc_attr($attr['class']) . '"' : ''
    );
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
 * Fetch product IDs with shared related-product args.
 *
 * @param array $args WP_Query args overrides.
 * @return int[]
 */
function tawfeer_fetch_product_ids($args = array()) {
    $query = new WP_Query(wp_parse_args($args, array(
        'post_type'              => 'tawfeer_product',
        'post_status'            => 'publish',
        'posts_per_page'         => 8,
        'fields'                 => 'ids',
        'ignore_sticky_posts'    => true,
        'no_found_rows'          => true,
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
        'orderby'                => 'rand',
    )));

    return array_map('intval', $query->posts);
}

/**
 * Related products: subcategory → parent category → other categories.
 *
 * @param int $product_id Product ID.
 * @param int $limit      Max products.
 * @return array{ids:int[],label:string}
 */
function tawfeer_get_related_products($product_id, $limit = 8) {
    $product_id = (int) $product_id;
    $limit      = max(1, (int) $limit);
    $found      = array();
    $label      = '';

    $terms = get_the_terms($product_id, 'product_cat');
    if (!is_array($terms)) {
        $terms = array();
    }

    $sub_terms  = array();
    $main_ids   = array();
    $main_label = '';

    foreach ($terms as $term) {
        if ((int) $term->parent > 0) {
            $sub_terms[] = $term;
            $main_ids[]  = (int) $term->parent;
            if ($main_label === '') {
                $parent = get_term((int) $term->parent, 'product_cat');
                if ($parent && !is_wp_error($parent)) {
                    $main_label = $parent->name;
                }
            }
        } else {
            $main_ids[] = (int) $term->term_id;
            if ($main_label === '') {
                $main_label = $term->name;
            }
        }
    }

    $sub_ids  = array_values(array_unique(array_map(static function ($term) {
        return (int) $term->term_id;
    }, $sub_terms)));
    $main_ids = array_values(array_unique(array_filter($main_ids)));

    if (!empty($sub_terms)) {
        $label = $sub_terms[0]->name;
    } elseif ($main_label !== '') {
        $label = $main_label;
    }

    $append = static function ($ids) use (&$found, $limit) {
        foreach ($ids as $pid) {
            $pid = (int) $pid;
            if ($pid <= 0 || in_array($pid, $found, true)) {
                continue;
            }
            $found[] = $pid;
            if (count($found) >= $limit) {
                break;
            }
        }
    };

    // 1) Same subcategory.
    if (!empty($sub_ids) && count($found) < $limit) {
        $append(tawfeer_fetch_product_ids(array(
            'posts_per_page' => $limit - count($found),
            'post__not_in'   => array_merge(array($product_id), $found),
            'tax_query'      => array(
                array(
                    'taxonomy'         => 'product_cat',
                    'field'            => 'term_id',
                    'terms'            => $sub_ids,
                    'include_children' => false,
                ),
            ),
        )));
    }

    // 2) Same parent/main category.
    if (!empty($main_ids) && count($found) < $limit) {
        $append(tawfeer_fetch_product_ids(array(
            'posts_per_page' => $limit - count($found),
            'post__not_in'   => array_merge(array($product_id), $found),
            'tax_query'      => array(
                array(
                    'taxonomy'         => 'product_cat',
                    'field'            => 'term_id',
                    'terms'            => $main_ids,
                    'include_children' => true,
                ),
            ),
        )));
        if ($label === '' && $main_label !== '') {
            $label = $main_label;
        }
    }

    // 3) Remaining categories / store products.
    if (count($found) < $limit) {
        $append(tawfeer_fetch_product_ids(array(
            'posts_per_page' => $limit - count($found),
            'post__not_in'   => array_merge(array($product_id), $found),
        )));
        if ($label === '') {
            $label = 'منتجات أخرى';
        }
    }

    return array(
        'ids'   => $found,
        'label' => $label,
    );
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
