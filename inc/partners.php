<?php
/**
 * Profils des partenaires : pays, drapeau et présentation courte.
 *
 * Les données sont dans import/partner-profiles.json, indexées par nom d'hôte
 * du site officiel du partenaire. Elles sont appliquées à l'import et lors
 * d'une migration ponctuelle après mise à jour du thème, sans écraser une
 * description ou un pays saisis à la main.
 *
 * @package cri-wordpress-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Charge les profils des partenaires depuis le paquet du thème.
 *
 * @return array{countries:array,partners:array}
 */
function cri_partner_profiles() {
		static $profiles = null;
		if ( null === $profiles ) {
				$data = array();
				$file = get_template_directory() . '/import/partner-profiles.json';
				if ( is_readable( $file ) ) {
						$raw = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
						if ( $raw ) {
								$decoded = json_decode( $raw, true );
								if ( is_array( $decoded ) ) {
										$data = $decoded;
								}
						}
				}
				$profiles = array(
						'countries' => isset( $data['countries'] ) && is_array( $data['countries'] ) ? $data['countries'] : array(),
						'partners'  => isset( $data['partners'] ) && is_array( $data['partners'] ) ? $data['partners'] : array(),
				);
		}
		return $profiles;
}

/**
 * Normalise un hôte ou une URL en nom d'hôte sans www ni port.
 *
 * @param string $value URL ou nom d'hôte.
 * @return string
 */
function cri_partner_normalize_host( $value ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
				return '';
		}
		if ( preg_match( '#^[a-z][a-z0-9+.-]*://#i', $value ) ) {
				$host = wp_parse_url( $value, PHP_URL_HOST );
		} else {
				$value = preg_replace( '#^www\.#i', '', $value );
				$host  = strtok( $value, '/?# ' );
		}
		$host = strtolower( (string) $host );
		$host = preg_replace( '/:\d+$/', '', $host );
		return (string) preg_replace( '/^www\./', '', $host );
}

/**
 * Nom français d'un code pays.
 *
 * @param string $code Code ISO.
 * @return string
 */
function cri_partner_country_name( $code ) {
		$code    = cri_normalize_country_code( $code );
		$profiles = cri_partner_profiles();
		if ( isset( $profiles['countries'][ $code ] ) ) {
				return (string) $profiles['countries'][ $code ];
		}
		return strtoupper( $code );
}

/**
 * Profil d'un partenaire à partir de son identifiant, de son hôte ou de son site.
 *
 * @param int $post_id Identifiant du partenaire.
 * @return array
 */
function cri_partner_profile_for_post( $post_id ) {
		$profiles = cri_partner_profiles();
		$keys     = array();
		$source   = (string) get_post_meta( $post_id, '_cri_source_key', true );
		if ( '' !== $source ) {
				$keys[] = strtolower( $source );
				$keys[] = cri_partner_normalize_host( $source );
		}
		$site = (string) get_post_meta( $post_id, 'website', true );
		if ( '' === $site ) {
				$site = (string) get_post_meta( $post_id, 'site_web', true );
		}
		if ( '' !== $site ) {
				$keys[] = cri_partner_normalize_host( $site );
		}
		foreach ( array_unique( array_filter( $keys ) ) as $key ) {
				if ( isset( $profiles['partners'][ $key ] ) && is_array( $profiles['partners'][ $key ] ) ) {
						return $profiles['partners'][ $key ];
				}
		}
		return array();
}

/**
 * Code pays à partir d'un hôte : profil documenté puis repli sur le ccTLD.
 *
 * @param string $host Nom d'hôte.
 * @return string Code pays ou chaîne vide.
 */
function cri_partner_country_code_from_host( $host ) {
		$host = cri_partner_normalize_host( $host );
		if ( '' === $host ) {
				return '';
		}
		$profiles = cri_partner_profiles();
		if ( ! empty( $profiles['partners'][ $host ]['country'] ) ) {
				return cri_normalize_country_code( $profiles['partners'][ $host ]['country'] );
		}
		$parts = explode( '.', $host );
		$tld   = end( $parts );
		$tld   = strtolower( (string) $tld );
		$code  = cri_normalize_country_code( $tld );
		$pack  = cri_flag_pack();
		return isset( $pack[ $code ] ) ? $code : '';
}

