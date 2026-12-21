<?php
/**
 * Intégration SEOPress et enrichissement des métadonnées SEO.
 *
 * Les valeurs sont écrites dans les clés natives de SEOPress. Elles restent
 * éditables dans le plugin et ne sont jamais écrasées après une modification
 * manuelle.
 *
 * @package cri-wordpress-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Indique si SEOPress est actif.
 *
 * @return bool
 */
function cri_seo_seopress_active() {
	return defined( 'SEOPRESS_VERSION' ) || function_exists( 'seopress_get_service' );
}

/**
 * Marque courte utilisée dans les titres SEO.
 *
 * @return string
 */
function cri_seo_brand() {
	$brand = apply_filters( 'cri_seo_brand', 'CRI' );
	$brand = trim( wp_strip_all_tags( (string) $brand ) );
	return '' !== $brand ? $brand : 'CRI';
}

/**
 * Longueur d'une chaîne UTF-8.
 *
 * @param string $text Texte.
 * @return int
 */
function cri_seo_strlen( $text ) {
	return function_exists( 'mb_strlen' ) ? mb_strlen( (string) $text, 'UTF-8' ) : strlen( (string) $text );
}

/**
 * Coupe proprement un texte à une longueur donnée.
 *
 * @param string $text Texte.
 * @param int    $max  Longueur maximale, points de suspension compris.
 * @return string
 */
function cri_seo_truncate( $text, $max = 160 ) {
	$text = trim( (string) preg_replace( '/\s+/u', ' ', (string) $text ) );
	if ( '' === $text ) {
		return '';
	}
	if ( cri_seo_strlen( $text ) <= $max ) {
		return $text;
	}
	$slice = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max - 1, 'UTF-8' ) : substr( $text, 0, $max - 1 );
	$space = function_exists( 'mb_strrpos' ) ? mb_strrpos( $slice, ' ', 0, 'UTF-8' ) : strrpos( $slice, ' ' );
	if ( false !== $space && $space > (int) floor( ( $max - 1 ) * 0.6 ) ) {
		$slice = function_exists( 'mb_substr' ) ? mb_substr( $slice, 0, $space, 'UTF-8' ) : substr( $slice, 0, $space );
	}
	$slice = rtrim( $slice, " \t\n\r\0\x0B.,;:!?- " );
	$slice = preg_replace( '/[–—]+$/u', '', $slice );
	return $slice . '…';
}

/**
 * Transforme du HTML ou un extrait en texte simple.
 *
 * @param mixed $text Texte ou HTML.
 * @param int   $max  Longueur maximale éventuelle.
 * @return string
 */
function cri_seo_plain_text( $text, $max = 0 ) {
	$text = (string) $text;
	if ( function_exists( 'strip_shortcodes' ) ) {
		$text = strip_shortcodes( $text );
	}
	$text = preg_replace( '#<(script|style)[^>]*>.*?</\1>#is', ' ', $text );
	$text = wp_strip_all_tags( (string) $text );
	$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$text = trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	return $max > 0 ? cri_seo_truncate( $text, $max ) : $text;
}

/**
 * Qualificatif de type pour un titre SEO.
 *
 * @param string $type Type de contenu.
 * @return string
 */
function cri_seo_type_qualifier( $type ) {
	$labels = array(
		'projet'     => 'Projet',
		'creation'   => 'Outil',
		'article'    => 'Article',
		'partenaire' => 'Partenaire',
	);
	return isset( $labels[ $type ] ) ? $labels[ $type ] : '';
}

/**
 * Construit un titre SEO lisible, sans dépasser les longueurs usuelles.
 *
 * @param string $title Titre éditorial.
 * @param string $type  Type de contenu.
 * @return string
 */
function cri_seo_build_title( $title, $type = '' ) {
	$title = cri_seo_plain_text( $title );
	$brand = cri_seo_brand();
	if ( '' === $title ) {
		return $brand;
	}
	$qualifier  = cri_seo_type_qualifier( $type );
	$candidates = array();
	if ( '' !== $qualifier ) {
		$candidates[] = $title . ' — ' . $qualifier . ' | ' . $brand;
	}
	$candidates[] = $title . ' | ' . $brand;
	$candidates[] = $title;
	$limits       = array( 65, 70, 1000 );
	foreach ( $candidates as $index => $candidate ) {
		if ( cri_seo_strlen( $candidate ) <= $limits[ min( $index, 2 ) ] ) {
			return $candidate;
		}
	}
	return $title;
}

