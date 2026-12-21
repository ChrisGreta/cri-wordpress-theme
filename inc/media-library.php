<?php
/**
 * Taxonomies de la médiathèque et intégration Media Library Assistant.
 *
 * @package cri-wordpress-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Définition des taxonomies d'attachement.
 *
 * @return array<string,array>
 */
function cri_media_taxonomies() {
		return array(
				'cri_media_projet'  => array(
						'singular'     => 'Projet média',
						'plural'       => 'Projets média',
						'slug'         => 'media-projet',
						'hierarchical' => true,
				),
				'cri_media_periode' => array(
						'singular'     => 'Période quinquennale',
						'plural'       => 'Périodes quinquennales',
						'slug'         => 'media-periode',
						'hierarchical' => false,
				),
				'cri_media_annee'   => array(
						'singular'     => 'Année',
						'plural'       => 'Années',
						'slug'         => 'media-annee',
						'hierarchical' => false,
				),
				'cri_media_format'  => array(
						'singular'     => 'Format',
						'plural'       => 'Formats',
						'slug'         => 'media-format',
						'hierarchical' => false,
				),
				'cri_media_libre'   => array(
						'singular'     => 'Banque d’images libres',
						'plural'       => 'Banques d’images libres',
						'slug'         => 'media-libre',
						'hierarchical' => false,
				),
		);
}

/**
 * Enregistre les taxonomies sur les médias.
 */
function cri_media_register_taxonomies() {
		foreach ( cri_media_taxonomies() as $taxonomy => $cfg ) {
				register_taxonomy(
						$taxonomy,
						array( 'attachment' ),
						array(
								'labels'                => array(
										'name'          => $cfg['plural'],
										'singular_name' => $cfg['singular'],
										'menu_name'     => $cfg['plural'],
										'all_items'     => 'Tous les ' . mb_strtolower( $cfg['plural'] ),
										'edit_item'     => 'Modifier ' . mb_strtolower( $cfg['singular'] ),
										'add_new_item'  => 'Ajouter ' . mb_strtolower( $cfg['singular'] ),
								),
								'public'                => false,
								'show_ui'               => true,
								'show_admin_column'     => true,
								'show_in_rest'          => true,
								'hierarchical'          => (bool) $cfg['hierarchical'],
								'query_var'             => false,
								'rewrite'               => false,
								'update_count_callback' => '_update_generic_term_count',
						)
				);
		}
}
add_action( 'init', 'cri_media_register_taxonomies', 10 );

/**
 * Banques d’images libres proposées pour qualifier les visuels ajoutés à la mise en page.
 *
 * @return array<string,string>
 */
function cri_media_free_sources() {
		return array(
				'pixabay'          => 'Pixabay',
				'unsplash'         => 'Unsplash',
				'pexels'           => 'Pexels',
				'wikimedia-commons'=> 'Wikimedia Commons',
				'stocksnap'        => 'StockSnap',
				'burst'            => 'Burst',
				'kaboompics'       => 'Kaboompics',
				'autre'            => 'Autre banque libre',
		);
}

/**
 * Liste des quinquennats (2001-2005, 2006-2010, ...).
 *
 * @return array<int,string>
 */
function cri_media_quinquennats() {
		$max_year = max( 2030, (int) wp_date( 'Y' ) );
		$periods  = array( 'Avant 2001' );
		for ( $start = 2001; $start <= $max_year; $start += 5 ) {
				$periods[] = $start . '-' . ( $start + 4 );
		}
		return $periods;
}

/**
 * Quinquennat correspondant à une année.
 *
 * @param int $year Année.
 * @return string
 */
function cri_media_period_for_year( $year ) {
		$year = (int) $year;
		if ( $year <= 0 ) {
				return '';
		}
		if ( $year < 2001 ) {
				return 'Avant 2001';
		}
		$start = 2001 + ( intdiv( $year - 2001, 5 ) * 5 );
		return $start . '-' . ( $start + 4 );
}

