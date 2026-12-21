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
			'heading'  => 'h2',
			'slugs'    => array(),
			'featured' => false,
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
	if ( ! empty( $args['featured'] ) ) {
		$query_args['meta_key']   = '_cri_featured';
		$query_args['meta_value'] = '1';
	}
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

/**
 * Indique si un collaborateur est mis en avant sur la page d’accueil.
 *
 * @param int $post_id Identifiant du collaborateur.
 * @return bool
 */
function cri_is_collaborateur_featured( $post_id ) {
	return '1' === (string) get_post_meta( (int) $post_id, '_cri_featured', true );
}

/**
 * Identifiants des collaborateurs mis en avant.
 *
 * @param int $limit Nombre maximal, ou -1 pour tous.
 * @return int[]
 */
function cri_featured_collaborator_ids( $limit = -1 ) {
	$limit = (int) $limit;
	return array_map(
		'intval',
		get_posts(
			array(
				'post_type'           => 'collaborateur',
				'post_status'         => 'publish',
				'posts_per_page'      => $limit > 0 ? $limit : -1,
				'meta_key'            => '_cri_featured',
				'meta_value'          => '1',
				'orderby'             => 'menu_order title',
				'order'               => 'ASC',
				'fields'              => 'ids',
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		)
	);
}

/**
 * Initialise les trois collaborateurs mis en avant avant l’arrivée du bouton d’administration.
 */
function cri_seed_featured_collaborators() {
	if ( get_option( 'cri_featured_collaborators_seeded' ) ) {
		return;
	}
	foreach ( array( 'christophe-leydier', 'pierre-l-carrolaggi', 'celine-gibert' ) as $slug ) {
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
			update_post_meta( (int) $matches[0], '_cri_featured', '1' );
		}
	}
	update_option( 'cri_featured_collaborators_seeded', '1' );
}
add_action( 'init', 'cri_seed_featured_collaborators', 25 );

/**
 * URL de bascule de la mise en avant d’un collaborateur.
 *
 * @param int $post_id Identifiant du collaborateur.
 * @return string
 */
function cri_featured_collaborateur_toggle_url( $post_id ) {
	return wp_nonce_url(
		add_query_arg(
			array(
				'action'  => 'cri_toggle_featured_collab',
				'post_id' => (int) $post_id,
			),
			admin_url( 'admin-post.php' )
		),
		'cri_toggle_featured_collab_' . (int) $post_id
	);
}

/**
 * Bascule la mise en avant d’un collaborateur.
 */
function cri_toggle_featured_collaborateur() {
	$post_id = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce vérifié ci-dessous.
	if ( ! $post_id || 'collaborateur' !== get_post_type( $post_id ) ) {
		wp_die( 'Collaborateur introuvable.', '', array( 'response' => 404 ) );
	}
	check_admin_referer( 'cri_toggle_featured_collab_' . $post_id );
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		wp_die( 'Accès refusé.', '', array( 'response' => 403 ) );
	}
	$redirect = wp_get_referer();
	$redirect = $redirect ? remove_query_arg( array( 'cri_featured_notice', 'cri_featured_error' ), $redirect ) : admin_url( 'edit.php?post_type=collaborateur' );
	$was      = cri_is_collaborateur_featured( $post_id );
	if ( ! $was && count( cri_featured_collaborator_ids() ) >= 3 ) {
		wp_safe_redirect( add_query_arg( 'cri_featured_error', 'max', $redirect ) );
		exit;
	}
	if ( $was ) {
		delete_post_meta( $post_id, '_cri_featured' );
		$notice = 'removed';
	} else {
		update_post_meta( $post_id, '_cri_featured', '1' );
		$notice = 'added';
	}
	wp_safe_redirect( add_query_arg( 'cri_featured_notice', $notice, $redirect ) );
	exit;
}
add_action( 'admin_post_cri_toggle_featured_collab', 'cri_toggle_featured_collaborateur' );

