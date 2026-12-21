<?php
/**
 * Outil d'import réversible Drupal 7 → WordPress.
 *
 * @package cri-wordpress-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Nom de la table de correspondance.
 *
 * @return string
 */
function cri_import_table() {
		global $wpdb;
		return $wpdb->prefix . 'cri_import_map';
}

/**
 * Crée la table de correspondance (idempotent).
 */
function cri_import_install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = cri_import_table();
		$charset = $wpdb->get_charset_collate();
		$sql     = "CREATE TABLE $table (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			batch varchar(64) NOT NULL,
			object_type varchar(20) NOT NULL,
			source_id varchar(191) NOT NULL,
			target_id bigint(20) unsigned NOT NULL DEFAULT 0,
			note varchar(191) NOT NULL DEFAULT '',
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY batch_type (batch,object_type),
			KEY source_lookup (object_type,source_id(100)),
			KEY target_lookup (target_id)
		) $charset;";
		dbDelta( $sql );
		update_option( 'cri_import_db_version', '1.0.0' );
}

add_action(
		'init',
		function () {
				if ( '1.0.0' !== get_option( 'cri_import_db_version' ) ) {
						cri_import_install();
				}
		},
		20
);

/**
 * Identifiant cible enregistré pour un objet source.
 *
 * @param string $batch       Lot.
 * @param string $object_type post, partner, attachment ou term.
 * @param string $source_id   Identifiant source.
 * @return int
 */
function cri_import_map_get( $batch, $object_type, $source_id ) {
		global $wpdb;
		$table = cri_import_table();
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT target_id FROM $table WHERE batch=%s AND object_type=%s AND source_id=%s ORDER BY id DESC LIMIT 1", $batch, $object_type, $source_id ) );
}

/**
 * Enregistre ou met à jour la correspondance source → cible.
 *
 * @param string $batch       Lot.
 * @param string $object_type Type d'objet.
 * @param string $source_id   Identifiant source.
 * @param int    $target_id   Identifiant WordPress.
 * @param string $note        Taxonomie pour les termes.
 */
function cri_import_map_set( $batch, $object_type, $source_id, $target_id, $note = '' ) {
		global $wpdb;
		$table = cri_import_table();
		$id    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE batch=%s AND object_type=%s AND source_id=%s ORDER BY id DESC LIMIT 1", $batch, $object_type, $source_id ) );
		if ( $id ) {
				$wpdb->update( $table, array( 'target_id' => (int) $target_id, 'note' => $note ), array( 'id' => $id ), array( '%d', '%s' ), array( '%d' ) );
		} else {
				$wpdb->insert( $table, array( 'batch' => $batch, 'object_type' => $object_type, 'source_id' => $source_id, 'target_id' => (int) $target_id, 'note' => $note, 'created_at' => current_time( 'mysql' ) ), array( '%s', '%s', '%s', '%d', '%s', '%s' ) );
		}
}

/**
 * Charge le paquet de contenu normalisé.
 *
 * @return array
 */
function cri_import_bundle() {
		static $bundle = null;
		if ( null === $bundle ) {
				$file   = get_template_directory() . '/import/cri-content.json';
				$bundle = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : array();
				if ( ! is_array( $bundle ) ) {
						$bundle = array();
				}
		}
		return $bundle;
}

/**
 * Dossier des médias déposé à la racine du site.
 *
 * @param string|null $source Chemin explicite.
 * @return string
 */
function cri_import_media_dir( $source = null ) {
		$dir = $source ? $source : trailingslashit( ABSPATH ) . 'cri-import-media';
		return untrailingslashit( apply_filters( 'cri_import_media_dir', $dir ) );
}

/**
 * Chemin relatif à partir d'un uri Drupal public:// ou d'une URL /sites/default/files/.
 *
 * @param string $uri Uri ou chemin.
 * @return string
 */
function cri_import_rel_from_uri( $uri ) {
		$rel = preg_replace( '#^public://#', '', trim( (string) $uri ) );
		$rel = preg_replace( '#^/?sites/default/files/#', '', $rel );
		$rel = ltrim( $rel, '/' );
		return rawurldecode( $rel );
}

/**
 * Liste des fichiers référencés par le paquet (logos, pièces jointes, images des corps).
 *
 * @return array<string,string> chemin relatif => nom de fichier.
 */
