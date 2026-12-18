<?php
/**
 * Turn an Elementor Pro form widget into a Booking Form with the same fields.
 * Called by the Bagus migration plugin while it converts a page.
 *
 * @package BagusForms
 */

defined( 'ABSPATH' ) || exit;

/**
 * @param array  $s     Elementor widget settings (form_fields, form_name, button_text, email_to).
 * @param string $title Page / section title, used when the form has no clear name.
 * @return int Booking Form post id, or 0 when the form is only a newsletter sign-up.
 */
function bagus_forms_import_elementor( $s, $title = '' ) {
	$raw = array();
	foreach ( (array) ( $s['form_fields'] ?? array() ) as $f ) {
		$f     = (array) $f;
		$raw[] = array(
			'type'     => $f['field_type'] ?? 'text',
			'label'    => $f['field_label'] ?? ( $f['placeholder'] ?? '' ),
			'html'     => $f['field_html'] ?? '',
			'width'    => $f['width'] ?? 100,
			'required' => ! empty( $f['required'] ) && 'false' !== $f['required'],
			'options'  => $f['field_options'] ?? '',
			'min'      => $f['field_min'] ?? '',
		);
	}
	$fields = bagus_forms_normalize( $raw );
	$inputs = array_filter( $fields, fn( $f ) => 'heading' !== $f['type'] );
	if ( count( $inputs ) < 3 ) {
		return 0; // E-mail sign-up: the theme has its own newsletter form.
	}
	$src = md5( wp_json_encode( $fields ) );
	$old = get_posts( array( 'post_type' => 'bagus_form', 'post_status' => 'any', 'meta_key' => '_bf_src', 'meta_value' => $src, 'fields' => 'ids', 'posts_per_page' => 1 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	if ( $old ) {
		return (int) $old[0];
	}

	// Name: from the choices offered (Seminar… → Meeting), the first heading, the form name, the page.
	$opts = '';
	$head = '';
	foreach ( $fields as $f ) {
		if ( 'select' === $f['type'] && '' === $opts ) {
			$opts = $f['label'] . ' ' . implode( ' ', $f['options'] );
		}
		if ( 'heading' === $f['type'] && '' === $head ) {
			$head = $f['label'];
		}
	}
	$tpls = bagus_forms_templates();
	$slug = bagus_forms_guess_template( $opts );
	$slug = $slug ? $slug : bagus_forms_guess_template( $head );
	$name = $slug && isset( $tpls[ $slug ] ) ? $tpls[ $slug ]['title'] : '';
	if ( ! $name ) {
		$name = trim( preg_replace( '/^plan\s+/i', '', $head ) );
	}
	if ( ! $name ) {
		$name = ! empty( $s['form_name'] ) && 'New Form' !== $s['form_name'] ? $s['form_name'] : $title;
	}
	$button = trim( (string) ( $s['button_text'] ?? '' ) );
	if ( '' === $button || preg_match( '/^(submit|send)$/i', $button ) ) {
		$button = $slug && isset( $tpls[ $slug ] ) ? $tpls[ $slug ]['button'] : 'Send Request';
	}
	$email = '';
	foreach ( explode( ',', (string) ( $s['email_to'] ?? '' ) ) as $e ) {
		$e = sanitize_email( trim( $e ) );
		if ( is_email( $e ) ) {
			$email .= ( $email ? ', ' : '' ) . $e;
		}
	}
	return bagus_forms_save( $name ? $name : __( 'Request', 'bagus-forms' ), $fields, array( 'button' => ucwords( strtolower( $button ) ), 'email' => $email, 'src' => $src ) );
}
