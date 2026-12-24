<?php
/**
 * CRI — fonctions du thème classique Conseil Recherche Innovation.
 *
 * @package cri-wordpress-theme
 */

defined( 'ABSPATH' ) || exit;

define( 'CRI_THEME_VERSION', wp_get_theme()->get( 'Version' ) );

require_once get_template_directory() . '/inc/flags.php';
require_once get_template_directory() . '/inc/post-types.php';
require_once get_template_directory() . '/inc/trombi.php';
require_once get_template_directory() . '/inc/partners.php';
require_once get_template_directory() . '/inc/acf-fields.php';
require_once get_template_directory() . '/inc/theme-options.php';
require_once get_template_directory() . '/inc/branding.php';
require_once get_template_directory() . '/inc/contact-form.php';
require_once get_template_directory() . '/inc/footer-widgets.php';
require_once get_template_directory() . '/inc/site-pages.php';
require_once get_template_directory() . '/inc/media-library.php';
require_once get_template_directory() . '/inc/seo.php';
require_once get_template_directory() . '/inc/rest.php';
require_once get_template_directory() . '/inc/rest-sync.php';
require_once get_template_directory() . '/inc/importer.php';
require_once get_template_directory() . '/inc/editor.php';
require_once get_template_directory() . '/inc/link-checker.php';

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'custom-logo', array( 'height' => 96, 'width' => 320, 'flex-height' => true, 'flex-width' => true ) );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'automatic-feed-links' );
		add_theme_support(
			'html5',
			array( 'search-form', 'gallery', 'caption', 'style', 'script' )
		);
		add_image_size( 'cri-card', 720, 480, true );
		add_image_size( 'cri-hero', 1600, 900, true );
		register_nav_menus(
			array(
				'primary'  => 'Menu principal (en-tête)',
				'footer'   => 'Menu pied de page',
				'ailleurs' => 'Ailleurs sur le net... (pied de page)',
			)
		);
	}
);

/**
 * Crée une seule fois les menus par défaut, sans écraser ceux de l’utilisateur.
 */
function cri_seed_default_menus() {
	if ( get_option( 'cri_default_menus_seeded' ) || ! function_exists( 'wp_create_nav_menu' ) ) {
		return;
	}
	$locations = get_nav_menu_locations();
	$assign    = false;
	$menus     = array(
		'Menu principal' => array(
			'location' => 'primary',
			'items'    => array(
				array( 'Articles', get_post_type_archive_link( 'article' ) ? get_post_type_archive_link( 'article' ) : home_url( '/articles/' ) ),
				array( 'Projets', get_post_type_archive_link( 'projet' ) ? get_post_type_archive_link( 'projet' ) : home_url( '/projets/' ) ),
				array( 'Outils et créations', get_post_type_archive_link( 'creation' ) ? get_post_type_archive_link( 'creation' ) : home_url( '/outils/' ) ),
				array( 'Partenaires', get_post_type_archive_link( 'partenaire' ) ? get_post_type_archive_link( 'partenaire' ) : home_url( '/partenaires/' ) ),
			),
		),
		'Ailleurs sur le net...' => array(
			'location' => 'ailleurs',
			'items'    => array(
				array( 'Parlemploi', 'http://parlemploi.velay.greta.fr/' ),
				array( 'FormaLab', 'http://formalab.fr' ),
				array( 'PortfolioMix', 'http://portfoliomix.me/' ),
				array( 'Tuteur en entreprise', 'http://tuteur-en-entreprise.velay.greta.fr' ),
				array( 'Compétences clés', 'http://competencescles.eu/' ),
				array( "Terr'Em Vie", 'http://www.terremvie.net/' ),
			),
		),
	);
	foreach ( $menus as $name => $config ) {
		$menu = wp_get_nav_menu_object( $name );
		if ( $menu ) {
			$menu_id = (int) $menu->term_id;
		} else {
			$menu_id = wp_create_nav_menu( $name );
			if ( is_wp_error( $menu_id ) ) {
				continue;
			}
			foreach ( $config['items'] as $item ) {
				wp_update_nav_menu_item(
					$menu_id,
					0,
					array(
						'menu-item-title'  => $item[0],
						'menu-item-url'    => $item[1],
						'menu-item-status' => 'publish',
						'menu-item-type'   => 'custom',
					)
				);
			}
		}
		if ( empty( $locations[ $config['location'] ] ) ) {
			$locations[ $config['location'] ] = $menu_id;
			$assign                           = true;
		}
	}
	if ( $assign ) {
		set_theme_mod( 'nav_menu_locations', $locations );
	}
	update_option( 'cri_default_menus_seeded', 1 );
}
add_action( 'init', 'cri_seed_default_menus', 30 );

