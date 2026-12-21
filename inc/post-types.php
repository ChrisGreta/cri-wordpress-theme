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
								'has_archive'  => true,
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
