<?php
/**
 * Default page template.
 *
 * @package Tawfeer
 */
get_header();
?>
<section class="tf-page">
    <div class="tf-container">
        <?php while (have_posts()) : the_post(); ?>
            <h1><?php the_title(); ?></h1>
            <div class="tf-content"><?php the_content(); ?></div>
        <?php endwhile; ?>
    </div>
</section>
<?php get_footer(); ?>
