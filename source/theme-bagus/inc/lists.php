<?php
/**
 * List post types for long, repeated content: Destinations, Awards and
 * Special Offers. Each entry has a title, text, featured image (or an image
 * URL) and an optional link, and is shown on pages with
 *
 *   [bagus_list type="bagus_destination"]                    all, as photo rows
 *   [bagus_list type="bagus_offer" layout="cards"]           all, as cards
 *   [bagus_list type="bagus_destination" ids="12,15,18"]     these, in this order
 *
 * The Bagus Migration plugin fills these from the old Elementor pages.
 *
 * @package Bagus
 */

defined( 'ABSPATH' ) || exit;

/** List post types: type => [plural, singular, menu icon, default layout]. */
function bagus_list_types() {
	return apply_filters(
		'bagus_list_types',
		array(
			'bagus_destination' => array( __( 'Destinations', 'bagus' ), __( 'Destination', 'bagus' ), 'dashicons-location-alt', 'rows' ),
			'bagus_award'       => array( __( 'Awards', 'bagus' ), __( 'Award', 'bagus' ), 'dashicons-awards', 'rows' ),
			'bagus_offer'       => array( __( 'Special Offers', 'bagus' ), __( 'Special Offer', 'bagus' ), 'dashicons-tag', 'cards' ),
		)
	);
}

add_action(
	'init',
	function () {
		foreach ( bagus_list_types() as $type => $t ) {
			register_post_type(
				$type,
				array(
					'labels'        => array(
						'name'          => $t[0],
						'singular_name' => $t[1],
						'add_new_item'  => sprintf( /* translators: %s: item name */ __( 'Add %s', 'bagus' ), $t[1] ),
						'edit_item'     => sprintf( /* translators: %s: item name */ __( 'Edit %s', 'bagus' ), $t[1] ),
						'all_items'     => $t[0],
					),
					'public'        => false,
					'show_ui'       => true,
					'show_in_rest'  => true,
					'menu_icon'     => $t[2],
					'menu_position' => 21,
					'supports'      => array( 'title', 'editor', 'thumbnail', 'page-attributes', 'revisions' ),
				)
			);
			foreach ( array( '_bagus_link', '_bagus_more', '_bagus_link_label', '_bagus_image', '_bagus_image_alt', '_bagus_media_right', '_bagus_valid_from', '_bagus_valid_until', '_bagus_price', '_bagus_year', '_bagus_distance', '_bagus_map' ) as $key ) {
				register_post_meta(
					$type,
					$key,
					array(
						'type'          => 'string',
						'single'        => true,
						'show_in_rest'  => true,
						'auth_callback' => fn() => current_user_can( 'edit_posts' ),
					)
				);
			}
		}
	}
);

/** "Link" box: button URL + label (and the image URL used when there is no featured image). */
add_action(
	'add_meta_boxes',
	function () {
		add_meta_box( 'bagus-list-link', __( 'Link & photo', 'bagus' ), 'bagus_list_meta_box', array_keys( bagus_list_types() ), 'side' );
	}
);

