<?php
/**
 * Full text for a page that only holds a short note on this site
 * (preset `page_content`: page slug => block HTML).
 *
 * The page keeps its own pictures. As soon as the page itself is written out in
 * WordPress (two or more headings), its own text is shown and the preset is ignored.
 *
 * @package Bagus
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'the_content',
	function ( $html ) {
		$pages = (array) bagus_data( 'page_content' );
		if ( ! $pages || is_admin() || ! is_page() || ! in_the_loop() ) {
			return $html;
		}
		$text = $pages[ get_post_field( 'post_name', get_the_ID() ) ] ?? '';
		if ( '' === $text || preg_match_all( '#<h[2-4]\b#i', $html ) >= 2 ) {
			return $html;
		}
		preg_match_all( '#<img\b[^>]*>#i', $html, $m );
		$images = '';
		foreach ( $m[0] as $img ) {
			$images .= '<figure class="wp-block-image">' . $img . '</figure>';
		}
		return $images . $text;
	},
	12
);
