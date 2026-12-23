<?php
/**
 * Collections: content that repeats is edited one item at a time.
 *
 *  - Villas & Rooms (bagus_villa): gallery, amenities, Read more + Book now.
 *    Feeds the homepage villa cards and [bagus_section name="villas"].
 *  - Calendar of Events (bagus_event): poster, dates, Read more + Book now.
 *    Shown with [bagus_events] and, automatically, wherever a page has a
 *    "Calendar of Events" (Events page, The Resort tab …); past events hide
 *    themselves once their end date has passed.
 *
 * Each list screen has "Create from current content", which fills the
 * collection from what the site shows today (preset villas, event posters).
 *
 * @package Bagus
 */

defined( 'ABSPATH' ) || exit;

/** Collections: type => [plural, singular, icon]. */
function bagus_collections() {
	return apply_filters(
		'bagus_collections',
		array(
			'bagus_villa' => array( __( 'Villas & Rooms', 'bagus' ), __( 'Villa / Room', 'bagus' ), 'dashicons-admin-home' ),
			'bagus_event' => array( __( 'Calendar of Events', 'bagus' ), __( 'Event', 'bagus' ), 'dashicons-calendar-alt' ),
			'bagus_dining' => array( __( 'Dining', 'bagus' ), __( 'Restaurant / dining experience', 'bagus' ), 'dashicons-food' ),
			'bagus_promo'  => array( __( 'Popup Promos', 'bagus' ), __( 'Popup promo', 'bagus' ), 'dashicons-megaphone' ),
		)
	);
}

/** Fields per collection: meta key => [label, type, help]. */
function bagus_collection_fields( $type ) {
	$f = array(
		'bagus_villa' => array(
			'_bagus_gallery'  => array( __( 'Photos (one URL per line; the featured image comes first)', 'bagus' ), 'gallery', __( 'At most 10 are shown on the card.', 'bagus' ) ),
			'_bagus_features' => array( __( 'Amenities (one per line)', 'bagus' ), 'lines', __( 'e.g. Free Wi-Fi, King Size Bed, Villa size 302 m2 …', 'bagus' ) ),
			'_bagus_more'     => array( __( 'Read more link', 'bagus' ), 'url', __( 'The villa’s page.', 'bagus' ) ),
			'_bagus_link'     => array( __( 'Book now link', 'bagus' ), 'url', __( 'Empty = the site’s reservation link.', 'bagus' ) ),
		),
		'bagus_event' => array(
			'_bagus_image' => array( __( 'Poster (URL, used when no featured image is set)', 'bagus' ), 'image', '' ),
			'_bagus_start' => array( __( 'Start date', 'bagus' ), 'date', __( 'Events are listed by start date.', 'bagus' ) ),
			'_bagus_end'   => array( __( 'End date', 'bagus' ), 'date', __( 'After this date the event hides itself. Empty = always shown.', 'bagus' ) ),
			'_bagus_dates' => array( __( 'Dates as shown (optional)', 'bagus' ), 'text', __( 'e.g. 19 November 2025 · 17 June 2026', 'bagus' ) ),
			'_bagus_more'  => array( __( 'Read more link', 'bagus' ), 'url', __( 'A page on this site or the event’s own website. Empty = found automatically.', 'bagus' ) ),
			'_bagus_link'  => array( __( 'Book now link', 'bagus' ), 'url', __( 'A promotion link. Empty = the site’s reservation link.', 'bagus' ) ),
		),
		'bagus_dining' => array(
			'_bagus_gallery'    => array( __( 'Photos (one URL per line; the featured image comes first)', 'bagus' ), 'gallery', '' ),
			'_bagus_hours'      => array( __( 'Opening hours', 'bagus' ), 'text', __( 'e.g. 07:00 – 23:00', 'bagus' ) ),
			'_bagus_note'       => array( __( 'Availability note (optional)', 'bagus' ), 'text', __( 'e.g. Available for Two Bedroom Pool Villa and Royal Suite guests', 'bagus' ) ),
			'_bagus_menu'       => array( __( 'E-menu link (PDF)', 'bagus' ), 'url', __( 'Shown as “Download E-menu”.', 'bagus' ) ),
			'_bagus_link'       => array( __( 'Book / reserve link', 'bagus' ), 'url', __( 'Shown as “Book Now”. A WhatsApp link works too.', 'bagus' ) ),
			'_bagus_link_label' => array( __( 'Book button text (optional)', 'bagus' ), 'text', '' ),
			'_bagus_anchor'     => array( __( 'Anchor (for menu links, e.g. floating-brunch)', 'bagus' ), 'text', __( 'Empty = made from the name.', 'bagus' ) ),
		),
		'bagus_promo'  => array(
			'_bagus_image'      => array( __( 'Promo picture (used when no featured image is set)', 'bagus' ), 'image', __( 'Portrait or square works best; it is shown at about 560 px wide.', 'bagus' ) ),
			'_bagus_link'       => array( __( 'Button link', 'bagus' ), 'url', __( 'Empty = the site’s reservation link.', 'bagus' ) ),
			'_bagus_link_label' => array( __( 'Button text', 'bagus' ), 'text', __( 'Empty = BOOK NOW.', 'bagus' ) ),
			'_bagus_start'      => array( __( 'Show from (optional)', 'bagus' ), 'date', '' ),
			'_bagus_end'        => array( __( 'Show until (optional)', 'bagus' ), 'date', __( 'After this date the promo hides itself.', 'bagus' ) ),
		),
	);
	return $f[ $type ] ?? array();
}

add_action(
	'init',
	function () {
		foreach ( bagus_collections() as $type => $t ) {
			register_post_type(
				$type,
				array(
					'labels'        => array(
						'name'          => $t[0],
						'singular_name' => $t[1],
						'add_new_item'  => sprintf( /* translators: %s: item */ __( 'Add %s', 'bagus' ), $t[1] ),
						'edit_item'     => sprintf( /* translators: %s: item */ __( 'Edit %s', 'bagus' ), $t[1] ),
						'all_items'     => $t[0],
					),
					'public'        => false,
					'show_ui'       => true,
					'show_in_rest'  => true,
					'menu_icon'     => $t[2],
					'menu_position' => 20,
					'supports'      => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
				)
			);
			foreach ( array_keys( bagus_collection_fields( $type ) ) as $key ) {
				register_post_meta( $type, $key, array( 'type' => 'string', 'single' => true, 'show_in_rest' => true, 'auth_callback' => fn() => current_user_can( 'edit_posts' ) ) );
			}
		}
	}
);

/* ------------------------------------------------------------------ Editor */

add_action(
	'add_meta_boxes',
	function () {
		foreach ( array_keys( bagus_collections() ) as $type ) {
			add_meta_box( 'bagus-collection', __( 'Details & buttons', 'bagus' ), 'bagus_collection_box', $type, 'normal', 'high' );
		}
	}
);

