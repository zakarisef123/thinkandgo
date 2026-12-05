<?php get_header(); ?>
<main id="main">
<?php if (tg_is_theme_page()) :
	while (have_posts()) : the_post(); the_content(); endwhile;
else : ?>
<section class="section tg-page"><div class="container">
<?php while (have_posts()) : the_post(); ?>
	<h1><?php the_title(); ?></h1>
	<div class="tg-page__content"><?php the_content(); ?></div>
<?php endwhile; ?>
</div></section>
<?php endif; ?>
</main>
<?php get_footer(); ?>
