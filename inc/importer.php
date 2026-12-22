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
 * Corrige un texte UTF-8 relu à tort en Windows-1252 (mojibake).
 *
 * @param string $text Texte source.
 * @return string
 */
function cri_import_fix_mojibake( $text ) {
		if ( ! is_string( $text ) || '' === $text || ! function_exists( 'mb_convert_encoding' ) ) {
				return $text;
		}
		for ( $i = 0; $i < 3; $i++ ) {
				if ( ! preg_match( '/Ã|Â|â€|ðŸ/u', $text ) ) {
						break;
				}
				$converted = @mb_convert_encoding( $text, 'Windows-1252', 'UTF-8' ); // phpcs:ignore
				if ( ! is_string( $converted ) || $converted === $text || ! mb_check_encoding( $converted, 'UTF-8' ) ) {
						break;
				}
				$text = $converted;
		}
		return $text;
}

/**
 * Produit la variante mojibake d'un texte UTF-8 (octets UTF-8 lus en Windows-1252).
 *
 * @param string $text Texte UTF-8 correct.
 * @return string
 */
function cri_import_to_mojibake( $text ) {
		if ( ! is_string( $text ) || '' === $text || ! function_exists( 'mb_convert_encoding' ) ) {
				return $text;
		}
		$out = @mb_convert_encoding( $text, 'UTF-8', 'Windows-1252' ); // phpcs:ignore
		return ( is_string( $out ) && '' !== $out && mb_check_encoding( $out, 'UTF-8' ) ) ? $out : $text;
}

/**
 * Assainit un nom de fichier en minuscules ASCII, sans accents ni espaces.
 *
 * @param string $filename Nom d'origine.
 * @return string
 */
function cri_import_clean_filename( $filename ) {
		$filename = cri_import_fix_mojibake( (string) $filename );
		if ( class_exists( 'Normalizer' ) ) {
				$normalized = Normalizer::normalize( $filename, Normalizer::FORM_C );
				if ( is_string( $normalized ) && '' !== $normalized ) {
						$filename = $normalized;
				}
		}
		$filename = str_replace( array( 'œ', 'Œ', 'æ', 'Æ', 'ß', '°', 'º' ), array( 'oe', 'oe', 'ae', 'ae', 'ss', '', '' ), $filename );
		if ( function_exists( 'remove_accents' ) ) {
				$filename = remove_accents( $filename );
		}
		$ext  = pathinfo( $filename, PATHINFO_EXTENSION );
		$stem = pathinfo( $filename, PATHINFO_FILENAME );
		$stem = strtolower( $stem );
		$stem = preg_replace( '/[^a-z0-9]+/', '-', $stem );
		$stem = trim( (string) $stem, '-' );
		if ( '' === $stem ) {
				$stem = 'fichier';
		}
		$ext = strtolower( $ext );
		$ext = preg_replace( '/[^a-z0-9]+/', '', $ext );
		return $ext ? $stem . '.' . $ext : $stem;
}

/**
 * Nettoie chaque segment d'un chemin relatif de média.
 *
 * @param string $rel Chemin relatif.
 * @return string
 */
function cri_import_clean_rel( $rel ) {
		$parts = explode( '/', str_replace( '\\', '/', ltrim( (string) $rel, '/' ) ) );
		$last  = array_pop( $parts );
		$clean = array();
		foreach ( $parts as $segment ) {
				if ( '' === $segment ) {
						continue;
				}
				$segment = cri_import_fix_mojibake( $segment );
				if ( function_exists( 'remove_accents' ) ) {
						$segment = remove_accents( $segment );
				}
				$segment = strtolower( $segment );
				$segment = preg_replace( '/[^a-z0-9]+/', '-', $segment );
				$segment = trim( (string) $segment, '-' );
				if ( '' !== $segment ) {
						$clean[] = $segment;
				}
		}
		$clean[] = cri_import_clean_filename( $last );
		return implode( '/', $clean );
}

/**
 * Carte des médias Drupal issue du dump (fichiers publics et aequus).
 *
 * @return array<int,array>
 */
function cri_import_media_manifest() {
		static $files = null;
		if ( null === $files ) {
				$files = array();
				$path  = get_template_directory() . '/import/cri-media-map.json';
				if ( is_readable( $path ) ) {
						$data = json_decode( (string) file_get_contents( $path ), true );
						if ( is_array( $data ) && ! empty( $data['files'] ) && is_array( $data['files'] ) ) {
								$files = $data['files'];
						}
				}
		}
		return $files;
}

/**
 * Index de la carte des médias par ancien chemin relatif.
 *
 * @return array<string,array>
 */
function cri_import_media_manifest_index() {
		static $index = null;
		if ( null === $index ) {
				$index = array();
				foreach ( cri_import_media_manifest() as $entry ) {
						if ( ! empty( $entry['old_rel'] ) ) {
								$index[ $entry['old_rel'] ] = $entry;
						}
				}
		}
		return $index;
}

/**
 * Liste des fichiers à importer : carte complète, avec repli sur le paquet.
 *
 * @return array<string,string> chemin relatif => nom de fichier.
 */