function bagus_collection_box( $post ) {
	wp_nonce_field( 'bagus_collection', 'bagus_collection_nonce' );
	echo '<table class="form-table" role="presentation">';
	foreach ( bagus_collection_fields( $post->post_type ) as $key => $f ) {
		$v = (string) get_post_meta( $post->ID, $key, true );
		echo '<tr><th><label for="' . esc_attr( $key ) . '">' . esc_html( $f[0] ) . '</label></th><td>';
		switch ( $f[1] ) {
			case 'gallery':
				// Thumbnails (drag to reorder, × to remove); the URLs travel in a hidden field.
				echo '<div class="bagus-gal" data-bagus-gallery="' . esc_attr( $key ) . '"><ul class="bagus-gal__list">';
				foreach ( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $v ) ) ) as $u ) {
					echo '<li draggable="true" data-url="' . esc_attr( $u ) . '"><img src="' . esc_url( bagus_admin_thumb( $u ) ) . '" alt=""><button type="button" class="bagus-gal__x" aria-label="' . esc_attr__( 'Remove photo', 'bagus' ) . '">&times;</button></li>';
				}
				echo '</ul><textarea hidden id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '">' . esc_textarea( $v ) . '</textarea>';
				echo '<p><button type="button" class="button" data-bagus-media="' . esc_attr( $key ) . '" data-multiple="1">' . esc_html__( 'Add photos', 'bagus' ) . '</button> <span class="description">' . esc_html__( 'Drag to change the order. The first photo is shown first.', 'bagus' ) . '</span></p></div>';
				break;
			case 'lines':
				echo '<textarea class="large-text" rows="8" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '">' . esc_textarea( $v ) . '</textarea>';
				break;
			case 'image':
				$src = $v ? $v : (string) get_the_post_thumbnail_url( $post, 'medium' );
				echo '<div class="bagus-img" data-bagus-image="' . esc_attr( $key ) . '"><div class="bagus-img__prev">' . ( $src ? '<img src="' . esc_url( bagus_admin_thumb( $src, 'medium' ) ) . '" alt="">' : '' ) . '</div>';
				echo '<input type="hidden" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $v ) . '">';
				echo '<p><button type="button" class="button" data-bagus-media="' . esc_attr( $key ) . '">' . esc_html__( 'Choose poster', 'bagus' ) . '</button> <button type="button" class="button-link bagus-img__x"' . ( $v ? '' : ' hidden' ) . '>' . esc_html__( 'Remove', 'bagus' ) . '</button></p></div>';
				break;
			case 'date':
				echo '<input type="date" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $v ) . '">';
				break;
			case 'url':
				echo '<input type="url" class="large-text" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $v ) . '" placeholder="https://">';
				break;
			default:
				echo '<input type="text" class="large-text" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $v ) . '">';
		}
		if ( $f[2] ) {
			echo '<p class="description">' . esc_html( $f[2] ) . '</p>';
		}
		echo '</td></tr>';
	}
	echo '</table>';
	echo '<p class="description">' . esc_html__( 'Order: “Order” under Page Attributes (villas) or the start date (events). The text above is the description.', 'bagus' ) . '</p>';
}

add_action(
	'save_post',
	function ( $post_id ) {
		if ( ! isset( $_POST['bagus_collection_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['bagus_collection_nonce'] ), 'bagus_collection' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		foreach ( bagus_collection_fields( get_post_type( $post_id ) ) as $key => $f ) {
			$raw = wp_unslash( $_POST[ $key ] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			switch ( $f[1] ) {
				case 'gallery':
					$v = implode( "\n", array_filter( array_map( 'esc_url_raw', array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $raw ) ) ) ) );
					break;
				case 'lines':
					$v = implode( "\n", array_filter( array_map( 'sanitize_text_field', preg_split( '/\r\n|\r|\n/', (string) $raw ) ) ) );
					break;
				case 'url':
				case 'image':
					$v = esc_url_raw( (string) $raw );
					break;
				case 'date':
					$v = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $raw ) ? (string) $raw : '';
					break;
				default:
					$v = sanitize_text_field( (string) $raw );
			}
			update_post_meta( $post_id, $key, $v );
		}
		update_option( 'bagus_more_ver', (int) get_option( 'bagus_more_ver', 0 ) + 1, false );
	}
);

/* Media picker for photos / poster. */
add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		$s = get_current_screen();
		if ( ! $s || ! isset( bagus_collections()[ $s->post_type ] ) || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( 'bagus-collections', get_template_directory_uri() . '/assets/js/admin-collections.js', array( 'media-editor' ), BAGUS_VERSION, true );
	}
);

/* Editor and list styles for the collections (also the list screens, so pictures stay small). */
add_action(
	'admin_head',
	function () {
		$s = get_current_screen();
		if ( ! $s || ! ( isset( bagus_collections()[ $s->post_type ] ) || isset( bagus_list_types()[ $s->post_type ] ) ) ) {
			return;
		}
		echo '<style id="bagus-collections-admin">.bagus-gal__list{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 6px;padding:0;list-style:none}.bagus-gal__list li{position:relative;width:96px;height:72px;margin:0;cursor:grab;border-radius:4px;overflow:hidden;background:#f0f0f1;box-shadow:0 0 0 1px #dcdcde}.bagus-gal__list li.is-drag{opacity:.4}.bagus-gal__list li:first-child{box-shadow:0 0 0 2px #2271b1}.bagus-gal__list img{width:100%;height:100%;object-fit:cover;display:block}.bagus-gal__x{position:absolute;top:2px;right:2px;width:22px;height:22px;border:0;border-radius:50%;background:rgba(0,0,0,.65);color:#fff;font-size:16px;line-height:20px;cursor:pointer;padding:0}.bagus-img__prev img{max-width:220px;max-height:280px;width:auto;height:auto;border-radius:4px;display:block;box-shadow:0 0 0 1px #dcdcde}.wp-list-table .column-bagus_thumb{width:72px}.wp-list-table .column-bagus_thumb img{width:60px!important;height:45px!important;max-width:60px;object-fit:cover;border-radius:4px;display:block;box-shadow:0 0 0 1px #dcdcde}.wp-list-table .column-bagus_dates{width:200px}#bagus-collection .form-table th{width:180px}@media (max-width:782px){.wp-list-table .column-bagus_thumb{display:table-cell!important;width:64px}}</style>';
	}
);

/** Small admin preview of an upload URL (falls back to the URL itself). */
function bagus_admin_thumb( $url, $size = 'thumbnail' ) {
	$id = function_exists( 'bagus_attachment_id_from_url' ) ? (int) bagus_attachment_id_from_url( $url ) : 0;
	$t  = $id ? wp_get_attachment_image_url( $id, $size ) : '';
	return $t ? $t : $url;
}

/** The item's picture: featured image, else poster / first photo. Sets a missing featured image when the photo is in the Media Library. */
function bagus_collection_picture( $id ) {
	$t = get_the_post_thumbnail_url( $id, 'thumbnail' );
	if ( $t ) {
		return $t;
	}
	$u = (string) get_post_meta( $id, '_bagus_image', true );
	if ( ! $u ) {
		$u = trim( strtok( (string) get_post_meta( $id, '_bagus_gallery', true ), "\n" ) );
	}
	if ( ! $u ) {
		return '';
	}
	$att = function_exists( 'bagus_attachment_id_from_url' ) ? (int) bagus_attachment_id_from_url( $u ) : 0;
	if ( $att ) {
		set_post_thumbnail( $id, $att );
		return (string) wp_get_attachment_image_url( $att, 'thumbnail' );
	}
	return $u;
}

/* List screens: a picture column for every collection. */
foreach ( array_merge( array( 'bagus_villa', 'bagus_event', 'bagus_dining', 'bagus_promo' ), array_keys( function_exists( 'bagus_list_types' ) ? bagus_list_types() : array() ) ) as $bagus_ct ) {
	add_filter( "manage_{$bagus_ct}_posts_columns", fn( $c ) => array( 'cb' => $c['cb'] ?? '', 'bagus_thumb' => '' ) + $c );
	add_action(
		"manage_{$bagus_ct}_posts_custom_column",
		function ( $col, $id ) {
			if ( 'bagus_thumb' === $col ) {
				$src = bagus_collection_picture( $id );
				echo $src ? '<img src="' . esc_url( $src ) . '" alt="" width="60" height="45" loading="lazy" style="width:60px;height:45px;object-fit:cover">' : '';
			}
		},
		10,
		2
	);
}

/* Changes show on the site right away: clear the page cache after an edit. */
function bagus_purge_page_cache() {
	do_action( 'litespeed_purge_all' );
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache();
	}
	if ( function_exists( 'rocket_clean_domain' ) ) {
		rocket_clean_domain();
	}
	do_action( 'bagus_page_cache_purged' );
}
add_action(
	'save_post',
	function ( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( isset( bagus_collections()[ $post->post_type ] ) || isset( bagus_list_types()[ $post->post_type ] ) || ( 'post' === $post->post_type && 'publish' === $post->post_status ) ) {
			bagus_purge_page_cache();
		}
	},
	99,
	2
);
add_action(
	'before_delete_post',
	function ( $post_id ) {
		if ( isset( bagus_collections()[ get_post_type( $post_id ) ] ) ) {
			bagus_purge_page_cache();
		}
	}
);

/* Columns: dates for events. */
add_filter(
	'manage_bagus_event_posts_columns',
	fn( $c ) => array_slice( $c, 0, 2, true ) + array( 'bagus_dates' => __( 'Dates', 'bagus' ) ) + array_slice( $c, 2, null, true )
);
add_action(
	'manage_bagus_event_posts_custom_column',
	function ( $col, $id ) {
		if ( 'bagus_dates' === $col ) {
			$s = get_post_meta( $id, '_bagus_start', true );
			$e = get_post_meta( $id, '_bagus_end', true );
			echo esc_html( trim( ( $s ? wp_date( 'j M Y', strtotime( $s ) ) : '' ) . ( $e ? ' – ' . wp_date( 'j M Y', strtotime( $e ) ) : '' ) ) ?: (string) get_post_meta( $id, '_bagus_dates', true ) ?: '—' );
			if ( $e && $e < wp_date( 'Y-m-d' ) ) {
				echo ' <em>(' . esc_html__( 'past, hidden', 'bagus' ) . ')</em>';
			}
		}
	},
	10,
	2
);

