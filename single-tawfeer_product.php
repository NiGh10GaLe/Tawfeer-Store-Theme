<?php
/**
 * Single product.
 *
 * @package Tawfeer
 */
get_header();

while (have_posts()) :
    the_post();
    $id       = get_the_ID();
    $price    = tawfeer_get_product_price($id);
    $base     = tawfeer_get_product_base_price($id);
    $unit     = get_post_meta($id, '_tawfeer_unit', true);
    $in_stock = tawfeer_product_in_stock($id);
    $on_sale  = $base > 0 && $price < $base;
    ?>
    <section class="tf-single">
        <div class="tf-container tf-single__grid">
            <div class="tf-single__media">
                <?php
                echo tawfeer_product_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    $id,
                    'large',
                    array(
                        'loading' => 'eager',
                        'sizes'   => '(max-width: 768px) 92vw, 520px',
                    )
                );
                ?>
            </div>
            <div class="tf-single__info">
                <h1><?php the_title(); ?></h1>
                <?php if ($unit) : ?><p class="tf-pill"><?php echo esc_html($unit); ?></p><?php endif; ?>
                <div class="tf-card__price tf-card__price--lg">
                    <strong><?php echo esc_html(tawfeer_money($price)); ?></strong>
                    <?php if ($on_sale) : ?><s><?php echo esc_html(tawfeer_money($base)); ?></s><?php endif; ?>
                </div>
                <div class="tf-content"><?php the_content(); ?></div>
                <?php if ($in_stock) : ?>
                    <div class="tf-qty tf-qty--lg" data-qty-wrap data-product-id="<?php echo esc_attr($id); ?>">
                        <button type="button" class="tf-qty__add tf-btn tf-btn--primary" data-add>
                            <?php tawfeer_the_icon('shopping-basket', array('size' => 18)); ?>
                            <span>أضف للسلة</span>
                        </button>
                        <div class="tf-qty__controls" hidden>
                            <button type="button" data-dec aria-label="تقليل"><?php tawfeer_the_icon('minus', array('size' => 16)); ?></button>
                            <span data-qty>1</span>
                            <button type="button" data-inc aria-label="زيادة"><?php tawfeer_the_icon('plus', array('size' => 16)); ?></button>
                        </div>
                    </div>
                <?php else : ?>
                    <p class="tf-muted tf-inline-icon"><?php tawfeer_the_icon('circle-x', array('size' => 16)); ?> <span>هذا المنتج غير متوفر حالياً.</span></p>
                <?php endif; ?>
            </div>
        </div>
    </section>
<?php endwhile;

get_footer();