function cri_import_referenced_files() {
		$bundle = cri_import_bundle();
		$refs   = array();
		foreach ( ( $bundle['nodes'] ?? array() ) as $node ) {
				foreach ( ( $node['logos'] ?? array() ) as $logo ) {
						if ( ! empty( $logo['uri'] ) ) {
								$rel         = cri_import_rel_from_uri( $logo['uri'] );
								$refs[ $rel ] = $logo['filename'] ?? basename( $rel );
						}
				}
				foreach ( ( $node['fichiers'] ?? array() ) as $fic ) {
						if ( ! empty( $fic['uri'] ) ) {
								$rel         = cri_import_rel_from_uri( $fic['uri'] );
								$refs[ $rel ] = $fic['filename'] ?? basename( $rel );
						}
				}
				if ( ! empty( $node['body_html'] ) && preg_match_all( '#(?:https?://(?:www\.)?conseil-recherche-innovation\.net)?/sites/default/files/([^"\'\s<>]+)#i', $node['body_html'], $m ) ) {
						foreach ( $m[1] as $rel ) {
								$rel         = rawurldecode( $rel );
								$refs[ $rel ] = basename( $rel );
						}
				}
		}
		return $refs;
}

/**
 * Importe les médias depuis un dossier local (racine du site par défaut).
 *
 * @param string $batch Lot.
 * @param array  $args  source, dry_run, all.
 * @return array Rapport.
 */
function cri_import_media( $batch = 'drupal7', $args = array() ) {
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$args      = wp_parse_args( $args, array( 'source' => null, 'dry_run' => false, 'all' => false ) );
		$source    = cri_import_media_dir( $args['source'] );
		$dry       = ! empty( $args['dry_run'] );
		$report    = array( 'source' => $source, 'source_exists' => is_dir( $source ), 'referenced' => 0, 'present' => 0, 'missing' => array(), 'imported' => 0, 'skipped' => 0, 'would_import' => 0, 'errors' => array() );
		if ( ! is_dir( $source ) ) {
				return $report;
		}
		if ( ! $dry ) {
				$ht = $source . '/.htaccess';
				if ( ! file_exists( $ht ) ) {
						@file_put_contents( $ht, "Require all denied\n" ); // phpcs:ignore
				}
		}
		$files = array();
		if ( ! empty( $args['all'] ) ) {
				$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $source, FilesystemIterator::SKIP_DOTS ) );
				foreach ( $it as $file ) {
						if ( $file->isFile() && '.htaccess' !== $file->getFilename() ) {
								$rel           = ltrim( str_replace( '\\', '/', substr( $file->getPathname(), strlen( $source ) ) ), '/' );
								$files[ $rel ] = $file->getFilename();
						}
				}
		} else {
				$files = cri_import_referenced_files();
		}
		$report['referenced'] = count( $files );
		$uploads              = wp_upload_dir();
		foreach ( $files as $rel => $filename ) {
				$src = $source . '/' . $rel;
				if ( ! is_file( $src ) ) {
						$report['missing'][] = $rel;
						continue;
				}
				$report['present']++;
				$existing = cri_import_map_get( $batch, 'attachment', $rel );
				if ( $existing && get_post( $existing ) ) {
						$report['skipped']++;
						continue;
				}
				$hash    = hash_file( 'sha256', $src );
				$dupes   = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_cri_import_sha256', 'meta_value' => $hash ) );
				if ( $dupes ) {
						cri_import_map_set( $batch, 'attachment', $rel, (int) $dupes[0] );
						$report['skipped']++;
						continue;
				}
				if ( $dry ) {
						$report['would_import']++;
						continue;
				}
				$dest_rel = 'cri-import/' . $rel;
				$dest     = trailingslashit( $uploads['basedir'] ) . $dest_rel;
				if ( ! wp_mkdir_p( dirname( $dest ) ) || ! copy( $src, $dest ) ) {
						$report['errors'][] = 'Copie impossible : ' . $rel;
						continue;
				}
				$ftype = wp_check_filetype( $dest );
				$mime  = $ftype['type'] ? $ftype['type'] : 'application/octet-stream';
				$att   = wp_insert_attachment(
						array(
								'post_mime_type' => $mime,
								'post_title'     => pathinfo( $filename, PATHINFO_FILENAME ),
								'post_content'   => '',
								'post_status'    => 'inherit',
								'guid'           => trailingslashit( $uploads['baseurl'] ) . $dest_rel,
						),
						$dest
				);
				if ( is_wp_error( $att ) || ! $att ) {
						$report['errors'][] = 'Attachement impossible : ' . $rel;
						continue;
				}
				$meta = wp_generate_attachment_metadata( $att, $dest );
				if ( $meta ) {
						wp_update_attachment_metadata( $att, $meta );
				}
				update_post_meta( $att, '_cri_import_source', $rel );
				update_post_meta( $att, '_cri_import_batch', $batch );
				update_post_meta( $att, '_cri_import_sha256', $hash );
				cri_import_map_set( $batch, 'attachment', $rel, (int) $att );
				$report['imported']++;
		}
		return $report;
}