/* ------------------------------------------------------------------ Villas */

/** Villa cards from the collection (replaces the preset list once there are entries). */
function bagus_villa_items( $reserve = '' ) {
	$posts = get_posts( array( 'post_type' => 'bagus_villa', 'post_status' => 'publish', 'posts_per_page' => 50, 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ), 'no_found_rows' => true, 'suppress_filters' => false ) );
	$items = array();
	foreach ( $posts as $p ) {
		$imgs  = array();
		$seen  = array();
		$stem  = fn( $u ) => preg_replace( '/(-\d+x\d+|-scaled)?\.[a-z0-9]+$/i', '', basename( (string) wp_parse_url( $u, PHP_URL_PATH ) ) );
		$thumb = get_post_thumbnail_id( $p );
		if ( $thumb ) {
			$imgs[]                                         = array( $thumb, get_the_title( $p ) );
			$seen[ $stem( wp_get_attachment_url( $thumb ) ) ] = 1;
		}
		foreach ( preg_split( '/\r\n|\r|\n/', (string) get_post_meta( $p->ID, '_bagus_gallery', true ) ) as $u ) {
			$u = trim( $u );
			if ( $u && ! isset( $seen[ $stem( $u ) ] ) ) {
				$seen[ $stem( $u ) ] = 1;
				$imgs[]              = array( $u, get_the_title( $p ) );
			}
		}
		$items[] = array(
			'name'     => get_the_title( $p ),
			'url'      => (string) get_post_meta( $p->ID, '_bagus_more', true ),
			'book'     => (string) get_post_meta( $p->ID, '_bagus_link', true ) ?: $reserve,
			'images'   => $imgs,
			'features' => array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) get_post_meta( $p->ID, '_bagus_features', true ) ) ) ) ),
			'text'     => wp_strip_all_tags( $p->post_content ),
		);
	}
	return $items;
}

add_filter(
	'bagus_data',
	function ( $data ) {
		if ( ! empty( $GLOBALS['bagus_raw_preset'] ) ) {
			return $data; // Seeding reads the preset list itself.
		}
		$items = bagus_villa_items( (string) ( $data['contact']['reserve_url'] ?? '' ) );
		if ( $items ) {
			// A villa entry without photos borrows the preset photos of the same name,
			// so cards seeded before the preset had photos still show them.
			$preset = array();
			foreach ( (array) ( $data['villas']['items'] ?? array() ) as $pv ) {
				if ( ! empty( $pv['images'] ) ) {
					$preset[ strtolower( trim( (string) $pv['name'] ) ) ] = $pv['images'];
				}
			}
			foreach ( $items as &$it ) {
				if ( empty( $it['images'] ) ) {
					$it['images'] = $preset[ strtolower( trim( (string) $it['name'] ) ) ] ?? array();
				}
			}
			unset( $it );
			$data['villas']          = (array) ( $data['villas'] ?? array() );
			$data['villas']['items'] = $items;
		}
		return $data;
	},
	15
);

/* ------------------------------------------------------------------ Events */

/** Events to show: upcoming / undated, by start date. */
function bagus_events_list( $show_past = false ) {
	$posts = get_posts( array( 'post_type' => 'bagus_event', 'post_status' => 'publish', 'posts_per_page' => 100, 'no_found_rows' => true, 'orderby' => array( 'menu_order' => 'ASC', 'date' => 'ASC' ) ) );
	$today = wp_date( 'Y-m-d' );
	$posts = array_filter(
		$posts,
		function ( $p ) use ( $today, $show_past ) {
			$last = (string) get_post_meta( $p->ID, '_bagus_end', true );
			$last = $last ? $last : (string) get_post_meta( $p->ID, '_bagus_start', true );
			return $show_past || '' === $last || $last >= $today; // Undated entries always show.
		}
	);
	usort(
		$posts,
		function ( $a, $b ) {
			$sa = (string) get_post_meta( $a->ID, '_bagus_start', true );
			$sb = (string) get_post_meta( $b->ID, '_bagus_start', true );
			if ( $sa && $sb && $sa !== $sb ) {
				return strcmp( $sa, $sb );
			}
			if ( $sa xor $sb ) {
				return $sa ? -1 : 1; // Dated first.
			}
			return $a->menu_order <=> $b->menu_order;
		}
	);
	return array_values( $posts );
}

/**
 * Calendar delivered with the site preset (`events`), minus what is over.
 *
 * An entry made in WordPress with the same name and an upcoming date wins, so
 * a calendar from the preset stays editable from the dashboard.
 */
function bagus_events_preset( $show_past = false ) {
	$today = wp_date( 'Y-m-d' );
	return array_values( array_filter( (array) bagus_data( 'events' ), fn( $e ) => $show_past || '' === ( $e['end'] ?? $e['start'] ) || ( $e['end'] ?? $e['start'] ) >= $today ) );
}

/** Name used to match a preset event with a WordPress entry. */
function bagus_events_key( $title ) {
	return trim( preg_replace( '/[^a-z0-9]+/', ' ', strtolower( html_entity_decode( (string) $title, ENT_QUOTES, 'UTF-8' ) ) ) );
}

/** Preset calendar and WordPress entries together, by start date (undated last). */
function bagus_events_all( $show_past = false ) {
	$posts  = bagus_events_list( $show_past );
	$preset = bagus_events_preset( $show_past );
	if ( ! bagus_data( 'events' ) ) {
		return $posts;
	}
	// Undated entries from the previous calendar are replaced by the preset's.
	$old   = array_map( 'bagus_events_key', array_column( (array) bagus_data( 'events' ), 'title' ) );
	$posts = array_filter( $posts, fn( $p ) => get_post_meta( $p->ID, '_bagus_start', true ) || ! in_array( bagus_events_key( get_the_title( $p ) ), $old, true ) );
	$names = array_map( fn( $p ) => bagus_events_key( get_the_title( $p ) ), $posts );
	$all   = array_merge( array_filter( $preset, fn( $e ) => ! in_array( bagus_events_key( $e['title'] ), $names, true ) ), $posts );
	$start = fn( $e ) => (string) ( is_array( $e ) ? $e['start'] : get_post_meta( $e->ID, '_bagus_start', true ) );
	usort( $all, fn( $a, $b ) => strcmp( $start( $a ) ? $start( $a ) : '9999', $start( $b ) ? $start( $b ) : '9999' ) );
	return $all;
}

/** One preset event: light poster and buttons. The poster shows the dates; the alt text says them to screen readers. */
function bagus_events_preset_html( $e, $reserve ) {
	$alt  = $e['title'] . ( empty( $e['dates'] ) ? '' : ', ' . $e['dates'] );
	$base = get_template_directory_uri() . '/assets/img/' . $e['image'];
	// A full URL is a poster from the site's own media library (its smaller copies are used).
	$img  = preg_match( '#^https?://#', $e['image'] )
		? bagus_img( $e['image'], $alt, array( 'sizes' => '(min-width: 782px) 50vw, 100vw' ), 'large' )
		: '<img src="' . esc_url( $base . '-1600.webp' ) . '" srcset="' . esc_attr( esc_url( $base . '-900.webp' ) . ' 900w, ' . esc_url( $base . '-1600.webp' ) . ' 1600w' ) . '" sizes="(min-width: 782px) 50vw, 100vw" width="1600" height="611" loading="lazy" decoding="async" alt="' . esc_attr( $alt ) . '">';
	$btn  = fn( $url, $style, $label ) => $url ? '<a class="btn btn--' . $style . ' btn--sm"' . bagus_link_attrs( $url ) . ' aria-label="' . esc_attr( $label . ': ' . $e['title'] ) . '"><span>' . esc_html( $label ) . '</span></a>' : '';
	return '<figure class="wp-block-image has-event-actions">'
		. $img
		. '<div class="event-actions">' . $btn( $e['more'] ?? '', 'outline', __( 'Read more', 'bagus' ) ) . $btn( $e['book'] ?? $reserve, 'primary', __( 'Book now', 'bagus' ) ) . '</div></figure>';
}

