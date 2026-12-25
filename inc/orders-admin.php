<?php
/**
 * Orders admin list + detail view + AJAX status updates.
 *
 * @package Tawfeer
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Admin list columns.
 *
 * @param array $columns Columns.
 * @return array
 */
function tawfeer_order_columns($columns) {
    return array(
        'cb'       => $columns['cb'],
        'title'    => 'الطلب',
        'customer' => 'العميل',
        'phone'    => 'الهاتف',
        'total'    => 'الإجمالي',
        'status'   => 'الحالة',
        'date'     => 'التاريخ',
    );
}
add_filter('manage_tawfeer_order_posts_columns', 'tawfeer_order_columns');

/**
 * WhatsApp number from Egyptian phone.
 *
 * @param string $phone Phone.
 * @return string
 */
function tawfeer_order_whatsapp_number($phone) {
    $wa = preg_replace('/\D+/', '', (string) $phone);
    if ($wa === '') {
        return '';
    }
    if (strpos($wa, '0') === 0) {
        $wa = '2' . $wa;
    }
    return $wa;
}

/**
 * Render list column content.
 *
 * @param string $column  Column key.
 * @param int    $post_id Post ID.
 */
function tawfeer_order_column_content($column, $post_id) {
    $statuses = tawfeer_order_statuses();

    switch ($column) {
        case 'customer':
            echo esc_html(trim(get_post_meta($post_id, '_tawfeer_first_name', true) . ' ' . get_post_meta($post_id, '_tawfeer_last_name', true)));
            break;
        case 'phone':
            $phone = (string) get_post_meta($post_id, '_tawfeer_phone', true);
            $wa    = tawfeer_order_whatsapp_number($phone);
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
            echo '<select class="tawfeer-status-select" data-order="' . esc_attr($post_id) . '" aria-label="حالة الطلب">';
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

/**
 * Row actions: عرض instead of تعديل.
 *
 * @param array   $actions Actions.
 * @param WP_Post $post    Post.
 * @return array
 */
function tawfeer_order_row_actions($actions, $post) {
    if ($post->post_type !== 'tawfeer_order') {
        return $actions;
    }

    $out = array(
        'view' => sprintf(
            '<a href="%s" aria-label="%s">%s</a>',
            esc_url(get_edit_post_link($post->ID)),
            esc_attr(sprintf('عرض الطلب #%s', get_post_meta($post->ID, '_tawfeer_order_number', true))),
            'عرض'
        ),
    );

    foreach (array('trash', 'untrash', 'delete') as $key) {
        if (!empty($actions[$key])) {
            $out[$key] = $actions[$key];
        }
    }

    return $out;
}
add_filter('post_row_actions', 'tawfeer_order_row_actions', 10, 2);

/**
 * Register detail meta box and remove clutter.
 */
function tawfeer_order_meta_box() {
    remove_meta_box('slugdiv', 'tawfeer_order', 'normal');
    remove_meta_box('authordiv', 'tawfeer_order', 'normal');
    remove_meta_box('commentstatusdiv', 'tawfeer_order', 'normal');
    remove_meta_box('commentsdiv', 'tawfeer_order', 'normal');

    add_meta_box(
        'tawfeer_order_details',
        'تفاصيل الطلب',
        'tawfeer_render_order_meta_box',
        'tawfeer_order',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes_tawfeer_order', 'tawfeer_order_meta_box');

/**
 * Soften the edit screen chrome for orders.
 *
 * @param string $text Title.
 * @return string
 */
function tawfeer_order_admin_title($text) {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if ($screen && $screen->id === 'tawfeer_order' && isset($_GET['post'])) {
        $id = absint($_GET['post']);
        $no = $id ? get_post_meta($id, '_tawfeer_order_number', true) : '';
        if ($no !== '') {
            return 'عرض الطلب #' . $no;
        }
        return 'عرض الطلب';
    }
    return $text;
}
add_filter('admin_title', 'tawfeer_order_admin_title');

/**
 * Render polished order detail view.
 *
 * @param WP_Post $post Order post.
 */
function tawfeer_render_order_meta_box($post) {
    $statuses = tawfeer_order_statuses();
    $status   = get_post_meta($post->ID, '_tawfeer_status', true) ?: 'received';
    if (!isset($statuses[$status])) {
        $status = 'received';
    }
    $items    = tawfeer_get_order_items($post->ID);
    $order_no = (string) get_post_meta($post->ID, '_tawfeer_order_number', true);
    $first    = (string) get_post_meta($post->ID, '_tawfeer_first_name', true);
    $last     = (string) get_post_meta($post->ID, '_tawfeer_last_name', true);
    $phone    = (string) get_post_meta($post->ID, '_tawfeer_phone', true);
    $address  = (string) get_post_meta($post->ID, '_tawfeer_address', true);
    $notes    = trim((string) get_post_meta($post->ID, '_tawfeer_notes', true));
    $village  = (string) get_post_meta($post->ID, '_tawfeer_village', true);
    $gov      = (string) get_post_meta($post->ID, '_tawfeer_governorate', true);
    $country  = (string) get_post_meta($post->ID, '_tawfeer_country', true);
    $subtotal = (float) get_post_meta($post->ID, '_tawfeer_subtotal', true);
    $shipping = (float) get_post_meta($post->ID, '_tawfeer_shipping', true);
    $total    = (float) get_post_meta($post->ID, '_tawfeer_total', true);
    $wa       = tawfeer_order_whatsapp_number($phone);
    $list_url = admin_url('edit.php?post_type=tawfeer_order');
    $color    = $statuses[$status]['color'];

    wp_nonce_field('tawfeer_save_order', 'tawfeer_order_nonce');
    ?>
    <div class="tf-admin-order" dir="rtl">
        <div class="tf-admin-order__top">
            <div>
                <a class="tf-admin-order__back" href="<?php echo esc_url($list_url); ?>">&rarr; رجوع للطلبات</a>
                <h1 class="tf-admin-order__title">طلب #<?php echo esc_html($order_no); ?></h1>
                <p class="tf-admin-order__meta"><?php echo esc_html(get_the_date('Y/m/d — H:i', $post)); ?></p>
            </div>
            <span class="tf-admin-order__badge" style="background:<?php echo esc_attr($color); ?>">
                <?php echo esc_html($statuses[$status]['label']); ?>
            </span>
        </div>

        <div class="tf-admin-order__grid">
            <section class="tf-admin-card">
                <h3>إدارة سريعة</h3>
                <div class="tf-admin-actions">
                    <div class="tf-admin-actions__row">
                        <a class="tf-admin-btn tf-admin-btn--call" href="tel:<?php echo esc_attr($phone); ?>">اتصال</a>
                        <?php if ($wa) : ?>
                            <a class="tf-admin-btn tf-admin-btn--wa" href="https://wa.me/<?php echo esc_attr($wa); ?>" target="_blank" rel="noopener">واتساب</a>
                        <?php else : ?>
                            <span class="tf-admin-btn tf-admin-btn--ghost" style="opacity:.5;pointer-events:none;">واتساب</span>
                        <?php endif; ?>
                    </div>
                    <div class="tf-admin-status">
                        <label for="_tawfeer_status">حالة الطلب</label>
                        <select name="_tawfeer_status" id="_tawfeer_status" class="tawfeer-status-select" data-order="<?php echo esc_attr($post->ID); ?>">
                            <?php foreach ($statuses as $key => $info) : ?>
                                <option value="<?php echo esc_attr($key); ?>" <?php selected($status, $key); ?> style="color:<?php echo esc_attr($info['color']); ?>">
                                    <?php echo esc_html($info['label']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="tf-admin-status__msg" id="tf-admin-status-msg" hidden></p>
                    </div>
                    <a class="tf-admin-btn tf-admin-btn--ghost" href="<?php echo esc_url($list_url); ?>">كل الطلبات</a>
                </div>
            </section>

            <section class="tf-admin-card">
                <h3>بيانات العميل والتوصيل</h3>
                <dl class="tf-admin-dl">
                    <div>
                        <dt>العميل</dt>
                        <dd><?php echo esc_html(trim($first . ' ' . $last)); ?></dd>
                    </div>
                    <div>
                        <dt>الموبايل</dt>
                        <dd><a href="tel:<?php echo esc_attr($phone); ?>"><?php echo esc_html($phone); ?></a></dd>
                    </div>
                    <div>
                        <dt>العنوان</dt>
                        <dd><?php echo esc_html($address); ?></dd>
                    </div>
                    <?php if ($notes !== '') : ?>
                        <div>
                            <dt>ملاحظات</dt>
                            <dd><?php echo nl2br(esc_html($notes)); ?></dd>
                        </div>
                    <?php endif; ?>
                    <div>
                        <dt>المنطقة</dt>
                        <dd><?php echo esc_html(trim(implode('، ', array_filter(array($village, $gov, $country ?: 'مصر'))))); ?></dd>
                    </div>
                    <div>
                        <dt>الدفع</dt>
                        <dd>عند الاستلام (COD)</dd>
                    </div>
                </dl>
            </section>

            <section class="tf-admin-card tf-admin-order__span">
                <h3>المنتجات</h3>
                <table class="tf-admin-items">
                    <thead>
                        <tr>
                            <th>المنتج</th>
                            <th>الكمية</th>
                            <th>الإجمالي</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$items) : ?>
                            <tr><td colspan="3">لا توجد منتجات محفوظة لهذا الطلب.</td></tr>
                        <?php else : ?>
                            <?php foreach ($items as $item) : ?>
                                <tr>
                                    <?php
                                    $product_id  = (int) $item['id'];
                                    $product_url = ($product_id && get_post_type($product_id) === 'tawfeer_product') ? get_permalink($product_id) : '';
                                    ?>
                                    <td data-label="المنتج">
                                        <div class="tf-admin-item">
                                            <?php if ($product_url) : ?>
                                                <a class="tf-admin-item__thumb" href="<?php echo esc_url($product_url); ?>" target="_blank" rel="noopener">
                                                    <?php echo tawfeer_product_image($product_id, 'thumbnail', array('sizes' => '56px', 'alt' => $item['name'])); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                                </a>
                                            <?php else : ?>
                                                <span class="tf-admin-item__thumb is-missing" title="المنتج لم يعد موجوداً">
                                                    <span class="dashicons dashicons-format-image" aria-hidden="true"></span>
                                                </span>
                                            <?php endif; ?>
                                            <div class="tf-admin-item__info">
                                                <?php if ($product_url) : ?>
                                                    <a class="tf-admin-item__name" href="<?php echo esc_url($product_url); ?>" target="_blank" rel="noopener"><?php echo esc_html($item['name']); ?></a>
                                                <?php else : ?>
                                                    <strong class="tf-admin-item__name"><?php echo esc_html($item['name']); ?></strong>
                                                <?php endif; ?>
                                                <?php if (!empty($item['unit']) || !empty($item['price'])) : ?>
                                                    <div class="tf-admin-item__meta">
                                                        <?php echo esc_html(trim(($item['unit'] ? $item['unit'] . ' · ' : '') . tawfeer_money((float) $item['price']) . ' للوحدة')); ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="الكمية"><?php echo (int) $item['qty']; ?></td>
                                    <td data-label="الإجمالي"><?php echo esc_html(tawfeer_money(isset($item['line']) ? (float) $item['line'] : ((float) $item['price'] * (int) $item['qty']))); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
                <div class="tf-admin-totals">
                    <div><span>المجموع</span><span><?php echo esc_html(tawfeer_money($subtotal)); ?></span></div>
                    <div><span>التوصيل</span><span><?php echo esc_html(tawfeer_money($shipping)); ?></span></div>
                    <div class="is-total"><span>الإجمالي</span><span><?php echo esc_html(tawfeer_money($total)); ?></span></div>
                </div>
            </section>
        </div>
    </div>
    <?php
}

/**
 * Save status from detail form (fallback if JS fails).
 *
 * @param int $post_id Post ID.
 */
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

/**
 * AJAX status update.
 */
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
    $info = tawfeer_order_statuses()[$status];
    wp_send_json_success(array(
        'status' => $status,
        'label'  => $info['label'],
        'color'  => $info['color'],
    ));
}
add_action('wp_ajax_tawfeer_update_order_status', 'tawfeer_ajax_update_order_status');

/**
 * Enqueue order admin assets + status script.
 *
 * @param string $hook Hook.
 */
function tawfeer_order_admin_assets($hook) {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    $is_orders = $screen && $screen->post_type === 'tawfeer_order';
    $is_hook   = in_array($hook, array('edit.php', 'post.php'), true)
        || (isset($_GET['post_type']) && sanitize_key(wp_unslash($_GET['post_type'])) === 'tawfeer_order');

    if (!$is_orders && !$is_hook) {
        return;
    }
    if (!$is_orders && !in_array($hook, array('edit.php', 'post.php'), true)) {
        return;
    }

    wp_enqueue_style(
        'tawfeer-admin-orders',
        TAWFEER_URI . '/assets/css/admin-orders.css',
        array(),
        TAWFEER_VERSION
    );

    wp_register_script('tawfeer-admin-orders', false, array(), TAWFEER_VERSION, true);
    wp_enqueue_script('tawfeer-admin-orders');

    $nonce = wp_create_nonce('tawfeer_admin');
    $js    = <<<JS
(function(){
  function setMsg(text, isError){
    var msg = document.getElementById('tf-admin-status-msg');
    if(!msg) return;
    msg.hidden = !text;
    msg.textContent = text || '';
    msg.classList.toggle('is-error', !!isError);
  }
  function updateBadge(label, color){
    var badge = document.querySelector('.tf-admin-order__badge');
    if(!badge) return;
    if(label) badge.textContent = label;
    if(color) badge.style.background = color;
  }
  document.addEventListener('change', function(e){
    if(!e.target.classList.contains('tawfeer-status-select')) return;
    var sel = e.target;
    var data = new FormData();
    data.append('action', 'tawfeer_update_order_status');
    data.append('nonce', '{$nonce}');
    data.append('order_id', sel.getAttribute('data-order'));
    data.append('status', sel.value);
    setMsg('جاري الحفظ...');
    fetch(ajaxurl, {method:'POST', body:data, credentials:'same-origin'})
      .then(function(r){ return r.json(); })
      .then(function(json){
        if(!json || !json.success){
          setMsg((json && json.data && json.data.message) ? json.data.message : 'تعذر حفظ الحالة', true);
          return;
        }
        setMsg('تم تحديث الحالة');
        updateBadge(json.data.label, json.data.color);
      })
      .catch(function(){ setMsg('تعذر حفظ الحالة', true); });
  });
})();
JS;
    wp_add_inline_script('tawfeer-admin-orders', $js);
}
add_action('admin_enqueue_scripts', 'tawfeer_order_admin_assets', 20);

/**
 * Force one-column layout on order detail.
 *
 * @param string $result Current.
 * @param string $option Option.
 * @return string
 */
function tawfeer_order_screen_layout($result, $option) {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if ($screen && $screen->id === 'tawfeer_order') {
        return '1';
    }
    return $result;
}
add_filter('get_user_option_screen_layout_tawfeer_order', 'tawfeer_order_screen_layout', 10, 2);
