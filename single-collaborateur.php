<?php
/**
 * Fiche collaborateur.
 *
 * @package cri-wordpress-theme
 */
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( 'wrap page-layout' ); ?>>
		<header class="page-head">
			<p class="eyebrow">Collaborateur</p>
			<h1 class="page-title"><?php the_title(); ?></h1>
		</header>
		<?php if ( has_post_thumbnail() ) : ?>
			<figure class="page-media"><?php the_post_thumbnail( 'cri-hero' ); ?></figure>
		<?php endif; ?>
		<div class="prose"><?php the_content(); ?></div>
	</article>
	<?php
endwhile;
get_footer();