function cri_import_referenced_files() {
		$refs = array();
		foreach ( cri_import_media_manifest() as $entry ) {
				if ( ! empty( $entry['old_rel'] ) ) {
						$refs[ $entry['old_rel'] ] = ! empty( $entry['filename'] ) ? $entry['filename'] : basename( $entry['old_rel'] );
				}
		}
		if ( $refs ) {
				return $refs;
		}
		$bundle = cri_import_bundle();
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
 * Chemins candidats sur le disque : nom propre, variantes mojibake et Unicode.
 *
 * @param string $rel Chemin relatif attendu.
 * @return array<int,string>
 */
function cri_import_source_candidates( $rel ) {
		$list    = array( $rel );
		$current = $rel;
		for ( $i = 0; $i < 2; $i++ ) {
				$next = cri_import_to_mojibake( $current );
				if ( $next === $current ) {
						break;
				}
				$list[]  = $next;
				$current = $next;
		}
		if ( class_exists( 'Normalizer' ) ) {
				foreach ( $list as $candidate ) {
						$d = Normalizer::normalize( $candidate, Normalizer::FORM_D );
						$c = Normalizer::normalize( $candidate, Normalizer::FORM_C );
						if ( is_string( $d ) && '' !== $d ) {
								$list[] = $d;
						}
						if ( is_string( $c ) && '' !== $c ) {
								$list[] = $c;
						}
				}
		}
		return array_values( array_unique( $list ) );
}

/**
 * Retrouve le fichier source malgré un nom disque accentué ou mal encodé.
 *
 * @param string $source Dossier source.
 * @param string $rel    Chemin relatif attendu.
 * @return string Chemin absolu ou chaîne vide.
 */
function cri_import_resolve_source_file( $source, $rel ) {
		foreach ( cri_import_source_candidates( $rel ) as $candidate ) {
				$path = $source . '/' . $candidate;
				if ( is_file( $path ) ) {
						return $path;
				}
		}
		return '';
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
		$args      = wp_parse_args( $args, array( 'source' => null, 'dry_run' => false, 'all' => false, 'sync_terms' => true ) );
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
				$index = cri_import_media_manifest_index();
				$it    = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $source, FilesystemIterator::SKIP_DOTS ) );
				foreach ( $it as $file ) {
						if ( ! $file->isFile() || '.htaccess' === $file->getFilename() ) {
								continue;
						}
						$actual_rel = ltrim( str_replace( '\\', '/', substr( $file->getPathname(), strlen( $source ) ) ), '/' );
						$fixed_rel  = cri_import_fix_mojibake( $actual_rel );
						if ( isset( $index[ $fixed_rel ] ) ) {
								$files[ $fixed_rel ] = $index[ $fixed_rel ];
						} else {
								$files[ $fixed_rel ] = array(
										'fid'      => '',
										'filename' => cri_import_fix_mojibake( $file->getFilename() ),
										'old_rel'  => $fixed_rel,
										'new_rel'  => cri_import_clean_rel( $fixed_rel ),
										'mime'     => '',
								);
						}
				}
		} else {
				foreach ( cri_import_media_manifest() as $entry ) {
						if ( ! empty( $entry['old_rel'] ) ) {
								$files[ $entry['old_rel'] ] = $entry;
						}
				}
		}
		ksort( $files );
		$used = array();
		foreach ( $files as $rel => &$meta ) {
				if ( empty( $meta['new_rel'] ) ) {
						$meta['new_rel'] = cri_import_clean_rel( $rel );
				}
				$dest_rel = 'cri-import/' . $meta['new_rel'];
				if ( isset( $used[ $dest_rel ] ) && $used[ $dest_rel ] !== $rel ) {
						$dot = strrpos( $meta['new_rel'], '.' );
						$tag = substr( md5( $rel ), 0, 6 );
						$meta['new_rel'] = $dot ? substr( $meta['new_rel'], 0, $dot ) . '-' . $tag . substr( $meta['new_rel'], $dot ) : $meta['new_rel'] . '-' . $tag;
						$dest_rel        = 'cri-import/' . $meta['new_rel'];
				}
				$used[ $dest_rel ] = $rel;
				$meta['dest_rel']  = $dest_rel;
		}
		unset( $meta );
		$report['referenced'] = count( $files );
		$uploads              = wp_upload_dir();
		foreach ( $files as $rel => $meta ) {
				$src = cri_import_resolve_source_file( $source, $rel );
				if ( ! $src ) {
						$report['missing'][] = $rel;
						continue;
				}
				$report['present']++;
				$existing = cri_import_map_get( $batch, 'attachment', $rel );
				if ( $existing && get_post( $existing ) ) {
						$report['skipped']++;
						continue;
				}
				if ( $dry ) {
						$report['would_import']++;
						continue;
				}
				$dest_rel = $meta['dest_rel'];
				$dest     = trailingslashit( $uploads['basedir'] ) . $dest_rel;
				if ( ! wp_mkdir_p( dirname( $dest ) ) || ! copy( $src, $dest ) ) {
						$report['errors'][] = 'Copie impossible : ' . $rel . ' vers ' . $dest;
						continue;
				}
				$hash  = hash_file( 'sha256', $dest );
				$ftype = wp_check_filetype( $dest );
				$mime  = $ftype['type'] ? $ftype['type'] : ( ! empty( $meta['mime'] ) ? $meta['mime'] : 'application/octet-stream' );
				$display = ! empty( $meta['filename'] ) ? cri_import_fix_mojibake( $meta['filename'] ) : cri_import_fix_mojibake( basename( $src ) );
				$att     = wp_insert_attachment(
						array(
								'post_mime_type' => $mime,
								'post_title'     => pathinfo( $display, PATHINFO_FILENAME ),
								'post_name'      => pathinfo( $meta['new_rel'], PATHINFO_FILENAME ),
								'post_content'   => '',
								'post_status'    => 'inherit',
								'guid'           => trailingslashit( $uploads['baseurl'] ) . $dest_rel,
						),
						$dest
				);
				if ( is_wp_error( $att ) || ! $att ) {
						$report['errors'][] = 'Attachement impossible : ' . $rel . ' — ' . ( is_wp_error( $att ) ? $att->get_error_message() : 'identifiant vide' );
						continue;
				}
				$meta_wp = wp_generate_attachment_metadata( $att, $dest );
				if ( $meta_wp ) {
						wp_update_attachment_metadata( $att, $meta_wp );
				}
				update_post_meta( $att, '_cri_import_source', $rel );
				update_post_meta( $att, '_cri_import_original_name', $display );
				if ( ! empty( $meta['fid'] ) ) {
						update_post_meta( $att, '_cri_import_fid', $meta['fid'] );
				}
				update_post_meta( $att, '_cri_import_batch', $batch );
				update_post_meta( $att, '_cri_import_sha256', $hash );
				if ( ! empty( $meta['timestamp'] ) ) {
						update_post_meta( $att, '_cri_import_timestamp', (int) $meta['timestamp'] );
				}
				if ( function_exists( 'cri_media_assign_attachment_terms' ) ) {
						cri_media_assign_attachment_terms( (int) $att, $meta );
				}
				cri_import_map_set( $batch, 'attachment', $rel, (int) $att );
				$report['imported']++;
		}
		if ( ! $dry && ! empty( $args['sync_terms'] ) && function_exists( 'cri_media_sync_all' ) ) {
				$report['taxonomies'] = cri_media_sync_all();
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
		$roots = $xpath->query( '//*[@id="cri-clean-root"]' );
		$root  = $roots ? $roots->item( 0 ) : null;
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
								if ( ! $tid ) {
										$report['errors'][] = 'Terme ' . $taxonomy . ' « ' . $name . ' » : ' . $new->get_error_message();
								}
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
		$report = array( 'batch' => $batch, 'dry_run' => $dry, 'posts_created' => 0, 'posts_updated' => 0, 'by_type' => array(), 'terms_created' => 0, 'partners_created' => 0, 'partners_linked' => 0, 'relations' => 0, 'links_rewritten' => 0, 'unresolved_logos' => 0, 'unresolved_files' => 0, 'errors' => array(), 'warnings' => array(), 'media' => array() );
		if ( empty( $args['skip_media'] ) ) {
				$report['media'] = cri_import_media( $batch, array( 'source' => $args['source'], 'dry_run' => $dry, 'all' => ! empty( $args['all'] ), 'sync_terms' => false ) );
				if ( is_array( $report['media'] ) ) {
						if ( empty( $report['media']['source_exists'] ) && ! empty( $report['media']['source'] ) ) {
								$report['errors'][] = 'Dossier média introuvable : ' . $report['media']['source'];
						}
						if ( ! empty( $report['media']['errors'] ) && is_array( $report['media']['errors'] ) ) {
								foreach ( $report['media']['errors'] as $media_error ) {
										$report['errors'][] = 'Média : ' . $media_error;
								}
						}
				}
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
				$node_type = ( 'actualite' === $node['type'] ) ? 'article' : $node['type'];
				if ( 'page' === $node_type && function_exists( 'cri_collaborator_source_nids' ) && in_array( (int) $node['nid'], cri_collaborator_source_nids(), true ) ) {
						$node_type = 'collaborateur';
				}
				$postarr = array(
						'post_type'    => $node_type,
						'post_title'   => $node['title'],
						'post_content' => wp_slash( $content ),
						'post_excerpt' => wp_slash( isset( $node['description_courte'] ) ? (string) $node['description_courte'] : '' ),
						'post_status'  => $node['wp_status'],
						'post_name'    => $slug,
				);
				if ( $existing ) {
						$postarr['ID'] = $pid;
						$result        = wp_update_post( $postarr, true );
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
						$report['errors'][] = 'Post ' . $node['nid'] . ' (' . $node['title'] . ') : ' . ( is_wp_error( $result ) ? $result->get_error_message() : 'identifiant vide' );
						continue;
				}
				if ( ! isset( $report['by_type'][ $node_type ] ) ) {
						$report['by_type'][ $node_type ] = array( 'created' => 0, 'updated' => 0 );
				}
				if ( $existing ) {
						$report['posts_updated']++;
						$report['by_type'][ $node_type ]['updated']++;
				} else {
						$report['by_type'][ $node_type ]['created']++;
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
				$links = cri_project_source_links( $node );
				$site  = $links['site'];
				if ( $site ) {
						update_post_meta( $pid, 'website', $site );
						update_post_meta( $pid, 'site_web', $site );
						delete_post_meta( $pid, 'site_web_projet' );
						if ( function_exists( 'update_field' ) ) {
								update_field( 'site_web', $site, $pid );
						}
				}
				if ( ! empty( $links['lien_livrable'] ) ) {
						update_post_meta( $pid, 'lien_livrable', $links['lien_livrable'] );
						if ( function_exists( 'update_field' ) ) {
								update_field( 'lien_livrable', $links['lien_livrable'], $pid );
						}
				}
				foreach ( array( 'facebook_page' => 'facebook', 'linkedin_page' => 'linkedin', 'youtube_url' => 'youtube' ) as $cri_social_key => $cri_social_link ) {
						if ( ! empty( $links[ $cri_social_link ] ) ) {
								update_post_meta( $pid, $cri_social_key, $links[ $cri_social_link ] );
								if ( function_exists( 'update_field' ) ) {
										update_field( $cri_social_key, $links[ $cri_social_link ], $pid );
								}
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
								$assigned = wp_set_object_terms( $pid, $ids, $taxonomy );
								if ( is_wp_error( $assigned ) ) {
										$report['errors'][] = 'Termes ' . $taxonomy . ' du contenu ' . $node['nid'] . ' : ' . $assigned->get_error_message();
								}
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
										$report['errors'][] = 'Partenaire ' . $link['name'] . ' : ' . $new->get_error_message();
										continue;
								}
								$part = (int) $new;
								cri_import_map_set( $batch, 'partner', $key, $part );
								update_post_meta( $part, '_cri_import_batch', $batch );
								update_post_meta( $part, '_cri_source_key', $key );
								$report['partners_created']++;
						}
						if ( $url ) {
								update_post_meta( $part, 'website', esc_url_raw( $url ) );
								if ( function_exists( 'update_field' ) ) {
										update_field( 'website', esc_url_raw( $url ), $part );
								}
						}
						if ( function_exists( 'cri_partner_apply_profile' ) ) {
								cri_partner_apply_profile( $part );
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

		if ( function_exists( 'cri_partners_rebuild_years' ) ) {
				$report['partner_years'] = cri_partners_rebuild_years();
		}
		if ( function_exists( 'cri_media_sync_all' ) ) {
				$report['media_taxonomies'] = cri_media_sync_all();
		}

		// Passe 3 : réécriture des liens internes et des images vers les nouveaux contenus.
		$path_map = array();
		foreach ( $nodes as $node ) {
				$pid = cri_import_map_get( $batch, 'post', $node['nid'] );
				if ( ! $pid ) {
						continue;
				}
				$permalink = get_permalink( $pid );
				if ( ! $permalink ) {
						continue;
				}
				$path_map[ '/node/' . $node['nid'] ] = $permalink;
				if ( ! empty( $node['alias'] ) ) {
						$alias = untrailingslashit( $node['alias'] );
						$path_map[ $alias ] = $permalink;
						$base = basename( $alias );
						if ( $base ) {
								$path_map[ '/' . $base ] = $permalink;
						}
				}
		}
		foreach ( array( 'article' => '/articles', 'projet' => '/projets', 'creation' => '/outils', 'partenaire' => '/partenaires' ) as $cri_archive_type => $cri_archive_path ) {
				$cri_archive_link = get_post_type_archive_link( $cri_archive_type );
				if ( $cri_archive_link ) {
						$path_map[ $cri_archive_path ] = $cri_archive_link;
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
						function ( $m ) use ( $path_map, $batch ) {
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
								if ( preg_match( '#/sites/default/files/(.+)$#i', $path, $fm ) ) {
										$rel     = cri_import_fix_mojibake( rawurldecode( $fm[1] ) );
										$att     = cri_import_map_get( $batch, 'attachment', $rel );
										$att_url = $att ? wp_get_attachment_url( $att ) : '';
										if ( $att_url ) {
												return 'href=' . $m[1] . esc_url( $att_url ) . $m[1];
										}
								}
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
								$rel = cri_import_fix_mojibake( rawurldecode( $m[3] ) );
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

		if ( function_exists( 'cri_seo_sync_all' ) ) {
				$report['seo'] = cri_seo_sync_all( $batch );
		}

		update_option( 'cri_import_last_batch', $batch );
		update_option( 'cri_import_last_report', $report );
		update_option( 'cri_import_last_time', current_time( 'mysql' ) );
		return $report;
}

/**
 * Retourne les lignes lisibles du résumé d'un import.
 *
 * @param array $report Rapport de cri_import_run().
 * @return array Lignes de résumé.
 */
function cri_import_summary_lines( $report ) {
		if ( ! is_array( $report ) ) {
				return array();
		}
		$lines  = array();
		$by_type = isset( $report['by_type'] ) && is_array( $report['by_type'] ) ? $report['by_type'] : array();
		if ( empty( $by_type ) && ! empty( $report['batch'] ) && ! empty( $report['posts_created'] ) && empty( $report['posts_updated'] ) ) {
				global $wpdb;
				$node_types = array( 'page', 'article', 'projet', 'creation', 'collaborateur' );
				$rows       = $wpdb->get_results(
						$wpdb->prepare(
								"SELECT p.post_type, COUNT(*) AS n FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_cri_import_batch' AND pm.meta_value = %s WHERE p.post_type <> 'attachment' AND p.post_type <> 'revision' AND p.post_status NOT IN ('trash','auto-draft') GROUP BY p.post_type",
								$report['batch']
						),
						ARRAY_A
				);
				$total = 0;
				$legacy = array();
				foreach ( (array) $rows as $row ) {
						if ( in_array( $row['post_type'], $node_types, true ) ) {
								$legacy[ $row['post_type'] ] = array( 'created' => (int) $row['n'], 'updated' => 0 );
								$total += (int) $row['n'];
						}
				}
				if ( $total === (int) $report['posts_created'] ) {
						$by_type = $legacy;
				}
		}
		$defs    = array(
				'page'          => array( 'une_cree' => '1 page créée', 'plusieurs_creees' => '%d pages créées', 'une_maj' => '1 page mise à jour', 'plusieurs_maj' => '%d pages mises à jour' ),
				'article'       => array( 'une_cree' => '1 article créé', 'plusieurs_creees' => '%d articles créés', 'une_maj' => '1 article mis à jour', 'plusieurs_maj' => '%d articles mis à jour' ),
				'projet'        => array( 'une_cree' => '1 projet créé', 'plusieurs_creees' => '%d projets créés', 'une_maj' => '1 projet mis à jour', 'plusieurs_maj' => '%d projets mis à jour' ),
				'creation'      => array( 'une_cree' => '1 création créée', 'plusieurs_creees' => '%d créations créées', 'une_maj' => '1 création mise à jour', 'plusieurs_maj' => '%d créations mises à jour' ),
				'collaborateur' => array( 'une_cree' => '1 collaborateur créé', 'plusieurs_creees' => '%d collaborateurs créés', 'une_maj' => '1 collaborateur mis à jour', 'plusieurs_maj' => '%d collaborateurs mis à jour' ),
		);
		foreach ( $defs as $type => $forms ) {
				$row     = isset( $by_type[ $type ] ) && is_array( $by_type[ $type ] ) ? $by_type[ $type ] : array();
				$created = isset( $row['created'] ) ? (int) $row['created'] : 0;
				$updated = isset( $row['updated'] ) ? (int) $row['updated'] : 0;
				$parts   = array();
				if ( $created > 0 ) {
						$parts[] = 1 === $created ? $forms['une_cree'] : sprintf( $forms['plusieurs_creees'], $created );
				}
				if ( $updated > 0 ) {
						$parts[] = 1 === $updated ? $forms['une_maj'] : sprintf( $forms['plusieurs_maj'], $updated );
				}
				if ( $parts ) {
						$lines[] = implode( ', ', $parts );
				}
		}
		$partners = isset( $report['partners_created'] ) ? (int) $report['partners_created'] : 0;
		if ( $partners > 0 ) {
				$lines[] = 1 === $partners ? '1 partenaire créé' : sprintf( '%d partenaires créés', $partners );
		}
		if ( ! empty( $report['terms_created'] ) ) {
				$terms = (int) $report['terms_created'];
				$lines[] = 1 === $terms ? '1 terme créé' : sprintf( '%d termes créés', $terms );
		}
		if ( ! empty( $report['media'] ) && is_array( $report['media'] ) ) {
				$media    = $report['media'];
				$imported = isset( $media['imported'] ) ? (int) $media['imported'] : 0;
				$skipped  = isset( $media['skipped'] ) ? (int) $media['skipped'] : 0;
				$missing  = isset( $media['missing'] ) && is_array( $media['missing'] ) ? count( $media['missing'] ) : 0;
				$parts    = array();
				if ( $imported > 0 ) {
						$parts[] = 1 === $imported ? '1 média importé' : sprintf( '%d médias importés', $imported );
				}
				if ( $skipped > 0 ) {
						$parts[] = 1 === $skipped ? '1 média déjà présent' : sprintf( '%d médias déjà présents', $skipped );
				}
				if ( $missing > 0 ) {
						$parts[] = 1 === $missing ? '1 fichier introuvable' : sprintf( '%d fichiers introuvables', $missing );
				}
				if ( $parts ) {
						$lines[] = 'Médias : ' . implode( ', ', $parts );
				}
		}
		$warnings = isset( $report['warnings'] ) && is_array( $report['warnings'] ) ? count( $report['warnings'] ) : 0;
		if ( $warnings > 0 ) {
				$lines[] = 1 === $warnings ? '1 avertissement' : sprintf( '%d avertissements', $warnings );
		}
		return $lines;
}

/**
 * Affiche le résumé lisible d'un import.
 *
 * @param array $report Rapport de cri_import_run().
 * @return string HTML échappé.
 */
function cri_import_summary_html( $report ) {
		$lines  = cri_import_summary_lines( $report );
		$errors = array();
		if ( ! empty( $report['errors'] ) && is_array( $report['errors'] ) ) {
				$errors = $report['errors'];
		} elseif ( ! empty( $report['warnings'] ) && is_array( $report['warnings'] ) ) {
				$errors = $report['warnings'];
		}
		if ( ! $lines && ! $errors ) {
				return '';
		}
		$html = '';
		if ( $lines ) {
				$html .= '<ul class="cri-import-summary" style="margin:.4em 0 .8em;list-style:disc;padding-left:1.4em">';
				foreach ( $lines as $line ) {
						$html .= '<li>' . esc_html( $line ) . '</li>';
				}
				$html .= '</ul>';
		}
		if ( $errors ) {
				$html .= '<p><strong>Erreurs rencontrées :</strong></p><ul class="cri-import-errors" style="margin:.4em 0 .8em;list-style:disc;padding-left:1.4em;color:#b32d2e">';
				foreach ( $errors as $error ) {
						$html .= '<li>' . esc_html( is_scalar( $error ) ? (string) $error : wp_json_encode( $error ) ) . '</li>';
				}
				$html .= '</ul>';
		}
		return $html;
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
 * Purge les contenus importés d'un lot sans supprimer les médias.
 *
 * Supprime les posts, partenaires, termes et leurs correspondances, mais
 * conserve les attachments, leurs correspondances et les taxonomies médias.
 *
 * @param string $batch Lot.
 * @return array Rapport de purge.
 */
function cri_import_purge_content( $batch = 'drupal7' ) {
		global $wpdb;
		$batch  = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $batch );
		$batch  = $batch ? $batch : 'drupal7';
		$table  = cri_import_table();
		$report = array(
				'batch'                 => $batch,
				'posts_deleted'         => 0,
				'partners_deleted'      => 0,
				'terms_deleted'         => 0,
				'attachments_preserved' => 0,
				'map_rows_deleted'      => 0,
				'errors'                => array(),
		);
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
				return $report;
		}
		$report['attachments_preserved'] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE batch=%s AND object_type=%s", $batch, 'attachment' ) );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE batch=%s AND object_type <> %s ORDER BY id DESC", $batch, 'attachment' ) );
		if ( ! $rows ) {
				return $report;
		}
		foreach ( $rows as $row ) {
				if ( in_array( $row->object_type, array( 'post', 'partner' ), true ) ) {
						$post = get_post( (int) $row->target_id );
						if ( $post && 'attachment' !== $post->post_type ) {
								wp_delete_post( (int) $row->target_id, true );
								if ( 'partner' === $row->object_type ) {
										$report['partners_deleted']++;
								} else {
										$report['posts_deleted']++;
								}
						}
				}
		}
		foreach ( $rows as $row ) {
				if ( 'term' === $row->object_type && $row->note ) {
						$res = wp_delete_term( (int) $row->target_id, $row->note );
						if ( true === $res ) {
								$report['terms_deleted']++;
						} elseif ( is_wp_error( $res ) ) {
								$report['errors'][] = $row->note . ' #' . $row->target_id . ' : ' . $res->get_error_message();
						}
				}
		}
		$deleted = $wpdb->query( $wpdb->prepare( "DELETE FROM $table WHERE batch=%s AND object_type <> %s", $batch, 'attachment' ) );
		$report['map_rows_deleted'] = (int) $deleted;
		if ( get_option( 'cri_import_last_batch' ) === $batch ) {
				delete_option( 'cri_import_last_report' );
				delete_option( 'cri_import_last_time' );
				delete_option( 'cri_import_last_batch' );
		}
		delete_option( 'cri_seo_last_sync' );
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
				if ( cri_import_resolve_source_file( $source, $rel ) ) {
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
				'seopress_active' => function_exists( 'cri_seo_seopress_active' ) ? cri_seo_seopress_active() : false,
				'seo_last_sync'  => get_option( 'cri_seo_last_sync', array() ),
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
				/**
				 * Purge les contenus sans supprimer les médias.
				 *
				 * ## OPTIONS
				 * [--batch=<lot>]
				 */
				public function purge_content( $args, $assoc ) {
						$report = cri_import_purge_content( $assoc['batch'] ?? 'drupal7' );
						WP_CLI::line( wp_json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) );
				}
				/**
				 * Génère les métadonnées SEO (SEOPress).
				 *
				 * ## OPTIONS
				 * [--batch=<lot>]
				 */
				public function seo( $args, $assoc ) {
						$report = cri_seo_sync_all( $assoc['batch'] ?? 'drupal7' );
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
		$notice_class = 'notice-success';
		$action = '';
		if ( isset( $_POST['cri_action'] ) && check_admin_referer( 'cri_import_action' ) ) {
				@set_time_limit( 0 ); // phpcs:ignore
				$action = sanitize_key( wp_unslash( $_POST['cri_action'] ) );
				if ( 'run' === $action ) {
						$report = cri_import_run();
						if ( ! empty( $report['errors'] ) ) {
								$notice_class = 'notice-error';
						}
						$notice = '<p><strong>Import terminé.</strong></p>' . cri_import_summary_html( $report ) . '<details><summary>Détail technique (JSON)</summary><pre>' . esc_html( wp_json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) ) . '</pre></details>';
				} elseif ( 'media' === $action ) {
						$report = cri_import_media();
						$notice = '<p><strong>Import des médias terminé.</strong></p><pre>' . esc_html( wp_json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) ) . '</pre>';
				} elseif ( 'media_terms' === $action ) {
						$report = function_exists( 'cri_media_sync_all' ) ? cri_media_sync_all() : array();
						$notice = '<p><strong>Taxonomies des médias réindexées.</strong></p><pre>' . esc_html( wp_json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) ) . '</pre>';
				} elseif ( 'seo' === $action ) {
						$report = function_exists( 'cri_seo_sync_all' ) ? cri_seo_sync_all() : array();
						$notice = '<p><strong>Métadonnées SEO générées.</strong></p><pre>' . esc_html( wp_json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) ) . '</pre>';
				} elseif ( 'partner_profiles' === $action ) {
						$report = function_exists( 'cri_partner_apply_all_profiles' ) ? cri_partner_apply_all_profiles() : array();
						$notice = '<p><strong>Profils des partenaires rechargés.</strong></p><p>' . esc_html( (int) ( $report['updated'] ?? 0 ) . ' fiche(s) mise(s) à jour sur ' . (int) ( $report['partners'] ?? 0 ) . ' partenaire(s) présent(s) ; ' . (int) ( $report['profiles'] ?? 0 ) . ' profils disponibles dans le thème.' ) . '</p><pre>' . esc_html( wp_json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) ) . '</pre>';
				} elseif ( 'purge_content' === $action ) {
						$report = cri_import_purge_content();
						$notice = '<p><strong>Contenus purgés — médias conservés.</strong></p><pre>' . esc_html( wp_json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) ) . '</pre>';
				} elseif ( 'rollback' === $action ) {
						$report = cri_import_rollback();
						$notice = '<p><strong>Import annulé.</strong></p><pre>' . esc_html( wp_json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) ) . '</pre>';
				}
		}
		$status = cri_import_status();
		$last_report = get_option( 'cri_import_last_report', array() );
		echo '<div class="wrap cri-admin">';
		echo '<h1>CRI — Guide du thème et import</h1>';
		if ( $notice ) {
				echo '<div class="notice ' . esc_attr( $notice_class ) . '">' . $notice . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( 'run' !== $action && is_array( $last_report ) && $last_report ) {
			$last_summary = cri_import_summary_html( $last_report );
			if ( $last_summary ) {
				echo '<h2>Résumé du dernier import</h2><div class="cri-import-last-summary">' . $last_summary . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
		}
		echo '<h2>État</h2><table class="widefat striped" style="max-width:900px"><tbody>';
		echo '<tr><th style="width:260px">Version du thème</th><td>' . esc_html( $status['version'] ) . '</td></tr>';
		$now_cron   = (int) time();
		$next_cron  = ( (int) floor( $now_cron / 300 ) + 1 ) * 300;
		$delay_cron = max( 0, $next_cron - $now_cron );
		$delay_text = $delay_cron >= 60
			? sprintf( 'dans %d min %02d s', (int) floor( $delay_cron / 60 ), (int) ( $delay_cron % 60 ) )
			: sprintf( 'dans %d s', $delay_cron );
		echo '<tr><th>Prochaine exécution du cron</th><td>' . esc_html( wp_date( 'd/m/Y H:i:s', $next_cron ) . ' (' . $delay_text . ')' ) . '</td></tr>';
		echo '<tr><th>Contenus dans le paquet</th><td>' . esc_html( $status['nodes'] ) . ' nœuds</td></tr>';
		echo '<tr><th>Dossier média attendu</th><td><code>' . esc_html( $status['source'] ) . '</code> — ' . ( $status['source_exists'] ? 'présent' : 'absent' ) . '</td></tr>';
		echo '<tr><th>Fichiers référencés</th><td>' . esc_html( $status['referenced'] ) . ' référencés, ' . esc_html( $status['present'] ) . ' présents dans le dossier</td></tr>';
		echo '<tr><th>Dernier import</th><td>' . esc_html( $status['last_batch'] ? $status['last_batch'] . ' le ' . $status['last_time'] : 'aucun' ) . '</td></tr>';
		$mla_active = function_exists( 'cri_media_mla_active' ) && cri_media_mla_active();
		echo '<tr><th>Media Library Assistant</th><td>' . ( $mla_active ? 'actif — taxonomies CRI ajoutées à son écran Assistant' : 'non détecté — filtres natifs actifs' ) . '</td></tr>';
		echo '<tr><th>SEOPress</th><td>' . ( $status['seopress_active'] ? 'actif — métadonnées natives _seopress_* utilisées' : 'non détecté — les métadonnées sont préparées et un affichage de repli est assuré' ) . '</td></tr>';
		if ( ! empty( $status['seo_last_sync']['time'] ) ) {
				$seo_sync = $status['seo_last_sync'];
				echo '<tr><th>Métadonnées SEO</th><td>' . esc_html( (int) $seo_sync['posts'] . ' contenus et ' . (int) $seo_sync['terms'] . ' termes traités le ' . $seo_sync['time'] . ' — ' . (int) ( $seo_sync['updated'] + $seo_sync['term_updated'] ) . ' champs mis à jour, ' . (int) ( $seo_sync['kept'] + $seo_sync['term_kept'] ) . ' valeurs personnalisées conservées' ) . '</td></tr>';
		}
		$last_sync = get_option( 'cri_media_last_sync', array() );
		if ( is_array( $last_sync ) && ! empty( $last_sync['attachments'] ) ) {
				echo '<tr><th>Taxonomies médias</th><td>' . esc_html( $last_sync['attachments'] . ' médias indexés le ' . ( $last_sync['time'] ?? '' ) . ' — ' . $last_sync['project_assigned'] . ' rattachés à un projet' ) . '</td></tr>';
		}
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
		echo '<form method="post" style="margin-bottom:1em">';
		wp_nonce_field( 'cri_import_action' );
		echo '<input type="hidden" name="cri_action" value="media_terms"><button type="submit" class="button">Réindexer les taxonomies des médias</button> <span class="description">Projet, période quinquennale, année et format — compatibles Media Library Assistant.</span></form>';
		echo '<form method="post" style="margin-bottom:1em">';
		wp_nonce_field( 'cri_import_action' );
		echo '<input type="hidden" name="cri_action" value="seo"><button type="submit" class="button">Régénérer les métadonnées SEO</button> <span class="description">Titres, descriptions, Open Graph, X et mots-clés cibles dans les champs SEOPress. Les valeurs modifiées manuellement sont conservées.</span></form>';
		echo '<form method="post" style="margin-bottom:1em">';
		wp_nonce_field( 'cri_import_action' );
		echo '<input type="hidden" name="cri_action" value="partner_profiles"><button type="submit" class="button">Recharger les profils des partenaires</button> <span class="description">Réapplique depuis import/partner-profiles.json les pays, drapeaux et présentations courtes, sans écraser une valeur déjà saisie. À utiliser après une purge ou un import, ou pour compléter les fiches existantes.</span></form>';
		echo '<form method="post" onsubmit="return confirm(\'Supprimer tous les contenus, partenaires et termes importés, en conservant les médias et leurs correspondances ?\');" style="margin-bottom:1em">';
		wp_nonce_field( 'cri_import_action' );
		echo '<input type="hidden" name="cri_action" value="purge_content"><button type="submit" class="button button-link-delete">Purger les contenus (hors médias)</button> <span class="description">Supprime les posts, partenaires, termes et leurs correspondances, mais conserve les médias et la table de correspondance des attachments. À utiliser avant de relancer l’import depuis zéro.</span></form>';
		echo '<form method="post" onsubmit="return confirm(\'Supprimer tous les contenus, médias et termes créés par le lot drupal7 ?\');">';
		wp_nonce_field( 'cri_import_action' );
		echo '<input type="hidden" name="cri_action" value="rollback"><button type="submit" class="button button-link-delete">Annuler l’import</button> <span class="description">Supprime le lot drupal7 (posts, médias, termes) et ses correspondances.</span></form>';
		$redirects = get_template_directory() . '/import/redirections-301.csv';
		$audit     = get_template_directory() . '/import/plan-redirections-301.csv';
		echo '<h2>Redirections 301</h2>';
		if ( is_readable( $redirects ) ) {
				$rule_count = max( 0, count( file( $redirects ) ) - 1 );
				echo '<p>Le fichier CSV contient ' . esc_html( number_format_i18n( $rule_count ) ) . ' règles prêtes à importer dans le plugin Redirection (code 301).</p>';
				echo '<p><a class="button button-primary" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cri_download_redirects' ), 'cri_download_redirects' ) ) . '">Télécharger les redirections 301 (CSV)</a>';
				if ( is_readable( $audit ) ) {
						echo ' <a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cri_download_redirect_audit' ), 'cri_download_redirect_audit' ) ) . '">Télécharger l’audit complet (CSV)</a>';
				}
				echo '</p>';
		}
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

