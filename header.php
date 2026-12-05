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
        <a class="tf-logo" href="<?php echo esc_url(home_url('/')); ?>" aria-label="توفير">
            <?php
            echo tawfeer_logo_image(array( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                'alt'    => 'توفير — Tawfeer',
                'sizes'  => '52px',
                'width'  => 52,
                'height' => 52,
            ));
            ?>
            <span class="tf-logo__text">
                <strong>توفير</strong>
                <small>اطلب أوردرك يوصلك لباب البيت</small>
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
            <a class="tf-icon-btn" href="<?php echo esc_url(tawfeer_get_page_url('my-orders')); ?>" aria-label="طلباتي">
                <?php tawfeer_the_icon('package', array('size' => 18)); ?>
                <span>طلباتي</span>
            </a>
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
