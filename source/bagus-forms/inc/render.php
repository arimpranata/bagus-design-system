<?php
/**
 * Front end: [bagus_form id="12"] / [bagus_form template="wedding"].
 *
 * Without JavaScript every step is shown and the form posts to admin-post.php.
 * With JavaScript it becomes a step-by-step form with a live summary and
 * an inline thank-you with the request number.
 *
 * @package BagusForms
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_register_style( 'bagus-forms', BAGUS_FORMS_URL . 'assets/forms.css', array(), BAGUS_FORMS_VERSION );
		wp_register_script( 'bagus-forms', BAGUS_FORMS_URL . 'assets/forms.js', array(), BAGUS_FORMS_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		// Load the stylesheet in <head> on pages that hold a form (no flash of unstyled form).
		$post = get_post();
		if ( is_singular() && $post && has_shortcode( (string) $post->post_content, 'bagus_form' ) ) {
			wp_enqueue_style( 'bagus-forms' );
		}
	}
);

/** Data controller details (Bagus theme settings when present). */
function bagus_forms_controller() {
	if ( function_exists( 'bagus_pdp_controller' ) ) {
		return bagus_pdp_controller();
	}
	return array( 'name' => get_bloginfo( 'name' ), 'email' => get_option( 'admin_email' ), 'address' => '' );
}

/** Language shown first. */
function bagus_forms_lang() {
	return 0 === strpos( strtolower( (string) get_locale() ), 'id' ) ? 'id' : 'en';
}

/**
 * UU PDP notice + consent (Pasal 20–24), placed in the form above the submit button.
 * Basis for the request itself: steps before a contract (Pasal 20 (2) b).
 * Separate, unticked boxes for health / diet data (Pasal 20 (2) a, 4 (2) a) and promotions.
 *
 * @param array  $form Definition.
 * @param string $uid  Id prefix.
 */
