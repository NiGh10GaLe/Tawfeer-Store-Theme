<?php
/**
 * Cart AJAX, checkout, and auto-registration.
 *
 * @package Tawfeer
 */

if (!defined('ABSPATH')) {
    exit;
}

function tawfeer_maybe_start_session() {
    if (headers_sent()) {
        return;
    }
    if (!session_id()) {
        session_start();
    }
}
add_action('init', 'tawfeer_maybe_start_session', 1);

function tawfeer_ajax_verify() {
    check_ajax_referer('tawfeer_cart', 'nonce');
}

function tawfeer_ajax_get_cart() {
    tawfeer_ajax_verify();
    wp_send_json_success(tawfeer_cart_details());
}
add_action('wp_ajax_tawfeer_get_cart', 'tawfeer_ajax_get_cart');
add_action('wp_ajax_nopriv_tawfeer_get_cart', 'tawfeer_ajax_get_cart');

function tawfeer_ajax_update_cart() {
    tawfeer_ajax_verify();

    $product_id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
    $qty        = isset($_POST['qty']) ? intval($_POST['qty']) : 0;

    if ($product_id <= 0 || get_post_type($product_id) !== 'tawfeer_product') {
        wp_send_json_error(array('message' => 'منتج غير صالح'), 400);
    }
    if (!tawfeer_product_in_stock($product_id) && $qty > 0) {
        wp_send_json_error(array('message' => 'المنتج غير متوفر حالياً'), 400);
    }

    $cart = tawfeer_get_cart();
    if ($qty <= 0) {
        unset($cart[$product_id]);
    } else {
        $cart[$product_id] = min(99, $qty);
    }
    tawfeer_set_cart($cart);

    wp_send_json_success(tawfeer_cart_details());
}
add_action('wp_ajax_tawfeer_update_cart', 'tawfeer_ajax_update_cart');
add_action('wp_ajax_nopriv_tawfeer_update_cart', 'tawfeer_ajax_update_cart');

