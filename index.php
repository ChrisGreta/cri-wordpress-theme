<?php
/**
 * Liste de secours.
 *
 * @package cri-wordpress-theme
 */
get_header();
?>
<div class="wrap page-layout">
	<header class="page-head">
		<h1 class="page-title"><?php echo esc_html( is_home() ? 'Articles' : wp_strip_all_tags( get_the_archive_title() ) ); ?></h1>
	</header>
	<?php if ( have_posts() ) : ?>
		<div class="card-grid">
			<?php while ( have_posts() ) : the_post(); ?>
				<?php get_template_part( 'template-parts/card', null, array( 'heading' => 'h2' ) ); ?>
			<?php endwhile; ?>
		</div>
		<?php the_posts_pagination( array( 'mid_size' => 2 ) ); ?>
	<?php else : ?>
		<p>Aucun contenu pour le moment.</p>
	<?php endif; ?>
</div>
<?php get_footer(); ?>
