<?php
/**
 * Event posters (Calendar of Events): each poster gets "Read more" and
 * "Book now" when a related page or offer exists on the site.
 *
 * The event is recognised from the image's alt text and file name
 * ("Nyepi", "…-selonding-event-…"). Read more → the related page;
 * Book now → the related offer's booking link, else the site's reserve link.
 *
 * @package Bagus
 */

defined( 'ABSPATH' ) || exit;

/** Is this a calendar-of-events page? */
function bagus_is_events_page() {
	if ( ! is_page() ) {
		return false;
	}
	$p = get_queried_object();
	$t = strtolower( ( $p->post_name ?? '' ) . ' ' . ( $p->post_title ?? '' ) );
	return (bool) apply_filters( 'bagus_is_events_page', preg_match( '/\bevents?\b|calend[ae]r/', $t ) && ! preg_match( '/wedding|meeting/', $t ) );
}

/** Words that name an event (generic words removed). */
function bagus_event_words( $text ) {
	$text = strtolower( remove_accents( html_entity_decode( (string) $text ) ) );
	$stop = array( 'event', 'events', 'bali', 'ubud', 'gianyar', 'bagus', 'jati', 'resort', 'retreat', 'package', 'promotion', 'promo', 'scaled', 'the', 'and', 'with', 'for', 'calendar', 'festival', 'festifal', 'night', 'special', 'offer', 'jpg', 'jpeg', 'png', 'webp' );
	$out  = array();
	foreach ( preg_split( '/[^a-z]+/', $text ) as $w ) {
		if ( strlen( $w ) >= 4 && ! in_array( $w, $stop, true ) && ! preg_match( '/^\d/', $w ) ) {
			$out[] = $w;
		}
	}
	return array_values( array_unique( $out ) );
}

/**
 * Outside link for well-known Bali events that have no page on this site.
 * Extend with the bagus_event_external_links filter (regex => URL).
 */
function bagus_event_external( $text ) {
	$links = apply_filters(
		'bagus_event_external_links',
		array(
			'/selonding|sacred\s*(full)?\s*moon|purnama/i' => 'https://bagusjati.com/sacred-fullmoon-selonding/',
			'/writer|reader|ubud\s*fest/i' => 'https://ubudwritersfestival.com/',
			'/galungan|kuningan/i'         => 'https://bali.com/bali/travel-guide/culture/galungan/',
			'/nyepi|ogoh/i'                => 'https://bali.com/bali/travel-guide/culture/nyepi-balinese-new-year/',
			'/vegan/i'                     => 'https://bali.com/events-bali/',
			'/festival|festifal|ceremony|parade|celebration/i' => 'https://bali.com/events-bali/',
		)
	);
	foreach ( $links as $re => $url ) {
		if ( preg_match( $re, (string) $text ) ) {
			return $url;
		}
	}
	return '';
}

/**
 * Related page / offer for an event poster.
 *
 * @param string $alt Alt text.
 * @param string $src Image URL.
 * @return array{more:string,book:string}
 */
function bagus_event_links( $alt, $src ) {
	$words = bagus_event_words( $alt . ' ' . preg_replace( '/-\d+x\d+|-scaled/', '', basename( (string) wp_parse_url( $src, PHP_URL_PATH ) ) ) );
	if ( ! $words && '' === trim( (string) $alt ) ) {
		return array( 'more' => '', 'book' => '' );
	}
	$key    = 'bagus_evt2_' . md5( implode( ',', $words ) . '|' . $alt ) . '_' . (int) get_option( 'bagus_more_ver', 0 );
	$cached = get_transient( $key );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$self  = get_queried_object_id();
	$score = function ( $title ) use ( $words ) {
		$tw = bagus_event_words( $title );
		return count( array_intersect( $words, $tw ) );
	};
	$more = '';
	$best = 0;
	foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'posts_per_page' => 300, 'exclude' => array( $self ) ) ) as $pg ) {
		$s = $score( get_the_title( $pg ) . ' ' . $pg->post_name );
		if ( $s > $best ) {
			$best = $s;
			$more = get_permalink( $pg );
		}
	}
	$book  = '';
	$ofbst = 0;
	if ( post_type_exists( 'bagus_offer' ) ) {
		foreach ( get_posts( array( 'post_type' => 'bagus_offer', 'post_status' => 'publish', 'posts_per_page' => 100 ) ) as $o ) {
			$s = $score( get_the_title( $o ) );
			if ( $s > $ofbst ) {
				$ofbst = $s;
				$book  = (string) get_post_meta( $o->ID, '_bagus_link', true );
				if ( ! $more ) {
					$more = function_exists( 'bagus_list_more_link' ) ? bagus_list_more_link( $o ) : '';
				}
			}
		}
	}
	// No page on this site: the event's own website or a Bali guide.
	if ( ! $more ) {
		$more = bagus_event_external( $alt . ' ' . basename( (string) wp_parse_url( $src, PHP_URL_PATH ) ) );
	}
	if ( ! $book && $more ) {
		$book = (string) ( bagus_data( 'contact' )['reserve_url'] ?? '' );
	}
	$out = array( 'more' => $more, 'book' => $book );
	set_transient( $key, $out, DAY_IN_SECONDS );
	return $out;
}

