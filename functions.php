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
require_once get_template_directory() . '/inc/acf-fields.php';
require_once get_template_directory() . '/inc/theme-options.php';
require_once get_template_directory() . '/inc/site-pages.php';
require_once get_template_directory() . '/inc/media-library.php';
require_once get_template_directory() . '/inc/seo.php';
require_once get_template_directory() . '/inc/rest.php';
require_once get_template_directory() . '/inc/importer.php';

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
		register_nav_menus( array( 'footer' => 'Menu pied de page' ) );
	}
);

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
		'page'       => 'Page',
	);
	return isset( $labels[ $type ] ) ? $labels[ $type ] : 'Contenu';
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