/**
 * Nettoie le HTML Drupal : retire scripts, styles, attributs de présentation et classes.
 *
 * @param string $html HTML source.
 * @return string
 */
function cri_import_clean_html( $html ) {
		$html = trim( (string) $html );
		if ( '' === $html || ! class_exists( 'DOMDocument' ) ) {
				return $html;
		}
		$dom      = new DOMDocument( '1.0', 'UTF-8' );
		$previous = libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="utf-8" ?><div id="cri-clean-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );
		$xpath = new DOMXPath( $dom );
		foreach ( $xpath->query( '//script|//style|//noscript' ) as $bad ) {
				$bad->parentNode->removeChild( $bad );
		}
		$allowed = array( 'href', 'src', 'alt', 'title', 'colspan', 'rowspan', 'target', 'rel', 'datetime', 'cite', 'allowfullscreen', 'frameborder', 'allow', 'width', 'height' );
		foreach ( $xpath->query( '//*' ) as $el ) {
				if ( ! $el->attributes ) {
						continue;
				}
				$names = array();
				foreach ( $el->attributes as $attr ) {
						$names[] = $attr->nodeName;
				}
				foreach ( $names as $name ) {
						if ( ! in_array( strtolower( $name ), $allowed, true ) ) {
								$el->removeAttribute( $name );
						}
				}
				$tag = strtolower( $el->nodeName );
				if ( 'a' === $tag && $el->getAttribute( 'href' ) ) {
						$href  = $el->getAttribute( 'href' );
						$parts = wp_parse_url( $href );
						if ( ! empty( $parts['host'] ) && in_array( strtolower( $parts['host'] ), array( 'conseil-recherche-innovation.net', 'www.conseil-recherche-innovation.net' ), true ) ) {
								$el->setAttribute( 'href', ( $parts['path'] ?? '/' ) . ( isset( $parts['query'] ) ? '?' . $parts['query'] : '' ) );
						}
				}
				if ( in_array( $tag, array( 'iframe', 'video', 'audio' ), true ) ) {
						$el->removeAttribute( 'width' );
						$el->removeAttribute( 'height' );
				}
		}
		$root  = $dom->getElementById( 'cri-clean-root' );
		$clean = '';
		if ( $root ) {
				foreach ( $root->childNodes as $child ) {
						$clean .= $dom->saveHTML( $child );
				}
		}
		return trim( $clean );
}

/**
 * Crée ou retrouve les termes d'une taxonomie.
 *
 * @param array  $names    Noms.
 * @param string $taxonomy Taxonomie.
 * @param string $batch    Lot.
 * @param array  $report   Rapport par référence.
 * @return int[]
 */
function cri_import_terms( $names, $taxonomy, $batch, &$report ) {
		$ids = array();
		foreach ( (array) $names as $name ) {
				$name = trim( (string) $name );
				if ( '' === $name ) {
						continue;
				}
				$exists = term_exists( $name, $taxonomy );
				if ( is_array( $exists ) ) {
						$tid = (int) $exists['term_id'];
				} elseif ( $exists ) {
						$tid = (int) $exists;
				} else {
						$new = wp_insert_term( $name, $taxonomy );
						if ( is_wp_error( $new ) ) {
								$term = get_term_by( 'name', $name, $taxonomy );
								$tid  = $term ? (int) $term->term_id : 0;
						} else {
								$tid = (int) $new['term_id'];
								$report['terms_created']++;
						}
				}
				if ( $tid ) {
						cri_import_map_set( $batch, 'term', $taxonomy . ':' . sanitize_title( $name ), $tid, $taxonomy );
						$ids[] = $tid;
				}
		}
		return array_values( array_unique( $ids ) );
}

/**
 * Extrait les liens partenaires d'une liste HTML Drupal.
 *
 * @param string $html HTML du champ partners.
 * @return array<int,array{name:string,url:string}>
 */
