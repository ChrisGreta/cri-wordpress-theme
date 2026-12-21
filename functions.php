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
require_once get_template_directory() . '/inc/site-pages.php';
require_once get_template_directory() . '/inc/media-library.php';
require_once get_template_directory() . '/inc/seo.php';
require_once get_template_directory() . '/inc/rest.php';
require_once get_template_directory() . '/inc/importer.php';
require_once get_template_directory() . '/inc/editor.php';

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
				array( 'Accueil', home_url( '/' ) ),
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

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'cri-flags', get_template_directory_uri() . '/assets/css/flags.css', array(), CRI_THEME_VERSION );
		wp_enqueue_style( 'cri-main', get_template_directory_uri() . '/assets/css/main.css', array( 'cri-flags' ), CRI_THEME_VERSION );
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
