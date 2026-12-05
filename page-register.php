<?php
/**
 * Template Name: إنشاء حساب
 *
 * @package Tawfeer
 */
get_header();

if (is_user_logged_in()) {
    wp_safe_redirect(tawfeer_get_page_url('my-orders'));
    exit;
}
?>

<section class="tf-auth">
    <div class="tf-container tf-auth__wrap">
        <div class="tf-auth__card">
            <h1 class="tf-page-title">
                <?php tawfeer_the_icon('user-plus', array('size' => 26)); ?>
                <span>إنشاء حساب</span>
            </h1>
            <p class="tf-muted">التسجيل برقم الموبايل بدون بريد إلكتروني.</p>

            <form id="tf-register-form" class="tf-form" novalidate>
                <div class="tf-form__row">
                    <label>
                        <span class="tf-inline-icon"><?php tawfeer_the_icon('user', array('size' => 14)); ?> الاسم الأول</span>
                        <input type="text" name="first_name" required>
                    </label>
                    <label>
                        <span class="tf-inline-icon"><?php tawfeer_the_icon('user', array('size' => 14)); ?> الاسم الأخير</span>
                        <input type="text" name="last_name" required>
                    </label>
                </div>
                <label class="tf-field tf-field--phone">
                    <span class="tf-inline-icon"><?php tawfeer_the_icon('phone', array('size' => 14)); ?> رقم الموبايل</span>
                    <div class="tf-field__control">
                        <span class="tf-field__status" data-phone-status hidden aria-hidden="true"></span>
                        <input type="tel" name="phone" class="tf-phone-input" placeholder="01xxxxxxxxx" inputmode="numeric" maxlength="11" required>
                    </div>
                    <span class="tf-field__hint" data-phone-hint hidden></span>
                </label>
                <label>
                    <span class="tf-inline-icon"><?php tawfeer_the_icon('home', array('size' => 14)); ?> تفاصيل العنوان</span>
                    <textarea name="address" rows="3" placeholder="الشارع، رقم المنزل، علامة مميزة" required></textarea>
                </label>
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
                <button type="submit" class="tf-btn tf-btn--primary tf-btn--block" id="tf-register-submit">
                    <?php tawfeer_the_icon('user-plus', array('size' => 18)); ?>
                    <span>إنشاء الحساب</span>
                </button>
                <p class="tf-form__msg" id="tf-register-msg" hidden></p>
            </form>

            <p class="tf-auth__switch">
                عندك حساب؟
                <a class="tf-text-link" href="<?php echo esc_url(tawfeer_get_page_url('login')); ?>">تسجيل الدخول</a>
            </p>
        </div>
    </div>
</section>

<?php get_footer(); ?>