function cri_import_parse_partners( $html ) {
		$out = array();
		if ( ! trim( (string) $html ) ) {
				return $out;
		}
		$dom      = new DOMDocument( '1.0', 'UTF-8' );
		$previous = libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="utf-8" ?><div>' . $html . '</div>' );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );
		foreach ( $dom->getElementsByTagName( 'a' ) as $a ) {
				$name = trim( preg_replace( '/\s+/u', ' ', str_replace( "\xc2\xa0", ' ', $a->textContent ) ) );
				$url  = trim( $a->getAttribute( 'href' ) );
				if ( '' !== $name && '' !== $url ) {
						$out[] = array( 'name' => $name, 'url' => $url );
				}
		}
		return $out;
}

/**
 * Lance l'import complet (contenus, termes, médias, relations, liens).
 *
 * @param array $args batch, dry_run, skip_media, source, all.
 * @return array Rapport.
 */
function cri_import_run( $args = array() ) {
		$args = wp_parse_args( $args, array( 'batch' => 'drupal7', 'dry_run' => false, 'skip_media' => false, 'source' => null, 'all' => false ) );
		$batch = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $args['batch'] );
		$batch = $batch ? $batch : 'drupal7';
		$dry   = ! empty( $args['dry_run'] );
		cri_import_install();
		$report = array( 'batch' => $batch, 'dry_run' => $dry, 'posts_created' => 0, 'posts_updated' => 0, 'terms_created' => 0, 'partners_created' => 0, 'partners_linked' => 0, 'relations' => 0, 'links_rewritten' => 0, 'unresolved_logos' => 0, 'unresolved_files' => 0, 'warnings' => array(), 'media' => array() );
		if ( empty( $args['skip_media'] ) ) {
				$report['media'] = cri_import_media( $batch, array( 'source' => $args['source'], 'dry_run' => $dry, 'all' => ! empty( $args['all'] ) ) );
		}
		if ( $dry ) {
				return $report;
		}
		$bundle = cri_import_bundle();
		$nodes  = isset( $bundle['nodes'] ) ? $bundle['nodes'] : array();

		// Passe 1 : contenus, termes et champs.
		foreach ( $nodes as $node ) {
				$pid      = cri_import_map_get( $batch, 'post', $node['nid'] );
				$existing = $pid ? get_post( $pid ) : null;
				$content  = cri_import_clean_html( isset( $node['body_html'] ) ? $node['body_html'] : '' );
				$slug     = '';
				if ( ! empty( $node['alias'] ) ) {
						$slug = basename( untrailingslashit( $node['alias'] ) );
				}
				if ( ! $slug ) {
						$slug = sanitize_title( $node['title'] );
				}
				$postarr = array(
						'post_type'    => $node['type'],
						'post_title'   => $node['title'],
						'post_content' => wp_slash( $content ),
						'post_excerpt' => wp_slash( isset( $node['description_courte'] ) ? (string) $node['description_courte'] : '' ),
						'post_status'  => $node['wp_status'],
						'post_name'    => $slug,
				);
				if ( $existing ) {
						$postarr['ID'] = $pid;
						$result        = wp_update_post( $postarr, true );
						$report['posts_updated']++;
				} else {
						$postarr['post_date']     = wp_date( 'Y-m-d H:i:s', (int) $node['created'] );
						$postarr['post_date_gmt'] = gmdate( 'Y-m-d H:i:s', (int) $node['created'] );
						$result                   = wp_insert_post( $postarr, true );
						if ( ! is_wp_error( $result ) ) {
								$pid = (int) $result;
								cri_import_map_set( $batch, 'post', $node['nid'], $pid );
								$report['posts_created']++;
						}
				}
				if ( is_wp_error( $result ) || ! $pid ) {
						$report['warnings'][] = 'Post ' . $node['nid'] . ' : ' . ( is_wp_error( $result ) ? $result->get_error_message() : 'identifiant vide' );
						continue;
				}
				update_post_meta( $pid, '_cri_import_batch', $batch );
				update_post_meta( $pid, '_cri_source_nid', $node['nid'] );
				update_post_meta( $pid, '_cri_old_path', isset( $node['alias'] ) ? $node['alias'] : '' );
				update_post_meta( $pid, '_cri_original_html', wp_slash( isset( $node['body_html'] ) ? (string) $node['body_html'] : '' ) );
				foreach ( array( 'description_courte', 'credit', 'date_actu', 'date_fin', 'periode', 'statut', 'logo_explicite' ) as $key ) {
						if ( isset( $node[ $key ] ) && '' !== (string) $node[ $key ] ) {
								update_post_meta( $pid, $key, $node[ $key ] );
								if ( function_exists( 'update_field' ) ) {
										update_field( $key, $node[ $key ], $pid );
								}
						}
				}
				$site = '';
				if ( ! empty( $node['site_web']['url'] ) ) {
						$site = $node['site_web']['url'];
				} elseif ( ! empty( $node['site_web_projet']['url'] ) ) {
						$site = $node['site_web_projet']['url'];
				}
				if ( $site ) {
						$site = esc_url_raw( $site );
						update_post_meta( $pid, 'site_web', $site );
						if ( function_exists( 'update_field' ) ) {
								update_field( 'site_web', $site, $pid );
						}
				}
				$tax_map = array( 'theme' => 'themes', 'cofinancement' => 'cofinancements', 'type_creation' => 'types_produit' );
				foreach ( $tax_map as $taxonomy => $node_key ) {
						$names = isset( $node[ $node_key ] ) ? (array) $node[ $node_key ] : array();
						if ( ! $names ) {
								continue;
						}
						$ids = cri_import_terms( $names, $taxonomy, $batch, $report );
						if ( $ids ) {
								wp_set_object_terms( $pid, $ids, $taxonomy );
						}
				}
				$thumb = 0;
				if ( ! empty( $node['logos'] ) ) {
						foreach ( $node['logos'] as $logo ) {
								if ( empty( $logo['uri'] ) ) {
										continue;
								}
								$att = cri_import_map_get( $batch, 'attachment', cri_import_rel_from_uri( $logo['uri'] ) );
								if ( $att && wp_get_attachment_url( $att ) ) {
										$thumb = $att;
										if ( ! empty( $logo['alt'] ) ) {
												update_post_meta( $att, '_wp_attachment_image_alt', $logo['alt'] );
										}
										break;
								}
						}
						if ( $thumb ) {
								set_post_thumbnail( $pid, $thumb );
						} else {
								$report['unresolved_logos']++;
						}
				}
				$rows = array();
				if ( ! empty( $node['fichiers'] ) ) {
						foreach ( $node['fichiers'] as $fic ) {
								if ( empty( $fic['uri'] ) ) {
										continue;
								}
								$att = cri_import_map_get( $batch, 'attachment', cri_import_rel_from_uri( $fic['uri'] ) );
								if ( $att && wp_get_attachment_url( $att ) ) {
										$rows[] = array( 'fichier' => (int) $att, 'description' => isset( $fic['description'] ) ? (string) $fic['description'] : '' );
								} else {
										$report['unresolved_files']++;
								}
						}
				}
				if ( $rows ) {
						update_post_meta( $pid, 'fichiers', $rows );
						if ( function_exists( 'update_field' ) ) {
								update_field( 'fichiers', $rows, $pid );
						}
				}
		}

		// Passe 2 : relations projet lié et partenaires.
		foreach ( $nodes as $node ) {
				$pid = cri_import_map_get( $batch, 'post', $node['nid'] );
				if ( ! $pid ) {
						continue;
				}
				if ( ! empty( $node['projet_nids'] ) ) {
						$ids = array();
						foreach ( (array) $node['projet_nids'] as $pnid ) {
								$target = cri_import_map_get( $batch, 'post', (string) $pnid );
								if ( $target ) {
										$ids[] = $target;
								}
						}
						if ( $ids ) {
								$ids = array_values( array_unique( $ids ) );
								update_post_meta( $pid, 'projet_lie', $ids );
								if ( function_exists( 'update_field' ) ) {
										update_field( 'projet_lie', $ids, $pid );
								}
								$report['relations']++;
						}
				}
				if ( empty( $node['partenaires_html'] ) ) {
						continue;
				}
				$partner_ids = array();
				foreach ( cri_import_parse_partners( $node['partenaires_html'] ) as $link ) {
						$url  = preg_replace( '#^https?://https?://#i', 'https://', $link['url'] );
						$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
						$host = preg_replace( '/^www\./', '', $host );
						$key  = $host ? $host : 'name:' . sanitize_title( $link['name'] );
						$part = cri_import_map_get( $batch, 'partner', $key );
						if ( ! $part ) {
								$new = wp_insert_post( array( 'post_type' => 'partenaire', 'post_title' => $link['name'], 'post_content' => '', 'post_status' => 'publish', 'post_name' => sanitize_title( $link['name'] ) ), true );
								if ( is_wp_error( $new ) ) {
										$report['warnings'][] = 'Partenaire ' . $link['name'] . ' : ' . $new->get_error_message();
										continue;
								}
								$part = (int) $new;
								cri_import_map_set( $batch, 'partner', $key, $part );
								update_post_meta( $part, '_cri_import_batch', $batch );
								update_post_meta( $part, '_cri_source_key', $key );
								$report['partners_created']++;
						}
						if ( $url ) {
								update_post_meta( $part, 'site_web', esc_url_raw( $url ) );
								if ( function_exists( 'update_field' ) ) {
										update_field( 'site_web', esc_url_raw( $url ), $part );
								}
						}
						update_post_meta( $part, '_cri_import_batch', $batch );
						$partner_ids[] = $part;
				}
				$partner_ids = array_values( array_unique( array_filter( $partner_ids ) ) );
				if ( $partner_ids ) {
						update_post_meta( $pid, 'partenaires', $partner_ids );
						if ( function_exists( 'update_field' ) ) {
								update_field( 'partenaires', $partner_ids, $pid );
						}
						foreach ( $partner_ids as $part ) {
								$linked = get_post_meta( $part, 'projets_lies', true );
								$linked = is_array( $linked ) ? $linked : array();
								$linked[] = $pid;
								update_post_meta( $part, 'projets_lies', array_values( array_unique( $linked ) ) );
						}
						$report['partners_linked']++;
				}
		}

		// Passe 3 : réécriture des liens internes et des images vers les nouveaux contenus.
		$path_map = array();
		foreach ( $nodes as $node ) {
				$pid = cri_import_map_get( $batch, 'post', $node['nid'] );
				if ( $pid && ! empty( $node['alias'] ) ) {
						$path_map[ untrailingslashit( $node['alias'] ) ] = get_permalink( $pid );
				}
		}
		foreach ( $nodes as $node ) {
				$pid = cri_import_map_get( $batch, 'post', $node['nid'] );
				if ( ! $pid ) {
						continue;
				}
				$content = get_post_field( 'post_content', $pid );
				if ( ! $content ) {
						continue;
				}
				$new = preg_replace_callback(
						'/href=("|\')([^"\']+)\1/i',
						function ( $m ) use ( $path_map ) {
								$url   = $m[2];
								$parts = wp_parse_url( $url );
								if ( ! empty( $parts['host'] ) ) {
										if ( ! in_array( strtolower( $parts['host'] ), array( 'conseil-recherche-innovation.net', 'www.conseil-recherche-innovation.net' ), true ) ) {
												return $m[0];
										}
										$path = isset( $parts['path'] ) ? $parts['path'] : '';
								} elseif ( '/' === substr( $url, 0, 1 ) ) {
										$path = $url;
								} else {
										return $m[0];
								}
								$path = untrailingslashit( (string) wp_parse_url( $path, PHP_URL_PATH ) );
								if ( isset( $path_map[ $path ] ) ) {
										return 'href=' . $m[1] . esc_url( $path_map[ $path ] ) . $m[1];
								}
								return $m[0];
						},
						$content
				);
				$new = preg_replace_callback(
						'/src=("|\')([^"\']*\/sites\/default\/files\/([^"\']+))\1/i',
						function ( $m ) use ( $batch ) {
								$rel = rawurldecode( $m[3] );
								$att = cri_import_map_get( $batch, 'attachment', $rel );
								$url = $att ? wp_get_attachment_url( $att ) : '';
								return $url ? 'src=' . $m[1] . esc_url( $url ) . $m[1] : $m[0];
						},
						$new
				);
				if ( $new && $new !== $content ) {
						wp_update_post( array( 'ID' => $pid, 'post_content' => wp_slash( $new ) ) );
						$report['links_rewritten']++;
				}
		}

		update_option( 'cri_import_last_batch', $batch );
		update_option( 'cri_import_last_report', $report );
		update_option( 'cri_import_last_time', current_time( 'mysql' ) );
		return $report;
}

