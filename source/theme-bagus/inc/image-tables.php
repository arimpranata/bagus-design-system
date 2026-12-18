<?php
/**
 * Tables that were published as pictures (screenshots of schedules, price
 * lists, meeting-room capacities) are shown as real HTML tables in the
 * theme's table style: readable on phones, searchable, accessible.
 *
 * The picture is recognised by its file name (any resized copy too) and
 * replaced on the page; the content in the editor stays as it is. Add or
 * correct tables with the `bagus_image_tables` filter.
 *
 * @package Bagus
 */

defined( 'ABSPATH' ) || exit;

/** Table helpers. */
function bagus_it_week( $rows, $caption = '' ) {
	$h = '<thead><tr><th scope="col">Day / Time</th>';
	foreach ( array( 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun' ) as $d ) {
		$h .= '<th scope="col">' . $d . '</th>';
	}
	$h .= '</tr></thead><tbody>';
	foreach ( $rows as $time => $cells ) {
		$h .= '<tr><th scope="row">' . esc_html( $time ) . '</th>';
		if ( is_string( $cells ) ) {
			$h .= '<td colspan="7">' . esc_html( $cells ) . '</td>';
		} else {
			foreach ( $cells as $c ) {
				$h .= '<td>' . ( '' === $c ? '<span class="sr-only">—</span>' : esc_html( $c ) ) . '</td>';
			}
		}
		$h .= '</tr>';
	}
	return array( 'style' => 'schedule', 'html' => '<table>' . $h . '</tbody></table>', 'caption' => $caption );
}

function bagus_it_simple( $head, $rows, $style = 'grid', $caption = '' ) {
	$h = '<table><thead><tr>';
	foreach ( $head as $c ) {
		$h .= '<th scope="col">' . esc_html( $c ) . '</th>';
	}
	$h .= '</tr></thead><tbody>';
	foreach ( $rows as $r ) {
		$h .= '<tr>';
		foreach ( $r as $i => $c ) {
			$tag = 0 === $i ? 'th scope="row"' : 'td';
			$val = is_array( $c ) ? '<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $c ) ) . '</li></ul>' : ( '' === $c ? '–' : nl2br( esc_html( $c ) ) );
			$h  .= '<' . $tag . '>' . $val . '</' . ( 0 === $i ? 'th' : 'td' ) . '>';
		}
		$h .= '</tr>';
	}
	return array( 'style' => $style, 'html' => $h . '</tbody></table>', 'caption' => $caption );
}

/**
 * Tables per site preset, keyed by the picture's file name (without size / extension).
 *
 * @return array<string,array<string,array{style:string,html:string,caption:string}>>
 */
function bagus_image_tables() {
	$price      = "405k for single\n345k minimum of 2 persons";
	$candi_week = array(
		'07:30 – 08:45'         => array( '', '', '', '', 'Morning Yoga', '', '' ),
		'Between 10:00 – 12:45' => 'Free scheduled shuttle drop only to Candidasa Area',
		'14:00 – 15:00'         => array( 'Making Canang', 'Animal Folding Towel', 'Making Canang', 'Lontar Demo', 'Balinese Cake', 'Learn Balinese Dance', 'Animal Folding Towel' ),
		'15:00 – 17:00'         => 'Complimentary Afternoon Tea or Coffee',
	);
	$t = array(
		'bagusjati'          => array(
			'Screenshot-2026-11-25-113715' => bagus_it_week(
				array(
					'7:30 – 8:45'             => 'Morning Yoga',
					'*10:30 / 11:00 – 12:00'  => array( 'Aqua Aerobic', '*Nature Walk', 'Aqua Aerobic', '*Nature Walk', 'Aqua Aerobic', '*Organic Farm Experience', '*Nature Walk' ),
					'14:00 – 15:00'           => array( 'Jamu Demo <A>', 'Making Canang & Balinese Blessing', 'Jamu Demo <B>', 'Learning Bahasa Indonesia', 'Spa Recipe', 'Making Canang & Balinese Blessing', 'Balinese Dance Lesson' ),
					'16:00 – 17:00'           => array( 'Meditation', 'Yoga', 'Meditation', 'Meditation', 'Yoga', 'Yoga', 'Meditation' ),
				)
			),
			'Screenshot-2026-11-25-115304' => bagus_it_simple(
				array( 'Program', 'Duration', 'Price per person' ),
				array(
					array( 'Yoga', '75 minutes', $price ),
					array( 'Nature Walk', '90 minutes', $price ),
					array( array( 'Meditation', 'Aqua Aerobics', 'Balinese Dance Lesson', 'Jamu Demonstration (A or B)', 'Making Canang & Balinese Blessing', 'Spa Recipe', 'Learning Bahasa Indonesia', 'Organic Farm Experience' ), '60 minutes', $price ),
				),
				'prices'
			),
		),
		'bagusagropelaga'    => array(
			'Screenshot-2024-11-30-135843' => bagus_it_week(
				array(
					'9:00 – 10:00'  => 'Tour D’Agro and Making Canang',
					'15:00 – 16:00' => 'Making Jamu',
				)
			),
			'Screenshot-2024-11-22-134404' => bagus_it_simple(
				array( 'Meeting room', 'Jaya Graha', 'Executive Meeting Room' ),
				array(
					array( 'Size', '7 x 21 m', '7 x 12 m' ),
					array( 'Banquet', '40 pax', '' ),
					array( 'Classroom', '60 pax', '' ),
					array( 'U-Shape', '40 pax', '20 pax' ),
					array( 'Boardroom', '50 pax', '' ),
					array( 'Theater', '80 pax', '' ),
					array( 'Crescent', '40 pax', '' ),
					array( 'Reception', '80 pax', '' ),
					array( 'Registration', '10 pax', '' ),
				),
				'capacity'
			),
		),
		'puribaguslovina'    => array(
			'actipbl'              => bagus_it_week(
				array(
					'7:00 – 8:00'   => array( '', 'Yoga Class', '', '', 'Yoga Class', '', '' ),
					'9:00 – 11:00'  => 'Free Shuttle to Singaraja Traditional Market',
					'13:30 – 14:30' => array( '', '', 'Sarong Session', 'Offering Making', '', '', '' ),
					'17:00 – 18:00' => array( 'Rindik Playing', '', '', '', '', '', '' ),
					'18:30 – 20:00' => array( '', '', '', '', '', 'Balinese Dance at Taman Bung Karno', '' ),
				)
			),
			'Desain-tanpa-judul-1' => bagus_it_simple(
				array( 'Time', 'Program itinerary' ),
				array(
					array( '06.30 – 07.00', 'Hotel or villa pickup (please be ready at the hotel lobby)' ),
					array( '07.00 – 08.30', 'Meditation & yoga session at Maharani Yoga Shala' ),
					array( '08.30 – 09.30', "Healthy breakfast served at Saraswati Restaurant (à la carte or buffet)\nChoice of wellness shot: Calming Turmeric Honey · Ginger Cinnamon Boost · Beetroot, Celery & Spinach Blend" ),
					array( '10.00 – 10.30', "Balinese cultural & spiritual experience\nWear traditional Balinese sarong and sash · Learn simple Balinese words and conversations · Practice making traditional offerings · Temple blessing experience" ),
					array( '10.45 – 13.00', "Pool leisure time\nRelax at the infinity pool while enjoying a fresh young coconut from our garden." ),
					array( '13.30 – 15.00', "Rejuvenating spa experience at Jaya Spa\nHerbal tea · Balinese warm oil massage · Anti-aging facial treatment · Complimentary spa gift" ),
					array( '15.15 – 16.45', "Private dining setting mindfulness lunch\nFresh green vegetable salad · Choice of vegetarian main course" ),
					array( '17.00 – 17.30', 'Palm reading session with priest at Maharani Yoga Shala' ),
					array( '18.00', 'Return transfer to hotel or villa' ),
				),
				'itinerary'
			),
		),
		'puribagusmanggis'   => array(
			'Screenshot-2025-03-27-165047' => bagus_it_week( $candi_week ),
		),
		'puribaguscandidasa' => array(
			'pbcdialy' => bagus_it_week( $candi_week ),
		),
	);
	return apply_filters( 'bagus_image_tables', $t );
}

/** Tables for this site. */
function bagus_site_image_tables() {
	$slug = get_theme_mod( 'bagus_preset', function_exists( 'bagus_default_preset' ) ? bagus_default_preset() : '' );
	$all  = bagus_image_tables();
	return $all[ $slug ] ?? array();
}

/** One table as a block-style figure. */
function bagus_image_table_html( $t, $alt = '' ) {
	$cap = $t['caption'] ? '<figcaption class="wp-element-caption">' . esc_html( $t['caption'] ) . '</figcaption>' : '';
	return '<figure class="wp-block-table is-style-' . esc_attr( $t['style'] ) . ' image-table"' . ( $alt ? ' aria-label="' . esc_attr( $alt ) . '"' : '' ) . '><div class="image-table__scroll" tabindex="0">' . $t['html'] . '</div>' . $cap . '</figure>';
}

add_filter(
	'the_content',
	function ( $html ) {
		if ( is_admin() || false === strpos( $html, '<img' ) ) {
			return $html;
		}
		$tables = bagus_site_image_tables();
		if ( ! $tables ) {
			return $html;
		}
		$stems = implode( '|', array_map( fn( $s ) => preg_quote( $s, '#' ), array_keys( $tables ) ) );
		$img   = '<img[^>]*\ssrc="[^"]*/(' . $stems . ')(?:-\d+x\d+)?(?:-scaled)?\.(?:png|jpe?g|webp)[^"]*"[^>]*>';
		// A whole image figure (with its link / caption) first, then a lone picture.
		$cb   = function ( $m ) use ( $tables ) {
			preg_match( '/\salt="([^"]*)"/', $m[0], $alt );
			return bagus_image_table_html( $tables[ $m[1] ], html_entity_decode( $alt[1] ?? '' ) );
		};
		$html = preg_replace_callback( '#<figure[^>]*class="[^"]*wp-block-image[^"]*"[^>]*>(?:(?!</figure>).)*?' . $img . '(?:(?!</figure>).)*?</figure>#s', $cb, $html );
		return preg_replace_callback( '#(?:<a[^>]*>\s*)?' . $img . '(?:\s*</a>)?#', $cb, $html );
	},
	12
);
