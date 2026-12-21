<?php
/**
 * Pages éditoriales et shortcodes du site.
 *
 * @package cri-wordpress-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Affiche le plan du site : pages, sections et contenus publiés.
 *
 * @return string
 */
function cri_plan_du_site_shortcode() {
	$out = '<div class="sitemap">';

	$pages = get_pages( array( 'post_status' => 'publish', 'sort_column' => 'post_title', 'sort_order' => 'ASC' ) );
	if ( $pages ) {
		$out .= '<h2>Pages</h2><ul class="sitemap__list">';
		foreach ( $pages as $page ) {
			$out .= '<li><a href="' . esc_url( get_permalink( $page ) ) . '">' . esc_html( get_the_title( $page ) ) . '</a></li>';
		}
		$out .= '</ul>';
	}

	$sections = array(
		'article'   => array( 'Articles', true ),
		'projet'    => array( 'Projets', true ),
		'creation'  => array( 'Outils et créations', true ),
		'partenaire' => array( 'Partenaires', false ),
		'collaborateur' => array( 'Collaborateurs', true ),
	);
	foreach ( $sections as $type => $config ) {
		$archive = get_post_type_archive_link( $type );
		if ( ! $archive ) {
			continue;
		}
		$out .= '<h2><a href="' . esc_url( $archive ) . '">' . esc_html( $config[0] ) . '</a></h2>';
		if ( ! $config[1] ) {
			$out .= '<p><a href="' . esc_url( $archive ) . '">Consulter l’annuaire des partenaires</a></p>';
			continue;
		}
		$items = get_posts(
			array(
				'post_type'      => $type,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		if ( $items ) {
			$out .= '<ul class="sitemap__list">';
			foreach ( $items as $item ) {
				$out .= '<li><a href="' . esc_url( get_permalink( $item ) ) . '">' . esc_html( get_the_title( $item ) ) . '</a></li>';
			}
			$out .= '</ul>';
		}
	}

	$out .= '<p class="sitemap__xml"><a href="' . esc_url( home_url( '/wp-sitemap.xml' ) ) . '">Sitemap XML</a></p>';
	$out .= '</div>';
	return $out;
}
add_shortcode( 'cri_plan_du_site', 'cri_plan_du_site_shortcode' );
