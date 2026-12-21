<?php
/**
 * Boucle d'archive partagée.
 *
 * @package cri-wordpress-theme
 */
$cri_type  = isset( $args['type'] ) ? $args['type'] : get_post_type();
$cri_title = isset( $args['title'] ) ? $args['title'] : get_the_archive_title();
$cri_title = wp_strip_all_tags( (string) $cri_title );
$cri_intro = isset( $args['intro'] ) ? $args['intro'] : '';

$cri_filter_defs = array(
	'article'  => array(
		'theme' => array( 'label' => 'Thématique', 'all' => 'Toutes les thématiques' ),
	),
	'projet'   => array(
		'theme'         => array( 'label' => 'Thématique', 'all' => 'Toutes les thématiques' ),
		'cofinancement' => array( 'label' => 'Co-financement', 'all' => 'Tous les co-financements' ),
		'statut'        => array( 'label' => 'Statut', 'all' => 'Tous les statuts', 'meta_key' => 'statut', 'options' => array( 'en_cours' => 'En cours', 'termine' => 'Terminé' ) ),
		'annee'         => array( 'label' => 'Année', 'all' => 'Toutes les années', 'meta_key' => 'periode', 'year_start' => true ),
	),
	'creation' => array(
		'theme'         => array( 'label' => 'Thématique', 'all' => 'Toutes les thématiques' ),
		'type_creation' => array( 'label' => 'Type de création', 'all' => 'Tous les types de création' ),
	),
);
$cri_filters_enabled = ! empty( $args['filters'] );
$cri_filters         = $cri_filters_enabled && isset( $cri_filter_defs[ $cri_type ] ) ? $cri_filter_defs[ $cri_type ] : array();
$cri_form_labels     = array(
	'article'  => 'Filtrer les articles',
	'projet'   => 'Filtrer les projets',
	'creation' => 'Filtrer les outils et créations',
);
$cri_unit_labels     = array(
	'article'  => 'article(s)',
	'projet'   => 'projet(s)',
	'creation' => 'création(s)',
);
$cri_form_label = isset( $cri_form_labels[ $cri_type ] ) ? $cri_form_labels[ $cri_type ] : 'Filtrer les contenus';
$cri_unit_label = isset( $cri_unit_labels[ $cri_type ] ) ? $cri_unit_labels[ $cri_type ] : 'contenu(s)';
$cri_base       = get_post_type_archive_link( $cri_type );
if ( ! $cri_base ) {
	$cri_base = home_url( '/' );
}

$cri_query    = null;
$cri_selected = array();
$cri_search   = '';
$cri_active   = false;
$cri_paged    = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );

