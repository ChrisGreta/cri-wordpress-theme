<?php
/**
 * Réglages du thème : palette, en-tête et pied de page éditables.
 *
 * @package cri-wordpress-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Couleurs de base pilotables depuis le customizer.
 *
 * @return array<string,array{label:string,default:string}>
 */
function cri_palette_base_defaults() {
	return array(
		'cri_accent_color'  => array( 'label' => 'Bleu CRI (liens et boutons principaux)', 'default' => '#067BA8' ),
		'cri_sky_color'     => array( 'label' => 'Bleu ciel CRI (bandeaux et accents)', 'default' => '#7FD3F2' ),
		'cri_orange_color'  => array( 'label' => 'Orange CRI (soulignements et relief)', 'default' => '#E76400' ),
		'cri_cta_color'     => array( 'label' => 'Bordeaux CRI (boutons d’action)', 'default' => '#8C1829' ),
		'cri_navy_color'    => array( 'label' => 'Bordeaux nuit CRI (titres et pied de page)', 'default' => '#5C1325' ),
		'cri_surface_color' => array( 'label' => 'Fond ivoire clair (arrière-plan général)', 'default' => '#FAF6F3' ),
	);
}

/**
 * Convertit une couleur hexadécimale en composantes RVB.
 *
 * @param string $hex Couleur.
 * @return array{0:int,1:int,2:int}
 */
function cri_hex_to_rgb( $hex ) {
	$hex = ltrim( (string) $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
		return array( 0, 0, 0 );
	}
	return array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
}

/**
 * Mélange une couleur vers une autre.
 *
 * @param string $hex    Couleur de départ.
 * @param string $toward Couleur cible.
 * @param float  $amount Proportion de la couleur cible (0 à 1).
 * @return string
 */
function cri_color_mix( $hex, $toward, $amount ) {
	$amount = max( 0.0, min( 1.0, (float) $amount ) );
	$a      = cri_hex_to_rgb( $hex );
	$b      = cri_hex_to_rgb( $toward );
	$out    = '#';
	for ( $i = 0; $i < 3; $i++ ) {
		$out .= sprintf( '%02X', (int) round( $a[ $i ] + ( $b[ $i ] - $a[ $i ] ) * $amount ) );
	}
	return $out;
}

/**
 * Met à niveau les anciennes couleurs par défaut sans écraser les personnalisations.
 *
 * @return void
 */
function cri_palette_upgrade_legacy_defaults() {
	$version = '2';
	if ( $version === get_option( 'cri_palette_defaults_version' ) ) {
		return;
	}
	$legacy = array(
		'cri_accent_color'  => '#0A5A96',
		'cri_sky_color'     => '#A8D8F8',
		'cri_orange_color'  => '#F28C1B',
		'cri_cta_color'     => '#A61E35',
		'cri_navy_color'    => '#1B2559',
		'cri_surface_color' => '#F7F4EE',
	);
	foreach ( $legacy as $setting => $old_default ) {
		$current = get_theme_mod( $setting );
		if ( false === $current || '' === $current || 0 === strcasecmp( (string) $current, $old_default ) ) {
			remove_theme_mod( $setting );
		}
	}
	update_option( 'cri_palette_defaults_version', $version );
}
add_action( 'init', 'cri_palette_upgrade_legacy_defaults', 5 );

/**
 * Lit une couleur de base avec repli sûr.
 *
 * @param string $setting Nom du réglage.
 * @return string
 */
function cri_palette_color( $setting ) {
	$defaults = cri_palette_base_defaults();
	$default  = isset( $defaults[ $setting ]['default'] ) ? $defaults[ $setting ]['default'] : '#067BA8';
	$value    = sanitize_hex_color( get_theme_mod( $setting, $default ) );
	return $value ? $value : $default;
}

/**
 * Construit les variables CSS de la palette et de ses nuances dérivées.
 *
 * @return string
 */
