<?php
/**
 * Bagus theme bootstrap.
 *
 * Self-contained: no page builder is used or required. Everything visual
 * comes from assets/css/main.css and the small motion library in assets/js.
 *
 * @package Bagus
 */

defined( 'ABSPATH' ) || exit;

define( 'BAGUS_VERSION', '1.22.1' );
define( 'BAGUS_DIR', get_template_directory() );
define( 'BAGUS_URI', get_template_directory_uri() );

require BAGUS_DIR . '/inc/data.php';
require BAGUS_DIR . '/inc/icons.php';
require BAGUS_DIR . '/inc/setup.php';
require BAGUS_DIR . '/inc/assets.php';
require BAGUS_DIR . '/inc/customizer.php';
require BAGUS_DIR . '/inc/template-tags.php';
require BAGUS_DIR . '/inc/logo.php';
require BAGUS_DIR . '/inc/performance.php';
require BAGUS_DIR . '/inc/menus.php';
require BAGUS_DIR . '/inc/seo.php';
if ( ! function_exists( 'bagus_guard_gate' ) ) { // Same file as in Bagus Booking Forms, which loads earlier.
	require BAGUS_DIR . '/inc/guard.php';
}
require BAGUS_DIR . '/inc/forms.php';
require BAGUS_DIR . '/inc/lists.php';
require BAGUS_DIR . '/inc/privacy.php';
require BAGUS_DIR . '/inc/page-options.php';
require BAGUS_DIR . '/inc/page-content.php';
require BAGUS_DIR . '/inc/portable.php';
require BAGUS_DIR . '/inc/events.php';
require BAGUS_DIR . '/inc/reviews.php';
require BAGUS_DIR . '/inc/image-tables.php';
require BAGUS_DIR . '/inc/collections.php';
require BAGUS_DIR . '/inc/updater.php';