if ( $cri_filters ) {
	$cri_args = array(
		'post_type'      => $cri_type,
		'post_status'    => 'publish',
		'posts_per_page' => (int) get_option( 'posts_per_page', 10 ),
		'paged'          => $cri_paged,
		'orderby'        => 'date',
		'order'          => 'DESC',
	);
	$cri_tax_query  = array();
	$cri_meta_query = array();
	foreach ( $cri_filters as $cri_filter_key => $cri_conf ) {
		$cri_param = 'f_' . $cri_filter_key;
		$cri_raw   = isset( $_GET[ $cri_param ] ) && is_string( $_GET[ $cri_param ] ) ? wp_unslash( $_GET[ $cri_param ] ) : '';
		$cri_val   = sanitize_title( $cri_raw );
		$cri_selected[ $cri_filter_key ] = $cri_val;
		if ( $cri_val ) {
			$cri_active = true;
			if ( isset( $cri_conf['meta_key'] ) ) {
				if ( ! empty( $cri_conf['year_start'] ) ) {
					if ( ! preg_match( '/^\d{4}$/', $cri_val ) ) {
						$cri_selected[ $cri_filter_key ] = '';
						continue;
					}
					$cri_meta_query[] = array(
						'key'     => $cri_conf['meta_key'],
						'value'   => '^' . $cri_val . '([^0-9]|$)',
						'compare' => 'REGEXP',
					);
				} else {
					$cri_meta_query[] = array(
						'key'     => $cri_conf['meta_key'],
						'value'   => $cri_val,
						'compare' => '=',
					);
				}
			} else {
				$cri_tax_query[] = array(
					'taxonomy' => $cri_filter_key,
					'field'    => 'slug',
					'terms'    => array( $cri_val ),
				);
			}
		}
	}
	$cri_search_raw = isset( $_GET['recherche'] ) && is_string( $_GET['recherche'] ) ? wp_unslash( $_GET['recherche'] ) : '';
	$cri_search     = sanitize_text_field( $cri_search_raw );
	if ( $cri_search ) {
		$cri_active      = true;
		$cri_args['s'] = $cri_search;
	}
	if ( $cri_tax_query ) {
		$cri_args['tax_query'] = $cri_tax_query;
	}
	if ( $cri_meta_query ) {
		$cri_args['meta_query'] = $cri_meta_query;
	}
	$cri_query = new WP_Query( $cri_args );
}
?>
<div class="wrap page-layout">
	<header class="page-head">
		<p class="eyebrow"><?php echo esc_html( cri_type_label( $cri_type ) ); ?></p>
		<h1 class="page-title"><?php echo esc_html( $cri_title ); ?></h1>
		<?php if ( $cri_intro ) : ?><p class="lead"><?php echo esc_html( $cri_intro ); ?></p><?php endif; ?>
	</header>
	<?php if ( $cri_filters ) : ?>
		<form class="archive-filters" role="search" aria-label="<?php echo esc_attr( $cri_form_label ); ?>" method="get" action="<?php echo esc_url( $cri_base ); ?>">
			<?php foreach ( $cri_filters as $cri_filter_key => $cri_conf ) : ?>
				<?php
				$cri_options = array();
				if ( isset( $cri_conf['meta_key'] ) ) {
					if ( ! empty( $cri_conf['year_start'] ) ) {
						$cri_options = function_exists( 'cri_project_years' ) ? cri_project_years() : array();
					} elseif ( ! empty( $cri_conf['options'] ) && is_array( $cri_conf['options'] ) ) {
						$cri_options = $cri_conf['options'];
					}
				} else {
					$cri_terms = get_terms(
						array(
							'taxonomy'   => $cri_filter_key,
							'hide_empty' => true,
							'orderby'    => 'name',
							'order'      => 'ASC',
						)
					);
					if ( ! is_wp_error( $cri_terms ) && $cri_terms ) {
						foreach ( $cri_terms as $cri_term ) {
							$cri_options[ $cri_term->slug ] = $cri_term->name;
						}
					}
				}
				if ( ! $cri_options ) {
					continue;
				}
				$cri_param = 'f_' . $cri_filter_key;
				$cri_id    = 'cri-filter-' . $cri_type . '-' . $cri_filter_key;
				$cri_val   = isset( $cri_selected[ $cri_filter_key ] ) ? $cri_selected[ $cri_filter_key ] : '';
				?>
				<label for="<?php echo esc_attr( $cri_id ); ?>"><?php echo esc_html( $cri_conf['label'] ); ?>
					<select id="<?php echo esc_attr( $cri_id ); ?>" name="<?php echo esc_attr( $cri_param ); ?>">
						<option value=""><?php echo esc_html( $cri_conf['all'] ); ?></option>
						<?php foreach ( $cri_options as $cri_option_value => $cri_option_label ) : ?>
							<option value="<?php echo esc_attr( $cri_option_value ); ?>" <?php selected( $cri_val, (string) $cri_option_value ); ?>><?php echo esc_html( $cri_option_label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			<?php endforeach; ?>
			<label for="cri-filter-<?php echo esc_attr( $cri_type ); ?>-recherche">Recherche
				<input type="search" id="cri-filter-<?php echo esc_attr( $cri_type ); ?>-recherche" name="recherche" value="<?php echo esc_attr( $cri_search ); ?>" placeholder="Mot-clé">
			</label>
			<button class="btn" type="submit">Filtrer</button>
			<?php if ( $cri_active ) : ?><a class="link-more" href="<?php echo esc_url( $cri_base ); ?>">Réinitialiser</a><?php endif; ?>
		</form>
		<p class="lead" role="status" aria-atomic="true"><?php echo esc_html( number_format_i18n( $cri_query->found_posts ) . ' ' . $cri_unit_label ); ?></p>
	<?php endif; ?>
	<?php if ( $cri_filters ? $cri_query->have_posts() : have_posts() ) : ?>
		<div class="card-grid">
			<?php if ( $cri_filters ) : ?>
				<?php while ( $cri_query->have_posts() ) : $cri_query->the_post(); ?>
					<?php get_template_part( 'template-parts/card', null, array( 'heading' => 'h2' ) ); ?>
				<?php endwhile; ?>
			<?php else : ?>
				<?php while ( have_posts() ) : the_post(); ?>
					<?php get_template_part( 'template-parts/card', null, array( 'heading' => 'h2' ) ); ?>
				<?php endwhile; ?>
			<?php endif; ?>
		</div>
		<?php if ( $cri_filters ) : ?>
			<?php
			$cri_keep = array( 'recherche' => $cri_search );
			foreach ( $cri_filters as $cri_filter_key => $cri_conf ) {
				$cri_keep[ 'f_' . $cri_filter_key ] = isset( $cri_selected[ $cri_filter_key ] ) ? $cri_selected[ $cri_filter_key ] : '';
			}
			$cri_keep  = array_filter(
				$cri_keep,
				static function ( $cri_value ) {
					return '' !== $cri_value;
				}
			);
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
				echo '<nav class="nav-links" aria-label="Pagination des contenus">' . wp_kses_post( $cri_links ) . '</nav>';
			}
			wp_reset_postdata();
			?>
		<?php else : ?>
			<?php the_posts_pagination( array( 'mid_size' => 2 ) ); ?>
		<?php endif; ?>
	<?php else : ?>
		<p><?php echo $cri_active ? esc_html( 'Aucun contenu ne correspond à ces critères.' ) : esc_html( 'Aucun contenu publié pour le moment.' ); ?></p>
	<?php endif; ?>
</div>
