<?php
/**
 * Minimal quick-add product card.
 *
 * @package Tawfeer
 */
if (!defined('ABSPATH')) {
    exit;
}

$id        = get_the_ID();
$price     = tawfeer_get_product_price($id);
$base      = tawfeer_get_product_base_price($id);
$unit      = get_post_meta($id, '_tawfeer_unit', true);
$in_stock  = tawfeer_product_in_stock($id);
$on_sale = $base > 0 && $price > 0 && $price < $base;
?>
<article class="tf-card <?php echo $in_stock ? '' : 'is-out'; ?>" data-product-id="<?php echo esc_attr($id); ?>">
    <a class="tf-card__media" href="<?php the_permalink(); ?>">
        <?php
        echo tawfeer_product_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            $id,
            'tawfeer_product',
            array(
                'sizes' => '(max-width: 600px) 45vw, 280px',
            )
        );
        ?>
        <?php if ($unit) : ?>
            <span class="tf-card__unit"><?php echo esc_html($unit); ?></span>
        <?php endif; ?>
        <?php if (!$in_stock) : ?>
            <span class="tf-card__badge">غير متوفر</span>
        <?php elseif ($on_sale) : ?>
            <span class="tf-card__badge tf-card__badge--sale">عرض</span>
        <?php endif; ?>
    </a>
    <div class="tf-card__body">
        <h3 class="tf-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
        <div class="tf-card__price">
            <strong><?php echo esc_html(tawfeer_money($price)); ?></strong>
            <?php if ($on_sale) : ?>
                <s><?php echo esc_html(tawfeer_money($base)); ?></s>
            <?php endif; ?>
        </div>
        <?php if ($in_stock) : ?>
            <div class="tf-qty" data-qty-wrap data-product-id="<?php echo esc_attr($id); ?>">
                <button type="button" class="tf-qty__add" data-add>
                    <?php tawfeer_the_icon('plus', array('size' => 16)); ?>
                    <span>أضف</span>
                </button>
                <div class="tf-qty__controls" hidden>
                    <button type="button" data-dec aria-label="تقليل"><?php tawfeer_the_icon('minus', array('size' => 16)); ?></button>
                    <span data-qty>1</span>
                    <button type="button" data-inc aria-label="زيادة"><?php tawfeer_the_icon('plus', array('size' => 16)); ?></button>
                </div>
            </div>
        <?php else : ?>
            <button type="button" class="tf-btn tf-btn--ghost" disabled>غير متوفر</button>
        <?php endif; ?>
    </div>
</article>