function cri_palette_css_vars() {
	$primary = cri_palette_color( 'cri_accent_color' );
	$sky     = cri_palette_color( 'cri_sky_color' );
	$orange  = cri_palette_color( 'cri_orange_color' );
	$red     = cri_palette_color( 'cri_cta_color' );
	$navy    = cri_palette_color( 'cri_navy_color' );
	$surface = cri_palette_color( 'cri_surface_color' );

	$vars = array(
		'--cri-primary'       => $primary,
		'--cri-primary-dark'  => cri_color_mix( $primary, '#000000', 0.20 ),
		'--cri-navy'          => $navy,
		'--cri-navy-deep'     => cri_color_mix( $navy, '#000000', 0.35 ),
		'--cri-sky'           => $sky,
		'--cri-sky-soft'      => cri_color_mix( $sky, '#FFFFFF', 0.76 ),
		'--cri-orange'        => $orange,
		'--cri-orange-soft'   => cri_color_mix( $orange, '#FFFFFF', 0.88 ),
		'--cri-red'           => $red,
		'--cri-red-dark'      => cri_color_mix( $red, '#000000', 0.25 ),
		'--cri-red-soft'      => cri_color_mix( $red, '#FFFFFF', 0.90 ),
		'--cri-accent'        => $red,
		'--cri-surface'       => $surface,
		'--cri-sand'          => cri_color_mix( $surface, '#000000', 0.06 ),
		'--cri-paper'         => '#FFFFFF',
		'--cri-border'        => cri_color_mix( $surface, '#000000', 0.12 ),
		'--cri-ink'           => '#21161B',
		'--cri-muted'         => '#66565C',
	);
	$css = ':root{';
	foreach ( $vars as $name => $value ) {
		$css .= $name . ':' . $value . ';';
		if ( 0 === strpos( $name, '--cri-' ) ) {
			$css .= '--wp--preset--color--' . substr( $name, 6 ) . ':' . $value . ';';
		}
	}
	$css .= '}';
	return $css;
}

/**
 * Lit un réglage d'en-tête ou de pied de page.
 *
 * @param string $key     Nom du réglage.
 * @param string $default Valeur par défaut.
 * @return string
 */
function cri_site_option( $key, $default = '' ) {
	$value = get_theme_mod( $key, null );
	if ( null === $value || '' === $value ) {
		return (string) $default;
	}
	return (string) $value;
}

/**
 * Retourne l'identifiant de l'image du logo de l'en-tête.
 *
 * @return int
 */
/**
 * Met à jour l’ancienne adresse par défaut du pied de page sans écraser une saisie personnalisée.
 *
 * @return void
 */
function cri_upgrade_footer_address() {
	if ( '1' === get_option( 'cri_footer_address_version' ) ) {
		return;
	}
	$address = (string) get_theme_mod( 'cri_footer_address', '' );
	if ( '' !== $address && ( false !== strpos( $address, 'Lycée Lafayette' ) || false !== strpos( $address, 'Robert Schuman' ) ) ) {
		set_theme_mod( 'cri_footer_address', cri_footer_default_address() );
	}
	update_option( 'cri_footer_address_version', '1' );
}
add_action( 'init', 'cri_upgrade_footer_address', 6 );

/**
 * Titre par défaut du pied de page.
 *
 * @return string
 */
function cri_footer_default_title() {
	return 'Conseil Recherche Innovation du Greta Auvergne - Agence 43';
}

/**
 * Texte de bienvenue par défaut du pied de page.
 *
 * @return string
 */
function cri_footer_default_text() {
	return 'Bienvenue sur le site du CRI, le département Conseil-Recherche-Innovation du Greta Auvergne, Agence 43. Nous partageons ici nos réflexions, nos créations et nos pratiques innovantes pour l’éducation et la formation de tous les adultes.';
}

/**
 * Adresse par défaut du pied de page.
 *
 * @return string
 */
function cri_footer_default_address() {
	return "CRI — Greta Auvergne\nAgence 43\n27, Boulevard du Président Bertrand\n43003 Le Puy-en-Velay Cedex";
}

/**
 * Applique une fois les informations de pied de page demandées, sans écraser les réglages ultérieurs.
 *
 * @return void
 */