/** Poster grid with Read more + Book now under each poster. */
function bagus_events_html( $posts ) {
	if ( ! $posts ) {
		return '';
	}
	$reserve = (string) ( bagus_data( 'contact' )['reserve_url'] ?? '' );
	$brand   = (string) ( bagus_data( 'brand' )['name'] ?? get_bloginfo( 'name' ) );
	$out     = '<figure class="wp-block-gallery has-nested-images is-style-grid-2 bagus-events">';
	$schema  = array();
	foreach ( $posts as $p ) {
		if ( is_array( $p ) ) {
			$out .= bagus_events_preset_html( $p, $reserve );
			foreach ( $p['runs'] ?? array( array( $p['start'], $p['end'] ?? $p['start'] ) ) as $run ) {
				$schema[] = array_filter(
					array(
						'@type'     => 'Event',
						'name'      => $run[2] ?? $p['title'],
						'startDate' => $run[0],
						'endDate'   => $run[1],
						'image'     => get_template_directory_uri() . '/assets/img/' . $p['image'] . '-1600.webp',
						'url'       => $p['more'] ?? '',
						'location'  => array( '@type' => 'Place', 'name' => $p['place'] ?? 'Bali, Indonesia', 'address' => $p['place'] ?? 'Bali, Indonesia' ),
					)
				);
			}
			continue;
		}
		$title = get_the_title( $p );
		$thumb = get_post_thumbnail_id( $p );
		$src   = $thumb ? $thumb : (string) get_post_meta( $p->ID, '_bagus_image', true );
		$more  = (string) get_post_meta( $p->ID, '_bagus_more', true );
		$more  = $more ? $more : ( function_exists( 'bagus_event_external' ) ? bagus_event_external( $title ) : '' );
		$book  = (string) get_post_meta( $p->ID, '_bagus_link', true );
		$book  = $book ? $book : $reserve;
		$dates = (string) get_post_meta( $p->ID, '_bagus_dates', true );
		$out  .= '<figure class="wp-block-image has-event-actions">';
		$out  .= $src ? bagus_img( $src, $title . ( $dates ? ', ' . $dates : '' ), array( 'sizes' => '(min-width: 782px) 50vw, 100vw' ), 'large' ) : '<h3 class="bagus-event__title">' . esc_html( $title ) . '</h3>';
		if ( $dates && ! $src ) { // A poster already shows its dates.
			$out .= '<figcaption class="wp-element-caption bagus-event__dates">' . esc_html( $dates ) . '</figcaption>';
		}
		$out .= '<div class="event-actions">';
		if ( $more ) {
			$out .= '<a class="btn btn--outline btn--sm"' . bagus_link_attrs( $more ) . ' aria-label="' . esc_attr( __( 'Read more', 'bagus' ) . ': ' . $title ) . '"><span>' . esc_html__( 'Read more', 'bagus' ) . '</span></a>';
		}
		if ( $book ) {
			$out .= '<a class="btn btn--primary btn--sm"' . bagus_link_attrs( $book ) . ' aria-label="' . esc_attr( __( 'Book now', 'bagus' ) . ': ' . $title ) . '"><span>' . esc_html__( 'Book now', 'bagus' ) . '</span></a>';
		}
		$out .= '</div></figure>';
		$start = (string) get_post_meta( $p->ID, '_bagus_start', true );
		if ( $start ) {
			$schema[] = array_filter(
				array(
					'@type'     => 'Event',
					'name'      => $title,
					'startDate' => $start,
					'endDate'   => (string) get_post_meta( $p->ID, '_bagus_end', true ),
					'image'     => is_numeric( $src ) ? wp_get_attachment_url( (int) $src ) : $src,
					'url'       => $more,
					'location'  => array( '@type' => 'Place', 'name' => 'Bali, Indonesia' ),
					'organizer' => array( '@type' => 'Organization', 'name' => $brand, 'url' => home_url( '/' ) ),
				)
			);
		}
	}
	$out .= '</figure>';
	if ( $schema ) {
		$out .= '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $schema ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>';
	}
	return $out;
}

/** [bagus_events show_past="0" limit=""] */
add_shortcode(
	'bagus_events',
	function ( $atts ) {
		$atts  = shortcode_atts( array( 'show_past' => '0', 'limit' => 0 ), $atts, 'bagus_events' );
		$posts = bagus_events_all( '1' === (string) $atts['show_past'] );
		if ( (int) $atts['limit'] > 0 ) {
			$posts = array_slice( $posts, 0, (int) $atts['limit'] );
		}
		return bagus_events_html( $posts );
	}
);

/**
 * Pages with a Calendar of Events show the collection instead of the old
 * poster gallery (and its separate calendar banners), so one edit updates
 * the Events page and The Resort tab alike.
 */
add_filter(
	'the_content',
	function ( $html ) {
		if ( is_admin() || false !== strpos( $html, 'bagus-events' ) ) {
			return $html;
		}
		$events_page = function_exists( 'bagus_is_events_page' ) && bagus_is_events_page();
		$at          = 0;
		if ( ! $events_page ) {
			if ( ! preg_match( '/calend[ae]r\s+of\s+events?/i', $html, $m, PREG_OFFSET_CAPTURE ) ) {
				return $html;
			}
			$at = $m[0][1];
		}
		if ( ! bagus_events_preset() && ! get_posts( array( 'post_type' => 'bagus_event', 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids' ) ) ) {
			return $html; // Collection not filled yet: keep the page as it is.
		}
		$head  = substr( $html, 0, $at );
		$tail  = substr( $html, $at );
		$grid  = '#<figure[^>]*class="[^"]*wp-block-gallery[^"]*is-style-grid-2[^"]*"[^>]*>.*?</figure>(?:\s|<!--.*?-->)*</figure>#s';
		if ( ! preg_match( $grid, $tail ) ) {
			return $html;
		}
		// Old calendar banners outside the gallery are entries now: remove them (and their button row) first.
		$tail  = preg_replace( '#<figure class="(?:has-event-actions )?wp-block-image[^"]*"[^>]*>(?:(?!</figure>).)*?<img[^>]*src="[^"]*(?:calendar|calender)[^"]*event[^"]*"[^>]*>(?:(?!</figure>).)*?</figure>(?:\s|<!--.*?-->)*(?:<div class="wp-block-buttons[^"]*"[^>]*>.*?</div>\s*</div>)?#si', '', $tail );
		$done  = false;
		$tail  = preg_replace_callback(
			$grid,
			function ( $g ) use ( &$done ) {
				if ( $done ) {
					return $g[0];
				}
				$done = true;
				return bagus_events_html( bagus_events_all() );
			},
			$tail,
			1
		);
		if ( ! $done ) {
			return $html;
		}
		return $head . $tail;
	},
	12
);

/* ----------------------------------------------- Create from current content */

add_action(
	'admin_notices',
	function () {
		$s = get_current_screen();
		if ( ! $s || 'edit' !== $s->base || ! in_array( $s->post_type, array( 'bagus_villa', 'bagus_event', 'bagus_dining', 'bagus_promo' ), true ) ) {
			return;
		}
		$count = (int) wp_count_posts( $s->post_type )->publish;
		echo '<div class="notice notice-info"><p>';
		$msg = array(
			'bagus_villa'  => __( 'The homepage villa cards use these entries once there is at least one.', 'bagus' ),
			'bagus_event'  => __( 'The Events page and every “Calendar of Events” section show these entries once there is at least one; past events hide themselves.', 'bagus' ),
			'bagus_dining' => __( 'The Dining page shows these venues (in this order) in place of its photo rows once there is at least one. Menu links keep working through the anchor.', 'bagus' ),
			'bagus_promo'  => __( 'The welcome popup on the homepage shows these promos (by “Order”) once there is at least one. Promos outside their dates hide themselves.', 'bagus' ),
		);
		echo esc_html( $msg[ $s->post_type ] );
		if ( ! $count ) {
			echo ' <a class="button button-primary" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bagus_seed&type=' . $s->post_type ), 'bagus_seed' ) ) . '">' . esc_html__( 'Create from current content', 'bagus' ) . '</a>';
		}
		if ( isset( $_GET['bagus_seeded'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo ' <strong>' . esc_html( sprintf( /* translators: %d: number */ __( '%d entries created — check each one (dates, links).', 'bagus' ), absint( $_GET['bagus_seeded'] ) ) ) . '</strong>'; // phpcs:ignore WordPress.Security.NonceVerification
		}
		echo '</p></div>';
	}
);

add_action(
	'admin_post_bagus_seed',
	function () {
		if ( ! current_user_can( 'edit_posts' ) || ! check_admin_referer( 'bagus_seed' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'bagus' ) );
		}
		$type = sanitize_key( $_GET['type'] ?? '' );
		$fn   = array( 'bagus_villa' => 'bagus_seed_villas', 'bagus_event' => 'bagus_seed_events', 'bagus_dining' => 'bagus_seed_dining', 'bagus_promo' => 'bagus_seed_promos', 'post' => 'bagus_seed_media' );
		$n    = isset( $fn[ $type ] ) ? call_user_func( $fn[ $type ] ) : 0;
		bagus_purge_page_cache();
		wp_safe_redirect( admin_url( 'edit.php?post_type=' . $type . '&bagus_seeded=' . $n ) );
		exit;
	}
);