/**
 * Phrase de contexte ajoutée à une description lorsque la place le permet.
 *
 * @param string $type Type de contenu.
 * @return string
 */
function cri_seo_description_suffix( $type ) {
	$suffixes = array(
		'projet'     => 'Projet du CRI.',
		'creation'   => 'Ressource et outil du CRI.',
		'article'    => 'Article du CRI.',
		'partenaire' => 'Partenaire du CRI.',
	);
	return isset( $suffixes[ $type ] ) ? $suffixes[ $type ] : '';
}

/**
 * Construit une meta description à partir d'un extrait ou d'un contenu.
 *
 * @param string $source Source textuelle ou HTML.
 * @param string $type   Type de contenu.
 * @return string
 */
function cri_seo_build_description( $source, $type = '' ) {
	$text = cri_seo_plain_text( $source );
	if ( '' === $text ) {
		return '';
	}
	$suffix = cri_seo_description_suffix( $type );
	if ( '' !== $suffix ) {
		$joined = preg_match( '/[.!?…]$/u', $text ) ? $text . ' ' . $suffix : $text . '. ' . $suffix;
		if ( cri_seo_strlen( $joined ) <= 160 ) {
			$text = $joined;
		}
	}
	return cri_seo_truncate( $text, 160 );
}

/**
 * Description de repli lorsqu'un contenu est très court ou sans texte.
 *
 * @param string $title Titre.
 * @param string $type  Type de contenu.
 * @return string
 */
function cri_seo_fallback_description( $title, $type = '' ) {
	$title = cri_seo_plain_text( $title );
	switch ( $type ) {
		case 'projet':
			return cri_seo_truncate( sprintf( '%s : objectifs, partenaires et ressources du projet porté par le CRI.', $title ), 160 );
		case 'creation':
			return cri_seo_truncate( sprintf( '%s : méthode, guide ou ressource créée par le CRI pour la formation et l’innovation.', $title ), 160 );
		case 'article':
			return cri_seo_truncate( sprintf( '%s : article et ressources du CRI sur la formation, le numérique et l’innovation.', $title ), 160 );
		case 'partenaire':
			return cri_seo_truncate( sprintf( '%s : partenaire du CRI, coordonnées, site web et projets associés.', $title ), 160 );
		default:
			return cri_seo_truncate( sprintf( '%s : informations et ressources du Conseil, Recherche, Innovation (CRI).', $title ), 160 );
	}
}

/**
 * Meta description calculée pour un contenu.
 *
 * Priorité : extrait WordPress (description courte importée), contenu, HTML
 * Drupal d'origine, puis phrase de repli par type.
 *
 * @param int $post_id Identifiant.
 * @return string
 */
function cri_seo_post_description( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post ) {
		return '';
	}
	$source = (string) get_post_field( 'post_excerpt', $post_id );
	if ( '' === trim( $source ) ) {
		$source = (string) get_post_field( 'post_content', $post_id );
	}
	if ( '' === trim( cri_seo_plain_text( $source ) ) ) {
		$original = get_post_meta( $post_id, '_cri_original_html', true );
		if ( is_string( $original ) ) {
			$source = $original;
		}
	}
	$built = cri_seo_build_description( $source, $post->post_type );
	if ( '' !== $built ) {
		return $built;
	}
	return cri_seo_fallback_description( $post->post_title, $post->post_type );
}

/**
 * Mots-clés de travail pour l'analyse de contenu SEOPress.
 *
 * @param int $post_id Identifiant.
 * @return string
 */
function cri_seo_post_keywords( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post ) {
		return '';
	}
	$words      = array( cri_seo_plain_text( $post->post_title ) );
	$taxonomies = 'partenaire' === $post->post_type ? array( 'nature', 'pays' ) : array( 'theme' );
	foreach ( $taxonomies as $taxonomy ) {
		$terms = get_the_terms( $post_id, $taxonomy );
		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				$words[] = cri_seo_plain_text( $term->name );
			}
		}
	}
	$words = array_values( array_unique( array_filter( $words ) ) );
	return implode( ', ', array_slice( $words, 0, 4 ) );
}