/**
 * Retire l'entrée « Accueil » du menu principal : le logo de l'en-tête assure le retour à l'accueil.
 */
function cri_remove_home_menu_item() {
	if ( '1' === get_option( 'cri_home_menu_item_removed' ) ) {
		return;
	}
	$locations = get_nav_menu_locations();
	$menu_id   = isset( $locations['primary'] ) ? (int) $locations['primary'] : 0;
	if ( ! $menu_id ) {
		$menu    = wp_get_nav_menu_object( 'Menu principal' );
		$menu_id = $menu ? (int) $menu->term_id : 0;
	}
	if ( ! $menu_id ) {
		return;
	}
	$items = wp_get_nav_menu_items( $menu_id );
	if ( $items && ! is_wp_error( $items ) ) {
		$home = untrailingslashit( home_url( '/' ) );
		foreach ( $items as $item ) {
			$title  = strtolower( remove_accents( trim( wp_strip_all_tags( (string) $item->title ) ) ) );
			$url    = untrailingslashit( (string) $item->url );
			$is_home = ( 'accueil' === $title ) || ( $url === $home );
			if ( $is_home ) {
				wp_delete_post( (int) $item->ID, true );
			}
		}
	}
	update_option( 'cri_home_menu_item_removed', '1' );
}
add_action( 'init', 'cri_remove_home_menu_item', 31 );

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'cri-flags', get_template_directory_uri() . '/assets/css/flags.css', array(), CRI_THEME_VERSION );
		wp_enqueue_style( 'cri-main', get_template_directory_uri() . '/assets/css/main.css', array( 'cri-flags' ), CRI_THEME_VERSION );
		wp_enqueue_script( 'cri-accessibility', get_template_directory_uri() . '/assets/js/accessibility.js', array(), CRI_THEME_VERSION, true );
		if ( is_front_page() ) {
			wp_enqueue_script( 'cri-home-parallax', get_template_directory_uri() . '/assets/js/home-parallax.js', array(), CRI_THEME_VERSION, true );
		}
	}
);

/**
 * Lit un champ personnalisé du thème (ACF ou méta simple).
 *
 * @param string   $key     Nom du champ.
 * @param int|null $post_id Identifiant du contenu.
 * @return mixed
 */
function cri_field( $key, $post_id = null ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	$value   = get_post_meta( $post_id, $key, true );
	if ( '' === $value || null === $value ) {
		$value = get_post_meta( $post_id, '_' . $key, true );
	}
	return $value;
}

/**
 * Lit les lignes d’un champ répéteur ACF, avec repli sur les métadonnées indexées.
 *
 * @param string   $key     Nom du champ répéteur.
 * @param int|null $post_id Identifiant du contenu.
 * @return array<int,array<string,mixed>>
 */
function cri_field_rows( $key, $post_id = null ) {
	$post_id = $post_id ? (int) $post_id : (int) get_the_ID();
	if ( function_exists( 'get_field' ) ) {
		$rows = get_field( $key, $post_id, true );
		if ( is_array( $rows ) ) {
			return array_values( $rows );
		}
	}
	$stored = get_post_meta( $post_id, $key, true );
	if ( is_array( $stored ) ) {
		return array_values( $stored );
	}
	if ( ! is_numeric( $stored ) || (int) $stored < 1 ) {
		return array();
	}
	$rows  = array();
	$count = (int) $stored;
	for ( $i = 0; $i < $count; $i++ ) {
		$row = array(
			'fichier'     => get_post_meta( $post_id, $key . '_' . $i . '_fichier', true ),
			'description' => get_post_meta( $post_id, $key . '_' . $i . '_description', true ),
		);
		if ( '' === $row['fichier'] || null === $row['fichier'] ) {
			continue;
		}
		$rows[] = $row;
	}
	return $rows;
}