/**
 * Annule un lot : supprime posts, médias et termes créés et leurs correspondances.
 *
 * @param string $batch Lot.
 * @return array
 */
function cri_import_rollback( $batch = 'drupal7' ) {
		global $wpdb;
		$batch  = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $batch );
		$table  = cri_import_table();
		$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE batch=%s ORDER BY id DESC", $batch ) );
		$report = array( 'batch' => $batch, 'posts_deleted' => 0, 'attachments_deleted' => 0, 'terms_deleted' => 0, 'errors' => array() );
		if ( ! $rows ) {
				return $report;
		}
		foreach ( $rows as $row ) {
				if ( in_array( $row->object_type, array( 'post', 'partner' ), true ) ) {
						if ( get_post( (int) $row->target_id ) ) {
								wp_delete_post( (int) $row->target_id, true );
								$report['posts_deleted']++;
						}
				} elseif ( 'attachment' === $row->object_type ) {
						if ( get_post( (int) $row->target_id ) ) {
								wp_delete_attachment( (int) $row->target_id, true );
								$report['attachments_deleted']++;
						}
				}
		}
		foreach ( $rows as $row ) {
				if ( 'term' === $row->object_type && $row->note ) {
						$res = wp_delete_term( (int) $row->target_id, $row->note );
						if ( true === $res ) {
								$report['terms_deleted']++;
						}
				}
		}
		$wpdb->delete( $table, array( 'batch' => $batch ), array( '%s' ) );
		if ( get_option( 'cri_import_last_batch' ) === $batch ) {
				delete_option( 'cri_import_last_report' );
				delete_option( 'cri_import_last_time' );
		}
		return $report;
}

