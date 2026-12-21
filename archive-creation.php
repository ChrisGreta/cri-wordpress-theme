<?php
/**
 * Archive : Outils et créations.
 *
 * @package cri-wordpress-theme
 */
get_header();
get_template_part( 'template-parts/archive', null, array( 'type' => 'creation', 'title' => 'Outils et créations', 'filters' => true ) );
get_footer();
