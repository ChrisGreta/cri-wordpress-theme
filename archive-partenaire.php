<?php
/**
 * Annuaire des partenaires, filtrable par pays, nature et année de participation.
 *
 * @package cri-wordpress-theme
 */
get_header();
$cri_pays   = isset( $_GET['pays'] ) && is_string( $_GET['pays'] ) ? sanitize_title( wp_unslash( $_GET['pays'] ) ) : '';
$cri_nature = isset( $_GET['nature'] ) && is_string( $_GET['nature'] ) ? sanitize_title( wp_unslash( $_GET['nature'] ) ) : '';
$cri_annee  = isset( $_GET['annee'] ) ? absint( wp_unslash( $_GET['annee'] ) ) : 0;
$cri_search = isset( $_GET['recherche'] ) && is_string( $_GET['recherche'] ) ? sanitize_text_field( wp_unslash( $_GET['recherche'] ) ) : '';
$cri_paged  = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
$cri_args   = array(
		'post_type'      => 'partenaire',
		'post_status'    => 'publish',
		'posts_per_page' => 12,
		'paged'          => $cri_paged,
		'meta_key'       => '_cri_partner_end_year',
		'orderby'        => array( 'meta_value_num' => 'DESC', 'title' => 'ASC' ),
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
if ( $cri_annee ) {
		$cri_args['meta_query'] = array(
			'relation' => 'AND',
			array(
				'key'     => '_cri_partner_start_year',
				'value'   => $cri_annee,
				'type'    => 'NUMERIC',
				'compare' => '<=',
			),
			array(
				'key'     => '_cri_partner_end_year',
				'value'   => $cri_annee,
				'type'    => 'NUMERIC',
				'compare' => '>=',
			),
		);
}
$cri_query    = new WP_Query( $cri_args );
$cri_pays_t   = get_terms( array( 'taxonomy' => 'pays', 'hide_empty' => true, 'orderby' => 'name', 'order' => 'ASC' ) );
$cri_nature_t = get_terms( array( 'taxonomy' => 'nature', 'hide_empty' => true, 'orderby' => 'name', 'order' => 'ASC' ) );
$cri_has_pays = ! is_wp_error( $cri_pays_t ) && ! empty( $cri_pays_t );
$cri_has_nature = ! is_wp_error( $cri_nature_t ) && ! empty( $cri_nature_t );
$cri_years      = function_exists( 'cri_partner_year_options' ) ? cri_partner_year_options() : array();
$cri_base       = get_post_type_archive_link( 'partenaire' );
$cri_intro    = 'Les organisations partenaires des projets du Conseil Recherche Innovation. Classement par année de participation la plus récente, puis par ordre alphabétique. Chaque carte indique la période de participation, de la première à la dernière année.';
if ( $cri_has_pays || $cri_has_nature || $cri_years ) {
		$cri_intro .= ' Filtrez par pays, par nature ou par année de participation.';
}
?>
<div class="wrap page-layout">
	<header class="page-head">
		<p class="eyebrow">Annuaire</p>
		<h1 class="page-title">Partenaires</h1>
		<p class="lead"><?php echo esc_html( $cri_intro ); ?></p>
	</header>
	<?php get_template_part( 'template-parts/home-partners' ); ?>
	<form id="annuaire-partenaires" class="partner-filters" role="search" aria-label="Filtrer les partenaires" method="get" action="<?php echo esc_url( $cri_base ); ?>">
		<?php if ( $cri_has_pays ) : ?>
			<label for="cri-filter-pays">Pays
				<select id="cri-filter-pays" name="pays">
					<option value="">Tous les pays</option>
					<?php foreach ( $cri_pays_t as $cri_term ) : ?>
						<option value="<?php echo esc_attr( $cri_term->slug ); ?>" <?php selected( $cri_pays, $cri_term->slug ); ?>><?php echo esc_html( $cri_term->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
		<?php endif; ?>
		<?php if ( $cri_has_nature ) : ?>
			<label for="cri-filter-nature">Nature
				<select id="cri-filter-nature" name="nature">
					<option value="">Toutes les natures</option>
					<?php foreach ( $cri_nature_t as $cri_term ) : ?>
						<option value="<?php echo esc_attr( $cri_term->slug ); ?>" <?php selected( $cri_nature, $cri_term->slug ); ?>><?php echo esc_html( $cri_term->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
		<?php endif; ?>
		<?php if ( $cri_years ) : ?>
			<label for="cri-filter-annee">Année de participation
				<select id="cri-filter-annee" name="annee">
					<option value="">Toutes les années</option>
					<?php foreach ( $cri_years as $cri_year ) : ?>
						<option value="<?php echo esc_attr( $cri_year ); ?>" <?php selected( $cri_annee, $cri_year ); ?>><?php echo esc_html( $cri_year ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
		<?php endif; ?>
		<label for="cri-filter-search">Recherche
			<input type="search" id="cri-filter-search" name="recherche" value="<?php echo esc_attr( $cri_search ); ?>" placeholder="Nom du partenaire">
		</label>
		<button class="btn" type="submit">Filtrer</button>
		<?php if ( $cri_pays || $cri_nature || $cri_annee || $cri_search ) : ?><a class="link-more" href="<?php echo esc_url( $cri_base ); ?>">Réinitialiser</a><?php endif; ?>
	</form>
	<p class="lead" role="status" aria-atomic="true"><?php echo esc_html( number_format_i18n( $cri_query->found_posts ) . ' partenaire(s)' ); ?></p>
	<?php if ( $cri_query->have_posts() ) : ?>
		<div class="card-grid card-grid--3">
			<?php while ( $cri_query->have_posts() ) : $cri_query->the_post(); ?>
				<?php get_template_part( 'template-parts/card', null, array( 'heading' => 'h2' ) ); ?>
			<?php endwhile; ?>
		</div>
		<?php
		$cri_keep = array_filter( array( 'pays' => $cri_pays, 'nature' => $cri_nature, 'annee' => $cri_annee, 'recherche' => $cri_search ) );
		$cri_links = paginate_links(
				array(
						'total'     => $cri_query->max_num_pages,
						'current'   => $cri_paged,
						'base'      => add_query_arg( array_merge( $cri_keep, array( 'paged' => '%#%' ) ), $cri_base ),
						'format'    => '',
						'add_args'  => false,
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