/**
 * Formats normalisés de la médiathèque.
 *
 * @return array<string,string>
 */
function cri_media_formats() {
		return array(
				'pdf'      => 'PDF',
				'image'    => 'Image',
				'audio'    => 'Audio',
				'video'    => 'Vidéo',
				'document' => 'Document',
				'archive'  => 'Archive',
				'autre'    => 'Autre',
		);
}

/**
 * Déduit le format d'un fichier depuis son type MIME et son extension.
 *
 * @param string $mime Type MIME.
 * @param string $name Nom ou chemin du fichier.
 * @return string Libellé du format.
 */
function cri_media_format_for_file( $mime, $name ) {
		$mime = strtolower( (string) $mime );
		$ext  = strtolower( (string) pathinfo( (string) $name, PATHINFO_EXTENSION ) );
		if ( 'application/pdf' === $mime || 'pdf' === $ext ) {
				return 'PDF';
		}
		if ( 0 === strpos( $mime, 'image/' ) || in_array( $ext, array( 'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp', 'avif' ), true ) ) {
				return 'Image';
		}
		if ( 0 === strpos( $mime, 'audio/' ) || in_array( $ext, array( 'mp3', 'wav', 'ogg', 'm4a', 'flac' ), true ) ) {
				return 'Audio';
		}
		if ( 0 === strpos( $mime, 'video/' ) || in_array( $ext, array( 'mp4', 'mov', 'avi', 'webm', 'mkv' ), true ) ) {
				return 'Vidéo';
		}
		if ( in_array( $ext, array( 'zip', 'rar', '7z', 'tar', 'gz' ), true ) ) {
				return 'Archive';
		}
		if ( in_array( $ext, array( 'doc', 'docx', 'odt', 'xls', 'xlsx', 'ods', 'ppt', 'pptx', 'odp', 'txt', 'rtf' ), true ) ) {
				return 'Document';
		}
		return 'Autre';
}

/**
 * Récupère le nom du format depuis une entrée de la carte média.
 *
 * @param array $entry Entrée de cri-media-map.json.
 * @return string
 */
function cri_media_format_from_entry( $entry ) {
		if ( ! empty( $entry['format'] ) ) {
				return (string) $entry['format'];
		}
		$name = ! empty( $entry['new_rel'] ) ? $entry['new_rel'] : ( isset( $entry['filename'] ) ? $entry['filename'] : '' );
		return cri_media_format_for_file( isset( $entry['mime'] ) ? $entry['mime'] : '', $name );
}

/**
 * Récupère l'année d'une entrée de la carte média.
 *
 * @param array $entry Entrée de la carte média.
 * @return int
 */
function cri_media_year_from_entry( $entry ) {
		if ( ! empty( $entry['year'] ) ) {
				return (int) $entry['year'];
		}
		$rel = isset( $entry['old_rel'] ) ? (string) $entry['old_rel'] : '';
		if ( preg_match( '#(?:^|/)((?:19|20)\d{2})(?=/|$)#', $rel, $m ) ) {
				return (int) $m[1];
		}
		$base = basename( $rel );
		if ( preg_match( '/(?:^|[^0-9])((?:19|20)\d{2})(?:[^0-9]|$)/', $base, $m ) ) {
				$candidate = (int) $m[1];
				$widths    = array( 480, 600, 640, 720, 768, 800, 1024, 1080, 1200, 1280, 1366, 1440, 1600, 1680, 1920, 2048, 2560, 3840 );
				$ext       = strtolower( (string) pathinfo( $base, PATHINFO_EXTENSION ) );
				if ( ! ( in_array( $candidate, $widths, true ) && in_array( $ext, array( 'jpg', 'jpeg', 'png', 'webp', 'gif' ), true ) ) ) {
						return $candidate;
				}
		}
		if ( ! empty( $entry['timestamp'] ) ) {
				return (int) wp_date( 'Y', (int) $entry['timestamp'] );
		}
		return 0;
}

