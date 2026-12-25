<?php
/**
 * Category archive.
 *
 * @package Tawfeer
 */
get_header();

$term     = get_queried_object();
$term_url = get_term_link($term);
$search   = tawfeer_feed_request_search();
get_template_part('template-parts/category-strip');

global $wp_query;
// The main query must stay a non-search query or WordPress would switch to the search template.
$products = $search === ''
    ? $wp_query
    : new WP_Query(tawfeer_product_feed_args((int) $term->term_id, 1, tawfeer_feed_request_sort(), tawfeer_feed_request_seed(), $search));
?>

<section class="tf-hero-note">
    <div class="tf-container">
        <?php tawfeer_the_store_hours_notice(); ?>
        <?php tawfeer_render_feed_search($term, $term_url); ?>
    </div>
</section>

<section class="tf-products">
    <div class="tf-container">
        <div class="tf-section-head tf-section-head--sortable">
            <div class="tf-section-head__text">
                <h1><?php echo esc_html($term->name); ?></h1>
                <?php if (!empty($term->description)) : ?>
                    <p><?php echo esc_html($term->description); ?></p>
                <?php endif; ?>
            </div>
            <?php tawfeer_render_sort_control($products); ?>
        </div>
        <?php
        tawfeer_render_product_feed(
            $products,
            (int) $term->term_id,
            $term_url,
            '<p class="tf-muted">لا توجد منتجات في هذا القسم حالياً.</p>',
            true
        );
        ?>
    </div>
</section>

<?php get_footer(); ?>