/**
 * Déduit le format et la famille d’un fichier à télécharger.
 *
 * @param string $url           URL du fichier.
 * @param int    $attachment_id Identifiant du média, facultatif.
 * @return array{ext:string,label:string,class:string}
 */
function cri_download_file_info( $url, $attachment_id = 0 ) {
	$ext  = '';
	$mime = '';
	if ( $attachment_id ) {
		$path = get_attached_file( (int) $attachment_id );
		if ( $path ) {
			$ext = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
		}
		$mime = (string) get_post_mime_type( (int) $attachment_id );
	}
	if ( '' === $ext ) {
		$url_path = (string) wp_parse_url( (string) $url, PHP_URL_PATH );
		$ext      = strtolower( pathinfo( $url_path, PATHINFO_EXTENSION ) );
	}
	$ext = preg_replace( '/[^a-z0-9]+/', '', $ext );
	if ( '' === $ext && '' !== $mime ) {
		$mimes = array(
			'application/pdf' => 'pdf',
			'application/zip' => 'zip',
			'text/csv'        => 'csv',
			'image/jpeg'      => 'jpg',
			'image/png'       => 'png',
			'image/webp'      => 'webp',
			'image/svg+xml'   => 'svg',
			'audio/mpeg'      => 'mp3',
			'video/mp4'       => 'mp4',
		);
		if ( isset( $mimes[ $mime ] ) ) {
			$ext = $mimes[ $mime ];
		}
	}
	$types = array(
		'pdf'  => 'pdf',
		'zip'  => 'archive', 'rar' => 'archive', '7z' => 'archive', 'tar' => 'archive', 'gz' => 'archive', 'bz2' => 'archive',
		'doc'  => 'word',    'docx' => 'word',   'odt' => 'word',     'rtf' => 'word',     'txt' => 'word',
		'xls'  => 'sheet',   'xlsx' => 'sheet',  'ods' => 'sheet',    'csv' => 'sheet',
		'ppt'  => 'slides',  'pptx' => 'slides', 'odp' => 'slides',
		'jpg'  => 'image',   'jpeg' => 'image',  'png' => 'image',    'gif' => 'image',    'webp' => 'image', 'svg' => 'image', 'avif' => 'image',
		'mp3'  => 'audio',   'wav' => 'audio',   'ogg' => 'audio',    'm4a' => 'audio',    'flac' => 'audio',
		'mp4'  => 'video',   'mov' => 'video',   'avi' => 'video',    'webm' => 'video',   'mkv' => 'video',
	);
	$class = isset( $types[ $ext ] ) ? $types[ $ext ] : 'generic';
	$label = '' !== $ext ? strtoupper( $ext ) : 'FICHIER';
	if ( strlen( $label ) > 5 ) {
		$label = substr( $label, 0, 4 );
	}
	return array( 'ext' => $ext, 'label' => $label, 'class' => $class );
}

/**
 * Icône SVG d’un fichier à télécharger, adaptée à sa famille.
 *
 * @param array{label?:string,class?:string} $info Informations du fichier.
 * @return string SVG échappé.
 */