/** Buttons under one poster. */
function bagus_event_actions_html( $alt, $src ) {
	$l = bagus_event_links( $alt, $src );
	if ( ! $l['more'] && ! $l['book'] ) {
		return '';
	}
	$name = trim( wp_strip_all_tags( (string) $alt ) );
	$html = '<div class="event-actions">';
	if ( $l['more'] ) {
		$html .= '<a class="btn btn--outline btn--sm"' . bagus_link_attrs( $l['more'] ) . '' . ( $name ? ' aria-label="' . esc_attr( __( 'Read more', 'bagus' ) . ': ' . $name ) . '"' : '' ) . '><span>' . esc_html__( 'Read more', 'bagus' ) . '</span></a>';
	}
	if ( $l['book'] ) {
		$html .= '<a class="btn btn--primary btn--sm"' . bagus_link_attrs( $l['book'] ) . ( $name ? ' aria-label="' . esc_attr( __( 'Book now', 'bagus' ) . ': ' . $name ) . '"' : '' ) . '><span>' . esc_html__( 'Book now', 'bagus' ) . '</span></a>';
	}
	return $html . '</div>';
}

add_filter(
	'render_block',
	function ( $html, $block ) {
		if ( is_admin() || ! in_array( $block['blockName'] ?? '', array( 'core/gallery', 'core/image' ), true ) || ! bagus_is_events_page() ) {
			return $html;
		}
		// Each image figure: append its buttons inside the figure, after the picture.
		return preg_replace_callback(
			'#<figure class="wp-block-image[^"]*"[^>]*>(?:(?!</figure>).)*?<img[^>]*>(?:(?!</figure>).)*?</figure>#s',
			function ( $m ) {
				if ( false !== strpos( $m[0], 'event-actions' ) ) {
					return $m[0];
				}
				preg_match( '/<img[^>]*\salt="([^"]*)"/', $m[0], $alt );
				preg_match( '/<img[^>]*\ssrc="([^"]+)"/', $m[0], $src );
				$name    = html_entity_decode( $alt[1] ?? '' );
				$name    = '' !== trim( $name ) ? $name : bagus_event_alt_lookup( $src[1] ?? '' );
				$actions = bagus_event_actions_html( $name, $src[1] ?? '' );
				if ( ! $actions ) {
					return $m[0];
				}
				return preg_replace( '#</figure>$#', $actions . '</figure>', str_replace( 'class="wp-block-image', 'class="has-event-actions wp-block-image', $m[0] ), 1 );
			},
			$html
		);
	},
	20,
	2
);

/**
 * Name of a poster without alt text: the same picture on the site's Events page usually has one.
 */
