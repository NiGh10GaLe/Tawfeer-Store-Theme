<?php
/**
 * Product meta boxes and category term meta.
 *
 * @package Tawfeer
 */

if (!defined('ABSPATH')) {
    exit;
}

function tawfeer_add_product_meta_box() {
    add_meta_box(
        'tawfeer_product_data',
        'بيانات المنتج',
        'tawfeer_render_product_meta_box',
        'tawfeer_product',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'tawfeer_add_product_meta_box');

function tawfeer_render_product_meta_box($post) {
    wp_nonce_field('tawfeer_save_product_meta', 'tawfeer_product_nonce');

    $price      = get_post_meta($post->ID, '_tawfeer_price', true);
    $sale_price = get_post_meta($post->ID, '_tawfeer_sale_price', true);
    $unit       = get_post_meta($post->ID, '_tawfeer_unit', true);
    $in_stock   = get_post_meta($post->ID, '_tawfeer_in_stock', true);
    if ($in_stock === '') {
        $in_stock = '1';
    }
    ?>
    <table class="form-table">
        <tr>
            <th><label for="_tawfeer_price">السعر الأساسي (ج.م)</label></th>
            <td><input type="number" step="0.01" min="0" name="_tawfeer_price" id="_tawfeer_price" value="<?php echo esc_attr($price); ?>" class="regular-text" required></td>
        </tr>
        <tr>
            <th><label for="_tawfeer_sale_price">سعر العرض (اختياري)</label></th>
            <td><input type="number" step="0.01" min="0" name="_tawfeer_sale_price" id="_tawfeer_sale_price" value="<?php echo esc_attr($sale_price); ?>" class="regular-text"></td>
        </tr>
        <tr>
            <th><label for="_tawfeer_unit">الوحدة / الوزن</label></th>
            <td><input type="text" name="_tawfeer_unit" id="_tawfeer_unit" value="<?php echo esc_attr($unit); ?>" class="regular-text" placeholder="مثال: 1 كجم / لتر / علبة"></td>
        </tr>
        <tr>
            <th><label for="_tawfeer_in_stock">التوفر</label></th>
            <td>
                <select name="_tawfeer_in_stock" id="_tawfeer_in_stock">
                    <option value="1" <?php selected($in_stock, '1'); ?>>متوفر</option>
                    <option value="0" <?php selected($in_stock, '0'); ?>>غير متوفر</option>
                </select>
            </td>
        </tr>
    </table>
    <?php
}

function tawfeer_save_product_meta($post_id) {
    if (!isset($_POST['tawfeer_product_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tawfeer_product_nonce'])), 'tawfeer_save_product_meta')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $price = isset($_POST['_tawfeer_price']) ? floatval($_POST['_tawfeer_price']) : 0;
    $sale  = isset($_POST['_tawfeer_sale_price']) && $_POST['_tawfeer_sale_price'] !== '' ? floatval($_POST['_tawfeer_sale_price']) : '';
    $unit  = isset($_POST['_tawfeer_unit']) ? sanitize_text_field(wp_unslash($_POST['_tawfeer_unit'])) : '';
    $stock = isset($_POST['_tawfeer_in_stock']) ? sanitize_text_field(wp_unslash($_POST['_tawfeer_in_stock'])) : '1';

    update_post_meta($post_id, '_tawfeer_price', $price);
    update_post_meta($post_id, '_tawfeer_sale_price', $sale);
    update_post_meta($post_id, '_tawfeer_unit', $unit);
    update_post_meta($post_id, '_tawfeer_in_stock', $stock === '0' ? '0' : '1');
}
add_action('save_post_tawfeer_product', 'tawfeer_save_product_meta');

/* -------------------------------------------------------------------------- */
/* Category term meta                                                         */
/* -------------------------------------------------------------------------- */

function tawfeer_cat_add_fields() {
    ?>
    <div class="form-field">
        <label>صورة القسم المصغرة</label>
        <div class="tawfeer-media-field">
            <input type="hidden" name="_tawfeer_cat_thumb" id="_tawfeer_cat_thumb" value="">
            <img src="" alt="" class="tawfeer-media-preview" style="display:none;max-width:80px;border-radius:8px;margin-bottom:8px;">
            <p>
                <button type="button" class="button tawfeer-upload-btn">اختيار صورة</button>
                <button type="button" class="button tawfeer-remove-btn" style="display:none;">إزالة</button>
            </p>
        </div>
    </div>
    <div class="form-field">
        <label for="_tawfeer_cat_order">ترتيب العرض</label>
        <input type="number" name="_tawfeer_cat_order" id="_tawfeer_cat_order" value="" min="0" placeholder="تلقائي: في النهاية">
        <p>سيبه فاضي عشان القسم الجديد يظهر في آخر الفلتر.</p>
    </div>
    <?php
}
add_action('product_cat_add_form_fields', 'tawfeer_cat_add_fields');

