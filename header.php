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
<header class="site-header" role="banner">
	<div class="wrap site-header__inner">
		<div class="site-branding">
			<?php if ( has_custom_logo() ) : ?>
				<?php the_custom_logo(); ?>
			<?php else : ?>
				<p class="site-title"><a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php bloginfo( 'name' ); ?></a></p>
				<?php $cri_tagline = get_bloginfo( 'description', 'display' ); ?>
				<?php if ( $cri_tagline ) : ?><p class="site-tagline"><?php echo esc_html( $cri_tagline ); ?></p><?php endif; ?>
			<?php endif; ?>
		</div>
		<nav class="site-nav" aria-label="Navigation principale">
			<?php
			if ( has_nav_menu( 'primary' ) ) {
					wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'menu_class' => 'site-nav__list', 'depth' => 2 ) );
			} else {
					echo '<ul class="site-nav__list"><li><a href="' . esc_url( home_url( '/' ) ) . '">Accueil</a></li>';
					foreach ( array( 'actualite' => 'Actualités', 'projet' => 'Projets', 'creation' => 'Outils', 'partenaire' => 'Partenaires', 'article' => 'Articles' ) as $cri_type => $cri_label ) {
							$cri_link = get_post_type_archive_link( $cri_type );
							if ( $cri_link ) {
									echo '<li><a href="' . esc_url( $cri_link ) . '">' . esc_html( $cri_label ) . '</a></li>';
							}
					}
					echo '</ul>';
			}
			?>
		</nav>
	</div>
</header>
<main id="main" class="site-main">