/**
 * Crée un terme s'il n'existe pas et retourne son identifiant.
 *
 * @param string $name     Nom du terme.
 * @param string $taxonomy Taxonomie.
 * @param int    $parent   Parent éventuel.
 * @param string $slug     Slug éventuel.
 * @return int
 */
function cri_media_ensure_term( $name, $taxonomy, $parent = 0, $slug = '' ) {
		if ( ! taxonomy_exists( $taxonomy ) || '' === (string) $name ) {
				return 0;
		}
		$slug     = $slug ? sanitize_title( $slug ) : sanitize_title( $name );
		$existing = term_exists( $slug, $taxonomy, (int) $parent );
		if ( $existing ) {
				return (int) ( is_array( $existing ) ? $existing['term_id'] : $existing );
		}
		$created = wp_insert_term(
				$name,
				$taxonomy,
				array(
						'slug'   => $slug,
						'parent' => (int) $parent,
				)
		);
		if ( is_wp_error( $created ) ) {
				$existing = $created->get_error_data( 'term_exists' );
				return $existing ? (int) $existing : 0;
		}
		return (int) $created['term_id'];
}

/**
 * Année de début d'un projet (champ periode, sinon date de publication).
 *
 * @param int $post_id Projet.
 * @return int
 */
function cri_media_project_year( $post_id ) {
		$period = (string) get_post_meta( $post_id, 'periode', true );
		if ( preg_match( '/(19|20)\d{2}/', $period, $m ) ) {
				return (int) $m[0];
		}
		$timestamp = get_post_time( 'U', false, $post_id );
		return $timestamp ? (int) wp_date( 'Y', (int) $timestamp ) : 0;
}

/**
 * Crée ou met à jour les termes des projets, rangés sous leur quinquennat.
 *
 * @return array<int,int> post_id de projet => term_id.
 */
function cri_media_sync_project_terms() {
		if ( ! taxonomy_exists( 'cri_media_projet' ) ) {
				return array();
		}
		$map      = array();
		$projects = get_posts(
				array(
						'post_type'      => 'projet',
						'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
						'posts_per_page' => -1,
						'orderby'        => 'title',
						'order'          => 'ASC',
				)
		);
		foreach ( $projects as $project ) {
				$year   = cri_media_project_year( $project->ID );
				$period = cri_media_period_for_year( $year );
				$parent = 0;
				if ( $period ) {
						$parent = cri_media_ensure_term( $period, 'cri_media_projet', 0, sanitize_title( $period ) );
				}
				$slug  = $project->post_name ? $project->post_name : sanitize_title( $project->post_title );
				$found = get_terms(
						array(
								'taxonomy'   => 'cri_media_projet',
								'hide_empty' => false,
								'number'     => 1,
								'fields'     => 'ids',
								'meta_key'   => '_cri_projet_id',
								'meta_value' => (string) $project->ID,
						)
				);
				$term_id = ( ! is_wp_error( $found ) && ! empty( $found ) ) ? (int) $found[0] : 0;
				if ( $term_id ) {
						wp_update_term(
								$term_id,
								'cri_media_projet',
								array(
										'name'   => $project->post_title,
										'slug'   => $slug,
										'parent' => $parent,
								)
						);
				} else {
						$term_id = cri_media_ensure_term( $project->post_title, 'cri_media_projet', $parent, $slug );
						if ( $term_id ) {
								update_term_meta( $term_id, '_cri_projet_id', (int) $project->ID );
						}
				}
				if ( $term_id ) {
						update_term_meta( $term_id, '_cri_projet_periode', $period );
						$map[ (int) $project->ID ] = $term_id;
				}
		}
		return $map;
}

/**
 * Crée tous les termes de référence de la médiathèque.
 */