/**
 * Image de partage par défaut : logo personnalisé ou icône du site.
 *
 * @return string
 */
function cri_seo_default_image_url() {
	$candidates = array( (int) get_theme_mod( 'custom_logo' ), (int) cri_header_logo_id(), (int) get_option( 'site_icon' ) );
	foreach ( $candidates as $attachment_id ) {
		if ( $attachment_id ) {
			$image = wp_get_attachment_image_src( $attachment_id, 'full' );
			if ( is_array( $image ) && ! empty( $image[0] ) ) {
				return (string) apply_filters( 'cri_seo_default_image_url', $image[0] );
			}
		}
	}
	$default_logo = get_template_directory() . '/assets/images/cri-logo.png';
	if ( file_exists( $default_logo ) ) {
		return (string) apply_filters( 'cri_seo_default_image_url', cri_default_logo_url() );
	}
	return (string) apply_filters( 'cri_seo_default_image_url', '' );
}

/**
 * Image de partage d'un contenu : image mise en avant ou image du projet lié.
 *
 * @param int $post_id Identifiant.
 * @return array
 */
function cri_seo_post_image( $post_id ) {
	$attachment_id = function_exists( 'cri_post_thumbnail_id_resolved' ) ? (int) cri_post_thumbnail_id_resolved( $post_id ) : (int) get_post_thumbnail_id( $post_id );
	if ( ! $attachment_id ) {
		return array();
	}
	$image = wp_get_attachment_image_src( $attachment_id, 'full' );
	if ( ! is_array( $image ) || empty( $image[0] ) ) {
		return array();
	}
	return array(
		'id'     => $attachment_id,
		'url'    => (string) $image[0],
		'width'  => isset( $image[1] ) ? (string) $image[1] : '',
		'height' => isset( $image[2] ) ? (string) $image[2] : '',
	);
}

/**
 * Champs SEO générés pour un contenu.
 *
 * @param int $post_id Identifiant.
 * @return array
 */
function cri_seo_post_fields( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post || 'attachment' === $post->post_type ) {
		return array();
	}
	$title    = cri_seo_build_title( $post->post_title, $post->post_type );
	$desc     = cri_seo_post_description( $post_id );
	$keywords = cri_seo_post_keywords( $post_id );
	$fields   = array(
		'_seopress_titles_title'          => $title,
		'_seopress_titles_desc'           => $desc,
		'_seopress_social_fb_title'       => $title,
		'_seopress_social_fb_desc'        => $desc,
		'_seopress_social_twitter_title'  => $title,
		'_seopress_social_twitter_desc'   => $desc,
	);
	if ( '' !== $keywords ) {
		$fields['_seopress_analysis_target_kw'] = $keywords;
	}
	$image = cri_seo_post_image( $post_id );
	if ( $image ) {
		$fields['_seopress_social_fb_img']                  = $image['url'];
		$fields['_seopress_social_fb_img_attachment_id']    = (string) $image['id'];
		$fields['_seopress_social_fb_img_width']            = $image['width'];
		$fields['_seopress_social_fb_img_height']           = $image['height'];
		$fields['_seopress_social_twitter_img']             = $image['url'];
		$fields['_seopress_social_twitter_img_attachment_id'] = (string) $image['id'];
		$fields['_seopress_social_twitter_img_width']       = $image['width'];
		$fields['_seopress_social_twitter_img_height']      = $image['height'];
	}
	return (array) apply_filters( 'cri_seo_post_fields', $fields, $post_id );
}

/**
 * Applique des champs générés sans écraser une saisie manuelle.
 *
 * Un instantané _cri_seo_generated mémorise ce que le thème a écrit. Une valeur
 * différente de cet instantané est considérée comme modifiée par un éditeur et
 * conservée.
 *
 * @param int   $object_id Identifiant du contenu ou du terme.
 * @param array $fields    Nouveaux champs générés.
 * @param array $previous  Instantané précédent.
 * @param bool  $is_term   True pour un terme.
 * @return array
 */
