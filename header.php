<?php
/**
 * Header template.
 *
 * @package Tawfeer
 */
if (!defined('ABSPATH')) {
    exit;
}
$settings = tawfeer_get_settings();
$phone    = $settings['phone'];
$site_name = get_bloginfo('name', 'display');
$site_tag  = get_bloginfo('description', 'display');
if ($site_tag === '') {
    $site_tag = 'اطلب أوردرك يوصلك لباب البيت';
}
?><!DOCTYPE html>
<html <?php language_attributes(); ?> dir="rtl">
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="<?php echo esc_url(TAWFEER_URI . '/assets/images/favicon.webp'); ?>" type="image/webp">
    <link rel="preload" href="<?php echo esc_url(TAWFEER_URI . '/assets/fonts/blabeloo.woff2'); ?>" as="font" type="font/woff2" crossorigin>
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<?php
$topbar_text = trim((string) $settings['shipping_note']);
if (!empty($settings['topbar_enabled']) && $topbar_text !== '') :
    $topbar_key = substr(md5($topbar_text), 0, 12);
    ?>
    <script nowprocket>try{if(localStorage.getItem('tf-topbar-closed')===<?php echo wp_json_encode($topbar_key); ?>)document.documentElement.classList.add('tf-topbar-off');}catch(e){}</script>
    <div class="tf-topbar" data-tf-topbar data-key="<?php echo esc_attr($topbar_key); ?>" role="region" aria-label="تنبيه المتجر" style="--tf-topbar-duration: <?php echo esc_attr((string) max(18, min(90, (int) round(mb_strlen($topbar_text) * 0.45)))); ?>s;">
        <div class="tf-topbar__viewport">
            <div class="tf-topbar__track">
                <?php for ($group = 0; $group < 2; $group++) : ?>
                    <div class="tf-topbar__group" <?php echo $group ? 'aria-hidden="true"' : ''; ?>>
                        <?php for ($i = 0; $i < 4; $i++) : ?>
                            <span class="tf-topbar__item" <?php echo ($group || $i) ? 'aria-hidden="true"' : ''; ?>>
                                <?php tawfeer_the_icon('truck', array('size' => 16)); ?>
                                <span><?php echo esc_html($topbar_text); ?></span>
                            </span>
                        <?php endfor; ?>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
        <button type="button" class="tf-topbar__close" data-tf-topbar-close aria-label="إغلاق التنبيه">
            <?php tawfeer_the_icon('x', array('size' => 16)); ?>
        </button>
    </div>
<?php endif; ?>

<header class="tf-header" id="tf-header">
    <div class="tf-container tf-header__inner">
        <a class="tf-logo" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr($site_name); ?>">
            <?php
            echo tawfeer_logo_image(array( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                'alt'    => $site_name,
                'sizes'  => '52px',
                'width'  => 52,
                'height' => 52,
            ));
            ?>
            <span class="tf-logo__text">
                <strong><?php
                $site_words = preg_split('/\s+/u', trim($site_name), 2);
                if (is_array($site_words) && count($site_words) === 2) {
                    echo '<span class="tf-logo__word tf-logo__word--first">' . esc_html($site_words[0]) . '</span> ';
                    echo '<span class="tf-logo__word tf-logo__word--second">' . esc_html($site_words[1]) . '</span>';
                } else {
                    echo esc_html($site_name);
                }
                ?></strong>
                <small><?php echo esc_html($site_tag); ?></small>
            </span>
        </a>

        <div class="tf-search tf-search--desktop" id="tf-search">
            <div class="tf-search__field">
                <span class="tf-search__icon" aria-hidden="true"><?php tawfeer_the_icon('search', array('size' => 18)); ?></span>
                <input type="search" id="tf-search-input" class="tf-search__input" placeholder="ابحث عن منتج..." autocomplete="off" aria-label="بحث">
            </div>
            <div class="tf-search__results" id="tf-search-results" hidden></div>
        </div>

        <div class="tf-header__actions">
            <button type="button" class="tf-icon-btn tf-search-toggle" id="tf-search-toggle" aria-label="بحث" aria-expanded="false" aria-controls="tf-search-modal">
                <?php tawfeer_the_icon('search', array('size' => 18)); ?>
                <span>بحث</span>
            </button>
            <div class="tf-account-menu" id="tf-account-menu">
                <button type="button" class="tf-icon-btn tf-account-menu__toggle" id="tf-account-toggle" aria-label="حسابي" aria-expanded="false" aria-controls="tf-account-dropdown" aria-haspopup="true">
                    <?php tawfeer_the_icon('user', array('size' => 18)); ?>
                    <span>حسابي</span>
                    <?php tawfeer_the_icon('chevron-down', array('size' => 14, 'class' => 'tf-account-menu__caret')); ?>
                </button>
                <div class="tf-account-menu__dropdown" id="tf-account-dropdown" hidden>
                    <?php if (is_user_logged_in()) : ?>
                        <a href="<?php echo esc_url(tawfeer_get_page_url('account')); ?>">
                            <?php tawfeer_the_icon('user-cog', array('size' => 16)); ?>
                            <span>تعديل حسابي</span>
                        </a>
                        <a href="<?php echo esc_url(tawfeer_get_page_url('my-orders')); ?>">
                            <?php tawfeer_the_icon('package', array('size' => 16)); ?>
                            <span>طلباتي</span>
                        </a>
                        <button type="button" data-logout>
                            <?php tawfeer_the_icon('log-out', array('size' => 16)); ?>
                            <span>تسجيل الخروج</span>
                        </button>
                    <?php else : ?>
                        <a href="<?php echo esc_url(tawfeer_get_page_url('register')); ?>">
                            <?php tawfeer_the_icon('user-plus', array('size' => 16)); ?>
                            <span>التسجيل</span>
                        </a>
                        <a href="<?php echo esc_url(tawfeer_get_page_url('login')); ?>">
                            <?php tawfeer_the_icon('log-in', array('size' => 16)); ?>
                            <span>تسجيل الدخول</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <a class="tf-icon-btn tf-icon-btn--phone" href="tel:<?php echo esc_attr($phone); ?>" aria-label="اتصل: <?php echo esc_attr($phone); ?>">
                <?php tawfeer_the_icon('phone', array('size' => 18)); ?>
                <span><?php echo esc_html($phone); ?></span>
            </a>
            <button type="button" class="tf-cart-toggle" id="tf-cart-toggle" aria-label="السلة">
                <?php tawfeer_the_icon('shopping-basket', array('size' => 18)); ?>
                <span class="tf-cart-toggle__label">السلة</span>
                <span class="tf-cart-badge" id="tf-cart-badge">0</span>
            </button>
        </div>
    </div>
</header>

<main class="tf-main" id="tf-main">