/**
 * Envoie un CSV du thème en téléchargement protégé à l'administration.
 *
 * @param string $filename   Nom du fichier dans import/.
 * @param string $output     Nom proposé au téléchargement.
 * @param string $nonce_action Action de nonce à vérifier.
 */
function cri_import_download_csv( $filename, $output, $nonce_action = 'cri_download_redirects' ) {
		if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'Accès refusé.', 'cri' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $nonce_action );
		$path = get_template_directory() . '/import/' . sanitize_file_name( $filename );
		if ( ! is_readable( $path ) ) {
				wp_die( esc_html__( 'Fichier indisponible.', 'cri' ) );
		}
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $output ) . '"' );
		header( 'Content-Length: ' . filesize( $path ) );
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		exit;
}

add_action(
		'admin_post_cri_download_redirects',
		function () {
				cri_import_download_csv( 'redirections-301.csv', 'redirections-301.csv', 'cri_download_redirects' );
		}
);

add_action(
		'admin_post_cri_download_redirect_audit',
		function () {
				cri_import_download_csv( 'plan-redirections-301.csv', 'plan-redirections-301.csv', 'cri_download_redirect_audit' );
		}
);




/**
 * Distingue le site officiel et les réseaux sociaux d'un projet source.
 *
 * @param array $node Nœud source.
 * @return array{site:string,facebook:string,linkedin:string,youtube:string,lien_livrable:string}
 */