function bagus_forms_notice( $form, $uid ) {
	$ctrl      = bagus_forms_controller();
	$policy    = get_privacy_policy_url();
	$months    = max( 1, (int) bagus_forms_option( 'retention' ) );
	$first     = bagus_forms_lang();
	$labels    = array();
	$sensitive = array();
	foreach ( $form['fields'] as $f ) {
		if ( 'heading' === $f['type'] ) {
			continue;
		}
		$labels[] = strtolower( $f['label'] );
		if ( ! empty( $f['sensitive'] ) ) {
			$sensitive[] = strtolower( $f['label'] );
		}
	}
	$list   = implode( ', ', array_slice( $labels, 0, 40 ) );
	$button = $form['button'] ? $form['button'] : 'Send Request';
	$t      = array(
		'en' => array(
			'lead'    => sprintf( '%1$s uses the details in this form to answer your %2$s request and prepare an offer or reservation.', $ctrl['name'], strtolower( $form['title'] ) ),
			'policy'  => 'Privacy Policy',
			'details' => 'Personal data processing details',
			'items'   => array(
				'Legal basis:'                   => 'steps you ask for before a contract (Article 20 (2) b, Law No. 27 of 2022 on Personal Data Protection); health or diet details only with your consent (Article 20 (2) a).',
				'Purpose:'                       => 'to answer your request, prepare a quote, hold and arrange your booking, and contact you about it.',
				'Data:'                          => $list . '; the time of sending and the page; your IP and e-mail address in hashed form for spam protection (deleted within 24 hours).',
				'Recipients:'                    => 'our reservation and events team; this website’s hosting and e-mail providers as processors. Your data is never sold.',
				'Retention & processing period:' => sprintf( 'kept for at most %d months from sending, or until you ask for deletion, then deleted automatically.', $months ),
				'Your rights:'                   => 'to be informed, to access and get a copy, to correct, to delete, to withdraw consent, to restrict or object to processing, and to complain (Articles 5–14). We reply within 3 x 24 hours.',
				'Data controller:'               => $ctrl['name'] . ', ' . $ctrl['email'] . ( $ctrl['address'] ? ', ' . $ctrl['address'] : '' ),
			),
			'health'  => 'I agree that the health / diet details I entered (' . implode( ', ', $sensitive ) . ') are used only to prepare my meals and activities.',
			'promo'   => 'I would also like to receive news & promotions by e-mail (optional).',
			'note'    => sprintf( 'By pressing “%1$s” you ask %2$s to process the details above to answer your request.', $button, $ctrl['name'] ),
		),
		'id' => array(
			'lead'    => sprintf( '%1$s memakai data di form ini untuk menjawab permintaan %2$s Anda dan menyiapkan penawaran atau reservasi.', $ctrl['name'], strtolower( $form['title'] ) ),
			'policy'  => 'Kebijakan Privasi',
			'details' => 'Rincian pemrosesan data pribadi',
			'items'   => array(
				'Dasar pemrosesan:'                       => 'langkah yang Anda minta sebelum perjanjian (Pasal 20 ayat (2) huruf b UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi); data kesehatan atau diet hanya dengan persetujuan Anda (Pasal 20 ayat (2) huruf a).',
				'Tujuan:'                                 => 'menjawab permintaan, menyiapkan penawaran, mengatur reservasi, dan menghubungi Anda terkait hal tersebut.',
				'Jenis & rincian data:'                   => $list . '; waktu pengiriman dan halaman asal; alamat IP serta email dalam bentuk tersamar untuk pencegahan spam (dihapus dalam 24 jam).',
				'Penerima:'                               => 'tim reservasi dan acara kami; penyedia hosting dan email situs ini sebagai prosesor. Data tidak dijual.',
				'Masa retensi & jangka waktu pemrosesan:' => sprintf( 'disimpan paling lama %d bulan sejak dikirim, atau sampai Anda meminta penghapusan, lalu dihapus otomatis.', $months ),
				'Hak Anda:'                               => 'mendapat informasi, mengakses dan memperoleh salinan, memperbaiki, menghapus, menarik persetujuan, membatasi atau menolak pemrosesan, serta mengajukan keberatan (Pasal 5–14). Permintaan dijawab paling lama 3 x 24 jam.',
				'Kontak pengendali:'                      => $ctrl['name'] . ', ' . $ctrl['email'] . ( $ctrl['address'] ? ', ' . $ctrl['address'] : '' ),
			),
			'health'  => 'Saya setuju data kesehatan / diet yang saya isi (' . implode( ', ', $sensitive ) . ') dipakai hanya untuk menyiapkan makanan dan kegiatan saya.',
			'promo'   => 'Saya juga ingin menerima email kabar & promosi (opsional).',
			'note'    => sprintf( 'Dengan menekan “%1$s”, Anda meminta %2$s memproses data di atas untuk menjawab permintaan Anda.', $button, $ctrl['name'] ),
		),
	);
	$span = function ( $key ) use ( $t, $first ) {
		$o = '';
		foreach ( array( 'en', 'id' ) as $l ) {
			$o .= '<span lang="' . $l . '"' . ( $l === $first ? '' : ' hidden' ) . '>' . esc_html( $t[ $l ][ $key ] ) . '</span>';
		}
		return $o;
	};
	ob_start();
	?>
	<div class="pdp-notice bf-notice" data-pdp-lang="<?php echo esc_attr( $first ); ?>">
		<button type="button" class="pdp-notice__switch" data-pdp-switch aria-label="<?php echo esc_attr( 'en' === $first ? 'Tampilkan dalam Bahasa Indonesia' : 'Show in English' ); ?>"><span lang="id">Bahasa Indonesia</span><span lang="en">English</span></button>
		<?php foreach ( array( 'en', 'id' ) as $l ) : ?>
			<div class="pdp-notice__lang" lang="<?php echo esc_attr( $l ); ?>"<?php echo $l === $first ? '' : ' hidden'; ?>>
				<p class="pdp-notice__lead"><?php echo esc_html( $t[ $l ]['lead'] ); ?><?php if ( $policy ) : ?> <a href="<?php echo esc_url( $policy ); ?>"><?php echo esc_html( $t[ $l ]['policy'] ); ?></a><?php endif; ?></p>
				<details class="pdp-notice__details">
					<summary><?php echo esc_html( $t[ $l ]['details'] ); ?></summary>
					<ul>
						<?php foreach ( $t[ $l ]['items'] as $k => $v ) : ?>
							<li><strong><?php echo esc_html( $k ); ?></strong> <?php echo esc_html( $v ); ?></li>
						<?php endforeach; ?>
					</ul>
				</details>
			</div>
		<?php endforeach; ?>
		<?php if ( $sensitive ) : ?>
			<label class="pdp-consent bf-consent-health" for="<?php echo esc_attr( $uid ); ?>-pdp-health" data-bf-health>
				<input type="checkbox" id="<?php echo esc_attr( $uid ); ?>-pdp-health" name="pdp_consent_health" value="1">
				<span><?php echo $span( 'health' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			</label>
		<?php endif; ?>
		<label class="pdp-consent" for="<?php echo esc_attr( $uid ); ?>-pdp-marketing">
			<input type="checkbox" id="<?php echo esc_attr( $uid ); ?>-pdp-marketing" name="pdp_consent_marketing" value="1">
			<span><?php echo $span( 'promo' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
		</label>
		<input type="hidden" name="pdp_context" value="booking">
		<input type="hidden" name="pdp_notice_version" value="<?php echo esc_attr( BAGUS_FORMS_NOTICE_VERSION ); ?>">
		<input type="hidden" name="pdp_lang" value="<?php echo esc_attr( $first ); ?>">
		<p class="pdp-notice__button-note"><?php echo $span( 'note' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Fields of one step, laid out in full rows: small fields of the same kind that
 * sit next to each other (participant counts, room counts, date + time) share one
 * row that is always filled. "Number of rooms requested (Superior villa)" ×3 shows
 * one sub-title "Number of rooms requested" with "Superior villa" as the label.
 *
 * @param array  $fields Fields.
 * @param string $uid    Id prefix.
 * @return string
 */
function bagus_forms_fields_html( $fields, $uid ) {
	$kind = function ( $f ) {
		if ( ! in_array( $f['type'], array( 'number', 'date', 'time' ), true ) || (int) $f['width'] > 33 && 'number' !== $f['type'] ) {
			return '';
		}
		if ( (int) $f['width'] >= 50 ) {
			return '';
		}
		return ( 'number' === $f['type'] ? 'n' : 'when' ) . (int) $f['width'];
	};
	$out = '';
	$run = array();
	$key = '';
	$flush = function () use ( &$run, &$out, $uid ) {
		if ( ! $run ) {
			return;
		}
		if ( 1 === count( $run ) ) {
			$out .= bagus_forms_field_html( $run[0], $uid );
			$run  = array();
			return;
		}
		// Shared "Prefix (Item)" labels → sub-title + short labels.
		$prefix = null;
		foreach ( $run as $f ) {
			if ( ! preg_match( '/^(.+?)\s*\(([^()]+)\)\s*$/', $f['label'], $m ) || ( null !== $prefix && strtolower( $m[1] ) !== strtolower( $prefix ) ) ) {
				$prefix = false;
				break;
			}
			$prefix = $m[1];
		}
		if ( $prefix ) {
			$out .= '<h4 class="bf-subhead bf-subhead--row">' . esc_html( $prefix ) . '</h4>';
			foreach ( $run as &$f ) {
				preg_match( '/\(([^()]+)\)\s*$/', $f['label'], $m );
				$f['short'] = ucfirst( trim( $m[1] ) );
			}
			unset( $f );
		}
		$cols = min( 4, count( $run ) );
		$out .= '<div class="bf-row" style="--bf-cols:' . (int) $cols . '">';
		foreach ( $run as $f ) {
			$out .= bagus_forms_field_html( $f, $uid );
		}
		$out .= '</div>';
		$run = array();
	};
	foreach ( $fields as $f ) {
		$k = 'heading' === $f['type'] ? '' : $kind( $f );
		if ( '' === $k || $k !== $key ) {
			$flush();
		}
		if ( '' === $k ) {
			$out .= bagus_forms_field_html( $f, $uid );
			$key  = '';
			continue;
		}
		$run[] = $f;
		$key   = $k;
	}
	$flush();
	return $out;
}

/** One input. */
function bagus_forms_field_html( $f, $uid ) {
	$id   = $uid . '-' . $f['id'];
	$name = 'bf[' . $f['id'] . ']';
	$req  = ! empty( $f['required'] ) ? ' required' : '';
	$star = ! empty( $f['required'] ) ? ' <span class="bf-req" aria-hidden="true">*</span>' : '';
	$cls  = 'bf-field bf-field--' . $f['type'] . ' bf-w' . (int) $f['width'];
	$l    = strtolower( $f['label'] );
	$data = '';
	if ( preg_match( '/^specify|please specify|if other/i', $f['label'] ) ) {
		$data .= ' data-bf-other';
	}
	if ( ! empty( $f['sensitive'] ) ) {
		$data .= ' data-bf-sensitive';
	}
	if ( 'date' === $f['type'] ) {
		$data .= preg_match( '/\bend\b|check-?out|until|departure/', $l ) ? ' data-bf-date="end"' : ( preg_match( '/start|check-?in|arrival|ceremony|event/', $l ) ? ' data-bf-date="start"' : '' );
	}
	if ( 'heading' === $f['type'] ) {
		return '<h4 class="bf-subhead">' . esc_html( bagus_forms_step_title( $f['label'], 1, '' ) ) . '</h4>';
	}
	ob_start();
	echo '<div class="' . esc_attr( $cls ) . '"' . $data . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
	if ( in_array( $f['type'], array( 'radio', 'checkbox' ), true ) ) {
		echo '<fieldset class="bf-choices"><legend>' . esc_html( $f['label'] ) . $star . '</legend><div class="bf-chips">'; // phpcs:ignore WordPress.Security.EscapeOutput
		foreach ( $f['options'] as $i => $o ) {
			$multi = 'checkbox' === $f['type'];
			printf(
				'<label class="bf-chip"><input type="%1$s" name="%2$s" value="%3$s"%4$s><span>%5$s</span></label>',
				esc_attr( $f['type'] ),
				esc_attr( $name . ( $multi ? '[]' : '' ) ),
				esc_attr( $o ),
				( ! $multi && $req && 0 === $i ) ? ' required' : '',
				esc_html( $o )
			);
		}
		echo '</div></fieldset></div>';
		return ob_get_clean();
	}
	$shown = $f['short'] ?? $f['label'];
	echo '<label for="' . esc_attr( $id ) . '" data-full="' . esc_attr( $f['label'] ) . '">' . esc_html( $shown ) . $star . '</label>'; // phpcs:ignore WordPress.Security.EscapeOutput
	switch ( $f['type'] ) {
		case 'select':
			echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . $req . '><option value="">' . esc_html__( 'Please choose…', 'bagus-forms' ) . '</option>'; // phpcs:ignore WordPress.Security.EscapeOutput
			foreach ( $f['options'] as $o ) {
				echo '<option>' . esc_html( $o ) . '</option>';
			}
			echo '</select>';
			break;
		case 'textarea':
			echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="3" maxlength="3000"' . $req . '></textarea>'; // phpcs:ignore WordPress.Security.EscapeOutput
			break;
		case 'number':
			$min   = (int) ( $f['min'] ?? 0 );
			$skey  = bagus_forms_stock_key( $f['label'] );
			$stock = bagus_forms_stock();
			$left  = array_key_exists( $skey, $stock ) ? (int) $stock[ $skey ] : null;
			if ( null !== $left ) {
				echo '<span class="bf-left' . ( $left < 1 ? ' is-out' : '' ) . '" data-bf-left>' . esc_html( $left < 1 ? __( 'Fully booked', 'bagus-forms' ) : sprintf( /* translators: %d: rooms left */ _n( '%d left', '%d left', $left, 'bagus-forms' ), $left ) ) . '</span>';
			}
			printf(
				'<div class="bf-stepper"><button type="button" class="bf-step-btn" data-bf-dec aria-label="%1$s">−</button><input id="%2$s" type="number" inputmode="numeric" name="%3$s" min="%4$d" max="%7$d" step="1" value="%4$d" data-bf-stock="%8$s"%5$s%9$s><button type="button" class="bf-step-btn" data-bf-inc aria-label="%6$s">+</button></div>',
				esc_attr__( 'Less', 'bagus-forms' ),
				esc_attr( $id ),
				esc_attr( $name ),
				$min, // phpcs:ignore WordPress.Security.EscapeOutput
				$req, // phpcs:ignore WordPress.Security.EscapeOutput
				esc_attr__( 'More', 'bagus-forms' ),
				null !== $left ? max( 0, $left ) : 999,
				esc_attr( $skey ),
				( null !== $left && $left < 1 ) ? ' disabled' : ''
			);
			break;
		default:
			$type = 'country' === $f['type'] ? 'text' : $f['type'];
			$ac   = array( 'email' => 'email', 'tel' => 'tel', 'url' => 'url', 'country' => 'country-name' )[ $f['type'] ] ?? ( preg_match( '/^(full )?name$|person in charge|leader/', $l ) ? 'name' : ( preg_match( '/company|organi[sz]ation/', $l ) ? 'organization' : 'off' ) );
			$min  = 'date' === $f['type'] ? ' min="' . esc_attr( wp_date( 'Y-m-d' ) ) . '"' : '';
			printf(
				'<input id="%1$s" type="%2$s" name="%3$s" autocomplete="%4$s" maxlength="200"%5$s%6$s>',
				esc_attr( $id ),
				esc_attr( $type ),
				esc_attr( $name ),
				esc_attr( $ac ),
				$min, // phpcs:ignore WordPress.Security.EscapeOutput
				$req // phpcs:ignore WordPress.Security.EscapeOutput
			);
	}
	echo '</div>';
	return ob_get_clean();
}

/**
 * Render a form.
 *
 * @param array $form Definition from bagus_forms_get().
 * @return string
 */
function bagus_forms_render( $form ) {
	static $n = 0;
	$n++;
	wp_enqueue_style( 'bagus-forms' );
	wp_enqueue_script( 'bagus-forms' );
	$uid    = 'bf' . $n;
	$steps  = bagus_forms_steps( $form['fields'] );
	foreach ( $steps as $i => $st ) {
		$steps[ $i ]['title'] = bagus_forms_step_title( $st['title'], $i, $form['title'] );
	}
	$button = $form['button'] ? $form['button'] : __( 'Send Request', 'bagus-forms' );
	$status = isset( $_GET['bagus_form'], $_GET['bf_id'] ) && $_GET['bf_id'] === 'bf' . $n ? sanitize_key( wp_unslash( $_GET['bagus_form'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$ref    = isset( $_GET['bf_ref'] ) ? sanitize_text_field( wp_unslash( $_GET['bf_ref'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$key    = $form['id'] ? (string) $form['id'] : 'tpl:' . $form['slug'];
	ob_start();
	?>
	<div class="bf" id="<?php echo esc_attr( $uid ); ?>" data-bf<?php echo function_exists( 'bagus_pdp_notice' ) ? '' : ' data-bf-switch'; ?>>
		<form class="bf-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" aria-label="<?php echo esc_attr( $form['title'] ); ?>"<?php echo 'ok' === $status ? ' hidden' : ''; ?>>
			<input type="hidden" name="action" value="bagus_form">
			<input type="hidden" name="bf_form" value="<?php echo esc_attr( $key ); ?>">
			<input type="hidden" name="bf_back" value="<?php echo esc_url( home_url( add_query_arg( array() ) ) ); ?>">
			<input type="hidden" name="bf_uid" value="<?php echo esc_attr( $uid ); ?>">
			<div class="bf-hp" aria-hidden="true"><label>Company website <input type="text" name="bf_website" tabindex="-1" autocomplete="off"></label></div>
			<?php if ( count( $steps ) > 1 ) : ?>
				<ol class="bf-progress" hidden>
					<?php foreach ( $steps as $i => $s ) : ?>
						<li data-bf-goto="<?php echo (int) $i; ?>"><span class="bf-progress__n"><?php echo (int) $i + 1; ?></span><span class="bf-progress__t"><?php echo esc_html( $s['title'] ? $s['title'] : sprintf( /* translators: %d step */ __( 'Step %d', 'bagus-forms' ), $i + 1 ) ); ?></span></li>
					<?php endforeach; ?>
					<li data-bf-goto="<?php echo count( $steps ); ?>"><span class="bf-progress__n"><?php echo count( $steps ) + 1; ?></span><span class="bf-progress__t"><?php esc_html_e( 'Review & Send', 'bagus-forms' ); ?></span></li>
				</ol>
			<?php endif; ?>
			<?php foreach ( $steps as $i => $s ) : ?>
				<fieldset class="bf-step" data-bf-step="<?php echo (int) $i; ?>">
					<?php if ( $s['title'] ) : ?><legend class="bf-step__title"><?php echo esc_html( $s['title'] ); ?></legend><?php endif; ?>
					<div class="bf-grid">
						<?php
						echo bagus_forms_fields_html( $s['fields'], $uid ); // phpcs:ignore WordPress.Security.EscapeOutput
						?>
					</div>
					<?php if ( count( $steps ) > 1 ) : ?>
						<div class="bf-nav" hidden>
							<?php if ( $i ) : ?><button type="button" class="bf-back" data-bf-prev><?php esc_html_e( 'Back', 'bagus-forms' ); ?></button><?php endif; ?>
							<button type="button" class="btn btn--primary bf-next" data-bf-next><span><?php esc_html_e( 'Continue', 'bagus-forms' ); ?></span></button>
						</div>
					<?php endif; ?>
				</fieldset>
			<?php endforeach; ?>
			<fieldset class="bf-step bf-step--review" data-bf-step="<?php echo count( $steps ); ?>">
				<legend class="bf-step__title"><?php esc_html_e( 'Review & Send', 'bagus-forms' ); ?></legend>
				<dl class="bf-summary" data-bf-summary hidden></dl>
				<?php echo bagus_forms_notice( $form, $uid ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<noscript><p class="bf-msg"><?php esc_html_e( 'Please turn on JavaScript to send this form, or e-mail us directly.', 'bagus-forms' ); ?></p></noscript>
				<p class="bf-msg" role="alert" aria-live="assertive"><?php echo 'error' === $status ? esc_html__( 'Please check the form and try again.', 'bagus-forms' ) : ''; ?></p>
				<div class="bf-nav bf-nav--send">
					<?php if ( count( $steps ) > 1 ) : ?><button type="button" class="bf-back" data-bf-prev hidden><?php esc_html_e( 'Back', 'bagus-forms' ); ?></button><?php endif; ?>
					<button type="submit" class="btn btn--primary bf-submit"><span><?php echo esc_html( $button ); ?></span></button>
				</div>
			</fieldset>
		</form>
		<div class="bf-done" role="status" tabindex="-1"<?php echo 'ok' === $status ? '' : ' hidden'; ?>>
			<svg class="bf-done__icon" viewBox="0 0 48 48" aria-hidden="true"><circle cx="24" cy="24" r="22" fill="none" stroke="currentColor" stroke-width="2"/><path d="M14 25l7 7 13-15" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
			<h3 class="bf-done__title"><?php esc_html_e( 'Thank you, your request has been sent', 'bagus-forms' ); ?></h3>
			<p class="bf-done__ref"><?php esc_html_e( 'Request number', 'bagus-forms' ); ?>: <strong data-bf-ref><?php echo esc_html( $ref ); ?></strong></p>
			<p class="bf-done__text" data-bf-done-text><?php echo esc_html( $form['success'] ? $form['success'] : __( 'Our team will reply by e-mail within 24 hours with availability and an offer. A copy of your request is on its way to your inbox.', 'bagus-forms' ) ); ?></p>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

add_shortcode(
	'bagus_form',
	function ( $atts ) {
		$atts = shortcode_atts( array( 'id' => '', 'form' => '', 'template' => '', 'title' => '' ), $atts, 'bagus_form' );
		$form = null;
		if ( $atts['id'] || $atts['form'] ) {
			$form = bagus_forms_get( $atts['id'] ? absint( $atts['id'] ) : $atts['form'] );
		}
		if ( ! $form && $atts['template'] ) {
			$form = bagus_forms_template( sanitize_key( $atts['template'] ) );
		}
		if ( ! $form || ! $form['fields'] ) {
			return current_user_can( 'edit_pages' ) ? '<p class="bf-missing">' . esc_html__( 'Booking form not found.', 'bagus-forms' ) . '</p>' : '';
		}
		if ( $atts['title'] ) {
			$form['title'] = sanitize_text_field( $atts['title'] );
		}
		return bagus_forms_render( $form );
	}
);
