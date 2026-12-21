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
		</div>
		<div class="site-footer__contact">
			<?php $cri_footer_address = cri_site_option( 'cri_footer_address' ); ?>
			<?php if ( $cri_footer_address ) : ?><p class="site-footer__address"><?php echo nl2br( esc_html( $cri_footer_address ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p><?php endif; ?>
			<?php $cri_footer_email = cri_site_option( 'cri_footer_email' ); ?>
			<?php if ( $cri_footer_email ) : ?><p><a href="<?php echo esc_url( 'mailto:' . $cri_footer_email ); ?>"><?php echo esc_html( $cri_footer_email ); ?></a></p><?php endif; ?>
			<?php $cri_footer_phone = cri_site_option( 'cri_footer_phone' ); ?>
			<?php if ( $cri_footer_phone ) : ?><p><a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $cri_footer_phone ) ); ?>"><?php echo esc_html( $cri_footer_phone ); ?></a></p><?php endif; ?>
		</div>
		<div class="site-footer__navigation">
			<?php
			$cri_footer_links = cri_footer_custom_links();
			if ( $cri_footer_links ) {
				echo '<ul class="site-footer__list">';
				foreach ( $cri_footer_links as $cri_link ) {
					echo '<li><a href="' . esc_url( $cri_link['url'] ) . '">' . esc_html( $cri_link['label'] ) . '</a></li>';
				}
				echo '</ul>';
			} elseif ( has_nav_menu( 'footer' ) ) {
				wp_nav_menu( array( 'theme_location' => 'footer', 'container' => false, 'menu_class' => 'site-footer__list', 'depth' => 1 ) );
			} else {
				$cri_footer_links = cri_footer_default_links();
				if ( $cri_footer_links ) {
					echo '<ul class="site-footer__list">';
					foreach ( $cri_footer_links as $cri_link ) {
						echo '<li><a href="' . esc_url( $cri_link['url'] ) . '">' . esc_html( $cri_link['label'] ) . '</a></li>';
					}
					echo '</ul>';
				}
			}
			$cri_social_links = cri_footer_social_links();
			if ( $cri_social_links ) {
				echo '<ul class="site-footer__social">';
				foreach ( $cri_social_links as $cri_link ) {
					echo '<li><a href="' . esc_url( $cri_link['url'] ) . '" rel="noopener">' . esc_html( $cri_link['label'] ) . '</a></li>';
				}
				echo '</ul>';
			}
			?>
		</div>
		<?php
		$cri_copyright = cri_site_option( 'cri_footer_copyright' );
		if ( ! $cri_copyright ) {
			$cri_copyright = '© ' . wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' );
		}
		?>
		<p class="site-footer__copy"><?php echo esc_html( $cri_copyright ); ?></p>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