/**
 * Code pays d'un partenaire : terme pays prioritaire, puis profil ou site.
 *
 * @param int $post_id Identifiant du partenaire.
 * @return string
 */
function cri_partner_country_code( $post_id ) {
		$terms = get_the_terms( $post_id, 'pays' );
		if ( $terms && ! is_wp_error( $terms ) ) {
				$code = cri_country_code_from_term( $terms[0] );
				if ( $code ) {
						return $code;
				}
		}
		$profile = cri_partner_profile_for_post( $post_id );
		if ( ! empty( $profile['country'] ) ) {
				return cri_normalize_country_code( $profile['country'] );
		}
		$site = (string) get_post_meta( $post_id, 'website', true );
		if ( '' === $site ) {
				$site = (string) get_post_meta( $post_id, 'site_web', true );
		}
		return cri_partner_country_code_from_host( cri_partner_normalize_host( $site ) );
}

/**
 * Rendu du drapeau d'un partenaire : champ ACF « Drapeau (SVG) » prioritaire,
 * puis drapeau local du pays en repli.
 *
 * @param int   $post_id Identifiant du partenaire.
 * @param array $args    class, label.
 * @return string HTML du drapeau ou chaîne vide.
 */
function cri_partner_flag_html( $post_id, $args = array() ) {
		$args  = wp_parse_args(
				$args,
				array(
						'class' => '',
						'label' => '',
				)
		);
		$class = trim( 'cri-flag ' . $args['class'] );
		$label = trim( (string) $args['label'] );
		$raw   = function_exists( 'get_field' ) ? get_field( 'flag-svg', $post_id, false ) : get_post_meta( $post_id, 'flag-svg', true );
		$id    = 0;
		$url   = '';
		if ( is_array( $raw ) ) {
				$id  = isset( $raw['ID'] ) ? (int) $raw['ID'] : ( isset( $raw['id'] ) ? (int) $raw['id'] : 0 );
				$url = isset( $raw['url'] ) ? (string) $raw['url'] : '';
		} elseif ( is_numeric( $raw ) ) {
				$id = (int) $raw;
		} elseif ( is_string( $raw ) ) {
				$raw = trim( $raw );
				if ( ctype_digit( $raw ) ) {
						$id = (int) $raw;
				} else {
						$url = $raw;
				}
		}
		$html = '';
		if ( $id ) {
				$html = wp_get_attachment_image(
						$id,
						'full',
						false,
						array(
								'class'   => $class,
								'alt'     => $label,
								'loading' => 'lazy',
						)
				);
		}
		if ( ! $html && $url ) {
				$html = '<img class="' . esc_attr( $class ) . '" src="' . esc_url( $url ) . '" alt="' . esc_attr( $label ) . '" width="24" height="18" loading="lazy" decoding="async">';
		}
		if ( $html ) {
				return $html;
		}
		$code = cri_partner_country_code( $post_id );
		return $code ? cri_flag_svg( $code, array( 'class' => $args['class'], 'label' => $label ) ) : '';
}

/**
 * Rendu du logo d'un partenaire : champ ACF « Logo », puis image mise en avant.
 *
 * @param int   $post_id Identifiant du partenaire.
 * @param array $args    class, label, size.
 * @return string HTML du logo ou chaîne vide.
 */
function cri_partner_logo_html( $post_id, $args = array() ) {
		$post_id = (int) $post_id;
		$args    = wp_parse_args(
				$args,
				array(
						'class' => '',
						'label' => '',
						'size'  => 'cri-card',
				)
		);
		$class = trim( 'cri-logo ' . $args['class'] );
		$label = trim( (string) $args['label'] );
		if ( '' === $label ) {
				$label = sprintf( 'Logo de %s', wp_strip_all_tags( get_the_title( $post_id ) ) );
		}
		$raw = function_exists( 'get_field' ) ? get_field( 'logo', $post_id, false ) : get_post_meta( $post_id, 'logo', true );
		$id  = 0;
		$url = '';
		if ( is_array( $raw ) ) {
				$id  = isset( $raw['ID'] ) ? (int) $raw['ID'] : ( isset( $raw['id'] ) ? (int) $raw['id'] : 0 );
				$url = isset( $raw['url'] ) ? (string) $raw['url'] : '';
		} elseif ( is_numeric( $raw ) ) {
				$id = (int) $raw;
		} elseif ( is_string( $raw ) ) {
				$raw = trim( $raw );
				if ( ctype_digit( $raw ) ) {
						$id = (int) $raw;
				} else {
						$url = $raw;
				}
		}
		$html = '';
		if ( $id ) {
				$html = wp_get_attachment_image(
						$id,
						$args['size'],
						false,
						array(
								'class'   => $class,
								'alt'     => $label,
								'loading' => 'lazy',
						)
				);
		}
		if ( ! $html && $url ) {
				$html = '<img class="' . esc_attr( $class ) . '" src="' . esc_url( $url ) . '" alt="' . esc_attr( $label ) . '" loading="lazy" decoding="async">';
		}
		if ( ! $html && has_post_thumbnail( $post_id ) ) {
				$html = get_the_post_thumbnail(
						$post_id,
						$args['size'],
						array(
								'class'   => $class,
								'alt'     => $label,
								'loading' => 'lazy',
						)
				);
		}
		return $html;
}

