<?php
/**
 * Annuaire des partenaires, filtrable par pays et par nature.
 *
 * @package cri-wordpress-theme
 */
get_header();
$cri_pays   = isset( $_GET['pays'] ) ? sanitize_title( wp_unslash( $_GET['pays'] ) ) : '';
$cri_nature = isset( $_GET['nature'] ) ? sanitize_title( wp_unslash( $_GET['nature'] ) ) : '';
$cri_search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
$cri_paged  = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
$cri_args   = array(
		'post_type'      => 'partenaire',
		'post_status'    => 'publish',
		'posts_per_page' => 24,
		'paged'          => $cri_paged,
		'orderby'        => 'title',
		'order'          => 'ASC',
);
if ( $cri_search ) {
		$cri_args['s'] = $cri_search;
}
$cri_tax = array();
if ( $cri_pays ) {
		$cri_tax[] = array( 'taxonomy' => 'pays', 'field' => 'slug', 'terms' => array( $cri_pays ) );
}
if ( $cri_nature ) {
		$cri_tax[] = array( 'taxonomy' => 'nature', 'field' => 'slug', 'terms' => array( $cri_nature ) );
}
if ( $cri_tax ) {
		$cri_args['tax_query'] = $cri_tax;
}
$cri_query    = new WP_Query( $cri_args );
$cri_pays_t   = get_terms( array( 'taxonomy' => 'pays', 'hide_empty' => true ) );
$cri_nature_t = get_terms( array( 'taxonomy' => 'nature', 'hide_empty' => true ) );
$cri_base     = get_post_type_archive_link( 'partenaire' );
?>
<div class="wrap page-layout">
	<header class="page-head">
		<p class="eyebrow">Annuaire</p>
		<h1 class="page-title">Partenaires</h1>
		<p class="lead">Les organisations partenaires des projets du Conseil Recherche Innovation. Filtrez par pays ou par nature.</p>
	</header>
	<form class="partner-filters" role="search" aria-label="Filtrer les partenaires" method="get" action="<?php echo esc_url( $cri_base ); ?>">
		<label for="cri-filter-pays">Pays
			<select id="cri-filter-pays" name="pays">
				<option value="">Tous les pays</option>
				<?php if ( ! is_wp_error( $cri_pays_t ) ) : foreach ( $cri_pays_t as $cri_term ) : ?>
					<option value="<?php echo esc_attr( $cri_term->slug ); ?>" <?php selected( $cri_pays, $cri_term->slug ); ?>><?php echo esc_html( $cri_term->name ); ?></option>
				<?php endforeach; endif; ?>
			</select>
		</label>
		<label for="cri-filter-nature">Nature
			<select id="cri-filter-nature" name="nature">
				<option value="">Toutes les natures</option>
				<?php if ( ! is_wp_error( $cri_nature_t ) ) : foreach ( $cri_nature_t as $cri_term ) : ?>
					<option value="<?php echo esc_attr( $cri_term->slug ); ?>" <?php selected( $cri_nature, $cri_term->slug ); ?>><?php echo esc_html( $cri_term->name ); ?></option>
				<?php endforeach; endif; ?>
			</select>
		</label>
		<label for="cri-filter-search">Recherche
			<input type="search" id="cri-filter-search" name="s" value="<?php echo esc_attr( $cri_search ); ?>" placeholder="Nom du partenaire">
		</label>
		<button class="btn" type="submit">Filtrer</button>
		<?php if ( $cri_pays || $cri_nature || $cri_search ) : ?><a class="link-more" href="<?php echo esc_url( $cri_base ); ?>">Réinitialiser</a><?php endif; ?>
	</form>
	<p class="lead" role="status"><?php echo esc_html( $cri_query->found_posts ); ?> partenaire(s)</p>
	<?php if ( $cri_query->have_posts() ) : ?>
		<div class="card-grid">
			<?php while ( $cri_query->have_posts() ) : $cri_query->the_post(); ?>
				<?php get_template_part( 'template-parts/card', null, array( 'heading' => 'h2' ) ); ?>
			<?php endwhile; ?>
		</div>
		<?php
		$cri_keep = array_filter( array( 'pays' => $cri_pays, 'nature' => $cri_nature, 's' => $cri_search ) );
		$cri_links = paginate_links(
				array(
						'total'     => $cri_query->max_num_pages,
						'current'   => $cri_paged,
						'base'      => add_query_arg( array_merge( $cri_keep, array( 'paged' => '%#%' ) ), $cri_base ),
						'format'    => '',
						'prev_text' => '← Précédent',
						'next_text' => 'Suivant →',
				)
		);
		if ( $cri_links ) {
				echo '<nav class="nav-links" aria-label="Pagination des partenaires">' . wp_kses_post( $cri_links ) . '</nav>';
		}
		wp_reset_postdata();
		?>
	<?php else : ?>
		<p>Aucun partenaire ne correspond à ces critères.</p>
	<?php endif; ?>
</div>
<?php get_footer(); ?>
