<?php
/**
 * Boucle d'archive partagée.
 *
 * @package cri-wordpress-theme
 */
$cri_type  = isset( $args['type'] ) ? $args['type'] : get_post_type();
$cri_title = isset( $args['title'] ) ? $args['title'] : get_the_archive_title();
$cri_intro = isset( $args['intro'] ) ? $args['intro'] : '';
?>
<div class="wrap page-layout">
	<header class="page-head">
		<p class="eyebrow"><?php echo esc_html( cri_type_label( $cri_type ) ); ?></p>
		<h1 class="page-title"><?php echo esc_html( $cri_title ); ?></h1>
		<?php if ( $cri_intro ) : ?><p class="lead"><?php echo esc_html( $cri_intro ); ?></p><?php endif; ?>
	</header>
	<?php if ( have_posts() ) : ?>
		<div class="card-grid">
			<?php while ( have_posts() ) : the_post(); ?>
				<?php get_template_part( 'template-parts/card', null, array( 'heading' => 'h2' ) ); ?>
			<?php endwhile; ?>
		</div>
		<?php the_posts_pagination( array( 'mid_size' => 2 ) ); ?>
	<?php else : ?>
		<p>Aucun contenu publié pour le moment.</p>
	<?php endif; ?>
</div>
