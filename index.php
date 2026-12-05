<?php
/**
 * Fallback index.
 *
 * @package Tawfeer
 */
get_header();
?>
<section class="tf-products">
    <div class="tf-container">
        <div class="tf-grid">
            <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
                <article class="tf-card">
                    <div class="tf-card__body">
                        <h2 class="tf-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                        <div class="tf-content"><?php the_excerpt(); ?></div>
                    </div>
                </article>
            <?php endwhile; else : ?>
                <p class="tf-muted">لا يوجد محتوى.</p>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php get_footer(); ?>
