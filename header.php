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
<div class="a11y-widget" data-cri-a11y>
	<button type="button" class="a11y-toggle" aria-expanded="false" aria-controls="cri-a11y-panel" aria-label="Outils d’accessibilité" title="Outils d’accessibilité">
		<svg class="a11y-toggle__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
			<circle cx="13" cy="4.2" r="2" fill="currentColor"/>
			<path d="M13 7v5.7h4l2.4 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
			<path d="M13 9.5h3.8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
			<circle cx="9.7" cy="16.4" r="4.4" fill="none" stroke="currentColor" stroke-width="2"/>
		</svg>
	</button>
	<div class="a11y-panel" id="cri-a11y-panel" role="region" aria-labelledby="cri-a11y-panel-title" hidden>
		<div class="a11y-panel__head">
			<p class="a11y-panel__title" id="cri-a11y-panel-title">Accessibilité</p>
			<button type="button" class="a11y-close" data-cri-a11y-close aria-label="Fermer les outils d’accessibilité" title="Fermer"><span aria-hidden="true">×</span></button>
		</div>
		<div class="a11y-panel__group" role="group" aria-labelledby="cri-a11y-size-title">
			<p class="a11y-panel__label" id="cri-a11y-size-title">Taille du texte</p>
			<div class="a11y-panel__row">
				<button type="button" class="a11y-btn a11y-btn--icon" data-cri-text="down" aria-label="Réduire la taille du texte" title="Réduire la taille du texte">A−</button>
				<output class="a11y-value" data-cri-text-value aria-live="polite" aria-label="Taille du texte">100 %</output>
				<button type="button" class="a11y-btn a11y-btn--icon" data-cri-text="up" aria-label="Agrandir la taille du texte" title="Agrandir la taille du texte">A+</button>
				<button type="button" class="a11y-btn a11y-btn--reset" data-cri-text="reset" title="Rétablir la taille du texte par défaut">Réinitialiser</button>
			</div>
		</div>
		<div class="a11y-panel__group" role="group" aria-labelledby="cri-a11y-display-title">
			<p class="a11y-panel__label" id="cri-a11y-display-title">Affichage</p>
			<button type="button" class="a11y-btn a11y-btn--toggle" data-cri-contrast aria-pressed="false">Contraste élevé</button>
			<button type="button" class="a11y-btn a11y-btn--toggle" data-cri-links aria-pressed="false">Souligner les liens</button>
			<button type="button" class="a11y-btn a11y-btn--toggle" data-cri-motion aria-pressed="false">Réduire les animations</button>
		</div>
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
					<?php echo wp_get_attachment_image( $cri_logo_id, 'full', false, array( 'class' => 'custom-logo', 'alt' => $cri_logo_alt, 'draggable' => 'false' ) ); ?>
				</a>
			<?php elseif ( has_custom_logo() ) : ?>
				<?php the_custom_logo(); ?>
			<?php elseif ( file_exists( $cri_default_logo ) ) : ?>
				<a class="custom-logo-link site-branding__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
					<img class="custom-logo" src="<?php echo esc_url( cri_default_logo_url() ); ?>" alt="<?php echo esc_attr( $cri_logo_alt ); ?>" width="<?php echo esc_attr( 186 ); ?>" height="<?php echo esc_attr( 116 ); ?>" decoding="async" draggable="false">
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
