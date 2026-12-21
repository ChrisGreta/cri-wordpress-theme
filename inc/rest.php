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
