<?php
/**
 * Plugin Name:       Bagus Booking Forms
 * Description:       Interactive enquiry & simple booking forms (group retreat, wedding, meeting, event, stay) that keep every request in WordPress. Step-by-step form, live summary, reference number, e-mail notice and guest confirmation, entry list with status and CSV export, UU PDP notice, consent proof, retention and Export/Erase Personal Data.
 * Version:           1.3.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Lightandpulse Studio
 * License:           GPL-2.0-or-later
 * Text Domain:       bagus-forms
 *
 * @package BagusForms
 */

defined( 'ABSPATH' ) || exit;

define( 'BAGUS_FORMS_VERSION', '1.3.0' );
define( 'BAGUS_FORMS_DIR', plugin_dir_path( __FILE__ ) );
define( 'BAGUS_FORMS_URL', plugin_dir_url( __FILE__ ) );
/** Version of the privacy notice text, stored with every entry (UU PDP Pasal 24). */
define( 'BAGUS_FORMS_NOTICE_VERSION', '2026-12-23' );
/** Capability that lets a user read booking entries (personal data). */
define( 'BAGUS_FORMS_CAP', 'bagus_view_entries' );

require BAGUS_FORMS_DIR . 'inc/mailer.php';
if ( ! function_exists( 'bagus_guard_gate' ) ) { // Same file as in the Bagus theme.
	require BAGUS_FORMS_DIR . 'inc/guard.php';
}
require BAGUS_FORMS_DIR . 'inc/fields.php';
require BAGUS_FORMS_DIR . 'inc/templates.php';
require BAGUS_FORMS_DIR . 'inc/post-types.php';
require BAGUS_FORMS_DIR . 'inc/render.php';
require BAGUS_FORMS_DIR . 'inc/submit.php';
require BAGUS_FORMS_DIR . 'inc/admin.php';
require BAGUS_FORMS_DIR . 'inc/privacy.php';
require BAGUS_FORMS_DIR . 'inc/import.php';
require BAGUS_FORMS_DIR . 'inc/stock.php';
require BAGUS_FORMS_DIR . 'inc/updater.php';

/* Updates from GitHub (Plugins → Update now, or automatic). */
new Bagus_GitHub_Plugin_Updater( __FILE__, BAGUS_FORMS_VERSION, 'https://raw.githubusercontent.com/arimpranata/bagus-design-system/main/forms-update.json', 'Bagus Booking Forms' );

/** Give administrators and editors access to entries. */
function bagus_forms_grant_caps() {
	foreach ( array( 'administrator', 'editor' ) as $r ) {
		$role = get_role( $r );
		if ( $role && ! $role->has_cap( BAGUS_FORMS_CAP ) ) {
			$role->add_cap( BAGUS_FORMS_CAP );
		}
	}
}
register_activation_hook( __FILE__, 'bagus_forms_grant_caps' );
add_action( 'admin_init', 'bagus_forms_grant_caps' );

register_deactivation_hook(
	__FILE__,
	function () {
		wp_clear_scheduled_hook( 'bagus_forms_purge' );
	}
);

/** Settings with defaults. */
function bagus_forms_option( $key ) {
	$o = (array) get_option( 'bagus_forms', array() );
	$d = array(
		'email'     => '',
		'retention' => 24,
		'reply'     => 1,
		'prefix'    => '',
		'from'      => '',
	);
	return $o[ $key ] ?? $d[ $key ] ?? '';
}
