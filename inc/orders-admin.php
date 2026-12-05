<?php
/**
 * Orders admin list + AJAX status updates.
 *
 * @package Tawfeer
 */

if (!defined('ABSPATH')) {
    exit;
}

function tawfeer_order_columns($columns) {
    return array(
        'cb'         => $columns['cb'],
        'title'      => 'الطلب',
        'customer'   => 'العميل',
        'phone'      => 'الهاتف',
        'total'      => 'الإجمالي',
        'status'     => 'الحالة',
        'date'       => 'التاريخ',
    );
}
add_filter('manage_tawfeer_order_posts_columns', 'tawfeer_order_columns');

function tawfeer_order_column_content($column, $post_id) {
    $statuses = tawfeer_order_statuses();

    switch ($column) {
        case 'customer':
            echo esc_html(get_post_meta($post_id, '_tawfeer_first_name', true) . ' ' . get_post_meta($post_id, '_tawfeer_last_name', true));
            break;
        case 'phone':
            $phone = get_post_meta($post_id, '_tawfeer_phone', true);
            $wa    = preg_replace('/\D+/', '', (string) $phone);
            if (strpos($wa, '0') === 0) {
                $wa = '2' . $wa;
            }
            echo '<a href="tel:' . esc_attr($phone) . '">' . esc_html($phone) . '</a>';
            if ($wa) {
                echo ' | <a href="https://wa.me/' . esc_attr($wa) . '" target="_blank" rel="noopener">واتساب</a>';
            }
            break;
        case 'total':
            echo esc_html(tawfeer_money((float) get_post_meta($post_id, '_tawfeer_total', true)));
            break;
        case 'status':
            $status = get_post_meta($post_id, '_tawfeer_status', true) ?: 'received';
            echo '<select class="tawfeer-status-select" data-order="' . esc_attr($post_id) . '">';
            foreach ($statuses as $key => $info) {
                printf(
                    '<option value="%s" %s style="color:%s;">%s</option>',
                    esc_attr($key),
                    selected($status, $key, false),
                    esc_attr($info['color']),
                    esc_html($info['label'])
                );
            }
            echo '</select>';
            break;
    }
}
add_action('manage_tawfeer_order_posts_custom_column', 'tawfeer_order_column_content', 10, 2);

function tawfeer_order_meta_box() {
    add_meta_box('tawfeer_order_details', 'تفاصيل الطلب', 'tawfeer_render_order_meta_box', 'tawfeer_order', 'normal', 'high');
}
add_action('add_meta_boxes', 'tawfeer_order_meta_box');

function tawfeer_render_order_meta_box($post) {
    $statuses = tawfeer_order_statuses();
    $status   = get_post_meta($post->ID, '_tawfeer_status', true) ?: 'received';
    $items    = json_decode((string) get_post_meta($post->ID, '_tawfeer_items', true), true);
    if (!is_array($items)) {
        $items = array();
    }
    wp_nonce_field('tawfeer_save_order', 'tawfeer_order_nonce');
    ?>
    <p><strong>رقم الطلب:</strong> #<?php echo esc_html(get_post_meta($post->ID, '_tawfeer_order_number', true)); ?></p>
    <p><strong>العميل:</strong> <?php echo esc_html(get_post_meta($post->ID, '_tawfeer_first_name', true) . ' ' . get_post_meta($post->ID, '_tawfeer_last_name', true)); ?></p>
    <p><strong>الهاتف:</strong> <?php echo esc_html(get_post_meta($post->ID, '_tawfeer_phone', true)); ?></p>
    <p><strong>العنوان:</strong> <?php echo esc_html(get_post_meta($post->ID, '_tawfeer_address', true)); ?></p>
    <p>
        <label for="_tawfeer_status"><strong>حالة الطلب:</strong></label>
        <select name="_tawfeer_status" id="_tawfeer_status">
            <?php foreach ($statuses as $key => $info) : ?>
                <option value="<?php echo esc_attr($key); ?>" <?php selected($status, $key); ?>><?php echo esc_html($info['label']); ?></option>
            <?php endforeach; ?>
        </select>
    </p>
    <table class="widefat striped">
        <thead><tr><th>المنتج</th><th>الكمية</th><th>الإجمالي</th></tr></thead>
        <tbody>
        <?php foreach ($items as $item) : ?>
            <tr>
                <td><?php echo esc_html($item['name']); ?></td>
                <td><?php echo intval($item['qty']); ?></td>
                <td><?php echo esc_html(tawfeer_money($item['line'])); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p>التوصيل: <?php echo esc_html(tawfeer_money((float) get_post_meta($post->ID, '_tawfeer_shipping', true))); ?></p>
    <p><strong>الإجمالي: <?php echo esc_html(tawfeer_money((float) get_post_meta($post->ID, '_tawfeer_total', true))); ?></strong></p>
    <?php
}

function tawfeer_save_order_meta($post_id) {
    if (!isset($_POST['tawfeer_order_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tawfeer_order_nonce'])), 'tawfeer_save_order')) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    if (isset($_POST['_tawfeer_status'])) {
        $status = sanitize_key(wp_unslash($_POST['_tawfeer_status']));
        if (isset(tawfeer_order_statuses()[$status])) {
            update_post_meta($post_id, '_tawfeer_status', $status);
        }
    }
}
add_action('save_post_tawfeer_order', 'tawfeer_save_order_meta');

function tawfeer_ajax_update_order_status() {
    check_ajax_referer('tawfeer_admin', 'nonce');
    if (!current_user_can('edit_posts')) {
        wp_send_json_error(array('message' => 'غير مصرح'), 403);
    }
    $order_id = isset($_POST['order_id']) ? absint($_POST['order_id']) : 0;
    $status   = isset($_POST['status']) ? sanitize_key(wp_unslash($_POST['status'])) : '';
    if (!$order_id || get_post_type($order_id) !== 'tawfeer_order' || !isset(tawfeer_order_statuses()[$status])) {
        wp_send_json_error(array('message' => 'بيانات غير صالحة'), 400);
    }
    update_post_meta($order_id, '_tawfeer_status', $status);
    wp_send_json_success(array('status' => $status, 'label' => tawfeer_order_statuses()[$status]['label']));
}
add_action('wp_ajax_tawfeer_update_order_status', 'tawfeer_ajax_update_order_status');

function tawfeer_admin_status_script($hook) {
    if ($hook !== 'edit.php') {
        return;
    }
    $screen = get_current_screen();
    if (!$screen || $screen->post_type !== 'tawfeer_order') {
        return;
    }
    $nonce = wp_create_nonce('tawfeer_admin');
    $js = <<<JS
document.addEventListener('change', function(e){
  if(!e.target.classList.contains('tawfeer-status-select')) return;
  var sel = e.target;
  var data = new FormData();
  data.append('action','tawfeer_update_order_status');
  data.append('nonce','{$nonce}');
  data.append('order_id', sel.getAttribute('data-order'));
  data.append('status', sel.value);
  fetch(ajaxurl, {method:'POST', body:data, credentials:'same-origin'});
});
JS;
    wp_add_inline_script('jquery', $js);
}
add_action('admin_enqueue_scripts', 'tawfeer_admin_status_script');
