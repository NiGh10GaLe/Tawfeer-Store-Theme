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
        <aside class="tf-checkout__summary">
            <h2 class="tf-inline-icon"><?php tawfeer_the_icon('receipt', array('size' => 18)); ?> <span>ملخص الطلب</span></h2>
            <div id="tf-checkout-items"></div>
            <div class="tf-summary-row"><span>المجموع</span><strong id="tf-co-subtotal">0 ج.م</strong></div>
            <div class="tf-summary-row"><span>التوصيل</span><strong id="tf-co-shipping">0 ج.م</strong></div>
            <div class="tf-summary-row tf-summary-row--total"><span>الإجمالي</span><strong id="tf-co-total">0 ج.م</strong></div>
            <div class="tf-checkout__actions">
                <button type="button" class="tf-btn tf-btn--accent" id="tf-edit-order" data-open-cart>
                    <?php tawfeer_the_icon('shopping-basket', array('size' => 15)); ?>
                    <span>تعديل الطلب</span>
                </button>
                <a class="tf-btn tf-btn--ghost" href="<?php echo esc_url(home_url('/')); ?>">
                    <?php tawfeer_the_icon('store', array('size' => 15)); ?>
                    <span>إكمال التسوق</span>
                </a>
            </div>
        </aside>

        <div class="tf-checkout__form-wrap">
            <h1 class="tf-page-title">
                <?php tawfeer_the_icon('check-circle', array('size' => 26)); ?>
                <span>إتمام الطلب</span>
            </h1>
            <div class="tf-alert">
                <?php tawfeer_the_icon('truck', array('size' => 18)); ?>
                <span><?php echo esc_html($settings['shipping_note']); ?></span>
            </div>

            <div class="tf-geo-badges">
                <span class="tf-inline-icon"><?php tawfeer_the_icon('globe', array('size' => 14)); ?> الدولة: <?php echo esc_html($settings['country']); ?></span>
                <span class="tf-inline-icon"><?php tawfeer_the_icon('map', array('size' => 14)); ?> المحافظة: <?php echo esc_html($settings['governorate']); ?></span>
                <span class="tf-inline-icon"><?php tawfeer_the_icon('map-pin', array('size' => 14)); ?> القرية: <?php echo esc_html($settings['village']); ?></span>
            </div>

            <form id="tf-checkout-form" class="tf-form" novalidate>
                <div class="tf-form__row">
                    <label><span class="tf-inline-icon"><?php tawfeer_the_icon('user', array('size' => 14)); ?> الاسم الأول</span>
                        <input type="text" name="first_name" value="<?php echo esc_attr($first); ?>" required>
                    </label>
                    <label><span class="tf-inline-icon"><?php tawfeer_the_icon('user', array('size' => 14)); ?> الاسم الأخير</span>
                        <input type="text" name="last_name" value="<?php echo esc_attr($last); ?>" required>
                    </label>
                </div>
                <label class="tf-field tf-field--phone">
                    <span class="tf-inline-icon"><?php tawfeer_the_icon('phone', array('size' => 14)); ?> رقم التليفون</span>
                    <div class="tf-field__control">
                        <span class="tf-field__status" id="tf-phone-status" hidden aria-hidden="true"></span>
                        <input
                            type="tel"
                            name="phone"
                            id="tf-checkout-phone"
                            value="<?php echo esc_attr($phone); ?>"
                            placeholder="01xxxxxxxxx"
                            inputmode="numeric"
                            autocomplete="tel"
                            maxlength="11"
                            required
                            aria-describedby="tf-phone-hint"
                        >
                    </div>
                    <span class="tf-field__hint" id="tf-phone-hint" hidden></span>
                </label>
                <label><span class="tf-inline-icon"><?php tawfeer_the_icon('home', array('size' => 14)); ?> تفاصيل العنوان بالكامل</span>
                    <textarea name="address" rows="3" placeholder="الشارع، رقم المنزل، علامة مميزة" required><?php echo esc_textarea($address); ?></textarea>
                </label>
                <?php if (!$logged) : ?>
                    <div class="tf-form__row">
                        <label>
                            <span class="tf-inline-icon"><?php tawfeer_the_icon('lock', array('size' => 14)); ?> كلمة المرور</span>
                            <input type="password" name="password" required autocomplete="new-password" minlength="6">
                        </label>
                        <label>
                            <span class="tf-inline-icon"><?php tawfeer_the_icon('lock', array('size' => 14)); ?> تأكيد كلمة المرور</span>
                            <input type="password" name="password_confirm" required autocomplete="new-password" minlength="6">
                        </label>
                    </div>
                    <p class="tf-muted">هيتسجل حسابك برقم الموبايل عشان تتابع طلباتك بعد كده.
                        <a class="tf-text-link" href="<?php echo esc_url(tawfeer_get_page_url('login')); ?>">عندك حساب؟ سجّل دخول</a>
                    </p>
                <?php endif; ?>
                <p class="tf-muted tf-inline-icon">
                    <?php tawfeer_the_icon('coins', array('size' => 16)); ?>
                    <span>الدفع عند الاستلام (COD) — رسوم التوصيل <?php echo esc_html(tawfeer_money($settings['shipping_fee'])); ?></span>
                </p>
                <button type="submit" class="tf-btn tf-btn--primary tf-btn--block" id="tf-place-order">
                    <?php tawfeer_the_icon('send', array('size' => 18)); ?>
                    <span>تأكيد الطلب</span>
                </button>
                <p class="tf-form__msg" id="tf-checkout-msg" hidden></p>
            </form>
        </div>
    </div>
</section>

<?php get_footer(); ?>
