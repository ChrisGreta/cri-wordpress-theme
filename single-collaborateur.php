<?php
/**
 * Fiche collaborateur.
 *
 * @package cri-wordpress-theme
 */
get_header();
while ( have_posts() ) :
	the_post();
	$cri_has_photo = has_post_thumbnail();
	?>
	<article <?php post_class( 'wrap page-layout' ); ?>>
		<header class="page-head">
			<p class="eyebrow">Collaborateur</p>
			<h1 class="page-title"><?php the_title(); ?></h1>
		</header>
		<div class="collab-profile<?php echo $cri_has_photo ? '' : ' collab-profile--text-only'; ?>">
			<div class="prose collab-profile__content"><?php the_content(); ?></div>
			<?php if ( $cri_has_photo ) : ?>
				<figure class="collab-profile__media"><?php the_post_thumbnail( 'cri-hero', array( 'loading' => 'eager' ) ); ?></figure>
			<?php endif; ?>
		</div>
	</article>
	<?php
endwhile;
get_footer();
