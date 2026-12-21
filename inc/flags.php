<?php
/**
 * Drapeaux pays — paquet local flag-icons (https://flagicons.lipis.dev/, licence MIT).
 *
 * Aucun appel externe : les SVG 4x3 sont embarqués dans inc/flags-pack.php
 * et rendus en ligne par cri_flag_svg().
 */

defined( 'ABSPATH' ) || exit;

/**
 * Charge le paquet de drapeaux une seule fois par requête.
 *
 * @return array<string,string> code pays => balise svg.
 */
function cri_flag_pack() {
		static $pack = null;
		if ( null === $pack ) {
				$pack = require __DIR__ . '/flags-pack.php';
		}
		return $pack;
}

/**
 * Normalise un code pays (ISO 3166-1 alpha-2, minuscules) et quelques alias courants.
 *
 * @param string $code Code ou nom court.
 * @return string
 */
function cri_normalize_country_code( $code ) {
		$code = strtolower( trim( (string) $code ) );
		$aliases = array(
				'uk' => 'gb',
				'sp' => 'es',
				'el' => 'gr',
				'allemagne' => 'de',
				'espagne' => 'es',
				'france' => 'fr',
				'grece' => 'gr',
				'grèce' => 'gr',
				'irlande' => 'ie',
				'italie' => 'it',
				'lituanie' => 'lt',
				'portugal' => 'pt',
				'roumanie' => 'ro',
				'slovenie' => 'si',
				'slovénie' => 'si',
				'croatie' => 'hr',
		);
		return isset( $aliases[ $code ] ) ? $aliases[ $code ] : $code;
}

/**
 * Retourne (ou affiche) le SVG inline d'un drapeau.
 *
 * @param string $code Code pays : fr, es, it, gb, eu...
 * @param array  $args class, label, width, height, echo.
 * @return string SVG ou chaîne vide si le pays est inconnu.
 */
function cri_flag_svg( $code, $args = array() ) {
		$code = cri_normalize_country_code( $code );
		$pack = cri_flag_pack();
		if ( ! isset( $pack[ $code ] ) ) {
				return '';
		}
		$args = wp_parse_args(
				$args,
				array(
						'class'  => '',
						'label'  => '',
						'width'  => 24,
						'height' => 18,
						'echo'   => false,
				)
		);
		$classes = trim( 'cri-flag ' . $args['class'] );
		$label   = trim( (string) $args['label'] );
		$aria    = '' !== $label ? 'role="img" aria-label="' . esc_attr( $label ) . '"' : 'aria-hidden="true"';
		$attrs   = 'class="' . esc_attr( $classes ) . '" width="' . (int) $args['width'] . '" height="' . (int) $args['height'] . '" focusable="false" ' . $aria . ' ';
		$svg     = preg_replace( '/^<svg\s+/', '<svg ' . $attrs, $pack[ $code ], 1 );
		if ( $args['echo'] ) {
				echo $svg; // phpcs:ignore WordPress.Security.EscapeOutput -- SVG du paquet local.
		}
		return $svg;
}
add_shortcode(
		'drapeau',
		function ( $atts ) {
				$atts = shortcode_atts(
						array(
								'pays'   => 'fr',
								'code'   => '',
								'classe' => '',
								'label'  => '',
						),
						$atts,
						'drapeau'
				);
				$code = '' !== $atts['code'] ? $atts['code'] : $atts['pays'];
				return cri_flag_svg( $code, array( 'class' => $atts['classe'], 'label' => $atts['label'] ) );
		}
);

/**
 * Déduit le code drapeau d'un terme de taxonomie « pays » (slug ISO, nom ou code).
 *
 * @param int|WP_Term $term Terme.
 * @return string Code pays ou chaîne vide.
 */
function cri_country_code_from_term( $term ) {
		if ( is_numeric( $term ) ) {
				$term = get_term( $term );
		}
		if ( ! $term || is_wp_error( $term ) ) {
				return '';
		}
		$pack = cri_flag_pack();
		foreach ( array( $term->slug, $term->name ) as $candidate ) {
				$code = cri_normalize_country_code( $candidate );
				if ( isset( $pack[ $code ] ) ) {
						return $code;
				}
		}
		return '';
}
