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
				'actualite'  => array( 'Actualité', 'Actualités', 'actus', 'dashicons-megaphone' ),
				'creation'   => array( 'Création', 'Outils et créations', 'outils', 'dashicons-lightbulb' ),
				'partenaire' => array( 'Partenaire', 'Partenaires', 'partenaires', 'dashicons-groups' ),
		);
		foreach ( $types as $slug => $cfg ) {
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
				'theme'         => array( 'Thème', 'Thèmes', 'theme', array( 'article', 'projet', 'actualite', 'creation' ), true ),
				'cofinancement' => array( 'Co-financement', 'Co-financements', 'cofinancement', array( 'projet' ), true ),
				'type_creation' => array( 'Type de création', 'Types de création', 'type-de-creation', array( 'creation' ), true ),
				'pays'          => array( 'Pays', 'Pays', 'pays', array( 'partenaire' ), false ),
				'nature'        => array( 'Nature', 'Natures', 'nature', array( 'partenaire' ), false ),
		);
		foreach ( $taxonomies as $slug => $cfg ) {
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