function cri_download_file_icon( $info ) {
	$class = isset( $info['class'] ) ? sanitize_html_class( $info['class'] ) : 'generic';
	$label = isset( $info['label'] ) && '' !== $info['label'] ? (string) $info['label'] : 'FICHIER';
	$colors = array(
		'pdf'     => '#8C1829',
		'archive' => '#056286',
		'word'    => '#067BA8',
		'sheet'   => '#1E6B2E',
		'slides'  => '#5C1325',
		'image'   => '#056286',
		'audio'   => '#5C1325',
		'video'   => '#5C1325',
		'generic' => '#66565C',
	);
	$bg        = isset( $colors[ $class ] ) ? $colors[ $class ] : $colors['generic'];
	$font_size = strlen( $label ) > 4 ? '7.5' : ( strlen( $label ) > 3 ? '8.3' : '9.5' );
	return '<svg class="download-icon download-icon--' . esc_attr( $class ) . '" viewBox="0 0 48 48" width="40" height="40" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">'
		. '<path d="M10 4h20l8 8v27a5 5 0 0 1-5 5H10a5 5 0 0 1-5-5V9a5 5 0 0 1 5-5Z" fill="#FAF6F3" stroke="#5C1325" stroke-width="2" stroke-linejoin="round"/>'
		. '<path d="M30 4v8h8" fill="#E0F4FC" stroke="#5C1325" stroke-width="2" stroke-linejoin="round"/>'
		. '<rect x="5" y="23" width="38" height="17" rx="4" fill="' . esc_attr( $bg ) . '"/>'
		. '<text x="24" y="35.6" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-size="' . esc_attr( $font_size ) . '" font-weight="700" fill="#FFFFFF">' . esc_html( $label ) . '</text>'
		. '</svg>';
}

/**
 * Libellé français d'un type de contenu.
 *
 * @param string|null $type Type WordPress.
 * @return string
 */
function cri_type_label( $type = null ) {
	$type   = $type ? $type : get_post_type();
	$labels = array(
		'projet'     => 'Projet',
		'creation'   => 'Création',
		'article'    => 'Article',
		'partenaire' => 'Partenaire',
		'collaborateur' => 'Collaborateur',
		'page'       => 'Page',
	);
	return isset( $labels[ $type ] ) ? $labels[ $type ] : 'Contenu';
}

/**
 * Libellé lisible d'un statut de projet.
 *
 * @param string $statut Statut ACF.
 * @return string
 */
function cri_project_statut_label( $statut ) {
	$labels = array(
		'en_cours' => 'En cours',
		'termine'  => 'Terminé',
	);
	return isset( $labels[ $statut ] ) ? $labels[ $statut ] : (string) $statut;
}

/**
 * Normalise l'affichage d'une période de projet.
 *
 * @param string $periode Période saisie.
 * @return string
 */
function cri_project_period_label( $periode ) {
	$periode = trim( (string) $periode );
	if ( '' === $periode ) {
		return '';
	}
	return preg_replace( '/\s*[-–—]\s*/u', '-', $periode );
}

/**
 * Années de début des projets publiés, de la plus récente à la plus ancienne.
 *
 * @return array Année => année.
 */
function cri_project_years() {
	static $years = null;
	if ( null !== $years ) {
		return $years;
	}
	global $wpdb;
	$values = $wpdb->get_col( "SELECT DISTINCT pm.meta_value FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE p.post_type = 'projet' AND p.post_status = 'publish' AND pm.meta_key = 'periode' AND pm.meta_value <> ''" );
	$years  = array();
	foreach ( (array) $values as $value ) {
		if ( preg_match( '/^\s*(\d{4})/', (string) $value, $match ) ) {
			$years[ $match[1] ] = $match[1];
		}
	}
	krsort( $years, SORT_NUMERIC );
	return $years;
}

/**
 * Étiquettes affichées sur les cartes de contenu, quel que soit le contexte.
 *
 * @param int|null $post_id Identifiant du contenu.
 * @return array Liste de badges : label, class, sr.
 */
