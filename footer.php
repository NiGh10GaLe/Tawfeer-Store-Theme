<?php
/**
 * Footer template.
 *
 * @package Tawfeer
 */
if (!defined('ABSPATH')) {
    exit;
}
$settings = tawfeer_get_settings();
$phone    = isset($settings['phone']) ? $settings['phone'] : '';
$whatsapp = isset($settings['whatsapp']) ? $settings['whatsapp'] : $phone;
$wa_digits = preg_replace('/\D+/', '', (string) $whatsapp);
if (strpos($wa_digits, '0') === 0) {
    $wa_digits = '2' . $wa_digits;
}

$parents = get_terms(array(
    'taxonomy'   => 'product_cat',
    'hide_empty' => false,
    'parent'     => 0,
));
if (is_wp_error($parents)) {
    $parents = array();
} else {
    usort($parents, function ($a, $b) {
        return (int) get_term_meta($a->term_id, '_tawfeer_cat_order', true) <=> (int) get_term_meta($b->term_id, '_tawfeer_cat_order', true);
    });
}
?>
</main>

<div class="tf-search-modal" id="tf-search-modal" aria-hidden="true">
    <div class="tf-search-modal__overlay" data-close-search></div>
    <div class="tf-search-modal__panel" role="dialog" aria-modal="true" aria-label="بحث">
        <div class="tf-search-modal__head">
            <h2>
                <?php tawfeer_the_icon('search', array('size' => 20)); ?>
                <span>بحث</span>
            </h2>
            <button type="button" class="tf-search-modal__close" data-close-search aria-label="إغلاق">
                <?php tawfeer_the_icon('x', array('size' => 20)); ?>
            </button>
        </div>
        <div class="tf-search tf-search--modal" id="tf-search-modal-field">
            <span class="tf-search__icon" aria-hidden="true"><?php tawfeer_the_icon('search', array('size' => 18)); ?></span>
            <input type="search" id="tf-search-input-modal" class="tf-search__input" placeholder="ابحث عن منتج..." autocomplete="off" aria-label="بحث">
            <div class="tf-search__results" id="tf-search-results-modal" hidden></div>
        </div>
    </div>
</div>

<aside class="tf-drawer" id="tf-cart-drawer" aria-hidden="true">
    <div class="tf-drawer__overlay" data-close-cart></div>
    <div class="tf-drawer__panel" role="dialog" aria-label="سلة المشتريات">
        <div class="tf-drawer__head">
            <h2>
                <?php tawfeer_the_icon('shopping-basket', array('size' => 20)); ?>
                <span>سلتك</span>
            </h2>
            <button type="button" class="tf-drawer__close" data-close-cart aria-label="إغلاق">
                <?php tawfeer_the_icon('x', array('size' => 20)); ?>
            </button>
        </div>
        <div class="tf-drawer__body" id="tf-cart-items">
            <div class="tf-empty">
                <?php tawfeer_the_icon('shopping-basket', array('class' => 'tf-empty__icon', 'size' => 36)); ?>
                <p class="tf-muted">السلة فارغة</p>
            </div>
        </div>
        <div class="tf-drawer__foot" id="tf-cart-summary">
            <div class="tf-summary-row"><span>المجموع</span><strong id="tf-cart-subtotal">0 ج.م</strong></div>
            <div class="tf-summary-row">
                <span class="tf-inline-icon"><?php tawfeer_the_icon('truck', array('size' => 16)); ?> التوصيل</span>
                <strong id="tf-cart-shipping">0 ج.م</strong>
            </div>
            <div class="tf-summary-row tf-summary-row--total"><span>الإجمالي</span><strong id="tf-cart-total">0 ج.م</strong></div>
            <a class="tf-btn tf-btn--primary tf-btn--block" id="tf-checkout-btn" href="<?php echo esc_url(tawfeer_get_page_url('checkout')); ?>">
                <?php tawfeer_the_icon('check-circle', array('size' => 18)); ?>
                <span>إتمام الطلب</span>
            </a>
        </div>
    </div>
</aside>

<div class="tf-mobile-cart" id="tf-mobile-cart" hidden>
    <div class="tf-mobile-cart__info">
        <strong id="tf-mobile-count">0 أصناف</strong>
        <span id="tf-mobile-total">0 ج.م</span>
    </div>
    <button type="button" class="tf-btn tf-btn--accent" id="tf-mobile-open-cart">
        <?php tawfeer_the_icon('shopping-basket', array('size' => 18)); ?>
        <span>عرض السلة</span>
    </button>
</div>