/** Render the Link box. */
function bagus_list_meta_box( $post ) {
	wp_nonce_field( 'bagus_list_meta', 'bagus_list_nonce' );
	$f = array(
		'_bagus_link'       => __( 'Book / promotion link (URL)', 'bagus' ),
		'_bagus_more'       => __( 'Read more link (empty = matching page found automatically)', 'bagus' ),
		'_bagus_link_label' => __( 'Button text', 'bagus' ),
		'_bagus_image'      => __( 'Photo URL (used when no featured image is set)', 'bagus' ),
	);
	foreach ( $f as $key => $label ) {
		printf(
			'<p><label for="%1$s"><strong>%2$s</strong></label><input type="text" class="widefat" id="%1$s" name="%1$s" value="%3$s"></p>',
			esc_attr( $key ),
			esc_html( $label ),
			esc_attr( get_post_meta( $post->ID, $key, true ) )
		);
	}
	if ( 'bagus_award' === $post->post_type ) {
		printf( '<p><label for="_bagus_year"><strong>%s</strong></label><input type="number" min="1990" max="2100" class="widefat" id="_bagus_year" name="_bagus_year" value="%s" placeholder="%s"></p><p class="description">%s</p>', esc_html__( 'Year', 'bagus' ), esc_attr( get_post_meta( $post->ID, '_bagus_year', true ) ), esc_attr( bagus_award_year( $post ) ), esc_html__( 'Awards are listed newest first. Empty = the year in the title.', 'bagus' ) );
	}
	if ( 'bagus_destination' === $post->post_type ) {
		printf( '<p><label for="_bagus_distance"><strong>%s</strong></label><input type="text" class="widefat" id="_bagus_distance" name="_bagus_distance" value="%s" placeholder="25 km · 45 min"></p>', esc_html__( 'Distance / travel time', 'bagus' ), esc_attr( get_post_meta( $post->ID, '_bagus_distance', true ) ) );
		printf( '<p><label for="_bagus_map"><strong>%s</strong></label><input type="url" class="widefat" id="_bagus_map" name="_bagus_map" value="%s" placeholder="https://maps.google.com/…"></p>', esc_html__( 'Map link', 'bagus' ), esc_attr( get_post_meta( $post->ID, '_bagus_map', true ) ) );
	}
	if ( 'bagus_offer' === $post->post_type ) {
		printf( '<p><label for="_bagus_price"><strong>%s</strong></label><input type="text" class="widefat" id="_bagus_price" name="_bagus_price" value="%s" placeholder="IDR 550,000++ per couple"></p>', esc_html__( 'Price (optional)', 'bagus' ), esc_attr( get_post_meta( $post->ID, '_bagus_price', true ) ) );
		printf( '<p><label for="_bagus_valid_from"><strong>%s</strong></label><input type="date" class="widefat" id="_bagus_valid_from" name="_bagus_valid_from" value="%s"></p>', esc_html__( 'Valid from (optional)', 'bagus' ), esc_attr( get_post_meta( $post->ID, '_bagus_valid_from', true ) ) );
		printf( '<p><label for="_bagus_valid_until"><strong>%s</strong></label><input type="date" class="widefat" id="_bagus_valid_until" name="_bagus_valid_until" value="%s"></p>', esc_html__( 'Valid until (optional)', 'bagus' ), esc_attr( get_post_meta( $post->ID, '_bagus_valid_until', true ) ) );
		echo '<p class="description">' . esc_html__( 'After “Valid until” the offer hides itself.', 'bagus' ) . '</p>';
	}
	echo '<p class="description">' . esc_html__( 'Shown on pages with the [bagus_list] shortcode. Order: “Order” under Page Attributes.', 'bagus' ) . '</p>';
}

