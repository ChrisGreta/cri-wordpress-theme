<?php
/**
 * En-tête du thème.
 *
 * @package cri-wordpress-theme
 */
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main">Aller au contenu</a>
<div class="a11y-bar" role="region" aria-label="Outils d’accessibilité">
	<div class="wrap a11y-bar__inner">
		<span class="a11y-bar__title">Accessibilité</span>
		<div class="a11y-bar__group" role="group" aria-label="Taille du texte">
			<button type="button" class="a11y-btn a11y-btn--icon" data-cri-text="down" aria-label="Réduire la taille du texte" title="Réduire la taille du texte">A−</button>
			<output class="a11y-bar__value" data-cri-text-value aria-live="polite" aria-label="Taille du texte">100 %</output>
			<button type="button" class="a11y-btn a11y-btn--icon" data-cri-text="up" aria-label="Agrandir la taille du texte" title="Agrandir la taille du texte">A+</button>
			<button type="button" class="a11y-btn" data-cri-text="reset" title="Rétablir la taille du texte par défaut">Réinitialiser</button>
		</div>
		<span class="a11y-bar__sep" aria-hidden="true"></span>
		<button type="button" class="a11y-btn" data-cri-contrast aria-pressed="false">Contraste élevé</button>
		<button type="button" class="a11y-btn" data-cri-links aria-pressed="false">Souligner les liens</button>
		<button type="button" class="a11y-btn" data-cri-motion aria-pressed="false">Réduire les animations</button>
	</div>
</div>
<header class="site-header" role="banner">
	<div class="wrap site-header__inner">
		<?php
		$cri_logo_id      = cri_header_logo_id();
		$cri_logo_alt     = cri_site_option( 'cri_header_title', get_bloginfo( 'name' ) );
		$cri_default_logo = get_template_directory() . '/assets/images/cri-logo.png';
		$cri_has_logo     = $cri_logo_id || has_custom_logo() || file_exists( $cri_default_logo );
		?>
		<div class="site-branding<?php echo $cri_has_logo ? ' site-branding--has-logo' : ''; ?>">
			<?php
			if ( $cri_logo_id ) :
				?>
				<a class="custom-logo-link site-branding__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
					<?php echo wp_get_attachment_image( $cri_logo_id, 'full', false, array( 'class' => 'custom-logo', 'alt' => $cri_logo_alt ) ); ?>
				</a>
			<?php elseif ( has_custom_logo() ) : ?>
				<?php the_custom_logo(); ?>
			<?php elseif ( file_exists( $cri_default_logo ) ) : ?>
				<a class="custom-logo-link site-branding__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
					<img class="custom-logo" src="<?php echo esc_url( cri_default_logo_url() ); ?>" alt="<?php echo esc_attr( $cri_logo_alt ); ?>" width="<?php echo esc_attr( 186 ); ?>" height="<?php echo esc_attr( 116 ); ?>" decoding="async">
				</a>
			<?php endif; ?>
			<div class="site-branding__text">
				<p class="site-title"><a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php echo esc_html( cri_site_option( 'cri_header_title', get_bloginfo( 'name' ) ) ); ?></a></p>
				<?php $cri_tagline = cri_site_option( 'cri_header_tagline', get_bloginfo( 'description', 'display' ) ); ?>
				<?php if ( $cri_tagline ) : ?><p class="site-tagline"><?php echo esc_html( $cri_tagline ); ?></p><?php endif; ?>
			</div>
		</div>
		<?php if ( has_nav_menu( 'primary' ) ) : ?>
			<nav class="site-nav" aria-label="Menu principal">
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'menu_class'     => 'site-nav__list',
						'depth'          => 2,
						'fallback_cb'    => false,
					)
				);
				?>
			</nav>
		<?php endif; ?>
		<?php
		$cri_header_button_label = cri_site_option( 'cri_header_button_label' );
		$cri_header_button_url   = cri_site_option( 'cri_header_button_url' );
		if ( $cri_header_button_label && $cri_header_button_url ) :
			?>
			<div class="site-header__actions">
				<a class="btn btn--accent" href="<?php echo esc_url( $cri_header_button_url ); ?>"><?php echo esc_html( $cri_header_button_label ); ?></a>
			</div>
		<?php endif; ?>
	</div>
</header>
<main id="main" class="site-main" tabindex="-1">