function cri_upgrade_footer_identity() {
	if ( '1' === get_option( 'cri_footer_identity_version' ) ) {
		return;
	}
	set_theme_mod( 'cri_footer_title', cri_footer_default_title() );
	set_theme_mod( 'cri_footer_text', cri_footer_default_text() );
	set_theme_mod( 'cri_footer_address', cri_footer_default_address() );
	$email = (string) get_theme_mod( 'cri_footer_email', '' );
	if ( '' === $email ) {
		set_theme_mod( 'cri_footer_email', 'cri@greta-auvergne.fr' );
	}
	update_option( 'cri_footer_identity_version', '1' );
}
add_action( 'init', 'cri_upgrade_footer_identity', 7 );

/**
 * Retourne l'identifiant de l'image du logo de l'en-tête.
 *
 * @return int
 */
function cri_header_logo_id() {
	return absint( get_theme_mod( 'cri_header_logo', 0 ) );
}

/**
 * Transforme des lignes « Libellé | URL » en liens.
 *
 * @param string $text Texte saisi.
 * @return array<int,array{label:string,url:string}>
 */
function cri_parse_link_lines( $text ) {
	$links = array();
	$lines = preg_split( '/\r\n|\r|\n/', (string) $text );
	foreach ( (array) $lines as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}
		$parts = explode( '|', $line, 2 );
		$label = trim( $parts[0] );
		$url   = isset( $parts[1] ) ? trim( $parts[1] ) : $label;
		if ( '' === $label || '' === $url ) {
			continue;
		}
		if ( ! preg_match( '#^(https?://|mailto:|tel:|/|\#)#i', $url ) ) {
			$url = 'https://' . $url;
		}
		$links[] = array( 'label' => $label, 'url' => $url );
	}
	return $links;
}

/**
 * Liens personnalisés du pied de page.
 *
 * @return array<int,array{label:string,url:string}>
 */
function cri_footer_custom_links() {
	return cri_parse_link_lines( get_theme_mod( 'cri_footer_links_text', '' ) );
}

/**
 * Liens de repli du pied de page : pages éditoriales publiées.
 *
 * @return array<int,array{label:string,url:string}>
 */
function cri_footer_default_links() {
	$links = array();
	$pages = array(
		'contact' => 'Contact',
		'mentions-legales-et-politique-de-confidentialite' => 'Mentions légales et politique de confidentialité',
		'plan-du-site' => 'Plan du site',
	);
	foreach ( $pages as $slug => $label ) {
		$page = get_page_by_path( $slug );
		if ( $page && 'publish' === $page->post_status ) {
			$links[] = array( 'label' => $label, 'url' => get_permalink( $page ) );
		}
	}
	return $links;
}

/**
 * Réseaux ou liens sociaux du pied de page.
 *
 * @return array<int,array{label:string,url:string}>
 */
function cri_footer_social_links() {
	return cri_parse_link_lines( get_theme_mod( 'cri_footer_social_text', '' ) );
}

/**
 * Customizer : palette à six couleurs et contenus de l'en-tête / du pied de page.
 *
 * @param WP_Customize_Manager $wp_customize Gestionnaire du customizer.
 */
