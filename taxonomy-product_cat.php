<?php
/**
 * Category archive.
 *
 * @package Tawfeer
 */
get_header();

$term = get_queried_object();
get_template_part('template-parts/category-strip');
?>

<section class="tf-products">
    <div class="tf-container">
        <?php tawfeer_the_store_hours_notice(); ?>
        <div class="tf-section-head">
            <h1><?php echo esc_html($term->name); ?></h1>
            <?php if (!empty($term->description)) : ?>
                <p><?php echo esc_html($term->description); ?></p>
            <?php endif; ?>
        </div>
        <div class="tf-grid">
            <?php
            if (have_posts()) :
                while (have_posts()) :
                    the_post();
                    get_template_part('template-parts/product-card');
                endwhile;
            else :
                echo '<p class="tf-muted">لا توجد منتجات في هذا القسم حالياً.</p>';
            endif;
            ?>
        </div>
        <div class="tf-pagination"><?php the_posts_pagination(); ?></div>
    </div>
</section>

<?php get_footer(); ?>
