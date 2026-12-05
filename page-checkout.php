<?php
/**
 * Template Name: إتمام الطلب
 * Checkout page.
 *
 * @package Tawfeer
 */
get_header();

$settings = tawfeer_get_settings();
$user     = wp_get_current_user();
$logged   = is_user_logged_in();
$first    = $logged ? $user->first_name : '';
$last     = $logged ? $user->last_name : '';
$phone    = $logged ? (string) get_user_meta($user->ID, 'tawfeer_phone', true) : '';
$address  = $logged ? (string) get_user_meta($user->ID, 'tawfeer_address', true) : '';
?>

<section class="tf-checkout">
    <div class="tf-container tf-checkout__grid">
        <div class="tf-checkout__form-wrap">
            <h1>إتمام الطلب</h1>
            <div class="tf-alert"><?php echo esc_html($settings['shipping_note']); ?></div>

            <div class="tf-geo-badges">
                <span>الدولة: <?php echo esc_html($settings['country']); ?></span>
                <span>المحافظة: <?php echo esc_html($settings['governorate']); ?></span>
                <span>القرية: <?php echo esc_html($settings['village']); ?></span>
            </div>

            <form id="tf-checkout-form" class="tf-form" novalidate>
                <div class="tf-form__row">
                    <label>الاسم الأول
                        <input type="text" name="first_name" value="<?php echo esc_attr($first); ?>" required>
                    </label>
                    <label>الاسم الأخير
                        <input type="text" name="last_name" value="<?php echo esc_attr($last); ?>" required>
                    </label>
                </div>
                <label>رقم التليفون
                    <input type="tel" name="phone" value="<?php echo esc_attr($phone); ?>" placeholder="01xxxxxxxxx" required>
                </label>
                <label>تفاصيل العنوان بالكامل
                    <textarea name="address" rows="3" placeholder="الشارع، رقم المنزل، علامة مميزة" required><?php echo esc_textarea($address); ?></textarea>
                </label>
                <p class="tf-muted">الدفع عند الاستلام (COD) — رسوم التوصيل <?php echo esc_html(tawfeer_money($settings['shipping_fee'])); ?></p>
                <button type="submit" class="tf-btn tf-btn--primary tf-btn--block" id="tf-place-order">تأكيد الطلب</button>
                <p class="tf-form__msg" id="tf-checkout-msg" hidden></p>
            </form>
        </div>

        <aside class="tf-checkout__summary">
            <h2>ملخص الطلب</h2>
            <div id="tf-checkout-items"></div>
            <div class="tf-summary-row"><span>المجموع</span><strong id="tf-co-subtotal">0 ج.م</strong></div>
            <div class="tf-summary-row"><span>التوصيل</span><strong id="tf-co-shipping">0 ج.م</strong></div>
            <div class="tf-summary-row tf-summary-row--total"><span>الإجمالي</span><strong id="tf-co-total">0 ج.م</strong></div>
        </aside>
    </div>
</section>

<?php get_footer(); ?>
