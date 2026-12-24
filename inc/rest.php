<?php
/**
 * API REST publique des partenaires.
 *
 * @package cri-wordpress-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Données structurées d'un partenaire.
 *
 * @param int|WP_Post $post Partenaire.
 * @return array
 */
function cri_get_partenaire_data( $post ) {
		$post = get_post( $post );
		if ( ! $post ) {
				return array();
		}
		$pays = array();
		$terms = get_the_terms( $post->ID, 'pays' );
		if ( $terms && ! is_wp_error( $terms ) ) {
				foreach ( $terms as $term ) {
						$pays[] = array( 'name' => $term->name, 'slug' => $term->slug, 'code' => cri_country_code_from_term( $term ) );
				}
		}
		$natures = array();
		$terms   = get_the_terms( $post->ID, 'nature' );
		if ( $terms && ! is_wp_error( $terms ) ) {
				foreach ( $terms as $term ) {
						$natures[] = array( 'name' => $term->name, 'slug' => $term->slug );
				}
		}
		$projets = array();
		$linked  = get_post_meta( $post->ID, 'projets_lies', true );
		if ( $linked ) {
				foreach ( (array) $linked as $pid ) {
						if ( 'projet' === get_post_type( (int) $pid ) ) {
								$projets[] = array( 'id' => (int) $pid, 'title' => get_the_title( (int) $pid ), 'url' => get_permalink( (int) $pid ) );
						}
				}
		}
		$langues = array();
		$terms   = get_the_terms( $post->ID, 'langue' );
		if ( $terms && ! is_wp_error( $terms ) ) {
				foreach ( $terms as $term ) {
						$langues[] = array( 'name' => $term->name, 'slug' => $term->slug );
				}
		}
		$website = get_post_meta( $post->ID, 'website', true );
		if ( ! $website ) {
				$website = get_post_meta( $post->ID, 'site_web', true );
		}
		$logo = get_the_post_thumbnail_url( $post, 'cri-card' );
		return array(
				'id'          => $post->ID,
				'title'       => get_the_title( $post ),
				'slug'        => $post->post_name,
				'url'         => get_permalink( $post ),
				'logo'        => $logo ? $logo : null,
				'site_web'    => $website ? $website : null,
				'website'     => $website ? $website : null,
				'contact_name' => get_post_meta( $post->ID, 'contact-name', true ) ?: null,
				'function'     => get_post_meta( $post->ID, 'function', true ) ?: null,
				'contact_mail' => get_post_meta( $post->ID, 'contact_mail', true ) ?: null,
				'facebook_page' => get_post_meta( $post->ID, 'facebook_page', true ) ?: null,
				'flag_svg'     => get_post_meta( $post->ID, 'flag-svg', true ) ?: null,
				'langues'      => $langues,
				'description' => get_post_meta( $post->ID, 'description', true ) ? get_post_meta( $post->ID, 'description', true ) : wp_strip_all_tags( get_the_excerpt( $post ) ),
				'excerpt'     => wp_strip_all_tags( get_the_excerpt( $post ) ),
				'pays'        => $pays,
				'nature'      => $natures,
				'flag_code'   => $pays ? $pays[0]['code'] : null,
				'projets'     => $projets,
		);
}

add_action(
		'rest_api_init',
		function () {
				register_rest_route(
						'cri/v1',
						'/partenaires',
						array(
								'methods'             => WP_REST_Server::READABLE,
								'permission_callback' => '__return_true',
								'callback'            => function ( $request ) {
										$per_page = min( 100, max( 1, (int) $request->get_param( 'per_page' ) ? (int) $request->get_param( 'per_page' ) : 20 ) );
										$page     = max( 1, (int) $request->get_param( 'page' ) );
										$args     = array(
												'post_type'      => 'partenaire',
												'post_status'    => 'publish',
												'posts_per_page' => $per_page,
												'paged'          => $page,
												'orderby'        => 'title',
												'order'          => 'ASC',
										);
										$search = sanitize_text_field( (string) $request->get_param( 'search' ) );
										if ( $search ) {
												$args['s'] = $search;
										}
										$tax_query = array();
										foreach ( array( 'pays', 'nature' ) as $tax ) {
												$val = sanitize_title( (string) $request->get_param( $tax ) );
												if ( $val ) {
														$tax_query[] = array( 'taxonomy' => $tax, 'field' => 'slug', 'terms' => array( $val ) );
												}
										}
										if ( $tax_query ) {
												$args['tax_query'] = $tax_query;
										}
										$query = new WP_Query( $args );
										$items = array();
										foreach ( $query->posts as $post ) {
												$items[] = cri_get_partenaire_data( $post );
										}
										return rest_ensure_response(
												array(
														'total'    => (int) $query->found_posts,
														'pages'    => (int) $query->max_num_pages,
														'page'     => $page,
														'per_page' => $per_page,
														'items'    => $items,
												)
										);
								},
						)
				);
				register_rest_route(
						'cri/v1',
						'/partenaires/(?P<slug>[a-zA-Z0-9_-]+)',
						array(
								'methods'             => WP_REST_Server::READABLE,
								'permission_callback' => '__return_true',
								'callback'            => function ( $request ) {
										$posts = get_posts( array( 'post_type' => 'partenaire', 'name' => $request['slug'], 'post_status' => 'publish', 'numberposts' => 1 ) );
										if ( ! $posts ) {
												return new WP_Error( 'cri_not_found', 'Partenaire introuvable.', array( 'status' => 404 ) );
										}
										return rest_ensure_response( cri_get_partenaire_data( $posts[0] ) );
								},
						)
				);
		}
);


