<?php
/**
 * Types de contenu et taxonomies du CRI.
 *
 * @package cri-wordpress-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Déclare les types de contenu et taxonomies.
 */
function cri_register_content_model() {
		$types = array(
				'article'    => array( 'Article', 'Articles', 'articles', 'dashicons-edit-page' ),
				'projet'     => array( 'Projet', 'Projets', 'projets', 'dashicons-portfolio' ),
				'creation'   => array( 'Création', 'Outils et créations', 'outils', 'dashicons-lightbulb' ),
				'partenaire' => array( 'Partenaire', 'Partenaires', 'partenaires', 'dashicons-groups' ),
				'collaborateur' => array( 'Collaborateur', 'Collaborateurs', 'collaborateurs', 'dashicons-admin-users' ),
		);
		foreach ( $types as $slug => $cfg ) {
				if ( post_type_exists( $slug ) ) {
						continue;
				}
				register_post_type(
						$slug,
						array(
								'labels'       => array(
										'name'          => $cfg[1],
										'singular_name' => $cfg[0],
										'add_new_item'  => 'Ajouter un ' . mb_strtolower( $cfg[0] ),
										'edit_item'     => 'Modifier le ' . mb_strtolower( $cfg[0] ),
										'all_items'     => 'Tous les ' . mb_strtolower( $cfg[1] ),
										'menu_name'     => $cfg[1],
								),
								'public'       => true,
								'show_in_rest' => true,
								'has_archive'  => 'collaborateur' !== $slug,
								'rewrite'      => array( 'slug' => $cfg[2], 'with_front' => false ),
								'menu_icon'    => $cfg[3],
								'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'custom-fields' ),
						)
				);
		}
		$taxonomies = array(
				'theme'         => array( 'Thème', 'Thèmes', 'theme', array( 'article', 'projet', 'creation' ), true ),
				'cofinancement' => array( 'Co-financement', 'Co-financements', 'cofinancement', array( 'projet' ), true ),
				'type_creation' => array( 'Type de création', 'Types de création', 'type-de-creation', array( 'creation' ), true ),
				'pays'          => array( 'Pays', 'Pays', 'pays', array( 'partenaire' ), false ),
				'nature'        => array( 'Nature', 'Natures', 'nature', array( 'partenaire' ), false ),
				'langue'        => array( 'Langue', 'Langues', 'langue', array( 'partenaire' ), false ),
		);
		foreach ( $taxonomies as $slug => $cfg ) {
				if ( taxonomy_exists( $slug ) ) {
						continue;
				}
				register_taxonomy(
						$slug,
						$cfg[3],
						array(
								'labels'       => array( 'name' => $cfg[1], 'singular_name' => $cfg[0], 'menu_name' => $cfg[1] ),
								'public'       => true,
								'show_in_rest' => true,
								'hierarchical' => $cfg[4],
								'rewrite'      => array( 'slug' => $cfg[2], 'with_front' => false ),
						)
				);
		}
}
add_action( 'init', 'cri_register_content_model', 5 );

/**
 * Rafraîchit les permaliens une seule fois après chaque mise à jour du thème.
 */
function cri_maybe_flush_rewrite_rules() {
	if ( ! defined( 'CRI_THEME_VERSION' ) ) {
		return;
	}
	if ( get_option( 'cri_rewrite_rules_version' ) === CRI_THEME_VERSION ) {
		return;
	}
	flush_rewrite_rules( false );
	update_option( 'cri_rewrite_rules_version', CRI_THEME_VERSION );
}
add_action( 'init', 'cri_maybe_flush_rewrite_rules', 99 );

/**
 * Redirige l’ancienne archive du trombinoscope vers la page du laboratoire.
 */