function cri_media_ensure_terms() {
		if ( ! taxonomy_exists( 'cri_media_projet' ) ) {
				return;
		}
		foreach ( cri_media_quinquennats() as $period ) {
				$slug = sanitize_title( $period );
				cri_media_ensure_term( $period, 'cri_media_projet', 0, $slug );
				cri_media_ensure_term( $period, 'cri_media_periode', 0, $slug );
		}
		foreach ( cri_media_formats() as $slug => $name ) {
				cri_media_ensure_term( $name, 'cri_media_format', 0, $slug );
		}
		foreach ( cri_media_free_sources() as $slug => $name ) {
				cri_media_ensure_term( $name, 'cri_media_libre', 0, $slug );
		}
		$max_year = max( 2026, (int) wp_date( 'Y' ) );
		for ( $year = 2001; $year <= $max_year; $year++ ) {
				cri_media_ensure_term( (string) $year, 'cri_media_annee', 0, (string) $year );
		}
		cri_media_sync_project_terms();
}

/**
 * Retrouve l'entrée de la carte média correspondant à un attachement.
 *
 * @param int $attachment_id Attachement.
 * @return array
 */
function cri_media_entry_for_attachment( $attachment_id ) {
		if ( ! function_exists( 'cri_import_media_manifest_index' ) ) {
				return array();
		}
		$index = cri_import_media_manifest_index();
		$rel   = (string) get_post_meta( $attachment_id, '_cri_import_source', true );
		if ( $rel && isset( $index[ $rel ] ) ) {
				return $index[ $rel ];
		}
		$fid = (string) get_post_meta( $attachment_id, '_cri_import_fid', true );
		if ( '' !== $fid ) {
				foreach ( $index as $entry ) {
						if ( isset( $entry['fid'] ) && (string) $entry['fid'] === $fid ) {
								return $entry;
						}
				}
		}
		return array();
}

/**
 * Affecte les taxonomies année, période et format à un attachement.
 *
 * @param int        $attachment_id Identifiant du média.
 * @param array|null $entry         Entrée éventuelle de la carte média.
 * @return bool
 */
function cri_media_assign_attachment_terms( $attachment_id, $entry = null ) {
		$attachment_id = (int) $attachment_id;
		if ( ! $attachment_id || 'attachment' !== get_post_type( $attachment_id ) ) {
				return false;
		}
		if ( null === $entry ) {
				$entry = cri_media_entry_for_attachment( $attachment_id );
		}
		if ( ! is_array( $entry ) ) {
				$entry = array();
		}
		$file_path = get_attached_file( $attachment_id );
		$mime      = get_post_mime_type( $attachment_id );
		$format    = cri_media_format_from_entry(
				array_merge(
						$entry,
						array(
								'mime'    => $mime ? $mime : ( isset( $entry['mime'] ) ? $entry['mime'] : '' ),
								'new_rel' => ! empty( $entry['new_rel'] ) ? $entry['new_rel'] : $file_path,
						)
				)
		);
		$format_map  = array_flip( cri_media_formats() );
		$format_slug = isset( $format_map[ $format ] ) ? $format_map[ $format ] : 'autre';
		$format_id   = cri_media_ensure_term( $format, 'cri_media_format', 0, $format_slug );
		if ( $format_id ) {
				wp_set_object_terms( $attachment_id, array( $format_id ), 'cri_media_format', false );
		}
		$year = cri_media_year_from_entry( $entry );
		if ( ! $year ) {
				$timestamp = get_post_time( 'U', false, $attachment_id );
				$year      = $timestamp ? (int) wp_date( 'Y', (int) $timestamp ) : 0;
		}
		if ( $year > 0 ) {
				$year_id = cri_media_ensure_term( (string) $year, 'cri_media_annee', 0, (string) $year );
				if ( $year_id ) {
						wp_set_object_terms( $attachment_id, array( $year_id ), 'cri_media_annee', false );
				}
				$period    = cri_media_period_for_year( $year );
				$period_id = cri_media_ensure_term( $period, 'cri_media_periode', 0, sanitize_title( $period ) );
				if ( $period_id ) {
						wp_set_object_terms( $attachment_id, array( $period_id ), 'cri_media_periode', false );
				}
		}
		if ( ! empty( $entry['timestamp'] ) && ! get_post_meta( $attachment_id, '_cri_import_timestamp', true ) ) {
				update_post_meta( $attachment_id, '_cri_import_timestamp', (int) $entry['timestamp'] );
		}
		return true;
}