function cri_project_source_links( $node ) {
	$raw_site     = ! empty( $node['site_web']['url'] ) ? esc_url_raw( (string) $node['site_web']['url'] ) : '';
	$project_site = ! empty( $node['site_web_projet']['url'] ) ? esc_url_raw( (string) $node['site_web_projet']['url'] ) : '';
	$host         = $raw_site ? strtolower( (string) wp_parse_url( $raw_site, PHP_URL_HOST ) ) : '';
	$facebook     = '';
	$linkedin     = '';
	$youtube      = '';
	if ( $host ) {
		if ( false !== strpos( $host, 'facebook.com' ) || false !== strpos( $host, 'fb.com' ) || false !== strpos( $host, 'fb.me' ) ) {
			$facebook = $raw_site;
		} elseif ( false !== strpos( $host, 'linkedin.com' ) ) {
			$linkedin = $raw_site;
		} elseif ( false !== strpos( $host, 'youtube.com' ) || false !== strpos( $host, 'youtu.be' ) ) {
			$youtube = $raw_site;
		}
	}
	$is_social   = ( $facebook || $linkedin || $youtube );
	$site        = '';
	$deliverable = '';
	if ( $project_site ) {
		$site = $project_site;
		if ( $raw_site && ! $is_social && $raw_site !== $project_site ) {
			$raw_path = strtolower( (string) wp_parse_url( $raw_site, PHP_URL_PATH ) );
			$is_resource_host = $host && ( false !== strpos( $host, 'oculus.com' ) || false !== strpos( $host, 'play.google.com' ) || false !== strpos( $host, 'mailchi.mp' ) || false !== strpos( $host, 'bit.ly' ) );
			if ( $is_resource_host || '.pdf' === substr( $raw_path, -4 ) ) {
				$deliverable = $raw_site;
			}
		}
	} elseif ( $raw_site && ! $is_social ) {
		$site = $raw_site;
	}
	return array( 'site' => $site, 'facebook' => $facebook, 'linkedin' => $linkedin, 'youtube' => $youtube, 'lien_livrable' => $deliverable );
}

