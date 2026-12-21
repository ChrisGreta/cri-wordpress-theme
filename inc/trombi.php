<?php
/**
 * Trombinoscope des collaborateurs : cartes, grille et shortcode.
 *
 * @package cri-wordpress-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Calcule les initiales d’un nom de collaborateur.
 *
 * @param string $name Nom complet.
 * @return string
 */
function cri_collaborateur_initials( $name ) {
	$parts = preg_split( '/\s+/u', trim( (string) $name ) );
	$out   = '';
	if ( is_array( $parts ) ) {
		foreach ( $parts as $part ) {
			if ( '' !== $part ) {
				$out .= function_exists( 'mb_substr' ) ? mb_substr( $part, 0, 1 ) : substr( $part, 0, 1 );
			}
		}
	}
	$out = function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $out ) : strtoupper( $out );
	return function_exists( 'mb_substr' ) ? mb_substr( $out, 0, 3 ) : substr( $out, 0, 3 );
}

/**
 * Retourne la carte HTML d’un collaborateur.
 *
 * @param int    $post_id     Identifiant du collaborateur.
 * @param string $heading_tag Niveau de titre (h2, h3 ou h4).
 * @return string
 */
function cri_collaborateur_card_html( $post_id = 0, $heading_tag = 'h2' ) {
	$post_id = (int) $post_id;
	if ( ! $post_id ) {
		return '';
	}
	$tag = in_array( (string) $heading_tag, array( 'h2', 'h3', 'h4' ), true ) ? (string) $heading_tag : 'h2';
	$desc = get_post_meta( $post_id, 'description_courte', true );
	if ( ! $desc ) {
		$desc = get_the_excerpt( $post_id );
	}
	if ( ! $desc ) {
		$desc = wp_trim_words( wp_strip_all_tags( strip_shortcodes( (string) get_post_field( 'post_content', $post_id ) ) ), 24 );
	}
	$classes = get_post_class( 'trombi__item', $post_id );
	$out     = '<article class="' . esc_attr( implode( ' ', $classes ) ) . '">';
	$out    .= '<a class="trombi__link" href="' . esc_url( get_permalink( $post_id ) ) . '">';
	$out    .= '<div class="trombi__media">';
	if ( has_post_thumbnail( $post_id ) ) {
		$out .= get_the_post_thumbnail( $post_id, 'cri-card', array( 'loading' => 'lazy', 'alt' => '' ) );
	} else {
		$out .= '<span class="trombi__initials" aria-hidden="true">' . esc_html( cri_collaborateur_initials( get_the_title( $post_id ) ) ) . '</span>';
	}
	$out .= '</div><div class="trombi__body">';
	$out .= '<' . $tag . ' class="trombi__name">' . esc_html( get_the_title( $post_id ) ) . '</' . $tag . '>';
	if ( $desc ) {
		$out .= '<p class="trombi__desc">' . esc_html( wp_trim_words( $desc, 24 ) ) . '</p>';
	}
	$out .= '</div></a></article>';
	return $out;
}

/**
 * Retourne la grille du trombinoscope.
 *
 * @param array $args Options : number, class, heading, slugs.
 * @return string
 */
function cri_trombi_html( $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'number'  => -1,
			'class'   => '',
			'heading' => 'h2',
			'slugs'   => array(),
		)
	);
	$number = (int) $args['number'];
	$query_args = array(
		'post_type'           => 'collaborateur',
		'post_status'         => 'publish',
		'posts_per_page'      => $number > 0 ? $number : -1,
		'orderby'             => 'menu_order title',
		'order'               => 'ASC',
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	);
	$slugs = array_filter( array_map( 'sanitize_title', (array) $args['slugs'] ) );
	if ( $slugs ) {
		$ids = array();
		foreach ( $slugs as $slug ) {
			$matches = get_posts(
				array(
					'post_type'      => 'collaborateur',
					'post_status'    => 'publish',
					'name'           => $slug,
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'no_found_rows'  => true,
				)
			);
			if ( $matches ) {
				$ids[] = (int) $matches[0];
			}
		}
		if ( $ids ) {
			$query_args['post__in'] = $ids;
			$query_args['orderby']  = 'post__in';
			unset( $query_args['order'] );
		}
	}
	$query_args = apply_filters( 'cri_trombi_query_args', $query_args, $args );
	$query      = new WP_Query( $query_args );
	if ( ! $query->have_posts() ) {
		return '';
	}
	$classes = array( 'trombi' );
	foreach ( preg_split( '/\s+/', (string) $args['class'] ) as $extra_class ) {
		$extra_class = sanitize_html_class( $extra_class );
		if ( '' !== $extra_class ) {
			$classes[] = $extra_class;
		}
	}
	$out = '<div class="' . esc_attr( implode( ' ', $classes ) ) . '">';
	foreach ( $query->posts as $collaborateur_post ) {
		$out .= cri_collaborateur_card_html( (int) $collaborateur_post->ID, (string) $args['heading'] );
	}
	$out .= '</div>';
	wp_reset_postdata();
	return $out;
}

/**
 * Shortcode [cri_trombi] : affiche tout ou partie du trombinoscope.
 *
 * Exemples : [cri_trombi] ; [cri_trombi nombre="3" niveau="h3" classe="trombi--home"].
 *
 * @param array $atts Attributs du shortcode.
 * @return string
 */
function cri_trombi_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'nombre' => '-1',
			'classe' => '',
			'niveau' => 'h2',
			'slugs'  => '',
		),
		$atts,
		'cri_trombi'
	);
	$slugs = trim( (string) $atts['slugs'] );
	$slugs = '' === $slugs ? array() : array_map( 'trim', explode( ',', $slugs ) );
	return cri_trombi_html(
		array(
			'number'  => (int) $atts['nombre'],
			'class'   => (string) $atts['classe'],
			'heading' => (string) $atts['niveau'],
			'slugs'   => $slugs,
		)
	);
}
add_shortcode( 'cri_trombi', 'cri_trombi_shortcode' );
