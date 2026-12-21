<?php
/**
 * Éditeur de blocs : lien vers le site Drupal actuel pour comparaison.
 *
 * @package cri-wordpress-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Construit l'URL de la page correspondante sur l'ancien site Drupal.
 *
 * @param int $post_id Identifiant du contenu WordPress.
 * @return string URL ou chaîne vide.
 */
function cri_post_old_site_url( $post_id ) {
	$post_id = (int) $post_id;
	if ( ! $post_id ) {
		return '';
	}
	$path = trim( (string) get_post_meta( $post_id, '_cri_old_path', true ) );
	if ( '' === $path ) {
		$nid = (int) get_post_meta( $post_id, '_cri_source_nid', true );
		if ( $nid > 0 ) {
			$path = 'node/' . $nid;
		}
	}
	if ( '' === $path ) {
		return '';
	}
	if ( preg_match( '#^https?://#i', $path ) ) {
		return esc_url_raw( $path );
	}
	$url = 'https://conseil-recherche-innovation.net/' . ltrim( $path, '/' );
	if ( '/' !== substr( $url, -1 ) ) {
		$url .= '/';
	}
	return esc_url_raw( $url );
}

/**
 * Ajoute le panneau « Site actuel » à la colonne latérale de l'éditeur.
 */
add_action(
	'enqueue_block_editor_assets',
	function () {
		$post_id = 0;
		if ( isset( $_GET['post'] ) ) {
			$post_id = absint( wp_unslash( $_GET['post'] ) );
		} elseif ( isset( $_GET['post_ID'] ) ) {
			$post_id = absint( wp_unslash( $_GET['post_ID'] ) );
		} else {
			global $post;
			if ( $post instanceof WP_Post ) {
				$post_id = (int) $post->ID;
			}
		}
		wp_enqueue_script(
			'cri-editor-sidebar',
			get_stylesheet_directory_uri() . '/assets/js/editor-sidebar.js',
			array( 'wp-plugins', 'wp-editor', 'wp-edit-post', 'wp-element' ),
			CRI_THEME_VERSION,
			true
		);
		wp_localize_script(
			'cri-editor-sidebar',
			'criEditorSidebar',
			array(
				'oldUrl'    => cri_post_old_site_url( $post_id ),
				'siteUrl'   => 'https://conseil-recherche-innovation.net/',
				'oldLabel'  => 'Voir cette fiche sur le site actuel',
				'siteLabel' => 'Ouvrir le site actuel',
			)
		);
	}
);
