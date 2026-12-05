<?php
/**
 * Visual category strip.
 *
 * @package Tawfeer
 */
if (!defined('ABSPATH')) {
    exit;
}

$parents = get_terms(array(
    'taxonomy'   => 'product_cat',
    'hide_empty' => false,
    'parent'     => 0,
));

if (is_wp_error($parents) || empty($parents)) {
    return;
}

usort($parents, function ($a, $b) {
    $oa = (int) get_term_meta($a->term_id, '_tawfeer_cat_order', true);
    $ob = (int) get_term_meta($b->term_id, '_tawfeer_cat_order', true);
    return $oa <=> $ob;
});

$active_parent = 0;
$current       = is_tax('product_cat') ? get_queried_object() : null;
if ($current instanceof WP_Term) {
    $active_parent = $current->parent ? (int) $current->parent : (int) $current->term_id;
}
?>
<section class="tf-cats">
    <div class="tf-container">
        <div class="tf-tabs-slider" data-tf-slider>
            <button type="button" class="tf-tabs-slider__nav" data-tf-prev aria-label="السابق" hidden>
                <?php tawfeer_the_icon('chevron-right', array('size' => 18)); ?>
            </button>
            <div class="tf-tabs-slider__viewport" data-tf-viewport>
                <div class="tf-tabs" data-tf-track role="tablist">
                    <a class="tf-tab <?php echo !$active_parent ? 'is-active' : ''; ?>" href="<?php echo esc_url(home_url('/')); ?>">
                        <span class="tf-tab__icon" aria-hidden="true">
                            <?php tawfeer_the_icon('layout-grid', array('size' => 16)); ?>
                        </span>
                        <span class="tf-tab__label">الكل</span>
                    </a>
                    <?php foreach ($parents as $parent) : ?>
                        <a class="tf-tab <?php echo $active_parent === (int) $parent->term_id ? 'is-active' : ''; ?>" href="<?php echo esc_url(get_term_link($parent)); ?>">
                            <span class="tf-tab__icon">
                                <?php
                                echo tawfeer_cat_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                    $parent->term_id,
                                    'tawfeer_cat',
                                    array(
                                        'sizes' => '22px',
                                        'alt'   => '',
                                    )
                                );
                                ?>
                            </span>
                            <span class="tf-tab__label"><?php echo esc_html($parent->name); ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <button type="button" class="tf-tabs-slider__nav" data-tf-next aria-label="التالي" hidden>
                <?php tawfeer_the_icon('chevron-left', array('size' => 18)); ?>
            </button>
        </div>

        <?php
        $children_query_parent = $active_parent ?: (isset($parents[0]) ? (int) $parents[0]->term_id : 0);
        if ($children_query_parent) :
            $children = get_terms(array(
                'taxonomy'   => 'product_cat',
                'hide_empty' => false,
                'parent'     => $children_query_parent,
            ));
            if (!is_wp_error($children) && $children) :
                usort($children, function ($a, $b) {
                    return (int) get_term_meta($a->term_id, '_tawfeer_cat_order', true) <=> (int) get_term_meta($b->term_id, '_tawfeer_cat_order', true);
                });
                ?>
                <div class="tf-cat-slider" data-tf-slider>
                    <button type="button" class="tf-cat-slider__nav" data-tf-prev aria-label="السابق" hidden>
                        <?php tawfeer_the_icon('chevron-right', array('size' => 18)); ?>
                    </button>
                    <div class="tf-cat-slider__viewport" data-tf-viewport>
                        <div class="tf-cat-strip" data-tf-track>
                            <?php foreach ($children as $child) : ?>
                                <a class="tf-cat-chip <?php echo ($current && (int) $current->term_id === (int) $child->term_id) ? 'is-active' : ''; ?>" href="<?php echo esc_url(get_term_link($child)); ?>">
                                    <span class="tf-cat-chip__media">
                                        <?php
                                        echo tawfeer_cat_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by wp_get_attachment_image().
                                            $child->term_id,
                                            'tawfeer_cat',
                                            array(
                                                'sizes'   => '56px',
                                                'class'   => '',
                                            )
                                        );
                                        ?>
                                    </span>
                                    <span class="tf-cat-chip__label"><?php echo esc_html($child->name); ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <button type="button" class="tf-cat-slider__nav" data-tf-next aria-label="التالي" hidden>
                        <?php tawfeer_the_icon('chevron-left', array('size' => 18)); ?>
                    </button>
                </div>
            <?php endif;
        endif; ?>
    </div>
</section>