function cri_card_badges( $post_id = null ) {
	$post_id = $post_id ? (int) $post_id : (int) get_the_ID();
	$type    = get_post_type( $post_id );
	$badges  = array();

	if ( 'projet' === $type ) {
		$statut = (string) get_post_meta( $post_id, 'statut', true );
		if ( $statut ) {
			$badges[] = array(
				'label' => function_exists( 'cri_project_statut_label' ) ? cri_project_statut_label( $statut ) : $statut,
				'class' => 'badge--statut badge--statut-' . sanitize_html_class( $statut ),
				'sr'    => 'Statut : ',
			);
		}
		$periode = (string) get_post_meta( $post_id, 'periode', true );
		if ( $periode ) {
			$badges[] = array(
				'label' => function_exists( 'cri_project_period_label' ) ? cri_project_period_label( $periode ) : $periode,
				'class' => 'badge--periode',
				'sr'    => 'Période : ',
			);
		}
	} elseif ( 'article' === $type ) {
		$annee = get_the_date( 'Y', $post_id );
		if ( $annee ) {
			$badges[] = array(
				'label' => $annee,
				'class' => 'badge--date',
				'sr'    => 'Année : ',
			);
		}
	} elseif ( 'creation' === $type ) {
		$types = get_the_terms( $post_id, 'type_creation' );
		if ( $types && ! is_wp_error( $types ) ) {
			$type_term = reset( $types );
			if ( $type_term ) {
				$badges[] = array(
					'label' => $type_term->name,
					'class' => 'badge--type',
					'sr'    => 'Type : ',
				);
			}
		}
	} elseif ( 'partenaire' === $type ) {
		if ( function_exists( 'cri_partner_participation_label' ) ) {
			$participation = cri_partner_participation_label( $post_id );
			if ( $participation ) {
				$participation_sr = false !== strpos( $participation, '-' ) ? 'Période de participation : ' : 'Année de participation : ';
				$badges[]         = array(
					'label' => $participation,
					'class' => 'badge--periode',
					'sr'    => $participation_sr,
				);
			}
		} elseif ( function_exists( 'cri_partner_latest_year' ) ) {
			$annee_participation = cri_partner_latest_year( $post_id );
			if ( $annee_participation ) {
				$badges[] = array(
					'label' => (string) $annee_participation,
					'class' => 'badge--periode',
					'sr'    => 'Année de participation : ',
				);
			}
		}
		$natures = get_the_terms( $post_id, 'nature' );
		if ( $natures && ! is_wp_error( $natures ) ) {
			$nature_term = reset( $natures );
			if ( $nature_term ) {
				$badges[] = array(
					'label' => $nature_term->name,
					'class' => 'badge--nature',
					'sr'    => 'Nature : ',
				);
			}
		}
	}

	if ( in_array( $type, array( 'article', 'projet', 'creation' ), true ) ) {
		$themes = get_the_terms( $post_id, 'theme' );
		if ( $themes && ! is_wp_error( $themes ) ) {
			$limit = 'projet' === $type ? 2 : 3;
			$shown = 0;
			$extra = 0;
			foreach ( $themes as $theme_term ) {
				if ( $shown < $limit ) {
					$badges[] = array(
						'label' => $theme_term->name,
						'class' => 'badge--theme',
						'sr'    => 'Thème : ',
					);
					$shown++;
				} else {
					$extra++;
				}
			}
			if ( $extra > 0 ) {
				$badges[] = array(
					'label' => '+' . $extra,
					'class' => 'badge--more',
					'sr'    => 'Autres thèmes : ',
				);
			}
		}
	}

	if ( 'projet' === $type ) {
		$cofinancements = get_the_terms( $post_id, 'cofinancement' );
		if ( $cofinancements && ! is_wp_error( $cofinancements ) ) {
			$cof_term = reset( $cofinancements );
			if ( $cof_term ) {
				$badges[] = array(
					'label' => $cof_term->name,
					'class' => 'badge--cofinancement',
					'sr'    => 'Co-financement : ',
				);
			}
		}
	}

	return apply_filters( 'cri_card_badges', $badges, $post_id, $type );
}

/**
 * Archives des types de contenu : tri par date décroissante.
 */
add_action(
	'pre_get_posts',
	function ( $query ) {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}
		if ( $query->is_post_type_archive( array( 'projet', 'creation', 'article' ) ) || $query->is_tax( array( 'theme', 'cofinancement', 'type_creation' ) ) ) {
			$query->set( 'orderby', 'date' );
			$query->set( 'order', 'DESC' );
		}
	}
);

