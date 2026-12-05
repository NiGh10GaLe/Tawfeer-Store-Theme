<?php
/**
 * Template Name: تسجيل الدخول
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
                <?php tawfeer_the_icon('log-in', array('size' => 26)); ?>
                <span>تسجيل الدخول</span>
            </h1>
            <p class="tf-muted">ادخل برقم الموبايل وكلمة المرور عشان تشوف طلباتك.</p>

            <form id="tf-login-form" class="tf-form" novalidate>
                <label class="tf-field tf-field--phone">
                    <span class="tf-inline-icon"><?php tawfeer_the_icon('phone', array('size' => 14)); ?> رقم الموبايل</span>
                    <div class="tf-field__control">
                        <span class="tf-field__status" data-phone-status hidden aria-hidden="true"></span>
                        <input type="tel" name="phone" class="tf-phone-input" placeholder="01xxxxxxxxx" inputmode="numeric" maxlength="11" autocomplete="tel" required aria-describedby="tf-login-phone-hint">
                    </div>
                    <span class="tf-field__hint" id="tf-login-phone-hint" data-phone-hint hidden></span>
                </label>
                <label>
                    <span class="tf-inline-icon"><?php tawfeer_the_icon('lock', array('size' => 14)); ?> كلمة المرور</span>
                    <input type="password" name="password" required autocomplete="current-password">
                </label>
                <button type="submit" class="tf-btn tf-btn--primary tf-btn--block" id="tf-login-submit">
                    <?php tawfeer_the_icon('log-in', array('size' => 18)); ?>
                    <span>دخول</span>
                </button>
                <p class="tf-form__msg" id="tf-login-msg" hidden></p>
            </form>

            <p class="tf-auth__switch">
                مش عندك حساب؟
                <a class="tf-text-link" href="<?php echo esc_url(tawfeer_get_page_url('register')); ?>">إنشاء حساب</a>
            </p>
        </div>
    </div>
</section>

<?php get_footer(); ?>
