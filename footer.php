<?php
/**
 * Pied de page du thème.
 *
 * @package cri-wordpress-theme
 */
?>
</main>
<footer class="site-footer" role="contentinfo">
	<div class="wrap site-footer__inner">
		<div class="site-footer__brand">
			<p class="site-footer__title"><?php echo esc_html( cri_site_option( 'cri_footer_title', get_bloginfo( 'name' ) ) ); ?></p>
			<?php $cri_footer_text = cri_site_option( 'cri_footer_text', get_bloginfo( 'description', 'display' ) ); ?>
			<?php if ( $cri_footer_text ) : ?><p class="site-footer__text"><?php echo esc_html( $cri_footer_text ); ?></p><?php endif; ?>
			<figure class="site-footer__logo">
				<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/logo-republique-greta-agence43.jpg' ); ?>" width="308" height="99" alt="République française — Greta Auvergne, Agence 43" loading="lazy" decoding="async">
			</figure>
		</div>
		<div class="site-footer__contact">
			<?php $cri_footer_address = cri_site_option( 'cri_footer_address', "CRI — Greta Auvergne\nAgence 43\n27, Boulevard du Président Bertrand\n43003 Le Puy-en-Velay Cedex" ); ?>
			<?php if ( $cri_footer_address ) : ?><p class="site-footer__address"><?php echo nl2br( esc_html( $cri_footer_address ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p><?php endif; ?>
			<?php $cri_footer_email = cri_site_option( 'cri_footer_email', 'cri@greta-auvergne.fr' ); ?>
			<?php if ( $cri_footer_email ) : ?><p><a href="<?php echo esc_url( 'mailto:' . $cri_footer_email ); ?>"><?php echo esc_html( $cri_footer_email ); ?></a></p><?php endif; ?>
			<?php $cri_footer_phone = cri_site_option( 'cri_footer_phone' ); ?>
			<?php if ( $cri_footer_phone ) : ?><p><a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $cri_footer_phone ) ); ?>"><?php echo esc_html( $cri_footer_phone ); ?></a></p><?php endif; ?>
		</div>
		<section class="site-footer__links" aria-labelledby="cri-footer-links-title">
			<h2 id="cri-footer-links-title" class="site-footer__section-title">Navigation utile</h2>
			<div class="site-footer__columns">
				<div class="site-footer__column">
					<?php if ( has_nav_menu( 'footer' ) ) : ?>
						<nav class="site-footer__menu" aria-label="Menu pied de page">
							<h3 class="site-footer__heading">Le site</h3>
							<?php wp_nav_menu( array( 'theme_location' => 'footer', 'container' => false, 'menu_class' => 'site-footer__list', 'depth' => 1 ) ); ?>
						</nav>
					<?php else : ?>
						<?php
						$cri_footer_links = cri_footer_custom_links();
						if ( $cri_footer_links ) {
							echo '<nav class="site-footer__menu" aria-label="Menu pied de page"><h3 class="site-footer__heading">Le site</h3><ul class="site-footer__list">';
							foreach ( $cri_footer_links as $cri_link ) {
								echo '<li><a href="' . esc_url( $cri_link['url'] ) . '">' . esc_html( $cri_link['label'] ) . '</a></li>';
							}
							echo '</ul></nav>';
						}
						?>
					<?php endif; ?>
					<?php if ( is_active_sidebar( 'cri-footer-access' ) ) : ?>
						<?php dynamic_sidebar( 'cri-footer-access' ); ?>
					<?php else : ?>
						<section class="widget site-footer__widget">
							<h3 class="widget-title site-footer__widget-title">Accès rapide</h3>
							<?php echo cri_footer_widget_list_html( cri_footer_access_links() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</section>
					<?php endif; ?>
				</div>
				<div class="site-footer__column">
					<?php
					$cri_elsewhere_menu = '';
					if ( has_nav_menu( 'ailleurs' ) ) {
						$cri_elsewhere_menu = wp_nav_menu(
							array(
								'theme_location' => 'ailleurs',
								'container'      => false,
								'menu_class'     => 'site-footer__list',
								'depth'          => 1,
								'echo'           => false,
								'fallback_cb'    => false,
							)
						);
					}
					if ( $cri_elsewhere_menu ) {
						echo '<nav class="site-footer__elsewhere" aria-labelledby="cri-footer-elsewhere-title"><h3 id="cri-footer-elsewhere-title" class="site-footer__heading">Ailleurs sur le net...</h3>' . $cri_elsewhere_menu . '</nav>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
					$cri_social_links = cri_footer_social_links();
					if ( $cri_social_links ) {
						echo '<nav class="site-footer__social-nav" aria-label="Réseaux et liens externes"><ul class="site-footer__social">';
						foreach ( $cri_social_links as $cri_link ) {
							echo '<li><a href="' . esc_url( $cri_link['url'] ) . '" rel="noopener">' . esc_html( $cri_link['label'] ) . '</a></li>';
						}
						echo '</ul></nav>';
					}
					?>
				</div>
				<div class="site-footer__column">
					<?php if ( is_active_sidebar( 'cri-footer-themes' ) ) : ?>
						<?php dynamic_sidebar( 'cri-footer-themes' ); ?>
					<?php else : ?>
						<section class="widget site-footer__widget">
							<h3 class="widget-title site-footer__widget-title">Par thèmes</h3>
							<?php echo cri_footer_themes_list_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</section>
					<?php endif; ?>
				</div>
			</div>
		</section>
		<?php
		$cri_year      = cri_site_option( 'cri_footer_year', '2027' );
		$cri_copyright = cri_site_option( 'cri_footer_copyright' );
		if ( ! $cri_copyright ) {
			$cri_copyright = '© ' . $cri_year . ' ' . get_bloginfo( 'name' );
		}
		$cri_credits = cri_site_option( 'cri_footer_credits' );
		if ( ! $cri_credits ) {
			$cri_credits = 'Conception ' . $cri_year . ' — ' . get_bloginfo( 'name' );
		}
		?>
		<div class="site-footer__legal">
			<p class="site-footer__copy"><?php echo esc_html( $cri_copyright ); ?></p>
			<p class="site-footer__credits"><?php echo esc_html( $cri_credits ); ?></p>
		</div>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
