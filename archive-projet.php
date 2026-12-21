<?php
/**
 * Archive : Projets.
 *
 * @package cri-wordpress-theme
 */
get_header();
get_template_part( 'template-parts/archive', null, array( 'type' => 'projet', 'title' => 'Projets' ) );
get_footer();
