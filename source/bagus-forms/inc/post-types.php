<?php
/**
 * Post types: bagus_form (form definitions) and bagus_entry (submitted requests).
 *
 * @package BagusForms
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		register_post_type(
			'bagus_form',
			array(
				'labels'          => array(
					'name'          => __( 'Booking Forms', 'bagus-forms' ),
					'singular_name' => __( 'Booking Form', 'bagus-forms' ),
					'menu_name'     => __( 'Booking Forms', 'bagus-forms' ),
					'all_items'     => __( 'Forms', 'bagus-forms' ),
					'add_new_item'  => __( 'Add form', 'bagus-forms' ),
					'edit_item'     => __( 'Edit form', 'bagus-forms' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => 'bagus-forms',
				'supports'        => array( 'title' ),
				'capability_type' => 'page',
				'map_meta_cap'    => true,
			)
		);
		$cap = BAGUS_FORMS_CAP;
		register_post_type(
			'bagus_entry',
			array(
				'labels'       => array(
					'name'          => __( 'Requests', 'bagus-forms' ),
					'singular_name' => __( 'Request', 'bagus-forms' ),
					'all_items'     => __( 'Requests', 'bagus-forms' ),
					'edit_item'     => __( 'Request', 'bagus-forms' ),
					'search_items'  => __( 'Search requests', 'bagus-forms' ),
					'not_found'     => __( 'No requests yet.', 'bagus-forms' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => 'bagus-forms',
				'supports'     => array( 'title' ),
				'map_meta_cap' => false,
				'capabilities' => array(
					'create_posts'           => 'do_not_allow',
					'edit_post'              => $cap,
					'read_post'              => $cap,
					'delete_post'            => $cap,
					'edit_posts'             => $cap,
					'edit_others_posts'      => $cap,
					'delete_posts'           => $cap,
					'delete_others_posts'    => $cap,
					'publish_posts'          => $cap,
					'read_private_posts'     => $cap,
					'delete_private_posts'   => $cap,
					'edit_private_posts'     => $cap,
					'delete_published_posts' => $cap,
					'edit_published_posts'   => $cap,
				),
			)
		);
	}
);

/** Request statuses (kept in meta so the list can filter by them). */
function bagus_forms_statuses() {
	return array(
		'new'       => __( 'New', 'bagus-forms' ),
		'contacted' => __( 'Contacted', 'bagus-forms' ),
		'confirmed' => __( 'Confirmed', 'bagus-forms' ),
		'cancelled' => __( 'Cancelled', 'bagus-forms' ),
		'spam'      => __( 'Spam', 'bagus-forms' ),
	);
}

/**
 * Load a form definition by post id, slug or template.
 *
 * @param int|string $ref Post id, form slug or template slug.
 * @return array|null
 */
function bagus_forms_get( $ref ) {
	$post = null;
	if ( is_numeric( $ref ) ) {
		$post = get_post( (int) $ref );
	} elseif ( $ref ) {
		$post = get_page_by_path( sanitize_title( $ref ), OBJECT, 'bagus_form' );
	}
	if ( $post && 'bagus_form' === $post->post_type && 'publish' === $post->post_status ) {
		$fields = json_decode( (string) get_post_meta( $post->ID, '_bf_fields', true ), true );
		return array(
			'id'      => $post->ID,
			'slug'    => $post->post_name,
			'title'   => get_the_title( $post ),
			'button'  => (string) get_post_meta( $post->ID, '_bf_button', true ),
			'fields'  => is_array( $fields ) ? $fields : array(),
			'email'   => (string) get_post_meta( $post->ID, '_bf_email', true ),
			'success' => (string) get_post_meta( $post->ID, '_bf_success', true ),
		);
	}
	return is_string( $ref ) ? bagus_forms_template( $ref ) : null;
}

/** Save a definition as a bagus_form post; returns the post id. */
function bagus_forms_save( $title, $fields, $args = array() ) {
	$id = wp_insert_post(
		array(
			'post_type'   => 'bagus_form',
			'post_status' => 'publish',
			'post_title'  => wp_strip_all_tags( $title ),
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		return 0;
	}
	update_post_meta( $id, '_bf_fields', wp_slash( wp_json_encode( bagus_forms_normalize( $fields ) ) ) );
	foreach ( array( 'button', 'email', 'success', 'src' ) as $k ) {
		if ( ! empty( $args[ $k ] ) ) {
			update_post_meta( $id, '_bf_' . $k, sanitize_text_field( $args[ $k ] ) );
		}
	}
	return (int) $id;
}
