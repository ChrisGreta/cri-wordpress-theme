<?php
/**
 * Modèle de contenu : actualite.
 *
 * @package cri-wordpress-theme
 */
get_header();
while ( have_posts() ) :
		the_post();
		get_template_part( 'template-parts/content-single' );
endwhile;
get_footer();
