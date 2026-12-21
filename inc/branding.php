<?php
/**
 * Identité visuelle : logo et icône par défaut du thème.
 *
 * @package cri-wordpress-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * URL du logo complet livré avec le thème.
 *
 * @return string
 */
function cri_default_logo_url() {
	return get_template_directory_uri() . '/assets/images/cri-logo.png';
}

/**
 * URL d'une icône du site livrée avec le thème.
 *
 * @param int $size Taille demandée (64, 180 ou 512).
 * @return string
 */
function cri_default_icon_url( $size = 64 ) {
	$size = (int) $size;
	$file = 'cri-icon-64.png';
	if ( 512 === $size ) {
		$file = 'cri-icon-512.png';
	} elseif ( 180 === $size ) {
		$file = 'cri-icon-180.png';
	}
	return get_template_directory_uri() . '/assets/images/' . $file;
}

/**
 * Ajoute le favicon et l'icône Apple par défaut si aucun site icon WordPress n'est défini.
 *
 * @return void
 */
function cri_default_favicon_tags() {
	if ( function_exists( 'has_site_icon' ) && has_site_icon() ) {
		return;
	}
	$version = defined( 'CRI_THEME_VERSION' ) ? CRI_THEME_VERSION : '';
	$icon64  = add_query_arg( 'ver', $version, cri_default_icon_url( 64 ) );
	$icon180 = add_query_arg( 'ver', $version, cri_default_icon_url( 180 ) );
	echo '<link rel="icon" type="image/png" sizes="64x64" href="' . esc_url( $icon64 ) . '">' . "\n";
	echo '<link rel="apple-touch-icon" sizes="180x180" href="' . esc_url( $icon180 ) . '">' . "\n";
}
add_action( 'wp_head', 'cri_default_favicon_tags', 5 );
