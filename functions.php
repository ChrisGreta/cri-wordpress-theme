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