function cri_seo_apply_fields( $object_id, $fields, $previous, $is_term = false ) {
	$get    = $is_term ? 'get_term_meta' : 'get_post_meta';
	$update = $is_term ? 'update_term_meta' : 'update_post_meta';
	$delete = $is_term ? 'delete_term_meta' : 'delete_post_meta';
	$fields = is_array( $fields ) ? $fields : array();
	$previous = is_array( $previous ) ? $previous : array();
	$keys   = array_values( array_unique( array_merge( array_keys( $fields ), array_keys( $previous ) ) ) );
	$result = array(
		'updated'   => 0,
		'kept'      => 0,
		'unchanged' => 0,
		'generated' => array(),
	);
	foreach ( $keys as $key ) {
		$new     = array_key_exists( $key, $fields ) ? (string) $fields[ $key ] : '';
		$current = (string) $get( $object_id, $key, true );
		$old     = array_key_exists( $key, $previous ) ? (string) $previous[ $key ] : null;
		$is_auto = ( null === $old && '' === $current ) || ( null !== $old && $current === $old );
		if ( ! $is_auto ) {
			$result['kept']++;
			continue;
		}
		if ( '' === $new ) {
			if ( '' !== $current ) {
				$delete( $object_id, $key );
				$result['updated']++;
			} else {
				$result['unchanged']++;
			}
			continue;
		}
		if ( $current === $new ) {
			$result['generated'][ $key ] = $new;
			$result['unchanged']++;
			continue;
		}
		$update( $object_id, $key, $new );
		$result['generated'][ $key ] = $new;
		$result['updated']++;
	}
	return $result;
}

/**
 * Génère ou met à jour les métadonnées SEO d'un contenu.
 *
 * @param int $post_id Identifiant.
 * @return array
 */
function cri_seo_sync_post( $post_id ) {
	$post_id = (int) $post_id;
	if ( ! $post_id || ! get_post( $post_id ) || 'attachment' === get_post_type( $post_id ) ) {
		return array( 'updated' => 0, 'kept' => 0, 'unchanged' => 0 );
	}
	$previous = get_post_meta( $post_id, '_cri_seo_generated', true );
	$result   = cri_seo_apply_fields( $post_id, cri_seo_post_fields( $post_id ), $previous, false );
	if ( ! empty( $result['generated'] ) ) {
		update_post_meta( $post_id, '_cri_seo_generated', $result['generated'] );
	} else {
		delete_post_meta( $post_id, '_cri_seo_generated' );
	}
	unset( $result['generated'] );
	do_action( 'cri_seo_post_synced', $post_id, $result );
	return $result;
}

/**
 * Champs SEO générés pour une taxonomie.
 *
 * @param WP_Term $term     Terme.
 * @param string  $taxonomy Taxonomie.
 * @return array
 */
function cri_seo_term_fields( $term, $taxonomy ) {
	$name  = cri_seo_plain_text( $term->name );
	$brand = cri_seo_brand();
	$labels = array(
		'theme'         => 'Thème',
		'cofinancement' => 'Cofinancement',
		'type_creation' => 'Type de création',
		'pays'          => 'Pays',
		'nature'        => 'Nature',
	);
	$templates = array(
		'theme'         => 'Découvrez les articles, projets et ressources du CRI autour du thème « %s ».',
		'cofinancement' => 'Projets et ressources du CRI bénéficiant d’un cofinancement « %s ».',
		'type_creation' => 'Outils et créations du CRI de type « %s » : méthodes, guides et ressources pour la formation.',
		'pays'          => 'Partenaires du CRI situés en « %s » : coordonnées, sites web et projets associés.',
		'nature'        => 'Partenaires du CRI de nature « %s » : coordonnées, sites web et projets associés.',
	);
	$label   = isset( $labels[ $taxonomy ] ) ? $labels[ $taxonomy ] : 'Taxonomie';
	$title   = $name . ' — ' . $label . ' | ' . $brand;
	if ( cri_seo_strlen( $title ) > 65 ) {
		$title = $name . ' | ' . $brand;
	}
	if ( cri_seo_strlen( $title ) > 70 ) {
		$title = $name;
	}
	$template = isset( $templates[ $taxonomy ] ) ? $templates[ $taxonomy ] : 'Contenus du CRI associés à « %s ».';
	$fields   = array(
		'_seopress_titles_title'          => $title,
		'_seopress_titles_desc'           => cri_seo_truncate( sprintf( $template, $name ), 160 ),
		'_seopress_analysis_target_kw'    => $name,
	);
	return (array) apply_filters( 'cri_seo_term_fields', $fields, $term, $taxonomy );
}