/**
 * Applique pays et présentation courte à un partenaire sans écraser l'existant.
 *
 * @param int $post_id Identifiant du partenaire.
 * @return bool Vrai si une description a été ajoutée.
 */
function cri_partner_apply_profile( $post_id ) {
		$post_id = (int) $post_id;
		$profile = cri_partner_profile_for_post( $post_id );
		if ( ! $profile ) {
				return false;
		}
		$changed = false;
		if ( ! empty( $profile['country'] ) ) {
				$existing = wp_get_object_terms( $post_id, 'pays', array( 'fields' => 'ids' ) );
				if ( empty( $existing ) && ! is_wp_error( $existing ) ) {
						$code = cri_normalize_country_code( $profile['country'] );
						$term = get_term_by( 'slug', $code, 'pays' );
						$tid  = $term ? (int) $term->term_id : 0;
						if ( ! $tid ) {
								$new = wp_insert_term( cri_partner_country_name( $code ), 'pays', array( 'slug' => $code ) );
								if ( ! is_wp_error( $new ) ) {
										$tid = (int) $new['term_id'];
								} else {
										$term = get_term_by( 'slug', $code, 'pays' );
										$tid  = $term ? (int) $term->term_id : 0;
								}
						}
						if ( $tid ) {
								$assigned = wp_set_object_terms( $post_id, array( $tid ), 'pays', false );
								if ( ! is_wp_error( $assigned ) ) {
										$changed = true;
								}
						}
				}
		}
		if ( ! empty( $profile['description'] ) ) {
				$desc = trim( wp_strip_all_tags( (string) $profile['description'] ) );
				if ( '' !== $desc && '' === (string) get_post_meta( $post_id, 'description_courte', true ) ) {
						update_post_meta( $post_id, 'description_courte', $desc );
						if ( function_exists( 'update_field' ) ) {
								update_field( 'description_courte', $desc, $post_id );
						}
						$changed = true;
				}
		}
		return $changed;
}

/**
 * Réapplique tous les profils aux fiches partenaires présentes.
 *
 * Utilisée par le bouton d'administration et par la migration après mise à jour.
 * Les pays et descriptions déjà renseignés ne sont pas écrasés.
 *
 * @return array{profiles:int,partners:int,updated:int}
 */
function cri_partner_apply_all_profiles() {
		$profiles = cri_partner_profiles();
		$ids      = get_posts(
				array(
						'post_type'        => 'partenaire',
						'post_status'      => 'any',
						'numberposts'      => -1,
						'fields'           => 'ids',
						'no_found_rows'    => true,
						'suppress_filters' => true,
				)
		);
		$updated = 0;
		foreach ( $ids as $id ) {
				if ( cri_partner_apply_profile( (int) $id ) ) {
						$updated++;
				}
		}
		$version = defined( 'CRI_THEME_VERSION' ) ? CRI_THEME_VERSION : '1';
		update_option( 'cri_partner_profiles_seeded', $version, false );
		return array(
				'profiles' => isset( $profiles['partners'] ) ? count( $profiles['partners'] ) : 0,
				'partners' => count( $ids ),
				'updated'  => $updated,
		);
}

/**
 * Migration ponctuelle : remplit les fiches existantes lors d'une mise à jour du thème.
 */
function cri_seed_partner_profiles() {
		$version = defined( 'CRI_THEME_VERSION' ) ? CRI_THEME_VERSION : '1';
		if ( get_option( 'cri_partner_profiles_seeded' ) === $version ) {
				return;
		}
		cri_partner_apply_all_profiles();
}
add_action( 'init', 'cri_seed_partner_profiles', 25 );

