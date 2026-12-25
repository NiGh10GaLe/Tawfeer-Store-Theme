<?php
/**
 * Front page — categories + product grid.
 *
 * @package Tawfeer
 */
get_header();

get_template_part('template-parts/category-strip');
?>

<section class="tf-hero-note">
    <div class="tf-container">
        <?php tawfeer_the_store_hours_notice(); ?>
        <?php tawfeer_render_feed_search(null, home_url('/')); ?>
    </div>
</section>

<section class="tf-products">
    <div class="tf-container">
        <?php
        $products = new WP_Query(tawfeer_product_feed_args(0, 1, tawfeer_feed_request_sort(), tawfeer_feed_request_seed(), tawfeer_feed_request_search()));
        ?>
        <div class="tf-section-head tf-section-head--sortable">
            <div class="tf-section-head__text">
                <h1>منتجاتنا</h1>
            </div>
            <?php tawfeer_render_sort_control($products); ?>
        </div>
        <?php
        tawfeer_render_product_feed(
            $products,
            0,
            home_url('/'),
            '<div class="tf-empty tf-empty--page"><i data-lucide="package-open" class="tf-icon tf-empty__icon" width="40" height="40" aria-hidden="true"></i><p class="tf-muted">جاري تجهيز المنتجات قريباً.</p></div>'
        );
        ?>
    </div>
</section>

<?php get_footer(); ?>