/**
 * Reporte une fois les URLs des projets importés (site officiel et réseaux sociaux).
 *
 * @return void
 */
function cri_migrate_project_links_from_source() {
	if ( get_option( 'cri_project_links_migrated_3' ) ) {
		return;
	}
	$file = get_template_directory() . '/import/cri-content.json';
	if ( ! is_readable( $file ) ) {
		return;
	}
	$data = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( ! is_array( $data ) || empty( $data['nodes'] ) || ! is_array( $data['nodes'] ) ) {
		return;
	}
	$post_ids = get_posts(
		array(
			'post_type'      => 'projet',
			'post_status'    => 'any',
			'numberposts'    => -1,
			'fields'         => 'ids',
			'meta_key'       => '_cri_source_nid',
		)
	);
	$map = array();
	foreach ( $post_ids as $post_id ) {
		$map[ (string) get_post_meta( $post_id, '_cri_source_nid', true ) ] = (int) $post_id;
	}
	foreach ( $data['nodes'] as $node ) {
		if ( ! isset( $node['type'] ) || 'projet' !== $node['type'] || empty( $node['nid'] ) ) {
			continue;
		}
		$nid = (string) $node['nid'];
		if ( empty( $map[ $nid ] ) ) {
			continue;
		}
		$pid   = $map[ $nid ];
		$links = cri_project_source_links( $node );
		if ( $links['site'] ) {
			update_post_meta( $pid, 'site_web', $links['site'] );
			update_post_meta( $pid, 'website', $links['site'] );
			if ( function_exists( 'update_field' ) ) {
				update_field( 'site_web', $links['site'], $pid );
			}
		}
		foreach ( array( 'facebook_page' => 'facebook', 'linkedin_page' => 'linkedin', 'youtube_url' => 'youtube' ) as $meta_key => $link_key ) {
			if ( ! empty( $links[ $link_key ] ) ) {
				update_post_meta( $pid, $meta_key, $links[ $link_key ] );
				if ( function_exists( 'update_field' ) ) {
					update_field( $meta_key, $links[ $link_key ], $pid );
				}
			}
		}
		if ( ! empty( $links['lien_livrable'] ) ) {
			update_post_meta( $pid, 'lien_livrable', $links['lien_livrable'] );
			if ( function_exists( 'update_field' ) ) {
				update_field( 'lien_livrable', $links['lien_livrable'], $pid );
			}
		}
	}
	update_option( 'cri_project_links_migrated_3', 1 );
}
add_action( 'init', 'cri_migrate_project_links_from_source', 40 );
