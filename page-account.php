<?php
/**
 * Template Name: تعديل حسابي
 *
 * @package Tawfeer
 */
get_header();

if (!is_user_logged_in()) {
    wp_safe_redirect(tawfeer_get_page_url('login'));
    exit;
}

$user    = wp_get_current_user();
$phone   = (string) get_user_meta($user->ID, 'tawfeer_phone', true);
$address = (string) get_user_meta($user->ID, 'tawfeer_address', true);
if ($phone === '') {
    $phone = $user->user_login;
}
?>

<section class="tf-auth">
    <div class="tf-container tf-auth__wrap">
        <div class="tf-auth__card">
            <div class="tf-orders__header" style="margin-bottom:14px;">
                <h1 class="tf-page-title" style="margin:0;">
                    <?php tawfeer_the_icon('user-cog', array('size' => 26)); ?>
                    <span>تعديل حسابي</span>
                </h1>
                <a class="tf-btn tf-btn--ghost" href="<?php echo esc_url(tawfeer_get_page_url('my-orders')); ?>">
                    <?php tawfeer_the_icon('package', array('size' => 16)); ?>
                    <span>طلباتي</span>
                </a>
            </div>
            <p class="tf-muted">عدّل بياناتك وكلمة المرور من هنا.</p>

            <form id="tf-account-form" class="tf-form" novalidate>
                <div class="tf-form__row">
                    <label>
                        <span class="tf-inline-icon"><?php tawfeer_the_icon('user', array('size' => 14)); ?> الاسم الأول</span>
                        <input type="text" name="first_name" value="<?php echo esc_attr($user->first_name); ?>" required>
                    </label>
                    <label>
                        <span class="tf-inline-icon"><?php tawfeer_the_icon('user', array('size' => 14)); ?> الاسم الأخير</span>
                        <input type="text" name="last_name" value="<?php echo esc_attr($user->last_name); ?>" required>
                    </label>
                </div>
                <label class="tf-field tf-field--phone">
                    <span class="tf-inline-icon"><?php tawfeer_the_icon('phone', array('size' => 14)); ?> رقم الموبايل</span>
                    <div class="tf-field__control">
                        <span class="tf-field__status" data-phone-status hidden aria-hidden="true"></span>
                        <input type="tel" name="phone" class="tf-phone-input" value="<?php echo esc_attr($phone); ?>" placeholder="01xxxxxxxxx" inputmode="numeric" maxlength="11" autocomplete="tel" required>
                    </div>
                    <span class="tf-field__hint" data-phone-hint hidden></span>
                </label>
                <label>
                    <span class="tf-inline-icon"><?php tawfeer_the_icon('home', array('size' => 14)); ?> تفاصيل العنوان</span>
                    <textarea name="address" rows="3" placeholder="الشارع، رقم المنزل، علامة مميزة" required><?php echo esc_textarea($address); ?></textarea>
                </label>

                <div class="tf-account__pass">
                    <h2>تغيير كلمة المرور</h2>
                    <p class="tf-muted">اختياري — املأه فقط لو عايز تغيّر كلمة المرور.</p>
                    <label>
                        <span class="tf-inline-icon"><?php tawfeer_the_icon('lock', array('size' => 14)); ?> كلمة المرور الحالية</span>
                        <input type="password" name="current_password" autocomplete="current-password">
                    </label>
                    <div class="tf-form__row">
                        <label>
                            <span class="tf-inline-icon"><?php tawfeer_the_icon('lock', array('size' => 14)); ?> كلمة المرور الجديدة</span>
                            <input type="password" name="password" autocomplete="new-password" minlength="6">
                        </label>
                        <label>
                            <span class="tf-inline-icon"><?php tawfeer_the_icon('lock', array('size' => 14)); ?> تأكيد كلمة المرور</span>
                            <input type="password" name="password_confirm" autocomplete="new-password" minlength="6">
                        </label>
                    </div>
                </div>

                <button type="submit" class="tf-btn tf-btn--primary tf-btn--block" id="tf-account-submit">
                    <?php tawfeer_the_icon('save', array('size' => 18)); ?>
                    <span>حفظ التعديلات</span>
                </button>
                <p class="tf-form__msg" id="tf-account-msg" hidden></p>
            </form>
        </div>
    </div>
</section>

<?php get_footer(); ?>