/**
 * Indique si un projet est marqué comme hébergé par le CRI.
 *
 * @param int|WP_Post $post Projet.
 * @return bool
 */
function cri_projet_est_heberge_cri( $post ) {
	$post_id = $post instanceof WP_Post ? (int) $post->ID : (int) $post;
	if ( $post_id <= 0 ) {
		return false;
	}
	$raw = get_post_meta( $post_id, 'heberge_cri', true );
	if ( function_exists( 'get_field' ) ) {
		$acf = get_field( 'heberge_cri', $post_id, false );
		if ( null !== $acf && '' !== $acf && array() !== $acf ) {
			$raw = $acf;
		}
	}
	if ( is_bool( $raw ) ) {
		return $raw;
	}
	$values = is_array( $raw ) ? $raw : array( $raw );
	foreach ( $values as $value ) {
		if ( is_bool( $value ) ) {
			if ( $value ) {
				return true;
			}
			continue;
		}
		if ( in_array( strtolower( trim( (string) $value ) ), array( '1', 'oui', 'yes', 'true', 'on' ), true ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Données structurées d'un projet.
 *
 * @param int|WP_Post $post Projet.
 * @return array
 */
function cri_get_projet_data( $post ) {
	$post = get_post( $post );
	if ( ! $post || 'projet' !== $post->post_type ) {
		return array();
	}
	$website = get_post_meta( $post->ID, 'website', true );
	if ( ! $website ) {
		$website = get_post_meta( $post->ID, 'site_web', true );
	}
	if ( ! $website ) {
		$website = get_post_meta( $post->ID, 'site_web_projet', true );
	}
	$facebook = get_post_meta( $post->ID, 'facebook_page', true );
	$linkedin = get_post_meta( $post->ID, 'linkedin_page', true );
	$youtube  = get_post_meta( $post->ID, 'youtube_url', true );
	$lien_livrable = get_post_meta( $post->ID, 'lien_livrable', true );
	if ( function_exists( 'get_field' ) ) {
		foreach ( array( 'website', 'site_web', 'site_web_projet' ) as $key ) {
			if ( ! $website ) {
				$value = get_field( $key, $post->ID, false );
				if ( is_string( $value ) && '' !== $value ) {
					$website = $value;
				}
			}
		}
	}
	$description = get_post_meta( $post->ID, 'description_courte', true );
	if ( ! $description && function_exists( 'get_field' ) ) {
		$value = get_field( 'description_courte', $post->ID, false );
		if ( is_string( $value ) ) {
			$description = $value;
		}
	}
	if ( ! $description ) {
		$description = wp_strip_all_tags( get_the_excerpt( $post ) );
	}
	$image = get_the_post_thumbnail_url( $post, 'cri-card' );
	$partenaires = array();
	$linked      = get_post_meta( $post->ID, 'partenaires', true );
	if ( function_exists( 'get_field' ) ) {
		$acf_linked = get_field( 'partenaires', $post->ID, false );
		if ( is_array( $acf_linked ) && ! empty( $acf_linked ) ) {
			$linked = $acf_linked;
		}
	}
	if ( ! is_array( $linked ) ) {
		$linked = array_filter( array_map( 'absint', explode( ',', (string) $linked ) ) );
	}
	foreach ( $linked as $partner_id ) {
		$partner_id = absint( $partner_id );
		if ( $partner_id && 'partenaire' === get_post_type( $partner_id ) ) {
			$partner_data = cri_get_partenaire_data( $partner_id );
			if ( ! empty( $partner_data ) ) {
				$partenaires[] = $partner_data;
			}
		}
	}
	$periode = get_post_meta( $post->ID, 'periode', true );
	$statut  = get_post_meta( $post->ID, 'statut', true );
	$credit  = get_post_meta( $post->ID, 'credit', true );
	$optional = array();
	foreach ( array(
		'acronym'          => array( 'acronym', 'acronyme', 'sigle' ),
		'coordinator'      => array( 'coordinator', 'coordonnateur', 'coordinateur', 'porteur' ),
		'programme'        => array( 'programme', 'program' ),
		'agreement_number' => array( 'agreement_number', 'numero_accord', 'code_projet' ),
		'funding'          => array( 'funding', 'financement' ),
		'start_date'       => array( 'start_date', 'date_debut', 'date_debut_projet' ),
		'end_date'         => array( 'end_date', 'date_fin', 'date_fin_projet' ),
	) as $api_key => $meta_keys ) {
		$found = '';
		foreach ( $meta_keys as $meta_key ) {
			$value = get_post_meta( $post->ID, $meta_key, true );
			if ( ! $value && function_exists( 'get_field' ) ) {
				$value = get_field( $meta_key, $post->ID, false );
			}
			if ( is_scalar( $value ) && '' !== trim( (string) $value ) ) {
				$found = sanitize_text_field( (string) $value );
				break;
			}
		}
		$optional[ $api_key ] = '' !== $found ? $found : null;
	}
	return array(
		'id'          => (int) $post->ID,
		'title'       => wp_specialchars_decode( wp_strip_all_tags( (string) $post->post_title ), ENT_QUOTES ),
		'slug'        => $post->post_name,
		'url'         => get_permalink( $post ),
		'description' => wp_specialchars_decode( wp_strip_all_tags( (string) $description ), ENT_QUOTES ),
		'excerpt'     => wp_specialchars_decode( wp_strip_all_tags( (string) get_the_excerpt( $post ) ), ENT_QUOTES ),
		'siteweb'     => $website ? esc_url_raw( $website ) : null,
		'site_web'    => $website ? esc_url_raw( $website ) : null,
		'facebook_page' => $facebook ? esc_url_raw( $facebook ) : null,
		'linkedin_page' => $linkedin ? esc_url_raw( $linkedin ) : null,
		'youtube_url'   => $youtube ? esc_url_raw( $youtube ) : null,
		'lien_livrable' => $lien_livrable ? esc_url_raw( $lien_livrable ) : null,
		'heberge_cri' => cri_projet_est_heberge_cri( $post ),
		'logo'          => $image ? $image : null,
		'post_status'   => $post->post_status,
		'periode'       => $periode ? (string) $periode : null,
		'statut'        => $statut ? (string) $statut : null,
		'credit'        => $credit ? (string) $credit : null,
		'acronym'       => $optional['acronym'],
		'coordinator'   => $optional['coordinator'],
		'programme'     => $optional['programme'],
		'agreement_number' => $optional['agreement_number'],
		'funding'       => $optional['funding'],
		'start_date'    => $optional['start_date'],
		'end_date'      => $optional['end_date'],
		'partenaires'   => $partenaires,
	);
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'cri/v1',
			'/projets',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => function ( $request ) {
					if ( rest_sanitize_boolean( $request->get_param( 'include_private' ) ) ) {
						return is_user_logged_in() && current_user_can( 'edit_posts' );
					}
					return true;
				},
				'callback'            => function ( $request ) {
					$per_page        = min( 100, max( 1, (int) $request->get_param( 'per_page' ) ? (int) $request->get_param( 'per_page' ) : 50 ) );
					$page            = max( 1, (int) $request->get_param( 'page' ) );
					$include_private = rest_sanitize_boolean( $request->get_param( 'include_private' ) );
					$args            = array(
						'post_type'      => 'projet',
						'post_status'    => $include_private ? array( 'publish', 'private', 'draft', 'pending', 'future' ) : 'publish',
						'posts_per_page' => -1,
						'orderby'        => 'title',
						'order'          => 'ASC',
					);
					$search   = sanitize_text_field( (string) $request->get_param( 'search' ) );
					if ( $search ) {
						$args['s'] = $search;
					}
					$items = array();
					foreach ( get_posts( $args ) as $post ) {
						$items[] = cri_get_projet_data( $post );
					}
					$heberge = $request->get_param( 'heberge_cri' );
					if ( null !== $heberge && '' !== $heberge ) {
						$want  = rest_sanitize_boolean( $heberge );
						$items = array_values(
							array_filter(
								$items,
								function ( $item ) use ( $want ) {
									return (bool) $item['heberge_cri'] === (bool) $want;
								}
							)
						);
					}
					$total = count( $items );
					$items = array_slice( $items, ( $page - 1 ) * $per_page, $per_page );
					return rest_ensure_response(
						array(
							'total'    => $total,
							'pages'    => (int) ceil( $total / $per_page ),
							'page'     => $page,
							'per_page' => $per_page,
							'items'    => $items,
						)
					);
				},
			)
		);

		register_rest_field(
			'projet',
			'siteweb',
			array(
				'get_callback' => function ( $object ) {
					$data = cri_get_projet_data( (int) $object['id'] );
					return isset( $data['siteweb'] ) ? $data['siteweb'] : null;
				},
				'schema'       => array( 'description' => 'Site web du projet.', 'type' => 'string', 'context' => array( 'view', 'edit' ) ),
			)
		);
		register_rest_field(
			'projet',
			'site_web',
			array(
				'get_callback' => function ( $object ) {
					$data = cri_get_projet_data( (int) $object['id'] );
					return isset( $data['site_web'] ) ? $data['site_web'] : null;
				},
				'schema'       => array( 'description' => 'Alias ACF du site web du projet.', 'type' => 'string', 'context' => array( 'view', 'edit' ) ),
			)
		);
		register_rest_field(
			'projet',
			'heberge_cri',
			array(
				'get_callback' => function ( $object ) {
					return cri_projet_est_heberge_cri( (int) $object['id'] );
				},
				'schema'       => array( 'description' => 'Site hébergé par le CRI.', 'type' => 'boolean', 'context' => array( 'view', 'edit' ) ),
			)
		);
	}
);
