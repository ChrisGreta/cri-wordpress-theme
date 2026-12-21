<?php
/**
 * CRI — thème classique Conseil Recherche Innovation.
 *
 * @package cri-wordpress-theme
 */

defined( 'ABSPATH' ) || exit;

define( 'CRI_THEME_VERSION', wp_get_theme()->get( 'Version' ) );

require_once get_template_directory() . '/inc/flags.php';

add_action(
		'after_setup_theme',
		function () {
				add_theme_support( 'title-tag' );
				add_theme_support( 'post-thumbnails' );
				add_theme_support(
						'html5',
						array( 'search-form', 'gallery', 'caption', 'style', 'script' )
				);
		}
);

add_action(
		'wp_enqueue_scripts',
		function () {
				wp_enqueue_style( 'cri-flags', get_template_directory_uri() . '/assets/css/flags.css', array(), CRI_THEME_VERSION );
		}
);
