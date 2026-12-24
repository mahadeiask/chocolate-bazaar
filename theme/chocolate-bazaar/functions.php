<?php
/**
 * قالب Chocolate Bazaar
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CBT_VERSION', '2.0.0' );
define( 'CBT_DIR', get_template_directory() );
define( 'CBT_URI', get_template_directory_uri() );

require_once CBT_DIR . '/inc/helpers.php';
require_once CBT_DIR . '/inc/scene.php';
require_once CBT_DIR . '/inc/setup.php';
require_once CBT_DIR . '/inc/woocommerce.php';