/**
 * État de l'outil : paquet, dossier média, dernier lot.
 *
 * @return array
 */
function cri_import_status() {
		global $wpdb;
		$bundle = cri_import_bundle();
		$source = cri_import_media_dir();
		$refs   = cri_import_referenced_files();
		$present = 0;
		foreach ( array_keys( $refs ) as $rel ) {
				if ( is_file( $source . '/' . $rel ) ) {
						$present++;
				}
		}
		$table = cri_import_table();
		$counts = array();
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table ) {
				$counts = $wpdb->get_results( "SELECT batch, object_type, COUNT(*) AS n FROM $table GROUP BY batch, object_type", ARRAY_A );
		}
		return array(
				'version'        => CRI_THEME_VERSION,
				'nodes'          => isset( $bundle['nodes'] ) ? count( $bundle['nodes'] ) : 0,
				'files'          => isset( $bundle['files'] ) ? count( $bundle['files'] ) : 0,
				'source'         => $source,
				'source_exists'  => is_dir( $source ),
				'referenced'     => count( $refs ),
				'present'        => $present,
				'last_batch'     => get_option( 'cri_import_last_batch', '' ),
				'last_time'      => get_option( 'cri_import_last_time', '' ),
				'counts'         => $counts,
		);
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
		/**
		 * Gestion de l'import Drupal 7.
		 */
		class CRI_Import_CLI_Command {
				/**
				 * Affiche l'état de l'outil.
				 */
				public function status() {
						WP_CLI::line( wp_json_encode( cri_import_status(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) );
				}
				/**
				 * Lance l'import.
				 *
				 * ## OPTIONS
				 * [--batch=<lot>] [--dry-run] [--skip-media] [--source=<dossier>] [--all]
				 */
				public function run( $args, $assoc ) {
						$report = cri_import_run( array( 'batch' => $assoc['batch'] ?? 'drupal7', 'dry_run' => isset( $assoc['dry-run'] ), 'skip_media' => isset( $assoc['skip-media'] ), 'source' => $assoc['source'] ?? null, 'all' => isset( $assoc['all'] ) ) );
						WP_CLI::line( wp_json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) );
				}
				/**
				 * Importe les médias depuis le dossier local.
				 *
				 * ## OPTIONS
				 * [--batch=<lot>] [--source=<dossier>] [--dry-run] [--all]
				 */
				public function media( $args, $assoc ) {
						$report = cri_import_media( $assoc['batch'] ?? 'drupal7', array( 'source' => $assoc['source'] ?? null, 'dry_run' => isset( $assoc['dry-run'] ), 'all' => isset( $assoc['all'] ) ) );
						WP_CLI::line( wp_json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) );
				}
				/**
				 * Annule un lot d'import.
				 *
				 * ## OPTIONS
				 * [--batch=<lot>]
				 */
				public function rollback( $args, $assoc ) {
						$report = cri_import_rollback( $assoc['batch'] ?? 'drupal7' );
						WP_CLI::line( wp_json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) );
				}
		}
		WP_CLI::add_command( 'cri-import', 'CRI_Import_CLI_Command' );
}

