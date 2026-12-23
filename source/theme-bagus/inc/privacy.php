<?php
/**
 * Pelindungan Data Pribadi (UU No. 27 Tahun 2022) for the theme's own data points:
 *
 *  - Notice + consent snippet in every form (Pasal 20–22): short sentence, Privacy
 *    Policy link, "Rincian pemrosesan" with the 7 elements of Pasal 21 (1), one
 *    unticked checkbox per purpose, hidden pdp_context + pdp_notice_version.
 *  - Proof of consent stored with each entry: time, notice version, purposes (Pasal 24).
 *  - Retention: entries older than the configured months are deleted daily (Pasal 43–44).
 *  - WordPress Export / Erase Personal Data tools cover the entries (Pasal 7, 8, 9).
 *  - [bagus_privacy_request] form for data subject requests (Pasal 5–14).
 *  - Cookie / analytics consent banner + Google Consent Mode defaults (Pasal 20 (2) a, 56).
 *  - YouTube embeds use youtube-nocookie.com.
 *
 * Alat bantu, bukan nasihat hukum.
 *
 * @package Bagus
 */

defined( 'ABSPATH' ) || exit;

/** Version of the notice text; stored with every consent. Bump when the text changes. */
const BAGUS_PDP_NOTICE_VERSION = '2026-12-23';

/** Controller (Pengendali Data Pribadi) details. */
function bagus_pdp_controller() {
	$contact = (array) bagus_data( 'contact' );
	$email   = '';
	foreach ( (array) ( $contact['emails'] ?? array() ) as $e ) {
		if ( ! empty( $e['email'] ) ) {
			$email = $e['email'];
			break;
		}
	}
	return array(
		'name'    => get_theme_mod( 'bagus_pdp_controller', '' ) ? get_theme_mod( 'bagus_pdp_controller' ) : get_bloginfo( 'name' ),
		'email'   => get_theme_mod( 'bagus_pdp_email', '' ) ? get_theme_mod( 'bagus_pdp_email' ) : ( $email ? $email : get_option( 'admin_email' ) ),
		'address' => (string) ( $contact['address'] ?? '' ),
	);
}

/** Retention in months for form entries. */
function bagus_pdp_retention() {
	return max( 1, (int) get_theme_mod( 'bagus_pdp_retention', 24 ) );
}

/**
 * Purposes per form context, in English (shown first) and Bahasa Indonesia
 * (UU PDP Pasal 22 (4): the consent request must be available in Indonesian).
 *
 * @return array{data:array,purpose:array,basis:array,consents:array<string,array{0:array,1:bool}>,button:string}
 */
function bagus_pdp_context( $context ) {
	$c = array(
		'newsletter' => array(
			'data'     => array( 'en' => 'your e-mail address', 'id' => 'alamat email' ),
			'purpose'  => array( 'en' => 'to send you news, special offers and promotions', 'id' => 'mengirim kabar, penawaran khusus dan promosi' ),
			'basis'    => array( 'en' => 'your consent (Article 20 (2) a)', 'id' => 'persetujuan Anda (Pasal 20 ayat (2) huruf a)' ),
			'consents' => array(
				'marketing' => array( array( 'en' => 'I agree to receive news & promotions by e-mail. I can unsubscribe at any time.', 'id' => 'Saya setuju menerima email kabar & promosi. Saya dapat berhenti berlangganan kapan saja.' ), true ),
			),
			'button'   => 'Join',
		),
		'download'   => array(
			'data'     => array( 'en' => 'your e-mail address', 'id' => 'alamat email' ),
			'purpose'  => array( 'en' => 'to give you the materials you requested and keep a record of the request', 'id' => 'memberikan materi yang Anda minta dan mencatat permintaan tersebut' ),
			'basis'    => array( 'en' => 'your consent (Article 20 (2) a)', 'id' => 'persetujuan Anda (Pasal 20 ayat (2) huruf a)' ),
			'consents' => array(
				'download'  => array( array( 'en' => 'I agree that my e-mail is stored to receive the materials I requested.', 'id' => 'Saya setuju email saya disimpan untuk menerima materi yang saya minta.' ), true ),
				'marketing' => array( array( 'en' => 'I would also like to receive news & promotions by e-mail (optional).', 'id' => 'Saya juga ingin menerima email kabar & promosi (opsional).' ), false ),
			),
			'button'   => 'Submit',
		),
		'contact'    => array(
			'data'     => array( 'en' => 'your name, e-mail address, subject and message', 'id' => 'nama, alamat email, subjek dan isi pesan' ),
			'purpose'  => array( 'en' => 'to answer your question or request, including preparing a reservation', 'id' => 'menjawab pertanyaan atau permintaan Anda, termasuk persiapan reservasi' ),
			'basis'    => array( 'en' => 'handling your request before or under a contract (Article 20 (2) b)', 'id' => 'pemenuhan permintaan Anda sebelum/untuk perjanjian (Pasal 20 ayat (2) huruf b)' ),
			'consents' => array(
				'marketing' => array( array( 'en' => 'I would also like to receive news & promotions by e-mail (optional).', 'id' => 'Saya juga ingin menerima email kabar & promosi (opsional).' ), false ),
			),
			'button'   => 'Send Message',
		),
	);
	return apply_filters( 'bagus_pdp_context', $c[ $context ] ?? $c['contact'], $context );
}

