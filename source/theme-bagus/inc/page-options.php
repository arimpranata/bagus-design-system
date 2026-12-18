<?php
/**
 * Per-page options: a custom page title (H1) shown in the page hero instead of
 * the page's own title (the title stays the name in menus, breadcrumbs and SEO).
 *
 * @package Bagus
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		foreach ( array( 'page', 'post' ) as $type ) {
			register_post_meta(
				$type,
				'_bagus_h1',
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => 'sanitize_text_field',
					'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
				)
			);
		}
	}
);

add_action(
	'add_meta_boxes',
	function () {
		add_meta_box(
			'bagus-page-h1',
			__( 'Page title (H1)', 'bagus' ),
			function ( $post ) {
				wp_nonce_field( 'bagus_page_h1', 'bagus_page_h1_nonce' );
				printf(
					'<p><input type="text" class="widefat" name="_bagus_h1" value="%1$s" placeholder="%2$s"></p><p class="description">%3$s</p>',
					esc_attr( (string) get_post_meta( $post->ID, '_bagus_h1', true ) ),
					esc_attr( get_the_title( $post ) ),
					esc_html__( 'Large heading at the top of the page. Leave empty to use the page title. The page title is still used in menus, breadcrumbs and search results.', 'bagus' )
				);
			},
			array( 'page', 'post' ),
			'side',
			'high'
		);
	}
);

add_action(
	'save_post',
	function ( $post_id ) {
		if ( ! isset( $_POST['bagus_page_h1_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['bagus_page_h1_nonce'] ), 'bagus_page_h1' ) || ! current_user_can( 'edit_post', $post_id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
			return;
		}
		$h1 = sanitize_text_field( wp_unslash( $_POST['_bagus_h1'] ?? '' ) );
		if ( '' === $h1 ) {
			delete_post_meta( $post_id, '_bagus_h1' );
		} else {
			update_post_meta( $post_id, '_bagus_h1', $h1 );
		}
	}
);

/** The H1 text for the current page: the custom title when set, else the page title. */
function bagus_page_h1( $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	if ( function_exists( 'bagus_is_resort_page' ) && bagus_is_resort_page( $post ) ) {
		return get_the_title( $post ); // Its own H1 becomes the tagline under the resort name.
	}
	$h1 = (string) get_post_meta( $post->ID, '_bagus_h1', true );
	if ( function_exists( 'bagus_is_other_resort_name' ) && bagus_is_other_resort_name( $h1 ) ) {
		$h1 = ''; // "Bagus Jati" copied from the sister site: use this page's own title.
	}
	return '' !== trim( $h1 ) ? $h1 : get_the_title( $post );
}