/**
 * Écran d'administration : guide du thème et outil d'import.
 */
function cri_import_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
				return;
		}
		$notice = '';
		if ( isset( $_POST['cri_action'] ) && check_admin_referer( 'cri_import_action' ) ) {
				@set_time_limit( 0 ); // phpcs:ignore
				$action = sanitize_key( wp_unslash( $_POST['cri_action'] ) );
				if ( 'run' === $action ) {
						$report = cri_import_run();
						$notice = '<p><strong>Import terminé.</strong></p><pre>' . esc_html( wp_json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) ) . '</pre>';
				} elseif ( 'media' === $action ) {
						$report = cri_import_media();
						$notice = '<p><strong>Import des médias terminé.</strong></p><pre>' . esc_html( wp_json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) ) . '</pre>';
				} elseif ( 'rollback' === $action ) {
						$report = cri_import_rollback();
						$notice = '<p><strong>Import annulé.</strong></p><pre>' . esc_html( wp_json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) ) . '</pre>';
				}
		}
		$status = cri_import_status();
		echo '<div class="wrap cri-admin">';
		echo '<h1>CRI — Guide du thème et import</h1>';
		if ( $notice ) {
				echo '<div class="notice notice-success">' . $notice . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '<h2>État</h2><table class="widefat striped" style="max-width:900px"><tbody>';
		echo '<tr><th style="width:260px">Version du thème</th><td>' . esc_html( $status['version'] ) . '</td></tr>';
		echo '<tr><th>Contenus dans le paquet</th><td>' . esc_html( $status['nodes'] ) . ' nœuds</td></tr>';
		echo '<tr><th>Dossier média attendu</th><td><code>' . esc_html( $status['source'] ) . '</code> — ' . ( $status['source_exists'] ? 'présent' : 'absent' ) . '</td></tr>';
		echo '<tr><th>Fichiers référencés</th><td>' . esc_html( $status['referenced'] ) . ' référencés, ' . esc_html( $status['present'] ) . ' présents dans le dossier</td></tr>';
		echo '<tr><th>Dernier import</th><td>' . esc_html( $status['last_batch'] ? $status['last_batch'] . ' le ' . $status['last_time'] : 'aucun' ) . '</td></tr>';
		if ( $status['counts'] ) {
				$lines = array();
				foreach ( $status['counts'] as $row ) {
						$lines[] = $row['batch'] . ' / ' . $row['object_type'] . ' : ' . $row['n']
						;
				}
				echo '<tr><th>Correspondances</th><td>' . esc_html( implode( ' ; ', $lines ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<h2>Actions</h2>';
		echo '<form method="post" style="margin-bottom:1em">';
		wp_nonce_field( 'cri_import_action' );
		echo '<input type="hidden" name="cri_action" value="run"><button type="submit" class="button button-primary">Lancer l’import</button> <span class="description">Contenus, termes, médias du dossier racine, relations et liens.</span></form>';
		echo '<form method="post" style="margin-bottom:1em">';
		wp_nonce_field( 'cri_import_action' );
		echo '<input type="hidden" name="cri_action" value="media"><button type="submit" class="button">Importer les médias seulement</button></form>';
		echo '<form method="post" onsubmit="return confirm(\'Supprimer tous les contenus, médias et termes créés par le lot drupal7 ?\');">';
		wp_nonce_field( 'cri_import_action' );
		echo '<input type="hidden" name="cri_action" value="rollback"><button type="submit" class="button button-link-delete">Annuler l’import</button> <span class="description">Supprime le lot drupal7 (posts, médias, termes) et ses correspondances.</span></form>';
		$readme = get_template_directory() . '/README.md';
		if ( is_readable( $readme ) ) {
				echo '<h2>README du thème</h2><pre style="background:#fff;border:1px solid #ccd0d4;padding:1.25rem;white-space:pre-wrap;max-width:900px;line-height:1.55">' . esc_html( (string) file_get_contents( $readme ) ) . '</pre>';
		}
		$changelog = get_template_directory() . '/CHANGELOG.md';
		if ( is_readable( $changelog ) ) {
				echo '<h2>Journal des versions</h2><pre style="background:#fff;border:1px solid #ccd0d4;padding:1.25rem;white-space:pre-wrap;max-width:900px;line-height:1.55">' . esc_html( (string) file_get_contents( $changelog ) ) . '</pre>';
		}
		echo '</div>';
}

add_action(
		'admin_menu',
		function () {
				add_theme_page( 'Guide du thème CRI', 'Guide & import CRI', 'manage_options', 'cri-guide', 'cri_import_admin_page' );
				add_management_page( 'Import CRI', 'Import CRI', 'manage_options', 'cri-import-admin', 'cri_import_admin_page' );
		}
);