function bagus_event_alt_lookup( $src ) {
	// Posters named by hand (their pictures have no alt text), per site preset: path tail => event.
	$named = apply_filters(
		'bagus_event_poster_names',
		array(
			'bagusagropelaga'    => array( 'bap1' => 'Nyepi', 'bap2' => 'Galungan & Kuningan', 'bj1' => 'Nyepi', 'bj2' => 'Galungan & Kuningan', 'bj3' => 'Bali Vegan Festival', 'bj4' => 'Ubud Writers & Readers Festival' ),
			'bagusjati'          => array( 'bj1' => 'Nyepi', 'bj2' => 'Galungan & Kuningan', 'bj3' => 'Bali Vegan Festival', 'bj4' => 'Ubud Writers & Readers Festival' ),
			'puribaguscandidasa' => array( 'pbc1' => 'Nyepi', 'pbc2' => 'Galungan & Kuningan', 'pbc3' => 'Seraya Culture Festival', 'pbc4' => 'Taman Sukasada Ujung Festival', '2026/05/3' => 'Tenganan Pegringsingan Culture Festival', '2026/05/4' => 'Karangasem Festival', '2026/05/5' => 'Gebug Seraya Festival', '2026/05/6' => 'Tulamben Ocean Harmony Festival' ),
			'puribaguslovina'    => array( 'pbl1' => 'Nyepi', 'pbl2' => 'Galungan & Kuningan', 'pbl3' => 'Pemuteran Bay Festival' ),
			'puribagusmanggis'   => array( '2026/05/1' => 'Nyepi', '2026/05/2' => 'Galungan & Kuningan', '2026/05/3' => 'Tenganan Pegringsingan Culture Festival', '2026/05/4' => 'Karangasem Festival', '2026/05/5' => 'Gebug Seraya Festival', '2026/05/6' => 'Tulamben Ocean Harmony Festival' ),
		)
	);
	$slug = get_theme_mod( 'bagus_preset', function_exists( 'bagus_default_preset' ) ? bagus_default_preset() : '' );
	$path = preg_replace( '/(-\d+x\d+|-scaled|-\d)?\.(jpe?g|png|webp)$/i', '', (string) wp_parse_url( $src, PHP_URL_PATH ) );
	foreach ( (array) ( $named[ $slug ] ?? array() ) as $tail => $name ) {
		if ( preg_match( '#(^|/)' . preg_quote( $tail, '#' ) . '$#', $path ) ) {
			return $name;
		}
	}
	$stem = preg_replace( '/(-\d+x\d+|-scaled|-\d)?\.(jpe?g|png|webp)$/i', '', basename( (string) wp_parse_url( $src, PHP_URL_PATH ) ) );
	if ( '' === $stem ) {
		return '';
	}
	static $map = null;
	if ( null === $map ) {
		$map = array();
		foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'posts_per_page' => 40, 's' => 'event' ) ) as $pg ) {
			if ( ! preg_match( '/\bevents?\b|calend[ae]r/i', $pg->post_name . ' ' . $pg->post_title ) || preg_match( '/wedding|meeting/i', $pg->post_name ) ) {
				continue;
			}
			if ( preg_match_all( '/<img[^>]*>/i', (string) $pg->post_content, $imgs ) ) {
				foreach ( $imgs[0] as $tag ) {
					if ( preg_match( '/\ssrc="([^"]+)"/', $tag, $u ) && preg_match( '/\salt="([^"]+)"/', $tag, $a ) ) {
						$k = preg_replace( '/(-\d+x\d+|-scaled|-\d)?\.(jpe?g|png|webp)$/i', '', basename( (string) wp_parse_url( $u[1], PHP_URL_PATH ) ) );
						$map[ $k ] = html_entity_decode( $a[1] );
					}
				}
			}
		}
	}
	return $map[ $stem ] ?? '';
}

/**
 * Calendar of Events on other pages (a tab on The Resort, Destinations …):
 * after the words "Calendar of Event(s)", poster galleries (2-column grid) and
 * calendar/event banners get the same Read more + Book now buttons.
 */