/**
 * Année de fin d'une période de projet (« 2011-2013 » → 2013).
 *
 * @param string $period Période saisie.
 * @return int Année la plus récente, ou 0 si aucune année n'est reconnue.
 */
function cri_partner_period_end_year( $period ) {
	$period = trim( (string) $period );
	if ( '' === $period ) {
		return 0;
	}
	if ( ! preg_match_all( '/\b((?:19|20)\d{2})\b/u', $period, $matches ) ) {
		return 0;
	}
	return (int) max( array_map( 'intval', $matches[1] ) );
}

/**
 * Année de début la plus ancienne d'une période de projet (« 2011-2013 » → 2011).
 *
 * @param string $period Période saisie.
 * @return int Année la plus ancienne, ou 0 si aucune année n'est reconnue.
 */
function cri_partner_period_start_year( $period ) {
	$period = trim( (string) $period );
	if ( '' === $period ) {
		return 0;
	}
	if ( ! preg_match_all( '/\b((?:19|20)\d{2})\b/u', $period, $matches ) ) {
		return 0;
	}
	return (int) min( array_map( 'intval', $matches[1] ) );
}

/**
 * Année de participation la plus récente d'un partenaire.
 *
 * @param int $partner_id Identifiant du partenaire.
 * @return int Année de fin la plus récente, ou 0.
 */
function cri_partner_latest_year( $partner_id ) {
	$partner_id = (int) $partner_id;
	if ( metadata_exists( 'post', $partner_id, '_cri_partner_end_year' ) ) {
		return max( 0, (int) get_post_meta( $partner_id, '_cri_partner_end_year', true ) );
	}
	$project_ids = get_post_meta( $partner_id, 'projets_lies', true );
	$project_ids = is_array( $project_ids ) ? array_map( 'intval', $project_ids ) : array();
	$year        = 0;
	foreach ( array_unique( array_filter( $project_ids ) ) as $project_id ) {
		if ( 'projet' !== get_post_type( $project_id ) ) {
			continue;
		}
		$project_year = cri_partner_period_end_year( get_post_meta( $project_id, 'periode', true ) );
		if ( ! $project_year ) {
			$project_year = cri_partner_period_end_year( get_post_meta( $project_id, 'date_fin', true ) );
		}
		if ( $project_year > $year ) {
			$year = $project_year;
		}
	}
	return $year;
}

/**
 * Année de début la plus ancienne d'un partenaire.
 *
 * @param int $partner_id Identifiant du partenaire.
 * @return int Année de début la plus ancienne, ou 0.
 */
function cri_partner_earliest_year( $partner_id ) {
	$partner_id = (int) $partner_id;
	if ( metadata_exists( 'post', $partner_id, '_cri_partner_start_year' ) ) {
		return max( 0, (int) get_post_meta( $partner_id, '_cri_partner_start_year', true ) );
	}
	$project_ids = get_post_meta( $partner_id, 'projets_lies', true );
	$project_ids = is_array( $project_ids ) ? array_map( 'intval', $project_ids ) : array();
	$year        = 0;
	foreach ( array_unique( array_filter( $project_ids ) ) as $project_id ) {
		if ( 'projet' !== get_post_type( $project_id ) ) {
			continue;
		}
		$period       = get_post_meta( $project_id, 'periode', true );
		$project_year = cri_partner_period_start_year( $period );
		if ( ! $project_year ) {
			$project_year = cri_partner_period_start_year( get_post_meta( $project_id, 'date_debut', true ) );
		}
		if ( ! $project_year ) {
			$project_year = cri_partner_period_start_year( get_post_meta( $project_id, 'date_fin', true ) );
		}
		if ( $project_year > 0 && ( 0 === $year || $project_year < $year ) ) {
			$year = $project_year;
		}
	}
	return $year;
}

/**
 * Libellé de participation d'un partenaire : « 2019-2028 » ou année unique.
 *
 * @param int $partner_id Identifiant du partenaire.
 * @return string
 */
