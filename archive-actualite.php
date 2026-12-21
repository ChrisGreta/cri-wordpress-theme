<?php
/**
 * Archive : Actualités.
 *
 * @package cri-wordpress-theme
 */
get_header();
get_template_part( 'template-parts/archive', null, array( 'type' => 'actualite', 'title' => 'Actualités' ) );
get_footer();