/** Villas from the preset list. */
function bagus_seed_villas() {
	$GLOBALS['bagus_raw_preset'] = true;
	$villas                      = (array) ( bagus_data( 'villas' )['items'] ?? array() );
	unset( $GLOBALS['bagus_raw_preset'] );
	$n = 0;
	foreach ( $villas as $i => $v ) {
		$id = wp_insert_post( array( 'post_type' => 'bagus_villa', 'post_status' => 'publish', 'post_title' => $v['name'], 'menu_order' => $i, 'post_content' => (string) ( $v['text'] ?? '' ) ) );
		if ( ! $id || is_wp_error( $id ) ) {
			continue;
		}
		$urls = array();
		foreach ( (array) ( $v['images'] ?? array() ) as $img ) {
			$src = is_array( $img ) ? $img[0] : $img;
			$urls[] = is_numeric( $src ) ? wp_get_attachment_url( (int) $src ) : $src;
		}
		update_post_meta( $id, '_bagus_gallery', implode( "\n", array_filter( $urls ) ) );
		update_post_meta( $id, '_bagus_features', implode( "\n", (array) ( $v['features'] ?? array() ) ) );
		update_post_meta( $id, '_bagus_more', (string) ( $v['url'] ?? '' ) );
		update_post_meta( $id, '_bagus_link', (string) ( $v['book'] ?? '' ) );
		$n++;
	}
	return $n;
}

/** Events from the posters on the Events page and the calendar sections. */
function bagus_seed_events() {
	$found = array();
	$stems = array();
	foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'posts_per_page' => 300 ) ) as $pg ) {
		$c      = (string) $pg->post_content;
		$is_evt = preg_match( '/\bevents?\b|calend[ae]r/i', $pg->post_name . ' ' . $pg->post_title ) && ! preg_match( '/wedding|meeting/i', $pg->post_name );
		if ( ! $is_evt && ! preg_match( '/calend[ae]r\s+of\s+events?/i', $c, $m, PREG_OFFSET_CAPTURE ) ) {
			continue;
		}
		$part = $is_evt ? $c : substr( $c, $m[0][1] );
		// Posters: images in 2-column galleries, plus calendar banners.
		$imgs = array();
		if ( preg_match_all( '#<figure[^>]*class="[^"]*wp-block-gallery[^"]*is-style-grid-2[^"]*"[^>]*>.*?</figure>(?:\s|<!--.*?-->)*</figure>#s', $part, $gs ) ) {
			foreach ( $gs[0] as $g ) {
				preg_match_all( '/<img[^>]*>/i', $g, $t );
				$imgs = array_merge( $imgs, $t[0] );
			}
		}
		preg_match_all( '/<img[^>]*src="[^"]*(?:calendar|calender)[^"]*event[^"]*"[^>]*>/i', $part, $b );
		$imgs = array_merge( $imgs, $b[0] );
		foreach ( $imgs as $tag ) {
			if ( ! preg_match( '/\ssrc="([^"]+)"/', $tag, $u ) ) {
				continue;
			}
			$src  = $u[1];
			$stem = preg_replace( '/(-\d+x\d+|-scaled|-\d)?\.(jpe?g|png|webp)$/i', '', basename( (string) wp_parse_url( $src, PHP_URL_PATH ) ) );
			if ( isset( $stems[ $stem ] ) ) {
				continue; // Same poster on another page.
			}
			$stems[ $stem ] = true;
			preg_match( '/\salt="([^"]*)"/', $tag, $a );
			// Curated poster names first (alt texts can have typos), then the alt text.
			$name = function_exists( 'bagus_event_alt_lookup' ) ? bagus_event_alt_lookup( $src ) : '';
			$name = '' !== $name ? $name : trim( html_entity_decode( $a[1] ?? '' ) );
			if ( '' === $name && preg_match( '/selonding/i', $src ) ) {
				$name = 'Sacred Moon & Selonding';
			}
			$key = strtolower( '' !== $name ? $name : $stem );
			if ( isset( $found[ $key ] ) ) {
				continue;
			}
			$found[ $key ] = array( 'name' => '' !== $name ? $name : ucwords( str_replace( array( '-', '_' ), ' ', $stem ) ), 'src' => $src );
		}
	}
	$n = 0;
	foreach ( array_values( $found ) as $i => $e ) {
		$id = wp_insert_post( array( 'post_type' => 'bagus_event', 'post_status' => 'publish', 'post_title' => $e['name'], 'menu_order' => $i ) );
		if ( ! $id || is_wp_error( $id ) ) {
			continue;
		}
		update_post_meta( $id, '_bagus_image', $e['src'] );
		if ( function_exists( 'bagus_attachment_id_from_url' ) ) {
			$att = bagus_attachment_id_from_url( $e['src'] );
			if ( $att ) {
				set_post_thumbnail( $id, $att );
			}
		}
		if ( function_exists( 'bagus_event_links' ) ) {
			$l = bagus_event_links( $e['name'], $e['src'] );
			update_post_meta( $id, '_bagus_more', (string) $l['more'] );
			$reserve = (string) ( bagus_data( 'contact' )['reserve_url'] ?? '' );
			if ( $l['book'] && $l['book'] !== $reserve ) {
				update_post_meta( $id, '_bagus_link', (string) $l['book'] ); // Promotion link; reservation is the default.
			}
		}
		$n++;
	}
	return $n;
}

/* ------------------------------------------------------------------ Dining */

/** Dining venues as photo rows (gallery + name, hours, text, E-menu / Book Now). */
/** A Dining venue as plain data (from the collection or the original-site preset). */
function bagus_dining_item( $p ) {
	if ( is_array( $p ) ) {
		return array_merge( array( 'title' => '', 'anchor' => '', 'images' => array(), 'note' => '', 'hours' => '', 'html' => '', 'menu' => '', 'book' => '', 'label' => '' ), $p, array( 'html' => $p['html'] ?? implode( '', array_map( fn( $t ) => '<p>' . esc_html( $t ) . '</p>', (array) ( $p['text'] ?? array() ) ) ) ) );
	}
	$imgs = array();
	if ( get_post_thumbnail_id( $p ) ) {
		$imgs[] = get_post_thumbnail_id( $p );
	}
	foreach ( preg_split( '/\r\n|\r|\n/', (string) get_post_meta( $p->ID, '_bagus_gallery', true ) ) as $u ) {
		if ( trim( $u ) ) {
			$imgs[] = trim( $u );
		}
	}
	return array(
		'title'  => get_the_title( $p ),
		'anchor' => (string) get_post_meta( $p->ID, '_bagus_anchor', true ),
		'images' => $imgs,
		'note'   => (string) get_post_meta( $p->ID, '_bagus_note', true ),
		'hours'  => (string) get_post_meta( $p->ID, '_bagus_hours', true ),
		'html'   => function_exists( 'bagus_list_content' ) ? bagus_list_content( $p ) : wpautop( $p->post_content ),
		'menu'   => (string) get_post_meta( $p->ID, '_bagus_menu', true ),
		'book'   => (string) get_post_meta( $p->ID, '_bagus_link', true ),
		'label'  => (string) get_post_meta( $p->ID, '_bagus_link_label', true ),
	);
}