<footer class="tf-footer">
    <div class="tf-container">
        <div class="tf-footer__top">
            <div class="tf-footer__brand">
                <a class="tf-footer__logo" href="<?php echo esc_url(home_url('/')); ?>">
                    <?php
                    echo tawfeer_logo_image(array( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                        'alt'    => 'توفير',
                        'sizes'  => '48px',
                        'width'  => 48,
                        'height' => 48,
                    ));
                    ?>
                    <span>
                        <strong>توفير</strong>
                        <small>اطلب أوردرك يوصلك لباب البيت</small>
                    </span>
                </a>
                <p class="tf-footer__lead">مواد غذائية ومنظفات وورقيات بتوصيل سريع داخل البرامون.</p>
                <div class="tf-footer__actions">
                    <?php if ($phone) : ?>
                        <a class="tf-footer__call" href="tel:<?php echo esc_attr($phone); ?>">
                            <?php tawfeer_the_icon('phone', array('size' => 16)); ?>
                            <span><?php echo esc_html($phone); ?></span>
                        </a>
                    <?php endif; ?>
                    <?php if ($wa_digits) : ?>
                        <a class="tf-footer__wa" href="https://wa.me/<?php echo esc_attr($wa_digits); ?>" target="_blank" rel="noopener">
                            <?php tawfeer_the_icon('message-circle', array('size' => 16)); ?>
                            <span>واتساب</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <nav class="tf-footer__col" aria-label="أقسام المتجر">
                <h3>
                    <?php tawfeer_the_icon('layout-grid', array('size' => 16)); ?>
                    <span>الأقسام</span>
                </h3>
                <ul>
                    <?php if (!empty($parents)) : ?>
                        <?php foreach ($parents as $parent) : ?>
                            <li><a href="<?php echo esc_url(get_term_link($parent)); ?>"><?php echo esc_html($parent->name); ?></a></li>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <li><a href="<?php echo esc_url(home_url('/')); ?>">كل المنتجات</a></li>
                    <?php endif; ?>
                </ul>
            </nav>

            <nav class="tf-footer__col" aria-label="روابط سريعة">
                <h3>
                    <?php tawfeer_the_icon('user', array('size' => 16)); ?>
                    <span>حسابك</span>
                </h3>
                <ul>
                    <?php if (is_user_logged_in()) : ?>
                        <li>
                            <a href="<?php echo esc_url(tawfeer_get_page_url('my-orders')); ?>">
                                <?php tawfeer_the_icon('package', array('size' => 14)); ?>
                                <span>طلباتي</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo esc_url(tawfeer_get_page_url('account')); ?>">
                                <?php tawfeer_the_icon('user-cog', array('size' => 14)); ?>
                                <span>تعديل حسابي</span>
                            </a>
                        </li>
                    <?php else : ?>
                        <li>
                            <a href="<?php echo esc_url(tawfeer_get_page_url('login')); ?>">
                                <?php tawfeer_the_icon('log-in', array('size' => 14)); ?>
                                <span>تسجيل الدخول</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo esc_url(tawfeer_get_page_url('register')); ?>">
                                <?php tawfeer_the_icon('user-plus', array('size' => 14)); ?>
                                <span>إنشاء حساب</span>
                            </a>
                        </li>
                    <?php endif; ?>
                    <li>
                        <a href="<?php echo esc_url(tawfeer_get_page_url('checkout')); ?>">
                            <?php tawfeer_the_icon('check-circle', array('size' => 14)); ?>
                            <span>إتمام الطلب</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo esc_url(home_url('/')); ?>">
                            <?php tawfeer_the_icon('store', array('size' => 14)); ?>
                            <span>تسوق الآن</span>
                        </a>
                    </li>
                </ul>
            </nav>

            <div class="tf-footer__col">
                <h3>
                    <?php tawfeer_the_icon('truck', array('size' => 16)); ?>
                    <span>التوصيل</span>
                </h3>
                <ul class="tf-footer__meta">
                    <li class="tf-inline-icon">
                        <?php tawfeer_the_icon('map-pin', array('size' => 14)); ?>
                        <span><?php echo esc_html($settings['village'] . '، ' . $settings['governorate']); ?></span>
                    </li>
                    <li class="tf-inline-icon">
                        <?php tawfeer_the_icon('banknote', array('size' => 14)); ?>
                        <span>رسوم التوصيل <?php echo esc_html(tawfeer_money((float) $settings['shipping_fee'])); ?></span>
                    </li>
                    <li class="tf-inline-icon">
                        <?php tawfeer_the_icon('coins', array('size' => 14)); ?>
                        <span>الدفع عند الاستلام</span>
                    </li>
                </ul>
            </div>
        </div>

        <div class="tf-footer__bottom">
            <?php
            $copyright = isset($settings['copyright_text']) ? (string) $settings['copyright_text'] : '© {year} توفير';
            $copyright = str_replace('{year}', gmdate('Y'), $copyright);
            ?>
            <p><?php echo esc_html($copyright); ?></p>
            <p class="tf-footer__credit">
                برمجة وتصميم شركة
                <a class="tf-text-link" href="https://brmgina.com" target="_blank" rel="noopener noreferrer">برمجينا</a>
            </p>
        </div>
    </div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