function tawfeer_cat_edit_fields($term) {
    $thumb = (int) get_term_meta($term->term_id, '_tawfeer_cat_thumb', true);
    $order = (int) get_term_meta($term->term_id, '_tawfeer_cat_order', true);
    $url   = $thumb ? wp_get_attachment_image_url($thumb, 'thumbnail') : '';
    ?>
    <tr class="form-field">
        <th><label>صورة القسم المصغرة</label></th>
        <td>
            <div class="tawfeer-media-field">
                <input type="hidden" name="_tawfeer_cat_thumb" id="_tawfeer_cat_thumb" value="<?php echo esc_attr($thumb); ?>">
                <img src="<?php echo esc_url($url); ?>" alt="" class="tawfeer-media-preview" style="<?php echo $url ? '' : 'display:none;'; ?>max-width:80px;border-radius:8px;margin-bottom:8px;">
                <p>
                    <button type="button" class="button tawfeer-upload-btn">اختيار صورة</button>
                    <button type="button" class="button tawfeer-remove-btn" style="<?php echo $url ? '' : 'display:none;'; ?>">إزالة</button>
                </p>
            </div>
        </td>
    </tr>
    <tr class="form-field">
        <th><label for="_tawfeer_cat_order">ترتيب العرض</label></th>
        <td><input type="number" name="_tawfeer_cat_order" id="_tawfeer_cat_order" value="<?php echo esc_attr($order); ?>" min="0"></td>
    </tr>
    <?php
}
add_action('product_cat_edit_form_fields', 'tawfeer_cat_edit_fields');

function tawfeer_save_cat_meta($term_id) {
    if (isset($_POST['_tawfeer_cat_thumb'])) {
        update_term_meta($term_id, '_tawfeer_cat_thumb', absint($_POST['_tawfeer_cat_thumb']));
    }
}
add_action('created_product_cat', 'tawfeer_save_cat_meta');
add_action('edited_product_cat', 'tawfeer_save_cat_meta');

/**
 * Save display order. A new category left without an order gets the next number, so it lands at the end.
 *
 * @param int $term_id Term ID.
 */
function tawfeer_save_cat_order($term_id) {
    $posted = isset($_POST['_tawfeer_cat_order']) ? trim((string) wp_unslash($_POST['_tawfeer_cat_order'])) : '';
    if ($posted !== '') {
        update_term_meta($term_id, '_tawfeer_cat_order', absint($posted));
        return;
    }
    if (current_filter() !== 'created_product_cat' || get_term_meta($term_id, '_tawfeer_cat_order', true) !== '') {
        return;
    }
    $term = get_term($term_id, 'product_cat');
    if (!$term instanceof WP_Term) {
        return;
    }
    $max = 0;
    $siblings = get_terms(array(
        'taxonomy'   => 'product_cat',
        'hide_empty' => false,
        'parent'     => (int) $term->parent,
    ));
    if (!is_wp_error($siblings)) {
        foreach ($siblings as $sibling) {
            if ((int) $sibling->term_id !== (int) $term_id) {
                $max = max($max, (int) get_term_meta($sibling->term_id, '_tawfeer_cat_order', true));
            }
        }
    }
    update_term_meta($term_id, '_tawfeer_cat_order', $max + 1);
}
add_action('created_product_cat', 'tawfeer_save_cat_order', 20);
add_action('edited_product_cat', 'tawfeer_save_cat_order', 20);

/**
 * Add thumbnail column to product_cat list table.
 *
 * @param array $columns Columns.
 * @return array
 */
function tawfeer_product_cat_columns($columns) {
    $new = array();
    foreach ($columns as $key => $label) {
        if ($key === 'name') {
            $new['tawfeer_thumb'] = 'الصورة';
        }
        $new[$key] = $label;
    }
    if (!isset($new['tawfeer_thumb'])) {
        $new = array_merge(array('tawfeer_thumb' => 'الصورة'), $columns);
    }
    return $new;
}
add_filter('manage_edit-product_cat_columns', 'tawfeer_product_cat_columns');

/**
 * Render product_cat thumbnail column.
 *
 * @param string $content     Column content.
 * @param string $column_name Column name.
 * @param int    $term_id     Term ID.
 * @return string
 */
function tawfeer_product_cat_column_content($content, $column_name, $term_id) {
    if ($column_name !== 'tawfeer_thumb') {
        return $content;
    }

    $thumb_id = (int) get_term_meta((int) $term_id, '_tawfeer_cat_thumb', true);
    if ($thumb_id) {
        $img = wp_get_attachment_image(
            $thumb_id,
            array(48, 48),
            false,
            array(
                'style' => 'width:48px;height:48px;object-fit:contain;border-radius:10px;display:block;background:#f8fafc;',
                'alt'   => '',
            )
        );
        if ($img) {
            return $img;
        }
    }

    return '<span style="display:inline-block;width:48px;height:48px;border-radius:10px;background:#f0f0f1;border:1px solid #dcdcde;" title="بدون صورة"></span>';
}
add_filter('manage_product_cat_custom_column', 'tawfeer_product_cat_column_content', 10, 3);

/**
 * Narrow the thumbnail column in product_cat list.
 */
function tawfeer_product_cat_admin_styles() {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || $screen->id !== 'edit-product_cat') {
        return;
    }
    echo '<style>
        .wp-list-table .column-tawfeer_thumb{width:64px;text-align:center;}
        .wp-list-table td.column-tawfeer_thumb{vertical-align:middle;}
        .wp-list-table td.column-tawfeer_thumb img{margin:0 auto;}
    </style>';
}
add_action('admin_head', 'tawfeer_product_cat_admin_styles');