/**
 * Génère ou met à jour les métadonnées SEO d'un terme.
 *
 * @param int    $term_id  Identifiant.
 * @param string $taxonomy Taxonomie.
 * @return array
 */
function cri_seo_sync_term( $term_id, $taxonomy ) {
	$term = get_term( (int) $term_id, $taxonomy );
	if ( ! $term || is_wp_error( $term ) ) {
		return array( 'updated' => 0, 'kept' => 0, 'unchanged' => 0 );
	}
	$previous = get_term_meta( $term->term_id, '_cri_seo_generated', true );
	$result   = cri_seo_apply_fields( $term->term_id, cri_seo_term_fields( $term, $taxonomy ), $previous, true );
	if ( ! empty( $result['generated'] ) ) {
		update_term_meta( $term->term_id, '_cri_seo_generated', $result['generated'] );
	} else {
		delete_term_meta( $term->term_id, '_cri_seo_generated' );
	}
	unset( $result['generated'] );
	return $result;
}

/**
 * Synchronise les terminaisons SEO des taxonomies éditoriales.
 *
 * @return array
 */
function cri_seo_sync_terms() {
	$report = array( 'terms' => 0, 'updated' => 0, 'kept' => 0, 'unchanged' => 0 );
	foreach ( array( 'theme', 'cofinancement', 'type_creation', 'pays', 'nature' ) as $taxonomy ) {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			continue;
		}
		$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) );
		if ( is_wp_error( $terms ) ) {
			continue;
		}
		foreach ( $terms as $term ) {
			$result = cri_seo_sync_term( $term->term_id, $taxonomy );
			$report['terms']++;
			$report['updated'] += $result['updated'];
			$report['kept'] += $result['kept'];
			$report['unchanged'] += $result['unchanged'];
		}
	}
	return $report;
}

/**
 * Synchronise les métadonnées SEO de tous les contenus et partenaires importés.
 *
 * @param string $batch Lot d'import.
 * @return array
 */
function cri_seo_sync_all( $batch = 'drupal7' ) {
	global $wpdb;
	$batch = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $batch );
	$batch = $batch ? $batch : 'drupal7';
	$table = function_exists( 'cri_import_table' ) ? cri_import_table() : $wpdb->prefix . 'cri_import_map';
	$ids   = array();
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table ) {
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT target_id FROM $table WHERE batch=%s AND object_type IN ('post','partner') AND target_id>0", $batch ) );
	}
	$report = array(
		'batch'            => $batch,
		'seopress_active'  => cri_seo_seopress_active(),
		'posts'            => 0,
		'updated'          => 0,
		'kept'             => 0,
		'unchanged'        => 0,
		'terms'            => 0,
		'term_updated'     => 0,
		'term_kept'        => 0,
		'term_unchanged'   => 0,
	);
	foreach ( (array) $ids as $post_id ) {
		$result = cri_seo_sync_post( (int) $post_id );
		$report['posts']++;
		$report['updated'] += $result['updated'];
		$report['kept'] += $result['kept'];
		$report['unchanged'] += $result['unchanged'];
	}
	$terms                  = cri_seo_sync_terms();
	$report['terms']        = $terms['terms'];
	$report['term_updated'] = $terms['updated'];
	$report['term_kept']    = $terms['kept'];
	$report['term_unchanged'] = $terms['unchanged'];
	$report['time']         = current_time( 'mysql' );
	update_option( 'cri_seo_last_sync', $report );
	return $report;
}

/**
 * Titre SEO de la page d'accueil.
 *
 * @return string
 */