/** Dining venues of the original site (presets/dining/<preset>.php). */
function bagus_dining_preset() {
	$slug = get_theme_mod( 'bagus_preset', function_exists( 'bagus_default_preset' ) ? bagus_default_preset() : '' );
	$file = get_template_directory() . '/presets/dining/' . sanitize_file_name( (string) $slug ) . '.php';
	return is_readable( $file ) ? (array) include $file : array();
}

/** Dining venues as photo rows (gallery + name, hours, text, E-menu / Book Now). */
function bagus_dining_html( $posts ) {
	$out = '<div class="bagus-dining">';
	foreach ( $posts as $p ) {
		$v      = bagus_dining_item( $p );
		$title  = $v['title'];
		$anchor = $v['anchor'] ? $v['anchor'] : sanitize_title( $title );
		$imgs   = array_values( array_filter( (array) $v['images'], fn( $i ) => is_numeric( $i ) || bagus_image_exists( (string) $i ) ) );
		$out .= '<span id="' . esc_attr( $anchor ) . '" class="bagus-anchor"></span>';
		$out .= '<div class="wp-block-columns is-style-photo-row bagus-dining__row">';
		$out .= '<div class="wp-block-column">';
		if ( $imgs ) {
			$out .= '<figure class="wp-block-gallery has-nested-images is-style-swipe">';
			foreach ( $imgs as $img ) {
				$out .= '<figure class="wp-block-image">' . bagus_img( $img, $title, array( 'sizes' => '(min-width: 1024px) 50vw, 100vw' ), 'large' ) . '</figure>';
			}
			$out .= '</figure>';
		}
		$out .= '</div><div class="wp-block-column">';
		$out .= '<h3 class="wp-block-heading">' . esc_html( $title ) . '</h3>';
		if ( $v['note'] ) {
			$out .= '<p class="bagus-dining__note">' . esc_html( $v['note'] ) . '</p>';
		}
		if ( $v['hours'] ) {
			$out .= '<p class="bagus-dining__hours">' . bagus_icon( 'clock' ) . '<span>' . esc_html__( 'Hours:', 'bagus' ) . ' ' . esc_html( $v['hours'] ) . '</span></p>';
		}
		$out .= $v['html'];
		if ( $v['menu'] || $v['book'] ) {
			$out .= '<div class="wp-block-buttons">';
			if ( $v['menu'] ) {
				$out .= '<div class="wp-block-button is-download"><a class="wp-block-button__link wp-element-button"' . bagus_link_attrs( $v['menu'] ) . '>' . esc_html__( 'Download E-menu', 'bagus' ) . '</a></div>';
			}
			if ( $v['book'] ) {
				$out .= '<div class="wp-block-button"><a class="wp-block-button__link wp-element-button"' . bagus_link_attrs( $v['book'] ) . '>' . esc_html( $v['label'] ? $v['label'] : __( 'Book Now', 'bagus' ) ) . '</a></div>';
			}
			$out .= '</div>';
		}
		$out .= '</div></div>';
	}
	return $out . '</div>';
}

function bagus_dining_posts() {
	return get_posts( array( 'post_type' => 'bagus_dining', 'post_status' => 'publish', 'posts_per_page' => 50, 'no_found_rows' => true, 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ) ) );
}

/** [bagus_dining] */
add_shortcode( 'bagus_dining', fn() => bagus_dining_html( bagus_dining_posts() ) );

/** Offset just past the <div …> element that starts at $pos (balanced div tags). */
function bagus_html_div_end( $html, $pos ) {
	$depth = 0;
	$len   = strlen( $html );
	$i     = $pos;
	while ( $i < $len && preg_match( '#<(/?)div\b[^>]*>#i', $html, $m, PREG_OFFSET_CAPTURE, $i ) ) {
		$depth += '' === $m[1][0] ? 1 : -1;
		$i      = $m[0][1] + strlen( $m[0][0] );
		if ( 0 === $depth ) {
			return $i;
		}
	}
	return -1;
}

/**
 * The Dining page shows the collection in place of its venue rows (the run of
 * photo rows with a gallery and a title), keeping the intro and anything after.
 */
add_filter(
	'the_content',
	function ( $html ) {
		if ( is_admin() || ! is_page() || false !== strpos( $html, 'bagus-dining' ) ) {
			return $html;
		}
		$p = get_queried_object();
		if ( ! preg_match( '/dining|restaurant|culinary/i', ( $p->post_name ?? '' ) . ' ' . ( $p->post_title ?? '' ) ) ) {
			return $html;
		}
		$posts = bagus_dining_posts();
		if ( ! $posts ) {
			// Venues lost in the page conversion: show the original site's list.
			$preset = bagus_dining_preset();
			if ( ! $preset || preg_match( '#is-style-photo-row#', $html ) || 0 !== strpos( (string) ( $p->post_name ?? '' ), 'dining' ) ) {
				return $html;
			}
			$at = strpos( $html, '<figure class="wp-block-gallery' );
			return false === $at ? $html . bagus_dining_html( $preset ) : substr( $html, 0, $at ) . bagus_dining_html( $preset ) . substr( $html, $at );
		}
		$start = -1;
		$end   = -1;
		$off   = 0;
		while ( preg_match( '#(?:<span[^>]*class="bagus-anchor"[^>]*></span>(?:\s|<!--.*?-->)*)?<div class="wp-block-columns[^"]*is-style-photo-row[^"]*"#s', $html, $m, PREG_OFFSET_CAPTURE, $off ) ) {
			$at   = $m[0][1];
			$dpos = strpos( $html, '<div', $at );
			$stop = bagus_html_div_end( $html, $dpos );
			if ( $stop < 0 ) {
				break;
			}
			$row = substr( $html, $dpos, $stop - $dpos );
			$is_venue = false !== strpos( $row, 'wp-block-gallery' ) && preg_match( '#<h[2-4]#', $row );
			if ( $is_venue && ( $start < 0 || '' === trim( preg_replace( '#<!--.*?-->#s', '', substr( $html, $end, $at - $end ) ) ) ) ) {
				$start = $start < 0 ? $at : $start;
				$end   = $stop;
			} elseif ( $start >= 0 ) {
				break;
			}
			$off = $stop;
		}
		if ( $start < 0 ) {
			return $html;
		}
		return substr( $html, 0, $start ) . bagus_dining_html( $posts ) . substr( $html, $end );
	},
	12
);

