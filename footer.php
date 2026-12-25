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
            <div class="tf-search__field">
                <span class="tf-search__icon" aria-hidden="true"><?php tawfeer_the_icon('search', array('size' => 18)); ?></span>
                <input type="search" id="tf-search-input-modal" class="tf-search__input" placeholder="ابحث عن منتج..." autocomplete="off" aria-label="بحث">
            </div>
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

<?php if ($wa_digits) : ?>
    <a
        class="tf-whatsapp-float"
        href="https://wa.me/<?php echo esc_attr($wa_digits); ?>"
        target="_blank"
        rel="noopener noreferrer"
        aria-label="تواصل عبر واتساب"
    >
        <svg viewBox="0 0 32 32" width="28" height="28" aria-hidden="true" focusable="false">
            <path fill="currentColor" d="M19.11 17.4c-.28-.14-1.64-.81-1.9-.9-.26-.1-.44-.14-.63.14-.18.28-.72.9-.88 1.08-.16.18-.33.2-.6.07-.28-.14-1.17-.43-2.23-1.37-.82-.73-1.38-1.64-1.54-1.92-.16-.28-.02-.43.12-.57.13-.13.28-.33.42-.5.14-.16.18-.28.28-.47.1-.18.05-.35-.02-.5-.07-.14-.63-1.51-.86-2.07-.23-.55-.46-.47-.63-.48h-.54c-.18 0-.48.07-.73.35-.26.28-.96.94-.96 2.3s.98 2.67 1.12 2.85c.14.18 1.93 2.95 4.68 4.14 1.75.75 2.35.82 3.2.69.52-.08 1.64-.67 1.87-1.32.23-.65.23-1.2.16-1.32-.07-.11-.25-.18-.53-.32zM16.02 4C9.95 4 5 8.95 5 15.03c0 1.97.52 3.9 1.5 5.6L5 28l7.53-1.97c1.63.89 3.48 1.36 5.37 1.36h.01c6.07 0 11.02-4.95 11.02-11.02C28.93 8.95 24.08 4 16.02 4zm0 20.1h-.01c-1.7 0-3.37-.45-4.83-1.31l-.35-.2-4.47 1.17 1.2-4.35-.22-.36a9.04 9.04 0 0 1-1.4-4.82c0-5 4.07-9.07 9.08-9.07 2.42 0 4.7.95 6.41 2.66a9.01 9.01 0 0 1 2.66 6.42c0 5-4.07 9.06-9.07 9.06z"/>
        </svg>
        <span class="tf-whatsapp-float__label">واتساب</span>
    </a>
<?php endif; ?>

<footer class="tf-footer">
    <div class="tf-container">
        <div class="tf-footer__top">
            <div class="tf-footer__brand">
                <?php
                $site_name = get_bloginfo('name', 'display');
                $site_tag  = get_bloginfo('description', 'display');
                if ($site_tag === '') {
                    $site_tag = 'اطلب أوردرك يوصلك لباب البيت';
                }
                ?>
                <a class="tf-footer__logo" href="<?php echo esc_url(home_url('/')); ?>">
                    <?php
                    echo tawfeer_logo_image(array( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                        'alt'    => $site_name,
                        'sizes'  => '48px',
                        'width'  => 48,
                        'height' => 48,
                    ));
                    ?>
                    <span>
                        <strong><?php echo esc_html($site_name); ?></strong>
                        <small><?php echo esc_html($site_tag); ?></small>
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
