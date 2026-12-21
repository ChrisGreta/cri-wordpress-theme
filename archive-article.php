<?php
/**
 * Archive : Articles.
 *
 * @package cri-wordpress-theme
 */
get_header();
get_template_part( 'template-parts/archive', null, array( 'type' => 'article', 'title' => 'Articles', 'filters' => true ) );
get_footer();
