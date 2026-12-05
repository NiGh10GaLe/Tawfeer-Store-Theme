<?php
/**
 * Front page — categories + product grid.
 *
 * @package Tawfeer
 */
get_header();

$settings = tawfeer_get_settings();
get_template_part('template-parts/category-strip');
?>

<section class="tf-hero-note">
    <div class="tf-container">
        <div class="tf-alert">
            <?php tawfeer_the_icon('truck', array('size' => 18)); ?>
            <span><?php echo esc_html($settings['shipping_note']); ?></span>
        </div>
    </div>
</section>

<section class="tf-products">
    <div class="tf-container">
        <div class="tf-section-head">
            <h1>منتجاتنا</h1>
            <p>اختر اللي محتاجه واضغط + أضف — الأوردر يوصلك لباب البيت</p>
        </div>
        <div class="tf-grid">
            <?php
            $q = new WP_Query(array(
                'post_type'      => 'tawfeer_product',
                'post_status'    => 'publish',
                'posts_per_page' => 48,
                'orderby'        => 'date',
                'order'          => 'DESC',
            ));
            if ($q->have_posts()) :
                while ($q->have_posts()) :
                    $q->the_post();
                    get_template_part('template-parts/product-card');
                endwhile;
                wp_reset_postdata();
            else :
                echo '<div class="tf-empty tf-empty--page"><i data-lucide="package-open" class="tf-icon tf-empty__icon" width="40" height="40" aria-hidden="true"></i><p class="tf-muted">جاري تجهيز المنتجات قريباً.</p></div>';
            endif;
            ?>
        </div>
    </div>
</section>

<?php get_footer(); ?>