function cri_partner_participation_label( $partner_id ) {
	$start = cri_partner_earliest_year( $partner_id );
	$end   = cri_partner_latest_year( $partner_id );
	if ( $start && $end && $start > $end ) {
		$swap  = $start;
		$start = $end;
		$end   = $swap;
	}
	if ( $start && $end ) {
		return $start === $end ? (string) $end : $start . '-' . $end;
	}
	if ( $start ) {
		return (string) $start;
	}
	return $end ? (string) $end : '';
}

/**
 * Années de participation disponibles pour le filtre de l'annuaire.
 *
 * @return int[]
 */
function cri_partner_year_options() {
	$ids = get_posts(
		array(
			'post_type'        => 'partenaire',
			'post_status'      => 'any',
			'posts_per_page'   => -1,
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => true,
		)
	);
	$years = array();
	foreach ( array_map( 'intval', (array) $ids ) as $id ) {
		$start = cri_partner_earliest_year( $id );
		$end   = cri_partner_latest_year( $id );
		if ( $start && $end && $start > $end ) {
			$swap  = $start;
			$start = $end;
			$end   = $swap;
		}
		if ( ! $start ) {
			$start = $end;
		}
		if ( ! $end ) {
			$end = $start;
		}
		if ( $start > 0 && $end >= $start ) {
			for ( $year = $start; $year <= $end; $year++ ) {
				$years[ $year ] = $year;
			}
		}
	}
	krsort( $years, SORT_NUMERIC );
	return array_values( $years );
}

/**
 * Recalcule l'année de fin la plus récente de chaque partenaire.
 *
 * @return array{partners:int,with_year:int,changed:int}
 */
function cri_partners_rebuild_years() {
	$partner_ids = get_posts(
		array(
			'post_type'        => 'partenaire',
			'post_status'      => 'any',
			'posts_per_page'   => -1,
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => true,
		)
	);
	$project_ids = get_posts(
		array(
			'post_type'        => 'projet',
			'post_status'      => 'any',
			'posts_per_page'   => -1,
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => true,
		)
	);
	$project_start     = array();
	$project_end       = array();
	$partner_projects = array();
	foreach ( array_map( 'intval', (array) $project_ids ) as $project_id ) {
		$period = get_post_meta( $project_id, 'periode', true );
		$start  = cri_partner_period_start_year( $period );
		if ( ! $start ) {
			$start = cri_partner_period_start_year( get_post_meta( $project_id, 'date_debut', true ) );
		}
		if ( ! $start ) {
			$start = cri_partner_period_start_year( get_post_meta( $project_id, 'date_fin', true ) );
		}
		$end = cri_partner_period_end_year( $period );
		if ( ! $end ) {
			$end = cri_partner_period_end_year( get_post_meta( $project_id, 'date_fin', true ) );
		}
		if ( ! $end ) {
			$end = $start;
		}
		if ( ! $start ) {
			$start = $end;
		}
		$project_start[ $project_id ] = $start;
		$project_end[ $project_id ]   = $end;
		$linked = get_post_meta( $project_id, 'partenaires', true );
		if ( ! is_array( $linked ) ) {
			continue;
		}
		foreach ( $linked as $partner_id ) {
			$partner_id = (int) $partner_id;
			if ( $partner_id ) {
				$partner_projects[ $partner_id ][] = $project_id;
			}
		}
	}
	$changed       = 0;
	$start_changed = 0;
	$with_year     = 0;
	$with_start    = 0;
	foreach ( array_map( 'intval', (array) $partner_ids ) as $partner_id ) {
		$linked = get_post_meta( $partner_id, 'projets_lies', true );
		$linked = is_array( $linked ) ? array_map( 'intval', $linked ) : array();
		if ( ! empty( $partner_projects[ $partner_id ] ) ) {
			$linked = array_merge( $linked, $partner_projects[ $partner_id ] );
		}
		$start = 0;
		$end   = 0;
		foreach ( array_unique( array_filter( $linked ) ) as $project_id ) {
			if ( isset( $project_end[ $project_id ] ) && $project_end[ $project_id ] > $end ) {
				$end = $project_end[ $project_id ];
			}
			if ( isset( $project_start[ $project_id ] ) && $project_start[ $project_id ] > 0 && ( 0 === $start || $project_start[ $project_id ] < $start ) ) {
				$start = $project_start[ $project_id ];
			}
		}
		$old_end = (int) get_post_meta( $partner_id, '_cri_partner_end_year', true );
		if ( $old_end !== $end ) {
			update_post_meta( $partner_id, '_cri_partner_end_year', (int) $end );
			$changed++;
		}
		$old_start = (int) get_post_meta( $partner_id, '_cri_partner_start_year', true );
		if ( $old_start !== $start ) {
			update_post_meta( $partner_id, '_cri_partner_start_year', (int) $start );
			$start_changed++;
		}
		if ( $end > 0 ) {
			$with_year++;
		}
		if ( $start > 0 ) {
			$with_start++;
		}
	}
	update_option( 'cri_partner_years_seeded', defined( 'CRI_THEME_VERSION' ) ? CRI_THEME_VERSION : '1', false );
	$GLOBALS['cri_partners_years_rebuilt'] = true;
	return array(
		'partners'      => count( (array) $partner_ids ),
		'with_year'     => $with_year,
		'with_start'    => $with_start,
		'changed'       => $changed,
		'start_changed' => $start_changed,
	);
}