function cri_redirect_removed_collaborateur_archive() {
	if ( ! is_404() && ! is_post_type_archive( 'collaborateur' ) ) {
		return;
	}
	$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Chemin analysé puis comparé à une valeur fixe.
	$path        = wp_parse_url( (string) $request_uri, PHP_URL_PATH );
	$home_path   = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	if ( ! is_string( $path ) || ! is_string( $home_path ) ) {
		return;
	}
	$relative = $path;
	if ( '' !== $home_path && '/' !== $home_path && 0 === strpos( $path, $home_path ) ) {
		$relative = substr( $path, strlen( $home_path ) );
	}
	if ( 'collaborateurs' !== trim( $relative, '/' ) ) {
		return;
	}
	$lab_page = get_page_by_path( 'le-laboratoire-pedagogique-du-greta-du-velay-cri' );
	if ( $lab_page instanceof WP_Post ) {
		wp_safe_redirect( get_permalink( $lab_page ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'cri_redirect_removed_collaborateur_archive', 1 );

add_action(
		'after_switch_theme',
		function () {
				cri_register_content_model();
				if ( function_exists( 'cri_import_install' ) ) {
						cri_import_install();
				}
				if ( function_exists( 'cri_media_register_taxonomies' ) && ! taxonomy_exists( 'cri_media_projet' ) ) {
						cri_media_register_taxonomies();
				}
				if ( function_exists( 'cri_media_ensure_terms' ) ) {
						cri_media_ensure_terms();
				}
				flush_rewrite_rules();
		}
);

/**
 * Identifiants Drupal des pages de collaborateurs à placer dans leur type dédié.
 *
 * @return int[]
 */
function cri_collaborator_source_nids() {
		return array( 9, 87, 482, 501, 529, 549 );
}

/**
 * Fusionne les contenus de l'ancien type actualite dans article.
 *
 * Exécuté une seule fois lors de la mise à jour vers la version 1.4.0.
 */
function cri_migrate_actualites_to_articles() {
		if ( get_option( 'cri_actualites_merged' ) ) {
				return;
		}
		global $wpdb;
		$ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'actualite'" );
		foreach ( $ids as $id ) {
				$wpdb->update( $wpdb->posts, array( 'post_type' => 'article' ), array( 'ID' => (int) $id ), array( '%s' ), array( '%d' ) );
				clean_post_cache( (int) $id );
		}
		if ( $ids ) {
				flush_rewrite_rules( false );
		}
		update_option( 'cri_actualites_merged', $ids ? count( $ids ) : 1 );
}
add_action( 'init', 'cri_migrate_actualites_to_articles', 20 );

/**
 * Déplace les pages de collaborateurs déjà importées vers le type collaborateur.
 */
function cri_migrate_pages_to_collaborateurs() {
		if ( get_option( 'cri_collaborators_migrated' ) ) {
				return;
		}
		global $wpdb;
		$table = function_exists( 'cri_import_table' ) ? cri_import_table() : $wpdb->prefix . 'cri_import_map';
		$ids   = array();
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table ) {
				foreach ( cri_collaborator_source_nids() as $nid ) {
						$target = (int) $wpdb->get_var( $wpdb->prepare( "SELECT target_id FROM $table WHERE batch=%s AND object_type=%s AND source_id=%s ORDER BY id DESC LIMIT 1", 'drupal7', 'post', (string) $nid ) );
						if ( $target ) {
								$ids[] = $target;
						}
				}
		}
		$moved = 0;
		foreach ( array_unique( $ids ) as $id ) {
				if ( 'page' === get_post_type( (int) $id ) ) {
						$wpdb->update( $wpdb->posts, array( 'post_type' => 'collaborateur' ), array( 'ID' => (int) $id ), array( '%s' ), array( '%d' ) );
						clean_post_cache( (int) $id );
						$moved++;
				}
		}
		flush_rewrite_rules( false );
		update_option( 'cri_collaborators_migrated', $moved ? $moved : 1 );
}
add_action( 'init', 'cri_migrate_pages_to_collaborateurs', 21 );
