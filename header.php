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
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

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
                <strong><?php echo esc_html($site_name); ?></strong>
                <small><?php echo esc_html($site_tag); ?></small>
            </span>
        </a>

        <div class="tf-search tf-search--desktop" id="tf-search">
            <span class="tf-search__icon" aria-hidden="true"><?php tawfeer_the_icon('search', array('size' => 18)); ?></span>
            <input type="search" id="tf-search-input" class="tf-search__input" placeholder="ابحث عن منتج..." autocomplete="off" aria-label="بحث">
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
