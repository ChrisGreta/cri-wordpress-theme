<?php
/**
 * Archive : Collaborateurs (trombi).
 *
 * @package cri-wordpress-theme
 */
get_header();
?>
<div class="wrap page-layout">
	<header class="page-head">
		<p class="eyebrow"><?php echo esc_html( cri_type_label( 'collaborateur' ) ); ?></p>
		<h1 class="page-title">Collaborateurs</h1>
		<p class="lead">Les collaboratrices et collaborateurs du Conseil Recherche Innovation.</p>
	</header>
	<?php if ( have_posts() ) : ?>
		<div class="trombi">
			<?php while ( have_posts() ) : the_post(); ?>
				<?php echo cri_collaborateur_card_html( get_the_ID(), 'h2' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML échappé dans le helper. ?>
			<?php endwhile; ?>
		</div>
		<?php the_posts_pagination( array( 'mid_size' => 2 ) ); ?>
	<?php else : ?>
		<p>Aucun collaborateur publié pour le moment.</p>
	<?php endif; ?>
</div>
<?php
get_footer();