/** Dining venues from the Dining page rows. */
function bagus_seed_dining() {
	$n = 0;
	foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'posts_per_page' => 300 ) ) as $pg ) {
		if ( ! preg_match( '/dining|restaurant|culinary/i', $pg->post_name . ' ' . $pg->post_title ) ) {
			continue;
		}
		$c = (string) $pg->post_content;
		if ( ! preg_match_all( '#(?:<span id="([^"]+)" class="bagus-anchor"></span>(?:\s|<!--[^>]*-->)*)?<!-- wp:columns \{"className":"is-style-photo-row"\} -->(.*?)<!-- /wp:columns -->#s', $c, $rows, PREG_SET_ORDER ) ) {
			continue;
		}
		foreach ( $rows as $i => $r ) {
			$row = $r[2];
			if ( false === strpos( $row, 'wp-block-gallery' ) || ! preg_match( '#<h[2-4][^>]*>(.*?)</h[2-4]>#s', $row, $h ) ) {
				continue;
			}
			$title = trim( html_entity_decode( wp_strip_all_tags( $h[1] ) ) );
			$title = mb_strtoupper( $title ) === $title ? mb_convert_case( mb_strtolower( $title ), MB_CASE_TITLE, 'UTF-8' ) : $title;
			preg_match_all( '#<img[^>]*src="([^"]+)"#', $row, $im );
			preg_match_all( '#<p[^>]*>(.*?)</p>#s', $row, $ps );
			$hours = '';
			$note  = '';
			$text  = array();
			foreach ( $ps[1] as $ptxt ) {
				$t = trim( html_entity_decode( wp_strip_all_tags( $ptxt ) ) );
				if ( '' === $t ) {
					continue;
				}
				if ( ! $hours && preg_match( '/^hours?\s*:\s*(.+)$/i', $t, $hm ) ) {
					$hours = trim( $hm[1] );
				} elseif ( ! $note && preg_match( '/^(available|only for|exclusively)\b/i', $t ) && strlen( $t ) < 160 ) {
					$note = $t;
				} else {
					$text[] = '<!-- wp:paragraph --><p>' . wp_kses_post( trim( $ptxt ) ) . '</p><!-- /wp:paragraph -->';
				}
			}
			$menu  = '';
			$book  = '';
			$label = '';
			if ( preg_match_all( '#<a[^>]*href="([^"]+)"[^>]*>(.*?)</a>#s', $row, $as, PREG_SET_ORDER ) ) {
				foreach ( $as as $a ) {
					$l = trim( wp_strip_all_tags( $a[2] ) );
					if ( preg_match( '/menu|download|pdf/i', $l . ' ' . $a[1] ) ) {
						$menu = html_entity_decode( $a[1] );
					} elseif ( ! $book ) {
						$book  = html_entity_decode( $a[1] );
						$label = preg_match( '/^book now$/i', $l ) ? '' : $l;
					}
				}
			}
			$id = wp_insert_post( array( 'post_type' => 'bagus_dining', 'post_status' => 'publish', 'post_title' => $title, 'menu_order' => $i, 'post_content' => implode( "\n", $text ) ) );
			if ( ! $id || is_wp_error( $id ) ) {
				continue;
			}
			update_post_meta( $id, '_bagus_gallery', implode( "\n", array_unique( array_map( 'html_entity_decode', $im[1] ) ) ) );
			update_post_meta( $id, '_bagus_hours', $hours );
			update_post_meta( $id, '_bagus_note', $note );
			update_post_meta( $id, '_bagus_menu', $menu );
			update_post_meta( $id, '_bagus_link', $book );
			update_post_meta( $id, '_bagus_link_label', $label );
			update_post_meta( $id, '_bagus_anchor', (string) ( $r[1] ?? '' ) );
			$n++;
		}
		break; // One Dining page.
	}
	if ( ! $n ) { // The page lost its venue rows: use the original site's list.
		foreach ( bagus_dining_preset() as $i => $v ) {
			$id = wp_insert_post( array( 'post_type' => 'bagus_dining', 'post_status' => 'publish', 'post_title' => $v['title'], 'menu_order' => $i, 'post_content' => implode( "\n\n", (array) ( $v['text'] ?? array() ) ) ) );
			if ( ! $id || is_wp_error( $id ) ) {
				continue;
			}
			update_post_meta( $id, '_bagus_gallery', implode( "\n", (array) ( $v['images'] ?? array() ) ) );
			update_post_meta( $id, '_bagus_hours', (string) ( $v['hours'] ?? '' ) );
			update_post_meta( $id, '_bagus_menu', (string) ( $v['menu'] ?? '' ) );
			$n++;
		}
	}
	return $n;
}

/* ------------------------------------------------------------ Media & Blog */

/** Category that holds Media & Blog posts. */
function bagus_media_category() {
	$t = get_term_by( 'slug', 'media-blog', 'category' );
	return $t ? (int) $t->term_id : 0;
}

/** The Media & Blog / News page (not "Press release" downloads). */
function bagus_is_media_page( $p ) {
	$t = strtolower( ( $p->post_name ?? '' ) . ' ' . ( $p->post_title ?? '' ) );
	return (bool) preg_match( '/media|blog|news|\bpress\b/', $t ) && ! preg_match( '/download|factsheet|brochure|release/', $t );
}

/** Media & Blog posts, newest first. */
function bagus_media_posts( $limit = 60 ) {
	$cat = bagus_media_category();
	if ( ! $cat ) {
		return array();
	}
	return get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => $limit, 'cat' => $cat, 'no_found_rows' => true ) );
}

/** Post cards: photo, date, title, short text, Read more (+ the feature’s own link). */
function bagus_media_html( $posts ) {
	if ( ! $posts ) {
		return '';
	}
	$out = '<div class="card-grid bagus-media">';
	foreach ( $posts as $p ) {
		$src  = get_post_thumbnail_id( $p ) ?: (string) get_post_meta( $p->ID, '_bagus_image', true );
		$ext  = (string) get_post_meta( $p->ID, '_bagus_link', true );
		$text = html_entity_decode( has_excerpt( $p ) ? $p->post_excerpt : wp_trim_words( wp_strip_all_tags( $p->post_content ), 28, '…' ), ENT_QUOTES, 'UTF-8' );
		$out .= '<article class="card post-card">';
		$out .= '<div class="card__media">' . ( $src ? bagus_img( $src, get_the_title( $p ), array( 'sizes' => '(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw' ), 'large' ) : '<span class="card__placeholder" aria-hidden="true">' . bagus_icon( 'leaf' ) . '</span>' ) . '</div>';
		$out .= '<div class="card__body"><p class="card__meta"><time datetime="' . esc_attr( get_the_date( 'c', $p ) ) . '">' . esc_html( get_the_date( '', $p ) ) . '</time></p>';
		$out .= '<h3 class="card__title"><a class="stretched" href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></h3>';
		$out .= '<p class="card__excerpt">' . esc_html( $text ) . '</p>';
		$out .= '<span class="card__more" aria-hidden="true">' . esc_html__( 'Read more', 'bagus' ) . bagus_icon( 'arrow-right' ) . '</span>';
		if ( $ext ) {
			$out .= '<a class="card__ext"' . bagus_link_attrs( $ext ) . '>' . esc_html__( 'View feature', 'bagus' ) . bagus_icon( 'arrow-right' ) . '</a>';
		}
		$out .= '</div></article>';
	}
	return $out . '</div>';
}

/** [bagus_media limit="60"] */
add_shortcode( 'bagus_media', fn( $a ) => bagus_media_html( bagus_media_posts( (int) ( shortcode_atts( array( 'limit' => 60 ), $a )['limit'] ) ) ) );

/** A Media & Blog post ends with a button to the feature it is about. */
add_filter(
	'the_content',
	function ( $html ) {
		if ( ! is_singular( 'post' ) || ! in_the_loop() ) {
			return $html;
		}
		$ext = (string) get_post_meta( get_the_ID(), '_bagus_link', true );
		return $ext && false === strpos( $html, esc_url( $ext ) ) ? $html . '<div class="wp-block-buttons"><div class="wp-block-button"><a class="wp-block-button__link wp-element-button"' . bagus_link_attrs( $ext ) . '>' . esc_html__( 'Read the full feature', 'bagus' ) . '</a></div></div>' : $html;
	},
	20
);

/** News rows on the Media & Blog page: photo rows / media-text with a heading and a button. */
function bagus_media_rows( $html ) {
	$rows = array();
	$off  = 0;
	while ( preg_match( '#<div class="wp-block-(?:media-text|columns)[^"]*"#', $html, $m, PREG_OFFSET_CAPTURE, $off ) ) {
		$at   = $m[0][1];
		$stop = bagus_html_div_end( $html, $at );
		if ( $stop < 0 ) {
			break;
		}
		$row = substr( $html, $at, $stop - $at );
		if ( preg_match( '#<h[2-4]#', $row ) && false !== strpos( $row, '<img' ) ) {
			$rows[] = array( $at, $stop, $row );
		}
		$off = $stop;
	}
	return $rows;
}

/** The Media & Blog page lists the posts in place of its news rows. */
add_filter(
	'the_content',
	function ( $html ) {
		if ( is_admin() || ! is_page() || false !== strpos( $html, 'bagus-media' ) ) {
			return $html;
		}
		if ( ! bagus_is_media_page( get_queried_object() ) ) {
			return $html;
		}
		$posts = bagus_media_posts();
		$rows  = $posts ? bagus_media_rows( $html ) : array();
		if ( ! $rows ) {
			return $html;
		}
		$first = $rows[0][0];
		$last  = end( $rows )[1];
		return substr( $html, 0, $first ) . bagus_media_html( $posts ) . substr( $html, $last );
	},
	12
);