/**
 * Construit la correspondance attachement => projets depuis les contenus.
 *
 * @param array<int,int> $project_map post_id de projet => term_id.
 * @return array<int,array<int,int>> attachment_id => term_ids de projet.
 */
function cri_media_project_relations( $project_map ) {
		$relations = array();
		$add       = function ( $attachment_id, $project_id ) use ( &$relations, $project_map ) {
				$attachment_id = (int) $attachment_id;
				$project_id    = (int) $project_id;
				if ( $attachment_id && isset( $project_map[ $project_id ] ) ) {
						$relations[ $attachment_id ][ $project_map[ $project_id ] ] = $project_map[ $project_id ];
				}
		};
		$posts = get_posts(
				array(
						'post_type'      => array( 'projet', 'creation', 'article' ),
						'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
						'posts_per_page' => -1,
				)
		);
		foreach ( $posts as $post ) {
				if ( 'projet' === $post->post_type ) {
						$project_ids = array( (int) $post->ID );
				} else {
						$linked      = get_post_meta( $post->ID, 'projet_lie', true );
						$project_ids = array_map( 'intval', is_array( $linked ) ? $linked : ( $linked ? array( $linked ) : array() ) );
				}
				if ( ! $project_ids ) {
						continue;
				}
				$thumbnail = (int) get_post_thumbnail_id( $post->ID );
				if ( $thumbnail ) {
						foreach ( $project_ids as $project_id ) {
								$add( $thumbnail, $project_id );
						}
				}
				$files = get_post_meta( $post->ID, 'fichiers', true );
				if ( is_array( $files ) ) {
						foreach ( $files as $row ) {
								$attachment_id = is_array( $row ) && isset( $row['fichier'] ) ? (int) $row['fichier'] : (int) $row;
								if ( $attachment_id ) {
										foreach ( $project_ids as $project_id ) {
												$add( $attachment_id, $project_id );
										}
								}
						}
				}
				$children = get_posts(
						array(
								'post_type'      => 'attachment',
								'post_status'    => 'inherit',
								'post_parent'    => $post->ID,
								'posts_per_page' => -1,
								'fields'         => 'ids',
						)
				);
				foreach ( $children as $attachment_id ) {
						foreach ( $project_ids as $project_id ) {
								$add( $attachment_id, $project_id );
						}
				}
		}
		return $relations;
}

/**
 * Réindexe toutes les taxonomies des médias importés et existants.
 *
 * @return array Rapport.
 */
function cri_media_sync_all() {
		if ( ! taxonomy_exists( 'cri_media_projet' ) ) {
				cri_media_register_taxonomies();
		}
		cri_media_ensure_terms();
		$project_map = cri_media_sync_project_terms();
		$relations   = cri_media_project_relations( $project_map );
		$attachments = get_posts(
				array(
						'post_type'      => 'attachment',
						'post_status'    => 'inherit',
						'posts_per_page' => -1,
						'fields'         => 'ids',
				)
		);
		$report = array(
				'attachments'      => 0,
				'year_assigned'    => 0,
				'period_assigned'  => 0,
				'format_assigned'  => 0,
				'project_assigned' => 0,
				'projects'         => count( $project_map ),
		);
		foreach ( $attachments as $attachment_id ) {
				$report['attachments']++;
				cri_media_assign_attachment_terms( (int) $attachment_id );
				$years = get_the_terms( $attachment_id, 'cri_media_annee' );
				$periods = get_the_terms( $attachment_id, 'cri_media_periode' );
				$formats = get_the_terms( $attachment_id, 'cri_media_format' );
				if ( is_array( $years ) && $years ) {
						$report['year_assigned']++;
				}
				if ( is_array( $periods ) && $periods ) {
						$report['period_assigned']++;
				}
				if ( is_array( $formats ) && $formats ) {
						$report['format_assigned']++;
				}
				if ( ! empty( $relations[ $attachment_id ] ) ) {
						$term_ids = array_values( array_unique( array_map( 'intval', $relations[ $attachment_id ] ) ) );
						wp_set_object_terms( $attachment_id, $term_ids, 'cri_media_projet', false );
						$report['project_assigned']++;
				}
		}
		$report['time'] = wp_date( 'Y-m-d H:i:s' );
		update_option( 'cri_media_last_sync', $report );
		return $report;
}

