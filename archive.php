<?php
/**
 * Archive générique.
 *
 * @package cri-wordpress-theme
 */
get_header();
get_template_part( 'template-parts/archive', null, array( 'type' => get_post_type(), 'title' => get_the_archive_title() ) );
get_footer();
