<?php
/**
 * Modèle de contenu.
 *
 * @package cri-wordpress-theme
 */
get_header();
while ( have_posts() ) :
		the_post();
		get_template_part( 'template-parts/content-single' );
endwhile;
get_footer();