/**
 * Messages de confirmation après bascule d’une mise en avant.
 */
function cri_featured_collaborateur_admin_notices() {
	if ( isset( $_GET['cri_featured_error'] ) && 'max' === sanitize_key( wp_unslash( $_GET['cri_featured_error'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="notice notice-error is-dismissible"><p>Trois collaborateurs sont déjà mis en avant sur la page d’accueil. Retirez-en un avant d’en ajouter un autre.</p></div>';
		return;
	}
	if ( ! isset( $_GET['cri_featured_notice'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	$notice = sanitize_key( wp_unslash( $_GET['cri_featured_notice'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( 'added' === $notice ) {
		echo '<div class="notice notice-success is-dismissible"><p>Collaborateur mis en avant sur la page d’accueil.</p></div>';
	} elseif ( 'removed' === $notice ) {
		echo '<div class="notice notice-success is-dismissible"><p>Collaborateur retiré de la page d’accueil.</p></div>';
	}
}
add_action( 'admin_notices', 'cri_featured_collaborateur_admin_notices' );

/**
 * Boîte à outils « Page d’accueil » sur la fiche collaborateur.
 */
function cri_featured_collaborateur_meta_box() {
	add_meta_box( 'cri-featured-collaborateur', 'Page d’accueil', 'cri_render_featured_collaborateur_meta_box', 'collaborateur', 'side', 'high' );
}
add_action( 'add_meta_boxes', 'cri_featured_collaborateur_meta_box' );

/**
 * Contenu de la boîte « Page d’accueil ».
 *
 * @param WP_Post $post Collaborateur.
 */
function cri_render_featured_collaborateur_meta_box( $post ) {
	$is    = cri_is_collaborateur_featured( $post->ID );
	$count = count( cri_featured_collaborator_ids() );
	echo '<p>' . esc_html( $is ? 'Ce collaborateur figure parmi les trois portraits mis en avant sur la page d’accueil.' : 'Choisissez jusqu’à trois collaborateurs pour les portraits mis en avant sur la page d’accueil.' ) . '</p>';
	printf(
		'<a class="button %1$s" href="%2$s">%3$s</a>',
		$is ? '' : 'button-primary',
		esc_url( cri_featured_collaborateur_toggle_url( $post->ID ) ),
		esc_html( $is ? 'Retirer de l’accueil' : 'Mettre en avant sur l’accueil' )
	);
	echo '<p class="description">' . esc_html( sprintf( '%d collaborateur(s) sur 3 mis en avant.', $count ) ) . '</p>';
}

/**
 * Colonne « Page d’accueil » dans la liste des collaborateurs.
 *
 * @param array $columns Colonnes existantes.
 * @return array
 */
function cri_featured_collaborateur_columns( $columns ) {
	$columns['cri_featured'] = 'Page d’accueil';
	return $columns;
}
add_filter( 'manage_collaborateur_posts_columns', 'cri_featured_collaborateur_columns', 21 );

/**
 * Contenu de la colonne « Page d’accueil ».
 *
 * @param string $column  Nom de la colonne.
 * @param int    $post_id Identifiant du collaborateur.
 */
function cri_featured_collaborateur_column( $column, $post_id ) {
	if ( 'cri_featured' !== $column ) {
		return;
	}
	$is = cri_is_collaborateur_featured( $post_id );
	if ( $is ) {
		echo '<strong>★ Mis en avant</strong><br><a class="button button-small" href="' . esc_url( cri_featured_collaborateur_toggle_url( $post_id ) ) . '">Retirer</a>';
	} else {
		echo '<a class="button button-small" href="' . esc_url( cri_featured_collaborateur_toggle_url( $post_id ) ) . '">Mettre en avant</a>';
	}
}
add_action( 'manage_collaborateur_posts_custom_column', 'cri_featured_collaborateur_column', 10, 2 );