function tawfeer_ajax_search() {
    tawfeer_ajax_verify();
    $q = isset($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : '';
    if (mb_strlen($q) < 2) {
        wp_send_json_success(array('items' => array()));
    }

    $query = new WP_Query(array(
        'post_type'      => 'tawfeer_product',
        'post_status'    => 'publish',
        's'              => $q,
        'posts_per_page' => 8,
        'orderby'        => 'relevance',
    ));

    $items = array();
    while ($query->have_posts()) {
        $query->the_post();
        $id = get_the_ID();
        $items[] = array(
            'id'    => $id,
            'name'  => get_the_title(),
            'price' => tawfeer_get_product_price($id),
            'unit'  => (string) get_post_meta($id, '_tawfeer_unit', true),
            'thumb'      => get_the_post_thumbnail_url($id, 'thumbnail') ?: '',
            'thumb_html' => tawfeer_product_image($id, 'thumbnail', array(
                'sizes' => '48px',
                'alt'   => get_the_title($id),
            )),
            'url'        => get_permalink($id),
            'stock'      => tawfeer_product_in_stock($id),
        );
    }
    wp_reset_postdata();

    wp_send_json_success(array('items' => $items));
}
add_action('wp_ajax_tawfeer_search', 'tawfeer_ajax_search');
add_action('wp_ajax_nopriv_tawfeer_search', 'tawfeer_ajax_search');

/**
 * Find or create customer by phone.
 *
 * @param string      $first_name First name.
 * @param string      $last_name  Last name.
 * @param string      $phone      Phone.
 * @param string      $address    Address.
 * @param string|null $password   Optional password for new accounts / guest checkout.
 * @return int|WP_Error
 */
function tawfeer_upsert_customer($first_name, $last_name, $phone, $address, $password = null) {
    $phone = tawfeer_normalize_phone($phone);
    $user  = function_exists('tawfeer_get_user_by_phone') ? tawfeer_get_user_by_phone($phone) : get_user_by('login', $phone);

    if (!$user) {
        $users = get_users(array(
            'meta_key'   => 'tawfeer_phone',
            'meta_value' => $phone,
            'number'     => 1,
        ));
        if (!empty($users)) {
            $user = $users[0];
        }
    }

    if ($user) {
        $user_id = $user->ID;
        $update  = array(
            'ID'           => $user_id,
            'first_name'   => $first_name,
            'last_name'    => $last_name,
            'display_name' => trim($first_name . ' ' . $last_name),
        );
        if (is_string($password) && strlen($password) >= 6) {
            $update['user_pass'] = $password;
        }
        wp_update_user($update);
    } else {
        if (!is_string($password) || strlen($password) < 6) {
            $password = wp_generate_password(12, true);
        }
        if (function_exists('tawfeer_ensure_customer_role')) {
            tawfeer_ensure_customer_role();
        }
        $user_id = wp_insert_user(array(
            'user_login'    => $phone,
            'user_pass'     => $password,
            'user_nicename' => $phone,
            'display_name'  => trim($first_name . ' ' . $last_name),
            'first_name'    => $first_name,
            'last_name'     => $last_name,
            'role'          => 'tawfeer_customer',
        ));
        if (is_wp_error($user_id)) {
            return $user_id;
        }
    }

    update_user_meta($user_id, 'tawfeer_phone', $phone);
    update_user_meta($user_id, 'tawfeer_address', $address);

    if (!is_user_logged_in()) {
        wp_set_current_user($user_id);
        wp_set_auth_cookie($user_id, true);
    }

    return $user_id;
}

function tawfeer_ajax_place_order() {
    tawfeer_ajax_verify();

    if (!tawfeer_is_store_open()) {
        wp_send_json_error(array('message' => tawfeer_store_closed_message()), 403);
    }

    $details = tawfeer_cart_details();
    if (empty($details['items'])) {
        wp_send_json_error(array('message' => 'السلة فارغة'), 400);
    }

    $settings = tawfeer_get_settings();
    $is_guest = false;
    $user_id  = 0;

    $notes = isset($_POST['notes']) ? sanitize_textarea_field(wp_unslash($_POST['notes'])) : '';

    if (is_user_logged_in()) {
        $user       = wp_get_current_user();
        $first_name = isset($_POST['first_name']) ? sanitize_text_field(wp_unslash($_POST['first_name'])) : $user->first_name;
        $last_name  = isset($_POST['last_name']) ? sanitize_text_field(wp_unslash($_POST['last_name'])) : $user->last_name;
        $phone      = isset($_POST['phone']) ? sanitize_text_field(wp_unslash($_POST['phone'])) : (string) get_user_meta($user->ID, 'tawfeer_phone', true);
        $address    = isset($_POST['address']) ? sanitize_textarea_field(wp_unslash($_POST['address'])) : (string) get_user_meta($user->ID, 'tawfeer_address', true);
        $user_id    = $user->ID;
        if ($address) {
            update_user_meta($user_id, 'tawfeer_address', $address);
        }
        if ($phone && tawfeer_is_valid_phone($phone)) {
            update_user_meta($user_id, 'tawfeer_phone', tawfeer_normalize_phone($phone));
            $phone = tawfeer_normalize_phone($phone);
        }
    } else {
        $first_name     = isset($_POST['first_name']) ? sanitize_text_field(wp_unslash($_POST['first_name'])) : '';
        $last_name      = isset($_POST['last_name']) ? sanitize_text_field(wp_unslash($_POST['last_name'])) : '';
        $phone          = isset($_POST['phone']) ? sanitize_text_field(wp_unslash($_POST['phone'])) : '';
        $address        = isset($_POST['address']) ? sanitize_textarea_field(wp_unslash($_POST['address'])) : '';
        $checkout_mode  = isset($_POST['checkout_mode']) ? sanitize_key(wp_unslash($_POST['checkout_mode'])) : 'guest';
        if (!in_array($checkout_mode, array('guest', 'account'), true)) {
            $checkout_mode = 'guest';
        }
        $is_guest = ($checkout_mode === 'guest');

        if ($first_name === '' || $last_name === '' || $address === '') {
            wp_send_json_error(array('message' => 'من فضلك أكمل جميع الحقول'), 400);
        }
        if (!tawfeer_is_valid_phone($phone)) {
            wp_send_json_error(array('message' => 'رقم التليفون غير صحيح. استخدم رقم مصري 11 خانة يبدأ بـ 01'), 400);
        }

        $phone = tawfeer_normalize_phone($phone);

        if ($is_guest) {
            // Guest checkout: no account creation / no login.
            $existing = function_exists('tawfeer_get_user_by_phone') ? tawfeer_get_user_by_phone($phone) : false;
            $user_id  = ($existing && !is_wp_error($existing)) ? (int) $existing->ID : 0;
        } else {
            $password = isset($_POST['password']) ? (string) wp_unslash($_POST['password']) : '';
            $confirm  = isset($_POST['password_confirm']) ? (string) wp_unslash($_POST['password_confirm']) : '';

            if (strlen($password) < 6) {
                wp_send_json_error(array('message' => 'كلمة المرور لازم تكون 6 حروف على الأقل'), 400);
            }
            if ($password !== $confirm) {
                wp_send_json_error(array('message' => 'تأكيد كلمة المرور غير متطابق'), 400);
            }

            $existing = function_exists('tawfeer_get_user_by_phone') ? tawfeer_get_user_by_phone($phone) : false;
            if ($existing) {
                $auth = wp_authenticate($existing->user_login, $password);
                if (is_wp_error($auth)) {
                    wp_send_json_error(array('message' => 'الرقم مسجّل قبل كده — ادخل كلمة المرور الصحيحة أو سجّل دخول'), 400);
                }
                $user_id = tawfeer_upsert_customer($first_name, $last_name, $phone, $address, null);
            } else {
                $user_id = tawfeer_upsert_customer($first_name, $last_name, $phone, $address, $password);
            }
            if (is_wp_error($user_id)) {
                wp_send_json_error(array('message' => $user_id->get_error_message()), 500);
            }
        }
    }

    if (!$first_name || !$last_name || !$phone || !$address) {
        wp_send_json_error(array('message' => 'بيانات العميل غير مكتملة'), 400);
    }

    $is_guest = !empty($is_guest);
    $order_no = tawfeer_next_order_number();
    $title    = sprintf('طلب #%d — %s %s', $order_no, $first_name, $last_name);

    $order_id = wp_insert_post(array(
        'post_type'   => 'tawfeer_order',
        'post_status' => 'publish',
        'post_title'  => $title,
        'post_author' => $user_id ? (int) $user_id : 0,
    ), true);

    if (is_wp_error($order_id)) {
        wp_send_json_error(array('message' => 'تعذر إنشاء الطلب'), 500);
    }

    $meta = array(
        '_tawfeer_order_number' => $order_no,
        '_tawfeer_customer_id'  => $user_id ? (int) $user_id : 0,
        '_tawfeer_is_guest'     => $is_guest ? 1 : 0,
        '_tawfeer_first_name'   => $first_name,
        '_tawfeer_last_name'    => $last_name,
        '_tawfeer_phone'        => $phone,
        '_tawfeer_address'      => $address,
        '_tawfeer_notes'        => $notes,
        '_tawfeer_country'      => $settings['country'],
        '_tawfeer_governorate'  => $settings['governorate'],
        '_tawfeer_village'      => $settings['village'],
        '_tawfeer_items'        => tawfeer_prepare_order_items_for_storage($details['items']),
        '_tawfeer_subtotal'     => $details['subtotal'],
        '_tawfeer_shipping'     => $details['shipping'],
        '_tawfeer_total'        => $details['total'],
        '_tawfeer_status'       => 'received',
        '_tawfeer_payment'      => 'cod',
    );

    foreach ($meta as $key => $value) {
        update_post_meta($order_id, $key, $value);
    }

    tawfeer_set_cart(array());
    tawfeer_send_order_email($order_id);

    $whatsapp_url = tawfeer_get_order_whatsapp_url((int) $order_id);

    $redirect = $is_guest
        ? add_query_arg(
            array_filter(array(
                'placed' => $order_no,
                'wa'     => $whatsapp_url ? '1' : null,
            )),
            tawfeer_get_page_url('checkout')
        )
        : add_query_arg(
            array_filter(array(
                'order' => $order_no,
                'wa'    => $whatsapp_url ? '1' : null,
            )),
            tawfeer_get_page_url('my-orders')
        );

    wp_send_json_success(array(
        'order_id'      => $order_id,
        'order_number'  => $order_no,
        'redirect'      => $redirect,
        'whatsapp_url'  => $whatsapp_url,
        'message'       => 'تم استلام طلبك بنجاح',
    ));
}
add_action('wp_ajax_tawfeer_place_order', 'tawfeer_ajax_place_order');
add_action('wp_ajax_nopriv_tawfeer_place_order', 'tawfeer_ajax_place_order');
