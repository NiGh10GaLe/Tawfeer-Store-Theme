<?php
/**
 * Customer auth: login, register, admin-bar restrictions.
 *
 * @package Tawfeer
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Ensure customer role exists.
 */
function tawfeer_ensure_customer_role() {
    if (!get_role('tawfeer_customer')) {
        add_role(
            'tawfeer_customer',
            __('عميل توفير', 'tawfeer'),
            array('read' => true)
        );
    }
}
add_action('init', 'tawfeer_ensure_customer_role', 5);

/**
 * Hide WP admin bar for storefront customers.
 */
function tawfeer_show_admin_bar($show) {
    if (!is_user_logged_in()) {
        return false;
    }
    if (!current_user_can('edit_posts')) {
        return false;
    }
    return $show;
}
add_filter('show_admin_bar', 'tawfeer_show_admin_bar');

/**
 * Block wp-admin for customers.
 */
function tawfeer_block_customer_admin() {
    if (!is_user_logged_in() || current_user_can('edit_posts') || wp_doing_ajax()) {
        return;
    }
    wp_safe_redirect(tawfeer_get_page_url('my-orders'));
    exit;
}
add_action('admin_init', 'tawfeer_block_customer_admin');

/**
 * Find user by phone login/meta.
 *
 * @param string $phone Phone.
 * @return WP_User|false
 */
function tawfeer_get_user_by_phone($phone) {
    $phone = tawfeer_normalize_phone($phone);
    if ($phone === '') {
        return false;
    }
    $user = get_user_by('login', $phone);
    if ($user) {
        return $user;
    }
    $users = get_users(array(
        'meta_key'   => 'tawfeer_phone',
        'meta_value' => $phone,
        'number'     => 1,
    ));
    return !empty($users) ? $users[0] : false;
}

/**
 * AJAX login with phone + password.
 */
function tawfeer_ajax_login() {
    tawfeer_ajax_verify();

    $phone    = isset($_POST['phone']) ? sanitize_text_field(wp_unslash($_POST['phone'])) : '';
    $password = isset($_POST['password']) ? (string) wp_unslash($_POST['password']) : '';

    if (!tawfeer_is_valid_phone($phone)) {
        wp_send_json_error(array('message' => 'اكتب الرقم بشكل صحيح'), 400);
    }
    if ($password === '') {
        wp_send_json_error(array('message' => 'أدخل كلمة المرور'), 400);
    }

    $phone = tawfeer_normalize_phone($phone);
    $user  = tawfeer_get_user_by_phone($phone);
    if (!$user) {
        wp_send_json_error(array('message' => 'لا يوجد حساب بهذا الرقم'), 400);
    }

    $auth = wp_signon(array(
        'user_login'    => $user->user_login,
        'user_password' => $password,
        'remember'      => true,
    ), is_ssl());

    if (is_wp_error($auth)) {
        wp_send_json_error(array('message' => 'رقم الموبايل أو كلمة المرور غير صحيحة'), 400);
    }

    wp_send_json_success(array(
        'message'  => 'تم تسجيل الدخول',
        'redirect' => tawfeer_get_page_url('my-orders'),
    ));
}
add_action('wp_ajax_nopriv_tawfeer_login', 'tawfeer_ajax_login');
add_action('wp_ajax_tawfeer_login', 'tawfeer_ajax_login');

/**
 * AJAX register without email.
 */
function tawfeer_ajax_register() {
    tawfeer_ajax_verify();

    if (is_user_logged_in()) {
        wp_send_json_success(array(
            'message'  => 'أنت مسجّل دخول بالفعل',
            'redirect' => tawfeer_get_page_url('my-orders'),
        ));
    }

    $first_name = isset($_POST['first_name']) ? sanitize_text_field(wp_unslash($_POST['first_name'])) : '';
    $last_name  = isset($_POST['last_name']) ? sanitize_text_field(wp_unslash($_POST['last_name'])) : '';
    $phone      = isset($_POST['phone']) ? sanitize_text_field(wp_unslash($_POST['phone'])) : '';
    $address    = isset($_POST['address']) ? sanitize_textarea_field(wp_unslash($_POST['address'])) : '';
    $password   = isset($_POST['password']) ? (string) wp_unslash($_POST['password']) : '';
    $confirm    = isset($_POST['password_confirm']) ? (string) wp_unslash($_POST['password_confirm']) : '';

    if ($first_name === '' || $last_name === '' || $address === '') {
        wp_send_json_error(array('message' => 'من فضلك أكمل جميع الحقول'), 400);
    }
    if (!tawfeer_is_valid_phone($phone)) {
        wp_send_json_error(array('message' => 'اكتب الرقم بشكل صحيح'), 400);
    }
    if (strlen($password) < 6) {
        wp_send_json_error(array('message' => 'كلمة المرور لازم تكون 6 حروف على الأقل'), 400);
    }
    if ($password !== $confirm) {
        wp_send_json_error(array('message' => 'تأكيد كلمة المرور غير متطابق'), 400);
    }

    $phone = tawfeer_normalize_phone($phone);
    if (tawfeer_get_user_by_phone($phone)) {
        wp_send_json_error(array(
            'message'  => 'الرقم مسجّل قبل كده، سجّل دخول',
            'redirect' => tawfeer_get_page_url('login'),
        ), 400);
    }

    tawfeer_ensure_customer_role();

    $user_id = wp_insert_user(array(
        'user_login'   => $phone,
        'user_pass'    => $password,
        'user_nicename'=> $phone,
        'display_name' => trim($first_name . ' ' . $last_name),
        'first_name'   => $first_name,
        'last_name'    => $last_name,
        'role'         => 'tawfeer_customer',
    ));

    if (is_wp_error($user_id)) {
        wp_send_json_error(array('message' => $user_id->get_error_message()), 500);
    }

    update_user_meta($user_id, 'tawfeer_phone', $phone);
    update_user_meta($user_id, 'tawfeer_address', $address);

    wp_set_current_user($user_id);
    wp_set_auth_cookie($user_id, true);

    wp_send_json_success(array(
        'message'  => 'تم إنشاء الحساب بنجاح',
        'redirect' => tawfeer_get_page_url('my-orders'),
    ));
}
add_action('wp_ajax_nopriv_tawfeer_register', 'tawfeer_ajax_register');
add_action('wp_ajax_tawfeer_register', 'tawfeer_ajax_register');