/**
 * Planifie un recalcul unique après modification d'un projet.
 */
function cri_partner_schedule_year_rebuild() {
	static $scheduled = false;
	if ( $scheduled ) {
		return;
	}
	$scheduled = true;
	add_action(
		'shutdown',
		function () {
			if ( empty( $GLOBALS['cri_partners_years_rebuilt'] ) ) {
				cri_partners_rebuild_years();
			}
		}
	);
}

/**
 * Déclenche le recalcul après enregistrement d'un projet.
 *
 * @param int $post_id Identifiant du contenu.
 */
function cri_partner_maybe_schedule_year_rebuild( $post_id ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	cri_partner_schedule_year_rebuild();
}
add_action( 'save_post_projet', 'cri_partner_maybe_schedule_year_rebuild' );

/**
 * Migration ponctuelle : calcule les années des partenaires après mise à jour du thème.
 */
function cri_seed_partner_years() {
	$version = defined( 'CRI_THEME_VERSION' ) ? CRI_THEME_VERSION : '1';
	if ( get_option( 'cri_partner_years_seeded' ) === $version ) {
		return;
	}
	cri_partners_rebuild_years();
}
add_action( 'init', 'cri_seed_partner_years', 26 );

/**
 * Redirige les anciennes URL de l’annuaire des partenaires utilisant « s ».
 *
 * Le paramètre « s » est réservé par WordPress à la recherche globale : sa
 * présence, même vide, charge le gabarit de recherche et masque les filtres.
 */
function cri_partner_archive_fix_legacy_search_param() {
	if ( is_admin() || wp_doing_ajax() || ! isset( $_SERVER['REQUEST_URI'] ) || ! array_key_exists( 's', $_GET ) ) {
		return;
	}
	$archive_url = get_post_type_archive_link( 'partenaire' );
	if ( ! $archive_url ) {
		return;
	}
	$request_path = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH );
	$archive_path = (string) wp_parse_url( $archive_url, PHP_URL_PATH );
	if ( untrailingslashit( $request_path ) !== untrailingslashit( $archive_path ) ) {
		return;
	}
	$args = array();
	if ( isset( $_GET['pays'] ) && is_string( $_GET['pays'] ) && '' !== $_GET['pays'] ) {
		$args['pays'] = sanitize_title( wp_unslash( $_GET['pays'] ) );
	}
	if ( isset( $_GET['nature'] ) && is_string( $_GET['nature'] ) && '' !== $_GET['nature'] ) {
		$args['nature'] = sanitize_title( wp_unslash( $_GET['nature'] ) );
	}
	if ( isset( $_GET['annee'] ) ) {
		$annee = absint( wp_unslash( $_GET['annee'] ) );
		if ( $annee ) {
			$args['annee'] = $annee;
		}
	}
	$recherche = isset( $_GET['recherche'] ) && is_string( $_GET['recherche'] ) ? sanitize_text_field( wp_unslash( $_GET['recherche'] ) ) : '';
	if ( '' === $recherche && isset( $_GET['s'] ) && is_string( $_GET['s'] ) ) {
		$recherche = sanitize_text_field( wp_unslash( $_GET['s'] ) );
	}
	if ( '' !== $recherche ) {
		$args['recherche'] = $recherche;
	}
	wp_safe_redirect( add_query_arg( $args, $archive_url ), 302 );
	exit;
}
add_action( 'template_redirect', 'cri_partner_archive_fix_legacy_search_param', 1 );
