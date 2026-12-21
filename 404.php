<?php
/**
 * Page introuvable.
 *
 * @package cri-wordpress-theme
 */
get_header();
?>
<div class="wrap page-layout not-found">
	<p class="eyebrow">Erreur 404</p>
	<h1 class="page-title">Cette page n’existe pas ou a été déplacée.</h1>
	<p>Utilisez la recherche ou revenez à l'accueil.</p>
	<?php get_search_form(); ?>
	<p><a class="btn" href="<?php echo esc_url( home_url( '/' ) ); ?>">Retour à l'accueil</a></p>
</div>
<?php get_footer(); ?>
