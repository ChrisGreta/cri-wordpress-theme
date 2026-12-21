<?php
/**
 * Archive : Collaborateurs.
 *
 * @package cri-wordpress-theme
 */
get_header();
get_template_part( 'template-parts/archive', null, array( 'type' => 'collaborateur', 'title' => 'Collaborateurs', 'intro' => 'Les collaboratrices et collaborateurs du Conseil Recherche Innovation.' ) );
get_footer();