/** Language shown first: Indonesian on Indonesian pages, else English. */
function bagus_pdp_lang() {
	return 0 === strpos( strtolower( (string) get_locale() ), 'id' ) ? 'id' : 'en';
}

/** One notice in one language. */
function bagus_pdp_notice_lang( $ctx, $ctrl, $policy, $months, $l, $context ) {
	$t = array(
		'en' => array(
			'lead'    => '%1$s processes %2$s %3$s.',
			'policy'  => 'Privacy Policy',
			'details' => 'Personal data processing details',
			'basis'   => 'Legal basis:', 'law' => 'Law No. 27 of 2022 on Personal Data Protection (UU PDP).',
			'purpose' => 'Purpose:',
			'data'    => 'Data:', 'extra' => 'time of sending, the page you sent it from, and your IP and e-mail address in hashed form for spam protection (deleted within 24 hours).',
			'recv'    => 'Recipients:', 'recv_t' => 'our team; this website’s hosting and e-mail providers as processors. Your data is never sold.',
			'ret'     => 'Retention & processing period:', 'ret_t' => 'kept for at most %d months from sending, or until you withdraw consent / ask for deletion, then deleted automatically.',
			'rights'  => 'Your rights:', 'rights_t' => 'to be informed, to access and get a copy, to correct, to delete, to withdraw consent, to restrict or object to processing, and to complain (Articles 5–14). We reply within 3 x 24 hours.',
			'ctrl'    => 'Data controller:',
			'note'    => 'By pressing “%1$s” you ask %2$s to process the details above to answer your request.',
		),
		'id' => array(
			'lead'    => '%1$s memproses %2$s Anda untuk %3$s.',
			'policy'  => 'Kebijakan Privasi',
			'details' => 'Rincian pemrosesan data pribadi',
			'basis'   => 'Dasar pemrosesan:', 'law' => 'UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi.',
			'purpose' => 'Tujuan:',
			'data'    => 'Jenis & rincian data:', 'extra' => 'waktu pengiriman, halaman asal, dan alamat IP serta email dalam bentuk tersamar untuk pencegahan spam (dihapus dalam 24 jam).',
			'recv'    => 'Penerima:', 'recv_t' => 'tim kami; penyedia hosting dan email situs ini sebagai prosesor. Data tidak dijual.',
			'ret'     => 'Masa retensi & jangka waktu pemrosesan:', 'ret_t' => 'disimpan paling lama %d bulan sejak dikirim, atau sampai Anda menarik persetujuan / meminta penghapusan, lalu dihapus otomatis.',
			'rights'  => 'Hak Anda:', 'rights_t' => 'mendapat informasi, mengakses dan memperoleh salinan, memperbaiki, menghapus, menarik persetujuan, membatasi atau menolak pemrosesan, serta mengajukan keberatan (Pasal 5–14). Permintaan dijawab paling lambat 3 x 24 jam.',
			'ctrl'    => 'Kontak pengendali:',
			'note'    => 'Dengan menekan “%1$s”, Anda meminta %2$s memproses data di atas untuk menjawab permintaan Anda.',
		),
	)[ $l ];
	$lead = 'en' === $l ? sprintf( $t['lead'], $ctrl['name'], $ctx['data']['en'], $ctx['purpose']['en'] ) : sprintf( $t['lead'], $ctrl['name'], $ctx['data']['id'], $ctx['purpose']['id'] );
	ob_start();
	?>
	<p class="pdp-modal__lead"><?php echo esc_html( $lead ); ?></p>
	<ul class="pdp-modal__list">
			<li><strong><?php echo esc_html( $t['basis'] ); ?></strong> <?php echo esc_html( $ctx['basis'][ $l ] ); ?>, <?php echo esc_html( $t['law'] ); ?></li>
			<li><strong><?php echo esc_html( $t['purpose'] ); ?></strong> <?php echo esc_html( $ctx['purpose'][ $l ] ); ?>.</li>
			<li><strong><?php echo esc_html( $t['data'] ); ?></strong> <?php echo esc_html( $ctx['data'][ $l ] ); ?>; <?php echo esc_html( $t['extra'] ); ?></li>
			<li><strong><?php echo esc_html( $t['recv'] ); ?></strong> <?php echo esc_html( $t['recv_t'] ); ?></li>
			<li><strong><?php echo esc_html( $t['ret'] ); ?></strong> <?php echo esc_html( sprintf( $t['ret_t'], (int) $months ) ); ?></li>
			<li><strong><?php echo esc_html( $t['rights'] ); ?></strong> <?php echo esc_html( $t['rights_t'] ); ?></li>
			<li><strong><?php echo esc_html( $t['ctrl'] ); ?></strong> <?php echo esc_html( $ctrl['name'] ); ?>, <a href="mailto:<?php echo esc_attr( $ctrl['email'] ); ?>"><?php echo esc_html( $ctrl['email'] ); ?></a><?php echo $ctrl['address'] ? ', ' . esc_html( $ctrl['address'] ) : ''; ?>.</li>
	</ul>
	<?php if ( $policy ) : ?><p class="pdp-modal__policy"><a href="<?php echo esc_url( $policy ); ?>"><?php echo esc_html( $t['policy'] ); ?></a></p><?php endif; ?>
	<?php
	$html = ob_get_clean();
	return array( $html, 'contact' === $context ? sprintf( $t['note'], $ctx['button'], $ctrl['name'] ) : '', $lead, $t['details'] );
}

