<?php
/**
 * Minimal quick-add product card.
 *
 * @package Tawfeer
 */
if (!defined('ABSPATH')) {
    exit;
}

$id       = get_the_ID();
$price    = tawfeer_get_product_price($id);
$base     = tawfeer_get_product_base_price($id);
$unit     = get_post_meta($id, '_tawfeer_unit', true);
$in_stock = tawfeer_product_in_stock($id);
$on_sale  = $base > 0 && $price > 0 && $price < $base;
$discount = $on_sale ? (int) round((($base - $price) / $base) * 100) : 0;

$desc = trim(wp_strip_all_tags(get_the_excerpt($id)));
if ($desc === '') {
    $desc = trim(wp_strip_all_tags(get_post_field('post_content', $id)));
}
?>
<article class="tf-card <?php echo $in_stock ? '' : 'is-out'; ?>" data-product-id="<?php echo esc_attr($id); ?>">
    <a class="tf-card__media" href="<?php the_permalink(); ?>">
        <span class="tf-card__media-frame">
            <?php
            echo tawfeer_product_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                $id,
                'tawfeer_product',
                array(
                    'sizes' => '(max-width: 600px) 45vw, 280px',
                )
            );
            ?>
        </span>
        <?php if ($unit) : ?>
            <span class="tf-card__unit"><?php echo esc_html($unit); ?></span>
        <?php endif; ?>
        <?php if (!$in_stock) : ?>
            <span class="tf-card__badge">غير متوفر</span>
        <?php elseif ($on_sale && $discount > 0) : ?>
            <span class="tf-card__badge tf-card__badge--sale">خصم <?php echo esc_html((string) $discount); ?>%</span>
        <?php endif; ?>
    </a>
    <div class="tf-card__body">
        <div class="tf-card__copy">
            <h3 class="tf-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
            <?php if ($desc !== '') : ?>
                <p class="tf-card__desc"><?php echo esc_html($desc); ?></p>
            <?php endif; ?>
        </div>
        <div class="tf-card__meta">
            <div class="tf-card__price">
                <strong><?php echo esc_html(tawfeer_money($price)); ?></strong>
                <?php if ($on_sale) : ?>
                    <s><?php echo esc_html(tawfeer_money($base)); ?></s>
                <?php endif; ?>
            </div>
            <?php if ($in_stock) : ?>
                <div class="tf-qty" data-qty-wrap data-product-id="<?php echo esc_attr($id); ?>">
                    <button type="button" class="tf-qty__add" data-add aria-label="أضف للسلة">
                        <?php tawfeer_the_icon('shopping-basket', array('size' => 16)); ?>
                        <span>أضف للسلة</span>
                    </button>
                    <div class="tf-qty__in-cart" hidden>
                        <button type="button" class="tf-qty__remove" data-remove aria-label="حذف من السلة">
                            <?php tawfeer_the_icon('trash-2', array('size' => 16)); ?>
                        </button>
                        <div class="tf-qty__controls">
                            <button type="button" data-dec aria-label="تقليل"><?php tawfeer_the_icon('minus', array('size' => 16)); ?></button>
                            <span data-qty>1</span>
                            <button type="button" data-inc aria-label="زيادة"><?php tawfeer_the_icon('plus', array('size' => 16)); ?></button>
                        </div>
                    </div>
                </div>
            <?php else : ?>
                <button type="button" class="tf-btn tf-btn--ghost tf-card__oos" disabled>غير متوفر</button>
            <?php endif; ?>
        </div>
    </div>
</article>
