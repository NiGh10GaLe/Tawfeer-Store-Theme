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
        <div class="tf-tabs" role="tablist">
            <a class="tf-tab <?php echo !$active_parent ? 'is-active' : ''; ?>" href="<?php echo esc_url(home_url('/')); ?>">الكل</a>
            <?php foreach ($parents as $parent) : ?>
                <a class="tf-tab <?php echo $active_parent === (int) $parent->term_id ? 'is-active' : ''; ?>" href="<?php echo esc_url(get_term_link($parent)); ?>">
                    <?php echo esc_html($parent->name); ?>
                </a>
            <?php endforeach; ?>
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
                <div class="tf-cat-slider" data-cat-slider>
                    <button type="button" class="tf-cat-slider__nav" data-cat-prev aria-label="السابق" hidden>
                        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                    <div class="tf-cat-slider__viewport" data-cat-viewport>
                        <div class="tf-cat-strip" data-cat-track>
                            <?php foreach ($children as $child) : ?>
                                <a class="tf-cat-chip <?php echo ($current && (int) $current->term_id === (int) $child->term_id) ? 'is-active' : ''; ?>" href="<?php echo esc_url(get_term_link($child)); ?>">
                                    <img src="<?php echo esc_url(tawfeer_get_cat_thumb($child->term_id)); ?>" alt="" width="64" height="64" loading="lazy">
                                    <span><?php echo esc_html($child->name); ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <button type="button" class="tf-cat-slider__nav" data-cat-next aria-label="التالي" hidden>
                        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                </div>
            <?php endif;
        endif; ?>
    </div>
</section>
