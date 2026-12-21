<?php
/**
 * Formulaire de recherche accessible.
 *
 * @package cri-wordpress-theme
 */
$cri_search_id = wp_unique_id( 'cri-search-field-' );
?>
<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label for="<?php echo esc_attr( $cri_search_id ); ?>" class="screen-reader-text">Rechercher sur le site</label>
	<input type="search" id="<?php echo esc_attr( $cri_search_id ); ?>" class="search-field" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="Rechercher…">
	<button type="submit" class="btn search-submit">Rechercher</button>
</form>