function cri_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'cri_colors',
		array(
			'title'       => 'Palette CRI — logo (6 couleurs)',
			'description' => 'Ces six couleurs pilotent l’ensemble de la palette ; les nuances profondes et voilées sont recalculées automatiquement.',
			'priority'    => 40,
		)
	);
	foreach ( cri_palette_base_defaults() as $setting => $config ) {
		$wp_customize->add_setting(
			$setting,
			array(
				'default'           => $config['default'],
				'sanitize_callback' => 'sanitize_hex_color',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Color_Control(
				$wp_customize,
				$setting,
				array(
					'label'   => $config['label'],
					'section' => 'cri_colors',
				)
			)
		);
	}

	$wp_customize->add_section(
		'cri_header_footer',
		array(
			'title'       => 'En-tête et pied de page',
			'description' => 'Contenus affichés dans l’en-tête et le pied de page. Les menus principal, pied de page et Ailleurs sur le net se gèrent dans Apparence > Menus.',
			'priority'    => 35,
		)
	);

	$wp_customize->add_setting( 'cri_header_logo', array( 'default' => 0, 'sanitize_callback' => 'absint' ) );
	$wp_customize->add_control(
		new WP_Customize_Media_Control(
			$wp_customize,
			'cri_header_logo',
			array(
				'label'       => 'Logo de l’en-tête',
				'description' => 'Remplace le logo défini dans Identité du site lorsqu’une image est choisie.',
				'mime_type'   => 'image',
				'section'     => 'cri_header_footer',
			)
		)
	);

	$text_fields = array(
		'cri_header_title' => array( 'label' => 'Titre de l’en-tête', 'description' => 'Laisser vide pour utiliser le nom du site.', 'sanitize' => 'sanitize_text_field' ),
		'cri_header_tagline' => array( 'label' => 'Accroche de l’en-tête', 'description' => 'Laisser vide pour utiliser la description du site.', 'sanitize' => 'sanitize_text_field' ),
		'cri_header_button_label' => array( 'label' => 'Libellé du bouton d’en-tête', 'description' => 'Facultatif. Laisser vide pour masquer le bouton.', 'sanitize' => 'sanitize_text_field' ),
		'cri_header_button_url' => array( 'label' => 'Lien du bouton d’en-tête', 'description' => 'Adresse relative ou absolue du bouton.', 'sanitize' => 'esc_url_raw' ),
		'cri_footer_title' => array( 'label' => 'Titre du pied de page', 'description' => 'Laisser vide pour utiliser « Conseil Recherche Innovation du Greta Auvergne - Agence 43 ».', 'sanitize' => 'sanitize_text_field' ),
		'cri_footer_text' => array( 'label' => 'Texte du pied de page', 'description' => 'Laisser vide pour utiliser le texte de bienvenue par défaut.', 'sanitize' => 'sanitize_textarea_field', 'type' => 'textarea' ),
		'cri_footer_address' => array( 'label' => 'Adresse postale', 'description' => 'Une ligne par ligne d’adresse. Facultatif.', 'sanitize' => 'sanitize_textarea_field', 'type' => 'textarea' ),
		'cri_footer_email' => array( 'label' => 'Courriel de contact', 'description' => 'Facultatif.', 'sanitize' => 'sanitize_email', 'type' => 'email' ),
		'cri_footer_phone' => array( 'label' => 'Téléphone', 'description' => 'Facultatif.', 'sanitize' => 'sanitize_text_field', 'type' => 'tel' ),
		'cri_footer_links_text' => array( 'label' => 'Liens du pied de page (secours)', 'description' => 'Utilisé si aucun menu WordPress n’est affecté à Menu pied de page. Un lien par ligne au format Libellé | URL.', 'sanitize' => 'sanitize_textarea_field', 'type' => 'textarea' ),
		'cri_footer_social_text' => array( 'label' => 'Réseaux ou liens sociaux (secours)', 'description' => 'Un lien par ligne au format Libellé | URL. Affiché en complément du menu Ailleurs sur le net… ou à la place s’il est vide.', 'sanitize' => 'sanitize_textarea_field', 'type' => 'textarea' ),
		'cri_footer_year' => array( 'label' => 'Année de conception et de copyright', 'description' => '2027 par défaut.', 'sanitize' => 'sanitize_text_field' ),
		'cri_footer_credits' => array( 'label' => 'Crédits de conception', 'description' => 'Laisser vide pour afficher « Conception 2027 — Nom du site ».', 'sanitize' => 'sanitize_textarea_field', 'type' => 'textarea' ),
		'cri_footer_copyright' => array( 'label' => 'Mention de copyright', 'description' => 'Laisser vide pour utiliser « © 2027 Nom du site ».', 'sanitize' => 'sanitize_text_field' ),
	);
	foreach ( $text_fields as $setting => $config ) {
		$wp_customize->add_setting(
			$setting,
			array(
				'default'           => '',
				'sanitize_callback' => $config['sanitize'],
			)
		);
		$wp_customize->add_control(
			$setting,
			array(
				'label'       => $config['label'],
				'description' => $config['description'],
				'section'     => 'cri_header_footer',
				'type'        => isset( $config['type'] ) ? $config['type'] : 'text',
			)
		);
	}
}
add_action( 'customize_register', 'cri_customize_register' );

/**
 * Injecte les variables CSS de la palette dans le head.
 */
function cri_palette_inline_style() {
	echo '<style id="cri-colors">' . cri_palette_css_vars() . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'wp_head', 'cri_palette_inline_style', 20 );
