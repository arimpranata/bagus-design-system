<?php
/**
 * UU PDP: retention, Export / Erase Personal Data, privacy policy text.
 *
 * @package BagusForms
 */

defined( 'ABSPATH' ) || exit;

/* Retention: delete requests older than the set number of months, daily. */
add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'bagus_forms_purge' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'bagus_forms_purge' );
		}
	}
);
add_action(
	'bagus_forms_purge',
	function () {
		$ids = get_posts(
			array(
				'post_type'      => 'bagus_entry',
				'post_status'    => 'any',
				'fields'         => 'ids',
				'posts_per_page' => 200,
				'date_query'     => array( array( 'before' => max( 1, (int) bagus_forms_option( 'retention' ) ) . ' months ago' ) ),
			)
		);
		$spam = get_posts(
			array(
				'post_type'      => 'bagus_entry',
				'post_status'    => 'any',
				'fields'         => 'ids',
				'posts_per_page' => 200,
				'date_query'     => array( array( 'before' => '30 days ago' ) ),
				'meta_key'       => '_bf_status', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => 'spam', // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		foreach ( array_unique( array_merge( $ids, $spam ) ) as $id ) {
			wp_delete_post( $id, true );
		}
	}
);

/** Requests by e-mail. */
function bagus_forms_entries_by_email( $email, $page = 1 ) {
	return get_posts(
		array(
			'post_type'      => 'bagus_entry',
			'post_status'    => 'any',
			'posts_per_page' => 50,
			'paged'          => $page,
			'meta_key'       => '_bf_email', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => strtolower( $email ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
}

add_filter(
	'wp_privacy_personal_data_exporters',
	function ( $exporters ) {
		$exporters['bagus-forms'] = array(
			'exporter_friendly_name' => __( 'Booking requests', 'bagus-forms' ),
			'callback'               => function ( $email, $page = 1 ) {
				$items = array();
				$posts = bagus_forms_entries_by_email( $email, $page );
				foreach ( $posts as $p ) {
					$labels = (array) get_post_meta( $p->ID, '_bf_labels', true );
					$data   = array(
						array( 'name' => 'Request number', 'value' => get_post_meta( $p->ID, '_bf_ref', true ) ),
						array( 'name' => 'Form', 'value' => get_post_meta( $p->ID, '_bf_form_title', true ) ),
						array( 'name' => 'Received', 'value' => $p->post_date ),
					);
					foreach ( (array) get_post_meta( $p->ID, '_bf_values', true ) as $k => $v ) {
						$data[] = array( 'name' => $labels[ $k ][0] ?? $k, 'value' => is_array( $v ) ? implode( ', ', $v ) : $v );
					}
					$data[]  = array( 'name' => 'Consent', 'value' => wp_json_encode( get_post_meta( $p->ID, '_bf_consent', true ) ) );
					$items[] = array( 'group_id' => 'bagus-forms', 'group_label' => __( 'Booking requests', 'bagus-forms' ), 'item_id' => 'bagus-entry-' . $p->ID, 'data' => $data );
				}
				return array( 'data' => $items, 'done' => count( $posts ) < 50 );
			},
		);
		return $exporters;
	}
);

add_filter(
	'wp_privacy_personal_data_erasers',
	function ( $erasers ) {
		$erasers['bagus-forms'] = array(
			'eraser_friendly_name' => __( 'Booking requests', 'bagus-forms' ),
			'callback'             => function ( $email ) {
				$posts = bagus_forms_entries_by_email( $email );
				foreach ( $posts as $p ) {
					wp_delete_post( $p->ID, true );
				}
				return array( 'items_removed' => (bool) $posts, 'items_retained' => false, 'messages' => array(), 'done' => count( $posts ) < 50 );
			},
		);
		return $erasers;
	}
);

add_action(
	'admin_init',
	function () {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$m = (int) bagus_forms_option( 'retention' );
		wp_add_privacy_policy_content(
			'Bagus Booking Forms',
			'<p><strong>Booking & event requests.</strong> When you send a retreat, wedding, meeting, event or stay request we keep the details you enter (such as name, company, e-mail, phone, country, dates, number of guests and rooms, and your message) to answer the request and prepare an offer or reservation — steps you ask for before a contract (UU PDP Article 20 (2) b). Health or diet details are used only with your separate consent (Article 20 (2) a). Promotions are sent only if you tick the optional box. Requests are kept for at most ' . $m . ' months and then deleted automatically. You can ask for a copy, correction or deletion at any time; we reply within 3 x 24 hours.</p>'
			. '<p><strong>Permintaan reservasi & acara.</strong> Saat Anda mengirim permintaan retreat, pernikahan, rapat, acara atau menginap, kami menyimpan data yang Anda isi (misalnya nama, perusahaan, email, telepon, negara, tanggal, jumlah tamu dan kamar, serta pesan) untuk menjawab permintaan dan menyiapkan penawaran atau reservasi — langkah yang Anda minta sebelum perjanjian (Pasal 20 ayat (2) huruf b UU PDP). Data kesehatan atau diet hanya dipakai dengan persetujuan terpisah (Pasal 20 ayat (2) huruf a). Promosi hanya dikirim bila Anda mencentang kotak opsional. Data disimpan paling lama ' . $m . ' bulan lalu dihapus otomatis. Anda dapat meminta salinan, perbaikan, atau penghapusan kapan saja; kami menjawab paling lama 3 x 24 jam.</p>'
		);
	}
);