function cri_seo_home_title() {
	return (string) apply_filters( 'cri_seo_home_title', 'CRI — Conseil, Recherche, Innovation' );
}

/**
 * Description reprise de l'ancien site pour la page d'accueil.
 *
 * @return string
 */
function cri_seo_home_description() {
	return (string) apply_filters(
		'cri_seo_home_description',
		'Le CRI (Conseil, Recherche, Innovation) est le laboratoire pédagogique du Greta du Velay spécialisé en ingénierie de formation.'
	);
}

/**
 * Complète les valeurs d'accueil de SEOPress si elles sont vides.
 *
 * @param string $title   Titre.
 * @param array  $context Contexte SEOPress.
 * @return string
 */
function cri_seo_filter_home_title( $title, $context = array() ) {
	if ( '' === trim( (string) $title ) && ( is_front_page() || is_home() ) ) {
		return cri_seo_home_title();
	}
	return $title;
}
add_filter( 'seopress_titles_title', 'cri_seo_filter_home_title', 10, 2 );

/**
 * Complète la description d'accueil de SEOPress si elle est vide.
 *
 * @param string $description Description.
 * @param array  $context     Contexte SEOPress.
 * @return string
 */
function cri_seo_filter_home_description( $description, $context = array() ) {
	if ( '' === trim( (string) $description ) && ( is_front_page() || is_home() ) ) {
		return cri_seo_home_description();
	}
	return $description;
}
add_filter( 'seopress_titles_desc', 'cri_seo_filter_home_description', 10, 2 );

/**
 * Image sociale par défaut si aucune image n'est fournie.
 *
 * @param string $url URL de l'image.
 * @return string
 */
function cri_seo_filter_default_social_image( $url ) {
	if ( '' !== trim( (string) $url ) ) {
		return $url;
	}
	return cri_seo_default_image_url();
}
add_filter( 'seopress_social_og_thumb', 'cri_seo_filter_default_social_image', 10, 1 );

/**
 * Balises SEO de repli lorsque SEOPress n'est pas encore actif.
 */
function cri_seo_fallback_head() {
	if ( cri_seo_seopress_active() ) {
		return;
	}
	$title = '';
	$desc  = '';
	$image = '';
	if ( is_front_page() || is_home() ) {
		$title = cri_seo_home_title();
		$desc  = cri_seo_home_description();
		$image = cri_seo_default_image_url();
	} elseif ( is_singular() ) {
		$post_id = (int) get_queried_object_id();
		$title   = (string) get_post_meta( $post_id, '_seopress_titles_title', true );
		$desc    = (string) get_post_meta( $post_id, '_seopress_titles_desc', true );
		$image   = (string) get_post_meta( $post_id, '_seopress_social_fb_img', true );
	} elseif ( is_tax() || is_category() || is_tag() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) {
			$title = (string) get_term_meta( $term->term_id, '_seopress_titles_title', true );
			$desc  = (string) get_term_meta( $term->term_id, '_seopress_titles_desc', true );
		}
	}
	if ( '' === $image ) {
		$image = cri_seo_default_image_url();
	}
	if ( '' !== $desc ) {
		echo '<meta name="description" content="' . esc_attr( $desc ) . '" />' . "\n";
	}
	if ( '' !== $title ) {
		echo '<meta property="og:title" content="' . esc_attr( $title ) . '" />' . "\n";
		echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '" />' . "\n";
	}
	if ( '' !== $desc ) {
		echo '<meta property="og:description" content="' . esc_attr( $desc ) . '" />' . "\n";
		echo '<meta name="twitter:description" content="' . esc_attr( $desc ) . '" />' . "\n";
	}
	if ( '' !== $image ) {
		echo '<meta property="og:image" content="' . esc_url( $image ) . '" />' . "\n";
		echo '<meta name="twitter:image" content="' . esc_url( $image ) . '" />' . "\n";
		echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
	}
	if ( is_singular() ) {
		echo '<meta property="og:type" content="article" />' . "\n";
	} elseif ( '' !== $title ) {
		echo '<meta property="og:type" content="website" />' . "\n";
	}
	echo '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . '" />' . "\n";
}
add_action( 'wp_head', 'cri_seo_fallback_head', 30 );