/**
 * Détecte la présence de Media Library Assistant.
 *
 * @return bool
 */
function cri_media_mla_active() {
		return defined( 'MLA_OPTION_PREFIX' ) || class_exists( 'MLACore' ) || defined( 'MLA_VERSION' );
}

/**
 * Ajoute les taxonomies CRI à la configuration de Media Library Assistant.
 *
 * @return bool True si MLA est actif et configuré.
 */
function cri_media_mla_configure() {
		if ( ! cri_media_mla_active() ) {
				return false;
		}
		$prefix      = defined( 'MLA_OPTION_PREFIX' ) ? MLA_OPTION_PREFIX : 'mla_';
		$option_name = $prefix . 'taxonomy_support';
		$option      = get_option( $option_name, array() );
		if ( ! is_array( $option ) ) {
				$option = array();
		}
		$option = wp_parse_args(
				$option,
				array(
						'tax_support'            => array(),
						'tax_quick_edit'         => array(),
						'tax_term_search'        => array(),
						'tax_flat_checklist'     => array(),
						'tax_checked_on_top'     => null,
						'tax_checklist_add_term' => array(),
						'tax_filter'             => 'cri_media_projet',
						'tax_metakey_sort'       => 'ASC',
						'tax_metakey'            => '',
				)
		);
		foreach ( array_keys( cri_media_taxonomies() ) as $taxonomy ) {
				$option['tax_support'][ $taxonomy ]     = 'checked';
				$option['tax_quick_edit'][ $taxonomy ]  = 'checked';
				$option['tax_term_search'][ $taxonomy ] = 'checked';
		}
		$option['tax_filter'] = 'cri_media_projet';
		update_option( $option_name, $option );
		return true;
}

/**
 * Migration automatique après mise à jour du thème et configuration MLA.
 */
function cri_media_maybe_upgrade() {
		if ( ! taxonomy_exists( 'cri_media_projet' ) ) {
				return;
		}
		if ( cri_media_mla_active() ) {
				cri_media_mla_configure();
		}
		$stored = (string) get_option( 'cri_media_taxonomy_version', '' );
		if ( CRI_THEME_VERSION === $stored ) {
				return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
				return;
		}
		@set_time_limit( 0 ); // phpcs:ignore
		cri_media_ensure_terms();
		cri_media_sync_all();
		update_option( 'cri_media_taxonomy_version', CRI_THEME_VERSION );
}
add_action( 'admin_init', 'cri_media_maybe_upgrade', 30 );

/**
 * Synchronise les termes des projets lorsqu'un projet est enregistré.
 *
 * @param int $post_id Projet.
 */
function cri_media_on_save_project( $post_id ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ! taxonomy_exists( 'cri_media_projet' ) ) {
				return;
		}
		cri_media_sync_project_terms();
}
add_action( 'save_post_projet', 'cri_media_on_save_project', 20 );

/**
 * Ajoute les filtres des taxonomies sur la médiathèque native.
 *
 * @param string $post_type Type courant.
 */