add_filter(
	'the_content',
	function ( $html ) {
		if ( is_admin() || bagus_is_events_page() || ! preg_match( '/calend[ae]r\s+of\s+events?/i', $html, $m, PREG_OFFSET_CAPTURE ) ) {
			return $html;
		}
		$at   = $m[0][1];
		$head = substr( $html, 0, $at );
		$tail = substr( $html, $at );
		$add  = function ( $fig ) {
			if ( false !== strpos( $fig, 'event-actions' ) ) {
				return $fig;
			}
			preg_match( '/<img[^>]*\salt="([^"]*)"/', $fig, $alt );
			preg_match( '/<img[^>]*\ssrc="([^"]+)"/', $fig, $src );
			$name    = html_entity_decode( $alt[1] ?? '' );
			$name    = '' !== trim( $name ) ? $name : bagus_event_alt_lookup( $src[1] ?? '' );
			$actions = bagus_event_actions_html( $name, $src[1] ?? '' );
			return $actions ? preg_replace( '#</figure>$#', $actions . '</figure>', str_replace( 'class="wp-block-image', 'class="has-event-actions wp-block-image', $fig ), 1 ) : $fig;
		};
		$fig = '#<figure class="wp-block-image[^"]*"[^>]*>(?:(?!</figure>).)*?<img[^>]*>(?:(?!</figure>).)*?</figure>#s';
		// Posters inside 2-column galleries.
		$tail = preg_replace_callback(
			'#<figure[^>]*class="[^"]*wp-block-gallery[^"]*is-style-grid-2[^"]*"[^>]*>.*?</figure>(?:\s|<!--.*?-->)*</figure>#s',
			function ( $g ) use ( $fig, $add ) {
				return preg_replace_callback( $fig, fn( $f ) => $add( $f[0] ), $g[0] );
			},
			$tail
		);
		// Single calendar / event banners.
		$tail = preg_replace_callback(
			$fig,
			fn( $f ) => preg_match( '/<img[^>]*src="[^"]*(calendar|calender|event)[^"]*"/i', $f[0] ) ? $add( $f[0] ) : $f[0],
			$tail
		);
		// A lone "Read more" button right after the posters (each poster has its own): removed, as on the other sites.
		$tail = preg_replace_callback(
			'#(event-actions.*?)(<div class="wp-block-buttons[^"]*"[^>]*>\s*<div class="wp-block-button[^"]*"[^>]*>\s*<a[^>]*>\s*(?:read\s*more|selengkapnya)\s*(?:&rarr;|→)?\s*</a>\s*</div>\s*</div>)#is',
			static fn( $m ) => preg_match( '#<(?:p|h[1-6]|img|ul|ol|table)\b#i', substr( $m[1], strrpos( $m[1], 'event-actions' ) ) ) ? $m[0] : $m[1],
			$tail
		);
		return $head . $tail;
	},
	14
);

/*
 * Posters copied from a sister resort are swapped for this resort's own (preset
 * `poster_swap`: file name => this site's poster, or '' to hide it). Runs before
 * the Read more / Book now buttons are added.
 */
add_filter(
	'the_content',
	function ( $html ) {
		$swap = (array) bagus_data( 'poster_swap' );
		if ( is_admin() || ! $swap || false === stripos( $html, '<img' ) ) {
			return $html;
		}
		$html = preg_replace_callback(
			'#<figure class="wp-block-image[^"]*"[^>]*>(?:(?!</figure>).)*?<img[^>]*>(?:(?!</figure>).)*?</figure>#s',
			static function ( $m ) use ( $swap ) {
				if ( ! preg_match( '/<img[^>]*\ssrc="([^"]+)"/', $m[0], $src ) ) {
					return $m[0];
				}
				$stem = preg_replace( '/(-\d+x\d+|-scaled|-\d)*\.(jpe?g|png|webp)$/i', '', basename( (string) wp_parse_url( $src[1], PHP_URL_PATH ) ) );
				if ( ! array_key_exists( $stem, $swap ) ) {
					return $m[0];
				}
				if ( '' === $swap[ $stem ] ) {
					return '';
				}
				preg_match( '/<img[^>]*>/', $m[0], $tag );
				$img = preg_replace( array( '/\s(srcset|sizes)="[^"]*"/', '/\ssrc="[^"]*"/', '/\salt="[^"]*"/' ), array( '', ' src="' . esc_url( $swap[ $stem ] ) . '"', '' ), $tag[0] );
				return str_replace( $tag[0], $img, $m[0] );
			},
			$html
		);
		// A gallery left with no pictures is removed.
		return preg_replace( '#<figure[^>]*class="[^"]*wp-block-gallery[^"]*"[^>]*>\s*</figure>#', '', $html );
	},
	13
);