add_action(
	'save_post',
	function ( $post_id ) {
		if ( ! isset( $_POST['bagus_list_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['bagus_list_nonce'] ), 'bagus_list_meta' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, '_bagus_link', esc_url_raw( wp_unslash( $_POST['_bagus_link'] ?? '' ) ) );
		update_post_meta( $post_id, '_bagus_more', esc_url_raw( wp_unslash( $_POST['_bagus_more'] ?? '' ) ) );
		update_option( 'bagus_more_ver', (int) get_option( 'bagus_more_ver', 0 ) + 1, false );
		update_post_meta( $post_id, '_bagus_link_label', sanitize_text_field( wp_unslash( $_POST['_bagus_link_label'] ?? '' ) ) );
		update_post_meta( $post_id, '_bagus_image', esc_url_raw( wp_unslash( $_POST['_bagus_image'] ?? '' ) ) );
		if ( 'bagus_award' === get_post_type( $post_id ) ) {
			update_post_meta( $post_id, '_bagus_year', preg_match( '/^\d{4}$/', (string) ( $_POST['_bagus_year'] ?? '' ) ) ? sanitize_text_field( wp_unslash( $_POST['_bagus_year'] ) ) : '' );
		}
		if ( 'bagus_destination' === get_post_type( $post_id ) ) {
			update_post_meta( $post_id, '_bagus_distance', sanitize_text_field( wp_unslash( $_POST['_bagus_distance'] ?? '' ) ) );
			update_post_meta( $post_id, '_bagus_map', esc_url_raw( wp_unslash( $_POST['_bagus_map'] ?? '' ) ) );
		}
		if ( 'bagus_offer' === get_post_type( $post_id ) ) {
			update_post_meta( $post_id, '_bagus_price', sanitize_text_field( wp_unslash( $_POST['_bagus_price'] ?? '' ) ) );
			foreach ( array( '_bagus_valid_from', '_bagus_valid_until' ) as $k ) {
				$v = sanitize_text_field( wp_unslash( $_POST[ $k ] ?? '' ) );
				update_post_meta( $post_id, $k, preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '' );
			}
		}
	}
);

/**
 * [bagus_list type="" layout="rows|cards" ids="" limit=""].
 */
add_shortcode(
	'bagus_list',
	function ( $atts ) {
		$types = bagus_list_types();
		$atts  = shortcode_atts( array( 'type' => 'bagus_destination', 'layout' => '', 'ids' => '', 'limit' => -1 ), $atts, 'bagus_list' );
		$type  = sanitize_key( $atts['type'] );
		if ( ! isset( $types[ $type ] ) ) {
			return '';
		}
		$ids  = array_filter( array_map( 'absint', explode( ',', (string) $atts['ids'] ) ) );
		$args = array(
			'post_type'      => $type,
			'post_status'    => 'publish',
			'posts_per_page' => (int) $atts['limit'],
			'no_found_rows'  => true,
		);
		if ( $ids ) {
			$args['post__in'] = $ids;
			$args['orderby']  = 'post__in';
		} else {
			$args['orderby'] = array( 'menu_order' => 'ASC', 'title' => 'ASC' );
		}
		$posts  = get_posts( $args );
		if ( 'bagus_award' === $type && ! $ids ) { // Newest award first.
			usort( $posts, fn( $a, $b ) => (int) bagus_award_year( $b ) <=> (int) bagus_award_year( $a ) ?: $a->menu_order <=> $b->menu_order );
		}
		if ( 'bagus_offer' === $type ) {
			$today = wp_date( 'Y-m-d' );
			$posts = array_values( array_filter( $posts, fn( $p ) => ! ( $u = (string) get_post_meta( $p->ID, '_bagus_valid_until', true ) ) || $u >= $today ) ); // Expired offers hide themselves.
		}
		$layout = in_array( $atts['layout'], array( 'rows', 'cards' ), true ) ? $atts['layout'] : $types[ $type ][3];
		if ( ! $posts ) {
			return '';
		}
		return 'cards' === $layout ? bagus_list_cards( $posts ) : bagus_list_rows( $posts );
	}
);

/** Photo of a list entry: featured image, else the stored image URL. */
function bagus_list_photo( $p, $sizes ) {
	$thumb = get_post_thumbnail_id( $p );
	$src   = $thumb ? $thumb : (string) get_post_meta( $p->ID, '_bagus_image', true );
	if ( ! $src ) {
		return '';
	}
	return bagus_img( $src, (string) get_post_meta( $p->ID, '_bagus_image_alt', true ) ?: get_the_title( $p ), array( 'sizes' => $sizes ) );
}

/** Button of a list entry. */
function bagus_list_button( $p, $default ) {
	$url = (string) get_post_meta( $p->ID, '_bagus_link', true );
	if ( ! $url ) {
		return '';
	}
	$label = (string) get_post_meta( $p->ID, '_bagus_link_label', true );
	$label = $label ? $label : $default;
	if ( strtoupper( $label ) === $label ) {
		$label = ucwords( strtolower( $label ) );
	}
	$ext = 0 !== strpos( $url, home_url() ) && preg_match( '#^https?://#', $url );
	return '<div class="wp-block-buttons"><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $url ) . '"' . ( $ext ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( $label ) . '</a></div></div>';
}

/** Entry text without page-builder leftovers ("Happy Addons", "I am a tooltip" …). */
function bagus_list_content( $p ) {
	$html = (string) apply_filters( 'the_content', $p->post_content );
	return preg_replace( '#<p[^>]*>\s*(happy ?addons?|power ?pack|unlimited elements|qi addons|essential addons|elementor|i am a [^<]{0,40}|lorem ipsum[^<]*)\s*</p>#i', '', $html );
}

/** Rows layout (photo & text, on the side the original page used). */
function bagus_list_rows( $posts ) {
	$out = '<div class="bagus-list bagus-list--rows">';
	foreach ( $posts as $i => $p ) {
		$photo = bagus_list_photo( $p, '(min-width: 782px) 50vw, 100vw' );
		$right = '1' === (string) get_post_meta( $p->ID, '_bagus_media_right', true ); // Same side as the original page.
		$out  .= '<div class="wp-block-media-text' . ( $right ? ' has-media-on-the-right' : '' ) . ' is-stacked-on-mobile">';
		if ( $photo ) {
			$out .= '<figure class="wp-block-media-text__media">' . $photo . '</figure>';
		}
		$out .= '<div class="wp-block-media-text__content"><h3 class="wp-block-heading">' . esc_html( get_the_title( $p ) ) . '</h3>' . bagus_list_row_meta( $p ) . bagus_list_content( $p ) . bagus_list_button( $p, __( 'Read More', 'bagus' ) ) . '</div></div>'; // phpcs:ignore
	}
	return $out . '</div>';
}

/** Cards layout (grid on desktop, swipe on phones). */
function bagus_list_cards( $posts ) {
	$out = '<div class="wp-block-columns is-style-swipe bagus-list bagus-list--cards' . ( count( $posts ) > 4 ? ' is-grid' : '' ) . '">';
	foreach ( $posts as $p ) {
		$photo = bagus_list_photo( $p, '(min-width: 1024px) 30vw, 80vw' );
		$out  .= '<div class="wp-block-column"><div class="wp-block-group is-style-card has-photo card-glass">';
		$out  .= $photo ? '<figure class="wp-block-image">' . $photo . '</figure>' : '';
		$out  .= '<div class="wp-block-group card-glass__body"><h3 class="wp-block-heading">' . esc_html( get_the_title( $p ) ) . '</h3>' . bagus_list_offer_meta( $p ) . bagus_list_content( $p ) . bagus_list_card_actions( $p ) . '</div>'; // phpcs:ignore
		$out  .= '</div></div>';
	}
	return $out . '</div>';
}

/** Year of an award: set, else the first year in the title or text. */
function bagus_award_year( $p ) {
	$y = (string) get_post_meta( $p->ID, '_bagus_year', true );
	if ( $y ) {
		return $y;
	}
	return preg_match( '/\b(19|20)\d{2}\b/', $p->post_title . ' ' . wp_strip_all_tags( $p->post_content ), $m ) ? $m[0] : '';
}

/** Line under a row title: award year, destination distance + map link. */
function bagus_list_row_meta( $p ) {
	if ( 'bagus_destination' === $p->post_type ) {
		$d   = (string) get_post_meta( $p->ID, '_bagus_distance', true );
		$map = (string) get_post_meta( $p->ID, '_bagus_map', true );
		if ( ! $d && ! $map ) {
			return '';
		}
		return '<p class="row-meta">' . ( $d ? '<span>' . bagus_icon( 'pin' ) . esc_html( $d ) . '</span>' : '' ) . ( $map ? '<a' . bagus_link_attrs( $map ) . '>' . esc_html__( 'View map', 'bagus' ) . '</a>' : '' ) . '</p>';
	}
	if ( 'bagus_award' === $p->post_type && get_post_meta( $p->ID, '_bagus_year', true ) ) {
		return '<p class="row-meta"><span>' . esc_html( get_post_meta( $p->ID, '_bagus_year', true ) ) . '</span></p>';
	}
	return '';
}

/** Price and validity line of an offer. */
function bagus_list_offer_meta( $p ) {
	$price = (string) get_post_meta( $p->ID, '_bagus_price', true );
	$from  = (string) get_post_meta( $p->ID, '_bagus_valid_from', true );
	$until = (string) get_post_meta( $p->ID, '_bagus_valid_until', true );
	$bits  = array();
	if ( $price ) {
		$bits[] = '<span class="offer-meta__price">' . esc_html( $price ) . '</span>';
	}
	if ( $from || $until ) {
		$fmt    = fn( $d ) => wp_date( 'j M Y', strtotime( $d ) );
		$bits[] = '<span class="offer-meta__valid">' . esc_html( $from && $until ? sprintf( /* translators: 1: date, 2: date */ __( 'Valid %1$s – %2$s', 'bagus' ), $fmt( $from ), $fmt( $until ) ) : ( $until ? sprintf( /* translators: %s: date */ __( 'Valid until %s', 'bagus' ), $fmt( $until ) ) : sprintf( /* translators: %s: date */ __( 'From %s', 'bagus' ), $fmt( $from ) ) ) ) . '</span>';
	}
	return $bits ? '<p class="offer-meta">' . implode( '', $bits ) . '</p>' : '';
}

/** Read more + Book now text links for an offer card. */
function bagus_list_card_actions( $p ) {
	$book  = (string) get_post_meta( $p->ID, '_bagus_link', true );
	$more  = bagus_list_more_link( $p );
	$label = (string) get_post_meta( $p->ID, '_bagus_link_label', true );
	$host  = $book ? (string) wp_parse_url( $book, PHP_URL_HOST ) : '';
	$is_booking = $book && preg_match( '/reserve|book|booking|whatsapp|wa\.me/i', $book );
	$out   = '';
	if ( $more ) {
		$out .= '<a class="card-link" href="' . esc_url( $more ) . '">' . esc_html__( 'Read more', 'bagus' ) . '</a>';
	}
	if ( $book ) {
		$text = $is_booking ? __( 'Book now', 'bagus' ) : ( $label && ! preg_match( '/book|reserve/i', $label ) ? $label : __( 'Visit website', 'bagus' ) );
		$ext  = $host && $host !== wp_parse_url( home_url(), PHP_URL_HOST );
		$out .= '<a class="card-link card-link--book" href="' . esc_url( $book ) . '"' . ( $ext ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( $text ) . '</a>';
	}
	return $out ? '<div class="card-actions">' . $out . '</div>' : '';
}

/**
 * Page that tells more about an offer: the "Read more" link set on the entry,
 * else a section anchor or page with the same name (Picnic Lunch → Dining#picnic-lunch),
 * else the page of its kind (dining, spa, villas, Nyepi …). Cached for a day.
 */
function bagus_list_more_link( $p ) {
	$set = (string) get_post_meta( $p->ID, '_bagus_more', true );
	if ( $set ) {
		return $set;
	}
	$ckey   = 'bagus_more_' . $p->ID . '_' . (int) get_option( 'bagus_more_ver', 0 );
	$cached = get_transient( $ckey );
	if ( false !== $cached ) {
		return (string) $cached;
	}
	$norm  = fn( $t ) => preg_replace( '/[^a-z0-9]/', '', strtolower( html_entity_decode( (string) $t ) ) );
	$title = get_the_title( $p );
	$key   = $norm( $title );
	$pages = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'posts_per_page' => 300, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
	$url   = '';
	// 1. A section anchor with the same name on a converted page.
	foreach ( $pages as $pg ) {
		if ( preg_match_all( '/(?:id="|"anchor":")([A-Za-z0-9_-]+)"/', (string) $pg->post_content, $m ) ) {
			foreach ( array_unique( $m[1] ) as $id ) {
				$n = $norm( $id );
				if ( strlen( $n ) >= 4 && ( $n === $key || 0 === strpos( $key, $n ) || 0 === strpos( $n, $key ) ) ) {
					$url = get_permalink( $pg ) . '#' . $id;
					break 2;
				}
			}
		}
	}
	// 2. A page with the same name.
	if ( ! $url ) {
		foreach ( $pages as $pg ) {
			$t = $norm( get_the_title( $pg ) );
			if ( strlen( $key ) >= 5 && $t && ( false !== strpos( $t, $key ) || ( strlen( $t ) >= 6 && false !== strpos( $key, $t ) ) ) && ! preg_match( '/special|offer|promo/', $t ) ) {
				$url = get_permalink( $pg );
				break;
			}
		}
	}
	// 3. The page of its kind.
	if ( ! $url ) {
		$kinds = array(
			'nyepi'                    => '/nyepi/',
			'chinese'                  => '/chinese/',
			'eid|ramadan|ramadhan'     => '/eid|ramadan|ramadhan/',
			'valentine'                => '/valentine/',
			'christmas|newyear|festive' => '/festive|christmas|(?<!chinese)newyear/',
			'yoga|meditation'          => '/yoga/',
			'spa|ayurveda|treatment|massage|beauty|couple|wellness' => '/spa/',
			'dinner|lunch|brunch|bbq|cooking|food|wine|vegan|keto|gluten|breakfast|dining|picnic' => '/dining|restaurant/',
			'deal|early|bird|stay|room|villa|night|accommodation' => '/villa|room/',
		);
		foreach ( $kinds as $words => $re ) {
			if ( ! preg_match( '/' . $words . '/', $key ) ) {
				continue;
			}
			foreach ( $pages as $pg ) {
				if ( preg_match( $re, $norm( $pg->post_name . ' ' . get_the_title( $pg ) ) ) && ! preg_match( '/special|offer|promo/', $norm( $pg->post_name ) ) && ! $pg->post_parent ) {
					$url = get_permalink( $pg );
					break 2;
				}
			}
		}
	}
	set_transient( $ckey, $url, DAY_IN_SECONDS );
	return $url;
}

// Pages changed (converted, renamed): look the Read more links up again.
add_action( 'save_post_page', fn() => update_option( 'bagus_more_ver', (int) get_option( 'bagus_more_ver', 0 ) + 1, false ) );
