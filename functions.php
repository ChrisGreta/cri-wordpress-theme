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
				register_nav_menus(
						array(
								'primary' => 'Menu principal',
								'footer'  => 'Menu pied de page',
						)
				);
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
 * Réglages du customizer : accent principal et accent d'action.
 */
add_action(
		'customize_register',
		function ( $wp_customize ) {
				$wp_customize->add_section(
						'cri_colors',
						array(
								'title'       => 'Couleurs CRI × Greta Auvergne',
								'description' => 'Surcharges des accents de la palette définie dans theme.json.',
								'priority'    => 40,
						)
				);
				$wp_customize->add_setting( 'cri_accent_color', array( 'default' => '#0A5A96', 'sanitize_callback' => 'sanitize_hex_color' ) );
				$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'cri_accent_color', array( 'label' => 'Bleu CRI (liens et boutons principaux)', 'section' => 'cri_colors' ) ) );
				$wp_customize->add_setting( 'cri_cta_color', array( 'default' => '#A61E35', 'sanitize_callback' => 'sanitize_hex_color' ) );
				$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'cri_cta_color', array( 'label' => 'Rouge Greta (boutons d’action)', 'section' => 'cri_colors' ) ) );
		}
);

add_action(
		'wp_head',
		function () {
				$primary = get_theme_mod( 'cri_accent_color', '#0A5A96' );
				$cta     = get_theme_mod( 'cri_cta_color', '#A61E35' );
				printf( '<style id="cri-colors">:root{--cri-primary:%1$s;--wp--preset--color--primary:%1$s;--cri-accent:%2$s;--wp--preset--color--accent:%2$s;}</style>', esc_attr( $primary ), esc_attr( $cta ) );
		},
		20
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