/**
 * Notice + consent snippet, placed inside the <form>, above the submit button.
 * English first with a "Bahasa Indonesia" switch (the full Indonesian text).
 *
 * @param string $context newsletter|download|contact.
 * @param string $id      Unique id prefix.
 */
function bagus_pdp_notice( $context, $id ) {
	$ctx    = bagus_pdp_context( $context );
	$ctrl   = bagus_pdp_controller();
	$policy = function_exists( 'get_privacy_policy_url' ) ? get_privacy_policy_url() : '';
	$months = bagus_pdp_retention();
	$first  = bagus_pdp_lang();
	$notes  = array( 'en' => '', 'id' => '' );
	ob_start();
	?>
	<div class="pdp-notice" data-pdp-lang="<?php echo esc_attr( $first ); ?>">
		<?php
		$langs = array();
		foreach ( array( 'en', 'id' ) as $l ) {
			$langs[ $l ] = bagus_pdp_notice_lang( $ctx, $ctrl, $policy, $months, $l, $context );
			$notes[ $l ] = $langs[ $l ][1];
		}
		$more  = array( 'en' => 'Details', 'id' => 'Rincian' );
		$title = array( 'en' => 'Personal data', 'id' => 'Data pribadi' );
		?>
		<p class="pdp-notice__lead">
			<?php foreach ( $langs as $l => $x ) : ?>
				<span lang="<?php echo esc_attr( $l ); ?>"<?php echo $l === $first ? '' : ' hidden'; ?>><?php echo esc_html( $x[2] ); ?></span>
			<?php endforeach; ?>
			<button type="button" class="pdp-notice__more" data-pdp-open="<?php echo esc_attr( $id . '-pdp-modal' ); ?>" aria-haspopup="dialog"><span lang="en"<?php echo 'en' === $first ? '' : ' hidden'; ?>><?php echo esc_html( $more['en'] ); ?></span><span lang="id"<?php echo 'id' === $first ? '' : ' hidden'; ?>><?php echo esc_html( $more['id'] ); ?></span></button>
			<button type="button" class="pdp-notice__switch pdp-notice__switch--inline" data-pdp-switch aria-label="<?php echo esc_attr( 'en' === $first ? 'Tampilkan dalam Bahasa Indonesia' : 'Show in English' ); ?>"><span lang="id">Bahasa Indonesia</span><span lang="en">English</span></button>
		</p>
		<dialog class="pdp-modal" id="<?php echo esc_attr( $id . '-pdp-modal' ); ?>" aria-labelledby="<?php echo esc_attr( $id . '-pdp-title' ); ?>">
			<div class="pdp-modal__head">
				<h2 class="pdp-modal__title" id="<?php echo esc_attr( $id . '-pdp-title' ); ?>"><span lang="en"<?php echo 'en' === $first ? '' : ' hidden'; ?>><?php echo esc_html( $title['en'] ); ?></span><span lang="id"<?php echo 'id' === $first ? '' : ' hidden'; ?>><?php echo esc_html( $title['id'] ); ?></span></h2>
				<button type="button" class="pdp-notice__switch" data-pdp-switch aria-label="<?php echo esc_attr( 'en' === $first ? 'Tampilkan dalam Bahasa Indonesia' : 'Show in English' ); ?>"><span lang="id">Bahasa Indonesia</span><span lang="en">English</span></button>
				<button type="button" class="pdp-modal__close" data-pdp-close aria-label="Close / Tutup">&times;</button>
			</div>
			<?php foreach ( $langs as $l => $x ) : ?>
				<div class="pdp-notice__lang" lang="<?php echo esc_attr( $l ); ?>"<?php echo $l === $first ? '' : ' hidden'; ?>><?php echo $x[0]; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<?php endforeach; ?>
		</dialog>
		<?php
		foreach ( $ctx['consents'] as $purpose => $c ) :
			?>
			<label class="pdp-consent" for="<?php echo esc_attr( $id . '-pdp-' . $purpose ); ?>">
				<input type="checkbox" id="<?php echo esc_attr( $id . '-pdp-' . $purpose ); ?>" name="pdp_consent_<?php echo esc_attr( $purpose ); ?>" value="1"<?php echo $c[1] ? ' required' : ''; ?>>
				<span><span lang="en"<?php echo 'en' === $first ? '' : ' hidden'; ?>><?php echo esc_html( $c[0]['en'] ); ?></span><span lang="id"<?php echo 'id' === $first ? '' : ' hidden'; ?>><?php echo esc_html( $c[0]['id'] ); ?></span></span>
			</label>
		<?php endforeach; ?>
		<input type="hidden" name="pdp_context" value="<?php echo esc_attr( $context ); ?>">
		<input type="hidden" name="pdp_notice_version" value="<?php echo esc_attr( BAGUS_PDP_NOTICE_VERSION ); ?>">
		<input type="hidden" name="pdp_lang" value="<?php echo esc_attr( $first ); ?>">
		<?php if ( 'contact' === $context ) : ?>
			<p class="pdp-notice__button-note"><span lang="en"<?php echo 'en' === $first ? '' : ' hidden'; ?>><?php echo esc_html( $notes['en'] ); ?></span><span lang="id"<?php echo 'id' === $first ? '' : ' hidden'; ?>><?php echo esc_html( $notes['id'] ); ?></span></p>
		<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Validate consent for a submission and build the consent record (Pasal 22, 24).
 *
 * @param string $type Form type.
 * @return array|WP_Error Record: context, version, time, purposes.
 */
function bagus_pdp_consent_record( $type ) {
	$ctx      = bagus_pdp_context( $type );
	$purposes = array();
	foreach ( $ctx['consents'] as $purpose => $c ) {
		$given = ! empty( $_POST[ 'pdp_consent_' . $purpose ] ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( $c[1] && ! $given ) {
			return new WP_Error( 'bagus_pdp_consent', __( 'Please tick the consent box to continue. / Centang kotak persetujuan untuk melanjutkan.', 'bagus' ) );
		}
		if ( $given ) {
			$purposes[] = $purpose;
		}
	}
	return array(
		'context'  => $type,
		'version'  => isset( $_POST['pdp_notice_version'] ) ? sanitize_text_field( wp_unslash( $_POST['pdp_notice_version'] ) ) : BAGUS_PDP_NOTICE_VERSION, // phpcs:ignore WordPress.Security.NonceVerification
		'time'     => current_time( 'mysql' ),
		'basis'    => 'contact' === $type ? 'contract' : 'consent',
		'lang'     => isset( $_POST['pdp_lang'] ) && 'id' === $_POST['pdp_lang'] ? 'id' : 'en', // phpcs:ignore WordPress.Security.NonceVerification
		'purposes' => $purposes,
	);
}

/* --------------------------------------------------------------------------
 * Retention: delete old entries daily.
 * ------------------------------------------------------------------------ */

add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'bagus_pdp_purge' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'bagus_pdp_purge' );
		}
	}
);
add_action(
	'bagus_pdp_purge',
	function () {
		$leads = get_option( 'bagus_leads', array() );
		if ( ! is_array( $leads ) || ! $leads ) {
			return;
		}
		$limit = strtotime( '-' . bagus_pdp_retention() . ' months', current_time( 'timestamp' ) ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp
		$keep  = bagus_leads_trim( array_values( array_filter( $leads, fn( $l ) => strtotime( (string) ( $l['date'] ?? '' ) ) >= $limit ) ) );
		if ( count( $keep ) !== count( $leads ) ) {
			update_option( 'bagus_leads', $keep, false );
		}
	}
);
add_action( 'switch_theme', fn() => wp_clear_scheduled_hook( 'bagus_pdp_purge' ) );

/* --------------------------------------------------------------------------
 * WordPress Tools → Export / Erase Personal Data.
 * ------------------------------------------------------------------------ */

add_filter(
	'wp_privacy_personal_data_exporters',
	function ( $exporters ) {
		$exporters['bagus-leads'] = array(
			'exporter_friendly_name' => __( 'Bagus form entries', 'bagus' ),
			'callback'               => function ( $email ) {
				$items = array();
				foreach ( (array) get_option( 'bagus_leads', array() ) as $i => $l ) {
					if ( strtolower( (string) ( $l['email'] ?? '' ) ) !== strtolower( $email ) ) {
						continue;
					}
					$data = array();
					foreach ( array( 'email', 'type', 'date', 'name', 'subject', 'message' ) as $k ) {
						if ( ! empty( $l[ $k ] ) ) {
							$data[] = array( 'name' => ucfirst( $k ), 'value' => $l[ $k ] );
						}
					}
					if ( ! empty( $l['consent'] ) ) {
						$data[] = array( 'name' => 'Consent', 'value' => wp_json_encode( $l['consent'] ) );
					}
					$items[] = array( 'group_id' => 'bagus-leads', 'group_label' => __( 'Form entries', 'bagus' ), 'item_id' => 'bagus-lead-' . $i, 'data' => $data );
				}
				return array( 'data' => $items, 'done' => true );
			},
		);
		return $exporters;
	}
);

add_filter(
	'wp_privacy_personal_data_erasers',
	function ( $erasers ) {
		$erasers['bagus-leads'] = array(
			'eraser_friendly_name' => __( 'Bagus form entries', 'bagus' ),
			'callback'             => function ( $email ) {
				$leads = (array) get_option( 'bagus_leads', array() );
				$keep  = array_values( array_filter( $leads, fn( $l ) => strtolower( (string) ( $l['email'] ?? '' ) ) !== strtolower( $email ) ) );
				$n     = count( $leads ) - count( $keep );
				if ( $n ) {
					update_option( 'bagus_leads', $keep, false );
				}
				return array( 'items_removed' => $n > 0, 'items_retained' => false, 'messages' => array(), 'done' => true );
			},
		);
		return $erasers;
	}
);

/* --------------------------------------------------------------------------
 * Suggested Privacy Policy text (Settings → Privacy → Policy Guide).
 * ------------------------------------------------------------------------ */

add_action(
	'admin_init',
	function () {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$ctrl = bagus_pdp_controller();
		$text = '<h2>Formulir di situs ini</h2><p>' . sprintf(
			/* translators: 1: controller, 2: months */
			esc_html__( 'Formulir kontak, unduhan materi dan newsletter dikelola oleh %1$s sebagai Pengendali Data Pribadi. Data (nama, email, isi pesan, bukti persetujuan) disimpan di server situs ini paling lama %2$d bulan lalu dihapus otomatis, dan dikirim ke email tim kami. Alamat IP dan email disimpan dalam bentuk tersamar paling lama 24 jam untuk mencegah spam; pesan yang diduga spam dihapus setelah 30 hari.', 'bagus' ),
			esc_html( $ctrl['name'] ),
			(int) bagus_pdp_retention()
		) . '</p><h2>Layanan pihak ketiga</h2><p>' . esc_html__( 'Tombol WhatsApp membuka layanan WhatsApp (Meta Platforms) dan video YouTube (Google) yang dapat memproses data Anda di luar Indonesia (Pasal 56). Pemesanan kamar diproses oleh mesin pemesanan kami. Huruf (font) dimuat dari server situs ini sendiri. Analitik hanya aktif setelah Anda menyetujuinya melalui banner cookie.', 'bagus' ) . '</p><h2>Hak Anda</h2><p>' . sprintf(
			/* translators: %s: email */
			esc_html__( 'Anda dapat meminta akses, salinan, perbaikan, penghapusan, pembatasan pemrosesan, atau menarik persetujuan dengan menghubungi %s atau melalui formulir permintaan data pribadi. Kami menjawab paling lambat 3 x 24 jam.', 'bagus' ),
			esc_html( $ctrl['email'] )
		) . '</p>';
		wp_add_privacy_policy_content( 'Bagus Theme', wp_kses_post( $text ) );
	}
);

/* --------------------------------------------------------------------------
 * [bagus_privacy_request] — data subject request form (uses WordPress' own
 * confirmed export / erasure requests, Tools → Export/Erase Personal Data).
 * ------------------------------------------------------------------------ */

add_shortcode(
	'bagus_privacy_request',
	function () {
		$msg = '';
		if ( isset( $_POST['bagus_pdp_request'], $_POST['_bagus_pdp_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['_bagus_pdp_nonce'] ), 'bagus_pdp_request' ) ) {
			$email  = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
			$action = 'erase' === ( $_POST['request'] ?? '' ) ? 'remove_personal_data' : 'export_personal_data';
			if ( ! empty( $_POST['website'] ) ) {
				$msg = '';
			} elseif ( ! is_email( $email ) ) {
				$msg = __( 'Masukkan alamat email yang valid. / Please enter a valid e-mail address.', 'bagus' );
			} else {
				$id = wp_create_user_request( $email, $action );
				if ( ! is_wp_error( $id ) ) {
					wp_send_user_request( $id );
				}
				$msg = __( 'Terima kasih. Kami mengirim email konfirmasi; setelah Anda mengonfirmasi, permintaan diproses paling lambat 3 x 24 jam. / Thank you — please confirm via the e-mail we sent.', 'bagus' );
			}
		}
		$ctrl = bagus_pdp_controller();
		ob_start();
		?>
		<form class="lead-form pdp-request" method="post">
			<?php wp_nonce_field( 'bagus_pdp_request', '_bagus_pdp_nonce' ); ?>
			<div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
			<div class="field-grid">
				<p class="field"><label for="pdp-req-email"><?php esc_html_e( 'Email', 'bagus' ); ?></label><input id="pdp-req-email" type="email" name="email" required autocomplete="email"></p>
				<p class="field"><label for="pdp-req-type"><?php esc_html_e( 'Permintaan / Request', 'bagus' ); ?></label>
					<select id="pdp-req-type" name="request">
						<option value="export"><?php esc_html_e( 'Salinan data saya / Export my data', 'bagus' ); ?></option>
						<option value="erase"><?php esc_html_e( 'Hapus data saya / Erase my data', 'bagus' ); ?></option>
					</select>
				</p>
			</div>
			<p class="pdp-notice__lead" lang="id">
				<?php
				/* translators: %s: email */
				printf( esc_html__( 'Email Anda dipakai hanya untuk memverifikasi dan menjawab permintaan ini. Untuk perbaikan data, pembatasan atau keberatan, hubungi %s.', 'bagus' ), '<a href="mailto:' . esc_attr( $ctrl['email'] ) . '">' . esc_html( $ctrl['email'] ) . '</a>' ); // phpcs:ignore
				?>
			</p>
			<button type="submit" name="bagus_pdp_request" value="1" class="btn btn--primary"><span><?php esc_html_e( 'Kirim permintaan / Send request', 'bagus' ); ?></span></button>
			<?php if ( $msg ) : ?>
				<p class="lead-form__msg" role="status"><?php echo esc_html( $msg ); ?></p>
			<?php endif; ?>
		</form>
		<?php
		return ob_get_clean();
	}
);

/* --------------------------------------------------------------------------
 * Content YouTube embeds → youtube-nocookie.com.
 * ------------------------------------------------------------------------ */

add_filter(
	'embed_oembed_html',
	function ( $html ) {
		$html = (string) $html;
		// YouTube: our own poster + play button; the (no-cookie) player loads only when the visitor presses play.
		if ( ! is_admin() && preg_match( '#youtube(?:-nocookie)?\.com/embed/([\w-]{11})#', $html, $m ) ) {
			$title = preg_match( '/title="([^"]*)"/', $html, $t ) ? html_entity_decode( $t[1] ) : __( 'Video', 'bagus' );
			return sprintf(
				'<button type="button" class="video-facade" data-yt="%1$s" aria-label="%2$s" style="background-image:url(https://i.ytimg.com/vi/%1$s/hqdefault.jpg)"><span class="video-facade__play"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13l11-6.5z"/></svg></span></button>',
				esc_attr( $m[1] ),
				esc_attr( sprintf( /* translators: %s: video title */ __( 'Play video: %s', 'bagus' ), $title ) )
			);
		}
		return str_replace( array( 'www.youtube.com/embed/', '//youtube.com/embed/' ), array( 'www.youtube-nocookie.com/embed/', '//www.youtube-nocookie.com/embed/' ), $html );
	}
);

/* --------------------------------------------------------------------------
 * Cookie / analytics consent banner.
 *
 * Google tags (Site Kit, GA4, Ads) start with every storage type "denied"
 * (Consent Mode v2) and are updated only after the visitor accepts. The choice
 * is also passed to the WP Consent API when that plugin is active, so plugins
 * that support it (Site Kit, WooCommerce …) follow the same choice.
 * Customizer → Privasi (UU PDP) → banner on/off.
 * ------------------------------------------------------------------------ */

add_action(
	'wp_head',
	function () {
		if ( ! get_theme_mod( 'bagus_pdp_banner', true ) ) {
			return;
		}
		echo "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}(function(){var c=null;try{c=localStorage.getItem('bagus_consent')}catch(e){}var g=c==='all'?'granted':'denied';gtag('consent','default',{ad_storage:g,ad_user_data:g,ad_personalization:g,analytics_storage:g,functionality_storage:'granted',security_storage:'granted',wait_for_update:500});})();window.wp_consent_type='optin';</script>\n";
	},
	-100
);

add_action(
	'wp_footer',
	function () {
		if ( ! get_theme_mod( 'bagus_pdp_banner', true ) ) {
			return;
		}
		$policy = function_exists( 'get_privacy_policy_url' ) ? get_privacy_policy_url() : '';
		$ctrl   = bagus_pdp_controller();
		// English first (guests), full Indonesian text one tap away and shown first on Indonesian pages:
		// UU PDP Pasal 22 (4) requires the consent request in Bahasa Indonesia, English may be added.
		$t = array(
			'en' => array(
				'title'  => __( 'Your privacy', 'bagus' ),
				'text'   => sprintf( /* translators: %s: controller */ __( '%s uses essential cookies to run this website. With your permission we also use analytics cookies (Google Analytics) to understand how the site is used; this data may be processed outside Indonesia. You can change your choice at any time under “Cookie settings” in the footer.', 'bagus' ), $ctrl['name'] ),
				'policy' => __( 'Privacy Policy', 'bagus' ),
				'no'     => __( 'Essential only', 'bagus' ),
				'yes'    => __( 'Accept analytics', 'bagus' ),
				'switch' => 'Bahasa Indonesia',
			),
			'id' => array(
				'title'  => 'Privasi Anda',
				'text'   => sprintf( '%s memakai cookie yang diperlukan agar situs ini berfungsi. Dengan persetujuan Anda, kami juga memakai cookie analitik (Google Analytics) untuk memahami penggunaan situs; data ini dapat diproses di luar Indonesia. Pilihan dapat diubah kapan saja melalui “Cookie settings” di footer.', $ctrl['name'] ),
				'policy' => 'Kebijakan Privasi',
				'no'     => 'Hanya yang diperlukan',
				'yes'    => 'Setujui analitik',
				'switch' => 'English',
			),
		);
		$first = 0 === strpos( strtolower( get_locale() ), 'id' ) ? 'id' : 'en';
		?>
		<div class="consent" id="consent-banner" role="dialog" aria-modal="false" aria-labelledby="consent-title" aria-describedby="consent-text" hidden data-lang="<?php echo esc_attr( $first ); ?>" data-i18n="<?php echo esc_attr( wp_json_encode( $t ) ); ?>">
			<div class="consent__head">
				<span class="consent__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a9 9 0 1 0 9 9 3 3 0 0 1-3.5-3A3 3 0 0 1 14 5.5 3 3 0 0 1 12 3z"/><circle cx="8.5" cy="10" r=".9" fill="currentColor"/><circle cx="10" cy="15" r=".9" fill="currentColor"/><circle cx="15" cy="15" r=".9" fill="currentColor"/></svg></span>
				<h2 class="consent__title" id="consent-title" data-k="title"><?php echo esc_html( $t[ $first ]['title'] ); ?></h2>
				<button type="button" class="consent__lang" data-consent-lang data-k="switch"><?php echo esc_html( $t[ $first ]['switch'] ); ?></button>
			</div>
			<p class="consent__text" id="consent-text"><span data-k="text"><?php echo esc_html( $t[ $first ]['text'] ); ?></span>
				<?php if ( $policy ) : ?>
					<a href="<?php echo esc_url( $policy ); ?>" data-k="policy"><?php echo esc_html( $t[ $first ]['policy'] ); ?></a>
				<?php endif; ?>
			</p>
			<div class="consent__actions">
				<button type="button" class="consent__btn consent__btn--ghost" data-consent="necessary" data-k="no"><?php echo esc_html( $t[ $first ]['no'] ); ?></button>
				<button type="button" class="consent__btn consent__btn--primary" data-consent="all" data-k="yes"><?php echo esc_html( $t[ $first ]['yes'] ); ?></button>
			</div>
		</div>
		<script>
		(function () {
			var box = document.getElementById('consent-banner');
			if (!box) return;
			var i18n = JSON.parse(box.getAttribute('data-i18n') || '{}');
			var get = function () { try { return localStorage.getItem('bagus_consent'); } catch (e) { return null; } };
			var apply = function (v) {
				var g = v === 'all' ? 'granted' : 'denied';
				if (window.gtag) gtag('consent', 'update', { ad_storage: g, ad_user_data: g, ad_personalization: g, analytics_storage: g });
				if (typeof window.wp_set_consent === 'function') { wp_set_consent('statistics', v === 'all' ? 'allow' : 'deny'); wp_set_consent('marketing', v === 'all' ? 'allow' : 'deny'); }
			};
			var lang = function (l) {
				box.setAttribute('data-lang', l);
				box.setAttribute('lang', l);
				box.querySelectorAll('[data-k]').forEach(function (el) { var k = el.getAttribute('data-k'); if (i18n[l] && i18n[l][k]) el.textContent = i18n[l][k]; });
			};
			var show = function () { box.hidden = false; requestAnimationFrame(function () { box.classList.add('is-open'); }); };
			var hide = function () { box.classList.remove('is-open'); setTimeout(function () { box.hidden = true; }, 350); };
			lang(box.getAttribute('data-lang'));
			var v = get();
			if (v) { apply(v); } else { setTimeout(show, 900); }
			box.addEventListener('click', function (e) {
				if (e.target.closest('[data-consent-lang]')) { lang(box.getAttribute('data-lang') === 'en' ? 'id' : 'en'); return; }
				var b = e.target.closest('[data-consent]');
				if (!b) return;
				var choice = b.getAttribute('data-consent');
				try { localStorage.setItem('bagus_consent', choice); localStorage.setItem('bagus_consent_meta', JSON.stringify({ v: '<?php echo esc_js( BAGUS_PDP_NOTICE_VERSION ); ?>', t: new Date().toISOString(), lang: box.getAttribute('data-lang') })); } catch (err) {}
				apply(choice);
				hide();
			});
			document.addEventListener('click', function (e) {
				if (e.target.closest('[data-consent-open]')) { e.preventDefault(); show(); }
			});
		})();
		</script>
		<?php
	},
	5
);

/* --------------------------------------------------------------------------
 * Customizer: Privasi (UU PDP).
 * ------------------------------------------------------------------------ */

add_action(
	'customize_register',
	function ( $wp ) {
		$wp->add_section( 'bagus_pdp', array( 'title' => __( 'Privasi (UU PDP)', 'bagus' ), 'priority' => 160 ) );
		$wp->add_setting( 'bagus_pdp_controller', array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ) );
		$wp->add_control( 'bagus_pdp_controller', array( 'label' => __( 'Nama Pengendali Data (badan usaha, mis. PT …)', 'bagus' ), 'description' => __( 'Kosong = nama situs.', 'bagus' ), 'section' => 'bagus_pdp', 'type' => 'text' ) );
		$wp->add_setting( 'bagus_pdp_email', array( 'default' => '', 'sanitize_callback' => 'sanitize_email' ) );
		$wp->add_control( 'bagus_pdp_email', array( 'label' => __( 'Email kontak privasi', 'bagus' ), 'description' => __( 'Kosong = email pertama di data kontak.', 'bagus' ), 'section' => 'bagus_pdp', 'type' => 'email' ) );
		$wp->add_setting( 'bagus_pdp_retention', array( 'default' => 24, 'sanitize_callback' => 'absint' ) );
		$wp->add_control( 'bagus_pdp_retention', array( 'label' => __( 'Simpan entri formulir (bulan)', 'bagus' ), 'section' => 'bagus_pdp', 'type' => 'number', 'input_attrs' => array( 'min' => 1, 'max' => 120 ) ) );
		$wp->add_setting( 'bagus_pdp_banner', array( 'default' => true, 'sanitize_callback' => 'rest_sanitize_boolean' ) );
		$wp->add_control( 'bagus_pdp_banner', array( 'label' => __( 'Tampilkan banner persetujuan cookie (wajib bila ada Google Analytics / Pixel)', 'bagus' ), 'section' => 'bagus_pdp', 'type' => 'checkbox' ) );
	}
);

/* Form notices: English ⇄ Bahasa Indonesia switch (and the language sent with the consent proof). */
add_action(
	'wp_footer',
	function () {
		?>
		<script>
		document.addEventListener('click', function (e) {
			var o = e.target.closest('[data-pdp-open]'), d;
			if (o && (d = document.getElementById(o.getAttribute('data-pdp-open')))) { if (d.showModal) { d.showModal(); } else { d.setAttribute('open', ''); } return; }
			var c = e.target.closest('[data-pdp-close]');
			if (c) { d = c.closest('dialog'); if (d.close) { d.close(); } else { d.removeAttribute('open'); } return; }
			if (e.target.matches && e.target.matches('dialog.pdp-modal')) { e.target.close(); return; }
			var b = e.target.closest('[data-pdp-switch]');
			if (!b) return;
			var box = b.closest('.pdp-notice'), l = box.getAttribute('data-pdp-lang') === 'en' ? 'id' : 'en';
			box.setAttribute('data-pdp-lang', l);
			box.querySelectorAll('[lang="en"], [lang="id"]').forEach(function (el) { if (el.closest('[data-pdp-switch]')) return; el.hidden = el.getAttribute('lang') !== l; });
			box.querySelectorAll('[data-pdp-switch]').forEach(function (x) { x.setAttribute('aria-label', l === 'en' ? 'Tampilkan dalam Bahasa Indonesia' : 'Show in English'); });
			var f = box.querySelector('[name="pdp_lang"]'); if (f) f.value = l;
		});
		</script>
		<?php
	},
	6
);