/**
 * Masque le type d'article natif de WordPress, inutilisé par le thème.
 * Le menu Articles pointe vers le type de contenu personnalisé article.
 */
add_action(
	'admin_menu',
	function () {
		remove_menu_page( 'edit.php' );
	},
	999
);

add_action(
	'admin_bar_menu',
	function ( $wp_admin_bar ) {
		$wp_admin_bar->remove_node( 'new-post' );
	},
	999
);

/**
 * Filtre d'administration des projets : hébergement par le CRI.
 *
 * @return void
 */
function cri_admin_filter_projets_heberges_select() {
	global $typenow;
	if ( 'projet' !== $typenow ) {
		return;
	}
	$value = '';
	if ( isset( $_GET['cri_heberge_cri'] ) && is_scalar( $_GET['cri_heberge_cri'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$value = sanitize_key( wp_unslash( (string) $_GET['cri_heberge_cri'] ) );
	}
	if ( ! in_array( $value, array( 'oui', 'non' ), true ) ) {
		$value = '';
	}
	?>
	<label class="screen-reader-text" for="cri_heberge_cri"><?php esc_html_e( 'Filtrer les projets par hébergement CRI', 'cri' ); ?></label>
	<select name="cri_heberge_cri" id="cri_heberge_cri">
		<option value="" <?php selected( $value, '' ); ?>><?php esc_html_e( 'Tous les projets', 'cri' ); ?></option>
		<option value="oui" <?php selected( $value, 'oui' ); ?>><?php esc_html_e( 'Hébergés par le CRI', 'cri' ); ?></option>
		<option value="non" <?php selected( $value, 'non' ); ?>><?php esc_html_e( 'Non hébergés par le CRI', 'cri' ); ?></option>
	</select>
	<?php
}
add_action( 'restrict_manage_posts', 'cri_admin_filter_projets_heberges_select' );

/**
 * Applique le filtre d'hébergement CRI à la requête d'administration des projets.
 *
 * @param WP_Query $query Requête.
 * @return void
 */
function cri_admin_filter_projets_heberges_query( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() ) {
		return;
	}
	if ( 'projet' !== $query->get( 'post_type' ) ) {
		return;
	}
	$value = '';
	if ( isset( $_GET['cri_heberge_cri'] ) && is_scalar( $_GET['cri_heberge_cri'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$value = sanitize_key( wp_unslash( (string) $_GET['cri_heberge_cri'] ) );
	}
	if ( ! in_array( $value, array( 'oui', 'non' ), true ) ) {
		return;
	}

	$hosted = array(
		'relation' => 'OR',
		array(
			'key'     => 'heberge_cri',
			'value'   => '"1"',
			'compare' => 'LIKE',
		),
		array(
			'key'     => 'heberge_cri',
			'value'   => '1',
			'compare' => '=',
		),
	);

	if ( 'oui' === $value ) {
		$clause = $hosted;
	} else {
		$clause = array(
			'relation' => 'OR',
			array(
				'key'     => 'heberge_cri',
				'compare' => 'NOT EXISTS',
			),
			array(
				'relation' => 'AND',
				array(
					'key'     => 'heberge_cri',
					'value'   => '1',
					'compare' => '!=',
				),
				array(
					'key'     => 'heberge_cri',
					'value'   => '"1"',
					'compare' => 'NOT LIKE',
				),
			),
		);
	}

	$meta_query = $query->get( 'meta_query' );
	if ( ! is_array( $meta_query ) || empty( $meta_query ) ) {
		$meta_query = array();
	}
	$meta_query[] = $clause;
	$query->set( 'meta_query', $meta_query );
}
add_action( 'pre_get_posts', 'cri_admin_filter_projets_heberges_query' );


/**
 * Image à la une d'un projet lié, utilisée en repli pour un article sans visuel.
 *
 * @param int|null $post_id Identifiant de l'article.
 * @return int Identifiant de l'image ou 0.
 */
function cri_linked_project_thumbnail_id( $post_id = null ) {
	$post_id = $post_id ? (int) $post_id : (int) get_the_ID();
	if ( ! $post_id || 'article' !== get_post_type( $post_id ) ) {
		return 0;
	}
	$linked = get_post_meta( $post_id, 'projet_lie', true );
	if ( ! $linked && function_exists( 'get_field' ) ) {
		$linked = get_field( 'projet_lie', $post_id, false );
	}
	if ( ! is_array( $linked ) ) {
		$linked = array( $linked );
	}
	foreach ( $linked as $project_id ) {
		$project_id = (int) $project_id;
		if ( $project_id > 0 && 'projet' === get_post_type( $project_id ) ) {
			$thumb_id = (int) get_post_thumbnail_id( $project_id );
			if ( $thumb_id ) {
				return $thumb_id;
			}
		}
	}
	return 0;
}

/**
 * Identifiant de l'image à la une, avec repli sur le projet lié pour les articles.
 *
 * @param int|null $post_id Identifiant du contenu.
 * @return int
 */
function cri_post_thumbnail_id_resolved( $post_id = null ) {
	$post_id  = $post_id ? (int) $post_id : (int) get_the_ID();
	$thumb_id = $post_id ? (int) get_post_thumbnail_id( $post_id ) : 0;
	if ( $thumb_id ) {
		return $thumb_id;
	}
	return cri_linked_project_thumbnail_id( $post_id );
}

/**
 * HTML de l'image à la une résolue (article ou projet lié).
 *
 * @param int|null $post_id Identifiant du contenu.
 * @param string   $size    Taille d'image.
 * @param array    $attr    Attributs HTML.
 * @return string
 */
function cri_post_thumbnail_html( $post_id = null, $size = 'cri-card', $attr = array() ) {
	$post_id  = $post_id ? (int) $post_id : (int) get_the_ID();
	$thumb_id = cri_post_thumbnail_id_resolved( $post_id );
	if ( ! $thumb_id ) {
		return '';
	}
	return wp_get_attachment_image( $thumb_id, $size, false, $attr );
}

/**
 * Message mis en avant sur les productions pédagogiques du Greta Auvergne — Agence 43.
 *
 * @param string $context Contexte d'affichage (home ou search).
 * @return string
 */
function cri_pedagogical_resources_notice_html( $context = '' ) {
	$classes = 'pedago-notice' . ( $context ? ' pedago-notice--' . sanitize_html_class( $context ) : '' );
	return '<aside class="' . esc_attr( $classes ) . '" aria-label="Productions pédagogiques du Greta Auvergne — Agence 43">'
		. '<p><strong>Le Greta Auvergne « Agence 43 » partage l’ensemble de ses productions pédagogiques.</strong> Guides pratiques, méthodes et outils pour l’éducation et la formation des adultes sont disponibles en téléchargement ou utilisables gratuitement en ligne.</p>'
		. '</aside>';
}


/**
 * Petit badge « Hébergé par le CRI » avec infobulle accessible.
 *
 * @param array $args Options : class, tabindex.
 * @return string
 */
function cri_hosted_badge_html( $args = array() ) {
	$args     = wp_parse_args( $args, array( 'class' => '', 'tabindex' => false ) );
	$classes  = 'hosted-mark' . ( $args['class'] ? ' ' . $args['class'] : '' );
	$tabindex = $args['tabindex'] ? ' tabindex="0"' : '';
	return '<span class="' . esc_attr( $classes ) . '" role="img" aria-label="Hébergé par le CRI"' . $tabindex . '>'
		. '<img class="hosted-mark__icon" src="' . esc_url( get_template_directory_uri() . '/assets/images/cri-icon-64.png' ) . '" alt="" width="24" height="24" loading="lazy" decoding="async">'
		. '<span class="hosted-mark__tip" aria-hidden="true">Hébergé par le CRI</span>'
		. '</span>';
}
