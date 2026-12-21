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
		<div>
			<p class="site-footer__title"><?php bloginfo( 'name' ); ?></p>
			<p class="site-footer__text"><?php bloginfo( 'description' ); ?></p>
		</div>
		<nav aria-label="Navigation de pied de page">
			<?php wp_nav_menu( array( 'theme_location' => 'footer', 'container' => false, 'menu_class' => 'site-footer__list', 'fallback_cb' => false, 'depth' => 1 ) ); ?>
		</nav>
		<p class="site-footer__copy">&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> Conseil Recherche Innovation</p>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
