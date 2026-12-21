<?php
/**
 * Résultats de recherche.
 *
 * @package cri-wordpress-theme
 */
get_header();
$cri_total = isset( $GLOBALS['wp_query'] ) ? (int) $GLOBALS['wp_query']->found_posts : 0;
?>
<div class="wrap page-layout">
	<header class="page-head">
		<h1 class="page-title">Recherche : <?php echo esc_html( get_search_query() ); ?></h1>
		<?php get_search_form(); ?>
		<p class="lead" role="status"><?php echo esc_html( sprintf( '%d résultat%s', $cri_total, 1 === $cri_total ? '' : 's' ) ); ?></p>
	</header>
	<?php if ( function_exists( 'cri_pedagogical_resources_notice_html' ) ) : ?>
		<?php echo cri_pedagogical_resources_notice_html( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Message éditorial du thème. ?>
	<?php endif; ?>
	<?php if ( have_posts() ) : ?>
		<div class="card-grid">
			<?php while ( have_posts() ) : the_post(); ?>
				<?php get_template_part( 'template-parts/card', null, array( 'heading' => 'h2' ) ); ?>
			<?php endwhile; ?>
		</div>
		<?php the_posts_pagination( array( 'mid_size' => 2 ) ); ?>
	<?php else : ?>
		<p>Aucun résultat. Essayez un autre terme ou parcourez les <a href="<?php echo esc_url( get_post_type_archive_link( 'partenaire' ) ); ?>">partenaires</a>.</p>
	<?php endif; ?>
</div>
<?php get_footer(); ?>