/**
 * Logout helper endpoint.
 */
function tawfeer_ajax_logout() {
    tawfeer_ajax_verify();
    wp_logout();
    wp_send_json_success(array(
        'message'  => 'تم تسجيل الخروج',
        'redirect' => home_url('/'),
    ));
}
add_action('wp_ajax_tawfeer_logout', 'tawfeer_ajax_logout');

/**
 * Update current customer profile.
 */
function tawfeer_ajax_update_account() {
    tawfeer_ajax_verify();

    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'لازم تسجّل دخول أولاً'), 401);
    }

    $user_id    = get_current_user_id();
    $user       = get_userdata($user_id);
    $first_name = isset($_POST['first_name']) ? sanitize_text_field(wp_unslash($_POST['first_name'])) : '';
    $last_name  = isset($_POST['last_name']) ? sanitize_text_field(wp_unslash($_POST['last_name'])) : '';
    $phone      = isset($_POST['phone']) ? sanitize_text_field(wp_unslash($_POST['phone'])) : '';
    $address    = isset($_POST['address']) ? sanitize_textarea_field(wp_unslash($_POST['address'])) : '';
    $current    = isset($_POST['current_password']) ? (string) wp_unslash($_POST['current_password']) : '';
    $password   = isset($_POST['password']) ? (string) wp_unslash($_POST['password']) : '';
    $confirm    = isset($_POST['password_confirm']) ? (string) wp_unslash($_POST['password_confirm']) : '';

    if ($first_name === '' || $last_name === '' || $address === '') {
        wp_send_json_error(array('message' => 'من فضلك أكمل جميع الحقول'), 400);
    }
    if (!tawfeer_is_valid_phone($phone)) {
        wp_send_json_error(array('message' => 'اكتب الرقم بشكل صحيح'), 400);
    }

    $phone = tawfeer_normalize_phone($phone);
    $other = tawfeer_get_user_by_phone($phone);
    if ($other && (int) $other->ID !== (int) $user_id) {
        wp_send_json_error(array('message' => 'رقم الموبايل مستخدم في حساب تاني'), 400);
    }

    $changing_password = ($password !== '' || $confirm !== '' || $current !== '');
    if ($changing_password) {
        if ($current === '' || !wp_check_password($current, $user->user_pass, $user_id)) {
            wp_send_json_error(array('message' => 'كلمة المرور الحالية غير صحيحة'), 400);
        }
        if (strlen($password) < 6) {
            wp_send_json_error(array('message' => 'كلمة المرور الجديدة لازم تكون 6 حروف على الأقل'), 400);
        }
        if ($password !== $confirm) {
            wp_send_json_error(array('message' => 'تأكيد كلمة المرور غير متطابق'), 400);
        }
    }

    $update = array(
        'ID'           => $user_id,
        'first_name'   => $first_name,
        'last_name'    => $last_name,
        'display_name' => trim($first_name . ' ' . $last_name),
        'user_nicename'=> $phone,
    );
    if ($phone !== $user->user_login) {
        $update['user_login'] = $phone;
        // user_login is not updated by wp_update_user — handle via $wpdb.
        global $wpdb;
        $wpdb->update(
            $wpdb->users,
            array('user_login' => $phone),
            array('ID' => $user_id),
            array('%s'),
            array('%d')
        );
        clean_user_cache($user_id);
    }
    if ($changing_password) {
        $update['user_pass'] = $password;
    }

    $result = wp_update_user($update);
    if (is_wp_error($result)) {
        wp_send_json_error(array('message' => $result->get_error_message()), 500);
    }

    update_user_meta($user_id, 'tawfeer_phone', $phone);
    update_user_meta($user_id, 'tawfeer_address', $address);

    // Refresh auth cookie if login/password changed.
    wp_set_current_user($user_id);
    wp_set_auth_cookie($user_id, true);

    wp_send_json_success(array(
        'message' => 'تم حفظ تعديلات الحساب',
    ));
}
add_action('wp_ajax_tawfeer_update_account', 'tawfeer_ajax_update_account');