/** Posts from the Media & Blog page rows. */
function bagus_seed_media() {
	$cat = bagus_media_category();
	if ( ! $cat ) {
		$t   = wp_insert_term( 'Media & Blog', 'category', array( 'slug' => 'media-blog' ) );
		$cat = is_wp_error( $t ) ? 0 : (int) $t['term_id'];
	}
	$n = 0;
	foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'posts_per_page' => 300 ) ) as $pg ) {
		if ( ! bagus_is_media_page( $pg ) ) {
			continue;
		}
		$rows = bagus_media_rows( do_blocks( (string) $pg->post_content ) );
		$base = time();
		foreach ( $rows as $i => $r ) {
			$row = $r[2];
			if ( ! preg_match( '#<h[2-4][^>]*>(.*?)</h[2-4]>#s', $row, $h ) ) {
				continue;
			}
			$title = trim( preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( $h[1] ) ) ) );
			$title = mb_strtoupper( $title ) === $title ? mb_convert_case( mb_strtolower( $title ), MB_CASE_TITLE, 'UTF-8' ) : $title;
			if ( get_posts( array( 'post_type' => 'post', 'title' => $title, 'post_status' => 'any', 'fields' => 'ids', 'posts_per_page' => 1 ) ) ) {
				continue; // Already there.
			}
			preg_match( '#<img[^>]*src="([^"]+)"#', $row, $im );
			preg_match_all( '#<p[^>]*>(.*?)</p>#s', $row, $ps );
			preg_match( '#<a[^>]*class="[^"]*wp-block-button__link[^"]*"[^>]*href="([^"]+)"#', $row, $btn );
			if ( ! $btn ) {
				preg_match( '#<a[^>]*href="([^"]+)"[^>]*class="[^"]*wp-block-button__link#', $row, $btn );
			}
			$content = '';
			foreach ( $ps[1] as $ptxt ) {
				if ( '' !== trim( wp_strip_all_tags( $ptxt ) ) ) {
					$content .= "<!-- wp:paragraph -->\n<p>" . wp_kses_post( trim( $ptxt ) ) . "</p>\n<!-- /wp:paragraph -->\n\n";
				}
			}
			$img  = $im ? html_entity_decode( $im[1] ) : '';
			// Date: the picture's upload month (newest rows first on the page).
			$date = preg_match( '#/(20\d\d)/(\d\d)/#', $img, $dm ) ? sprintf( '%s-%s-01 10:%02d:00', $dm[1], $dm[2], max( 0, 59 - $i ) ) : wp_date( 'Y-m-d H:i:s', $base - $i * DAY_IN_SECONDS );
			$id   = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => $title, 'post_content' => $content, 'post_date' => $date, 'post_category' => $cat ? array( $cat ) : array() ) );
			if ( ! $id || is_wp_error( $id ) ) {
				continue;
			}
			if ( $img ) {
				update_post_meta( $id, '_bagus_image', $img );
				if ( function_exists( 'bagus_attachment_id_from_url' ) && ( $att = bagus_attachment_id_from_url( $img ) ) ) {
					set_post_thumbnail( $id, $att );
				}
			}
			if ( $btn ) {
				update_post_meta( $id, '_bagus_link', html_entity_decode( $btn[1] ) );
			}
			$n++;
		}
		break;
	}
	return $n;
}

/* Media & Blog: the button lives on the Posts screen. */
add_action(
	'admin_notices',
	function () {
		$s = get_current_screen();
		if ( ! $s || 'edit-post' !== $s->id ) {
			return;
		}
		echo '<div class="notice notice-info"><p>' . esc_html__( 'Posts in the “Media & Blog” category are listed on the Media & Blog page (newest first). “Feature link” sends readers to the article about you.', 'bagus' );
		if ( ! bagus_media_posts( 1 ) ) {
			echo ' <a class="button button-primary" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bagus_seed&type=post' ), 'bagus_seed' ) ) . '">' . esc_html__( 'Create from the Media & Blog page', 'bagus' ) . '</a>';
		}
		if ( isset( $_GET['bagus_seeded'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo ' <strong>' . esc_html( sprintf( /* translators: %d: number */ __( '%d posts created.', 'bagus' ), absint( $_GET['bagus_seeded'] ) ) ) . '</strong>'; // phpcs:ignore WordPress.Security.NonceVerification
		}
		echo '</p></div>';
	}
);

/* Feature link + photo URL on posts. */
add_action(
	'add_meta_boxes_post',
	function () {
		add_meta_box(
			'bagus-feature',
			__( 'Feature link', 'bagus' ),
			function ( $post ) {
				wp_nonce_field( 'bagus_feature', 'bagus_feature_nonce' );
				echo '<p><label for="_bagus_link">' . esc_html__( 'Article / feature URL (optional)', 'bagus' ) . '</label><input type="url" class="widefat" id="_bagus_link" name="_bagus_link" value="' . esc_attr( get_post_meta( $post->ID, '_bagus_link', true ) ) . '"></p>';
				echo '<p><label for="_bagus_image">' . esc_html__( 'Photo URL (when no featured image)', 'bagus' ) . '</label><input type="url" class="widefat" id="_bagus_image" name="_bagus_image" value="' . esc_attr( get_post_meta( $post->ID, '_bagus_image', true ) ) . '"></p>';
			},
			'post',
			'side'
		);
	}
);
add_action(
	'save_post_post',
	function ( $id ) {
		if ( ! isset( $_POST['bagus_feature_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['bagus_feature_nonce'] ), 'bagus_feature' ) || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		update_post_meta( $id, '_bagus_link', esc_url_raw( wp_unslash( $_POST['_bagus_link'] ?? '' ) ) );
		update_post_meta( $id, '_bagus_image', esc_url_raw( wp_unslash( $_POST['_bagus_image'] ?? '' ) ) );
	}
);

/* ------------------------------------------------------------------ Popup promos */

/** Published promos that are within their dates, as welcome-popup slides. */
function bagus_promo_items( $reserve = '' ) {
	$today = wp_date( 'Y-m-d' );
	$items = array();
	foreach ( get_posts( array( 'post_type' => 'bagus_promo', 'post_status' => 'publish', 'posts_per_page' => 20, 'orderby' => array( 'menu_order' => 'ASC', 'date' => 'DESC' ), 'no_found_rows' => true, 'suppress_filters' => false ) ) as $p ) {
		$from  = (string) get_post_meta( $p->ID, '_bagus_start', true );
		$until = (string) get_post_meta( $p->ID, '_bagus_end', true );
		if ( ( $from && $from > $today ) || ( $until && $until < $today ) ) {
			continue;
		}
		$img = get_post_thumbnail_id( $p ) ?: (string) get_post_meta( $p->ID, '_bagus_image', true );
		if ( ! $img ) {
			continue;
		}
		$items[] = array(
			'image' => $img,
			'url'   => (string) get_post_meta( $p->ID, '_bagus_link', true ) ?: $reserve,
			'label' => (string) get_post_meta( $p->ID, '_bagus_link_label', true ) ?: __( 'BOOK NOW', 'bagus' ),
			'alt'   => get_the_title( $p ),
		);
	}
	return $items;
}

add_filter(
	'bagus_data',
	function ( $data ) {
		if ( ! empty( $GLOBALS['bagus_raw_preset'] ) || ! post_type_exists( 'bagus_promo' ) ) {
			return $data;
		}
		$items = bagus_promo_items( (string) ( $data['contact']['reserve_url'] ?? '' ) );
		if ( $items ) {
			$data['welcome']           = (array) ( $data['welcome'] ?? array() );
			$data['welcome']['promos'] = $items;
		}
		return $data;
	},
	15
);

/** Promos from the current welcome popup. */
function bagus_seed_promos() {
	$GLOBALS['bagus_raw_preset'] = true;
	$promos                      = (array) ( bagus_data( 'welcome' )['promos'] ?? array() );
	unset( $GLOBALS['bagus_raw_preset'] );
	$n = 0;
	foreach ( $promos as $i => $pr ) {
		$src  = is_numeric( $pr['image'] ) ? wp_get_attachment_url( (int) $pr['image'] ) : (string) $pr['image'];
		$name = ucwords( str_replace( array( '-', '_' ), ' ', preg_replace( '/(\.jpe?g|\.png|\.webp)+(-scaled)?(\.\w+)?$/i', '', basename( (string) wp_parse_url( $src, PHP_URL_PATH ) ) ) ) );
		$id   = wp_insert_post( array( 'post_type' => 'bagus_promo', 'post_status' => 'publish', 'post_title' => $name ? $name : sprintf( 'Promo %d', $i + 1 ), 'menu_order' => $i ) );
		if ( ! $id || is_wp_error( $id ) ) {
			continue;
		}
		update_post_meta( $id, '_bagus_image', $src );
		update_post_meta( $id, '_bagus_link', (string) ( $pr['url'] ?? '' ) );
		update_post_meta( $id, '_bagus_link_label', (string) ( $pr['label'] ?? '' ) );
		$att = function_exists( 'bagus_attachment_id_from_url' ) ? (int) bagus_attachment_id_from_url( $src ) : 0;
		if ( $att ) {
			set_post_thumbnail( $id, $att );
		}
		$n++;
	}
	return $n;
}