function cri_media_admin_filters( $post_type ) {
		if ( 'attachment' !== $post_type && ( ! isset( $GLOBALS['pagenow'] ) || 'upload.php' !== $GLOBALS['pagenow'] ) ) {
				return;
		}
		foreach ( cri_media_taxonomies() as $taxonomy => $cfg ) {
				$selected = ( isset( $_GET[ $taxonomy ] ) && is_scalar( $_GET[ $taxonomy ] ) ) ? absint( $_GET[ $taxonomy ] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				wp_dropdown_categories(
						array(
								'show_option_all' => 'Tous : ' . $cfg['plural'],
								'taxonomy'        => $taxonomy,
								'name'            => $taxonomy,
								'id'              => $taxonomy,
								'selected'        => $selected,
								'hierarchical'    => (bool) $cfg['hierarchical'],
								'hide_empty'      => false,
								'value_field'     => 'term_id',
								'show_count'      => true,
								'orderby'         => 'name',
								'order'           => 'ASC',
						)
				);
		}
}
add_action( 'restrict_manage_posts', 'cri_media_admin_filters' );

/**
 * Applique les filtres de taxonomie à la requête de la médiathèque native.
 *
 * @param WP_Query $query Requête.
 */
function cri_media_admin_filter_query( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() ) {
				return;
		}
		$is_upload = isset( $GLOBALS['pagenow'] ) && 'upload.php' === $GLOBALS['pagenow'];
		if ( 'attachment' !== $query->get( 'post_type' ) && ! $is_upload ) {
				return;
		}
		$tax_query = array();
		foreach ( array_keys( cri_media_taxonomies() ) as $taxonomy ) {
				if ( ! empty( $_GET[ $taxonomy ] ) && is_scalar( $_GET[ $taxonomy ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
						$tax_query[] = array(
								'taxonomy' => $taxonomy,
								'field'    => 'term_id',
								'terms'    => array( absint( $_GET[ $taxonomy ] ) ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended
						);
				}
		}
		if ( $tax_query ) {
				$query->set( 'tax_query', $tax_query );
		}
}
add_action( 'pre_get_posts', 'cri_media_admin_filter_query' );

/**
 * Ajoute les colonnes de taxonomie à la médiathèque native.
 *
 * @param array $columns Colonnes.
 * @return array
 */
function cri_media_admin_columns( $columns ) {
		$new   = array();
		$added = false;
		foreach ( $columns as $key => $label ) {
				$new[ $key ] = $label;
				if ( 'title' === $key ) {
						$new['cri_media_projet']  = 'Projet';
						$new['cri_media_periode'] = 'Période';
						$new['cri_media_annee']   = 'Année';
						$new['cri_media_format']  = 'Format';
						$new['cri_media_libre']   = 'Banque d’image';
						$added                    = true;
				}
		}
		if ( ! $added ) {
				$new['cri_media_projet']  = 'Projet';
				$new['cri_media_periode'] = 'Période';
				$new['cri_media_annee']   = 'Année';
				$new['cri_media_format']  = 'Format';
				$new['cri_media_libre']   = 'Banque d’image';
		}
		return $new;
}
add_filter( 'manage_upload_columns', 'cri_media_admin_columns' );

/**
 * Affiche les termes des taxonomies dans les colonnes de la médiathèque.
 *
 * @param string $column        Colonne.
 * @param int    $attachment_id Attachement.
 */
function cri_media_admin_column_content( $column, $attachment_id ) {
		if ( ! array_key_exists( $column, cri_media_taxonomies() ) ) {
				return;
		}
		$terms = get_the_terms( $attachment_id, $column );
		if ( is_wp_error( $terms ) || empty( $terms ) ) {
				echo '—';
				return;
		}
		$names = array();
		foreach ( $terms as $term ) {
				$names[] = esc_html( $term->name );
		}
		echo implode( ', ', $names ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'manage_upload_custom_column', 'cri_media_admin_column_content', 10, 2 );

/**
 * Classe automatiquement tout nouveau média importé ou déposé.
 *
 * @param int $attachment_id Attachement.
 */
function cri_media_on_add_attachment( $attachment_id ) {
		if ( taxonomy_exists( 'cri_media_annee' ) ) {
				cri_media_assign_attachment_terms( (int) $attachment_id );
		}
}
add_action( 'add_attachment', 'cri_media_on_add_attachment', 20 );
