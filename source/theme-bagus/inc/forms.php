<?php
/**
 * Native lead forms (mailing list + download gate) — replaces the old
 * page-builder forms without any plugin. Works without JavaScript
 * (admin-post.php + redirect) and is enhanced with fetch() in app.js.
 *
 * @package Bagus
 */

defined( 'ABSPATH' ) || exit;

/** Download files configured in the Customizer. */
function bagus_download_files() {
	$files = array();
	foreach ( array(
		'factsheet' => 'Factsheet',
		'brochure'  => 'E-Brochure',
		'press'     => 'Press Release',
	) as $key => $label ) {
		$url = get_theme_mod( 'bagus_file_' . $key, '' );
		if ( $url ) {
			$files[] = array( 'label' => $label, 'url' => $url );
		}
	}
	return $files;
}

/**
 * Render a lead form.
 *
 * @param string $type newsletter|download.
 * @param string $id   Unique id prefix.
 */
function bagus_lead_form( $type = 'newsletter', $id = 'lead' ) {
	$status = isset( $_GET['bagus_lead'] ) ? sanitize_key( wp_unslash( $_GET['bagus_lead'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	?>
	<form class="lead-form lead-form--<?php echo esc_attr( $type ); ?>" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-lead-form data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
		<input type="hidden" name="action" value="bagus_lead">
		<input type="hidden" name="type" value="<?php echo esc_attr( $type ); ?>">
		<input type="hidden" name="back" value="<?php echo esc_url( home_url( add_query_arg( array() ) ) ); ?>">
		<?php wp_nonce_field( 'bagus_lead', '_bagus_nonce' ); ?>
		<div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
		<?php if ( 'contact' === $type ) : ?>
			<div class="field-grid">
				<p class="field"><label for="<?php echo esc_attr( $id ); ?>-name"><?php esc_html_e( 'Name', 'bagus' ); ?></label><input id="<?php echo esc_attr( $id ); ?>-name" type="text" name="name" required autocomplete="name"></p>
				<p class="field"><label for="<?php echo esc_attr( $id ); ?>-email"><?php esc_html_e( 'Email', 'bagus' ); ?></label><input id="<?php echo esc_attr( $id ); ?>-email" type="email" name="email" required autocomplete="email" inputmode="email"></p>
				<p class="field field--full"><label for="<?php echo esc_attr( $id ); ?>-subject"><?php esc_html_e( 'Subject', 'bagus' ); ?></label>
					<select id="<?php echo esc_attr( $id ); ?>-subject" name="subject">
						<?php foreach ( apply_filters( 'bagus_contact_subjects', array( __( 'General Information', 'bagus' ), __( 'Reservation', 'bagus' ), __( 'Wedding & Event', 'bagus' ), __( 'Group Retreat', 'bagus' ) ) ) as $subject ) : ?>
							<option><?php echo esc_html( $subject ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<p class="field field--full"><label for="<?php echo esc_attr( $id ); ?>-message"><?php esc_html_e( 'Message', 'bagus' ); ?></label><textarea id="<?php echo esc_attr( $id ); ?>-message" name="message" rows="6" required></textarea></p>
			</div>
			<?php echo bagus_pdp_notice( 'contact', $id ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<button type="submit" class="btn btn--primary"><span><?php esc_html_e( 'Send Message', 'bagus' ); ?></span><?php echo bagus_icon( 'arrow-right' ); // phpcs:ignore ?></button>
		<?php else : ?>
			<label class="sr-only" for="<?php echo esc_attr( $id ); ?>-email"><?php esc_html_e( 'Email', 'bagus' ); ?></label>
			<?php echo bagus_pdp_notice( 'download' === $type ? 'download' : 'newsletter', $id ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<div class="lead-form__row">
				<input id="<?php echo esc_attr( $id ); ?>-email" type="email" name="email" required autocomplete="email" inputmode="email" placeholder="<?php esc_attr_e( 'Email', 'bagus' ); ?>">
				<button type="submit" class="btn btn--primary"><span><?php echo 'newsletter' === $type ? esc_html__( 'Join', 'bagus' ) : esc_html__( 'Submit', 'bagus' ); ?></span></button>
			</div>
		<?php endif; ?>
		<p class="lead-form__msg" role="status" aria-live="polite"><?php
		if ( 'ok' === $status ) {
			esc_html_e( 'Thank you! Your e-mail has been received.', 'bagus' );
		} elseif ( 'error' === $status ) {
			esc_html_e( 'Your message was not sent. Please check your details and try again, or e-mail us directly.', 'bagus' );
		}
		?></p>
		<noscript><p class="lead-form__msg"><?php esc_html_e( 'Please turn on JavaScript to send this form, or e-mail us directly.', 'bagus' ); ?></p></noscript>
		<?php if ( 'download' === $type ) : ?>
			<ul class="lead-form__files" <?php echo 'ok' === $status ? '' : 'hidden'; ?>>
				<?php foreach ( bagus_download_files() as $file ) : ?>
					<li><a class="btn btn--ghost" href="<?php echo esc_url( $file['url'] ); ?>" download target="_blank" rel="noopener"><?php echo bagus_icon( 'download' ); // phpcs:ignore ?><span><?php echo esc_html( $file['label'] ); ?></span></a></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</form>
	<?php
}

/**
 * Send a plain-text e-mail: wp_mail() (uses an SMTP plugin when installed),
 * PHP mail() as a fallback. From an address on the site's own domain, Reply-To as given.
 *
 * @return bool
 */
function bagus_send_mail( $to, $subject, $body, $reply_to = '', $reply_name = '' ) {
	if ( function_exists( 'bagus_forms_send' ) ) { // Bagus Booking Forms installed: same sender settings.
		$r = bagus_forms_send( $to, $subject, $body, $reply_to, $reply_name );
		return $r['ok'];
	}
	$clean = fn( $s ) => trim( str_replace( array( "\r", "\n", '<', '>', '"' ), '', (string) $s ) );
	$host  = preg_replace( '/^(?:www|dev|staging|stg|stage|test)\d*\./', '', strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) );
	$from  = 'noreply@' . $host;
	$head  = array( 'From: ' . $clean( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ) . ' <' . $from . '>', 'Content-Type: text/plain; charset=UTF-8' );
	if ( is_email( $reply_to ) ) {
		$head[] = 'Reply-To: ' . ( $reply_name ? $clean( $reply_name ) . ' ' : '' ) . '<' . $reply_to . '>';
	}
	$to = array_values( array_filter( array_map( 'sanitize_email', is_array( $to ) ? $to : explode( ',', (string) $to ) ), 'is_email' ) );
	if ( ! $to ) {
		return false;
	}
	if ( wp_mail( $to, $subject, $body, $head ) ) {
		return true;
	}
	if ( ! function_exists( 'mail' ) ) {
		return false;
	}
	$ok = true;
	foreach ( $to as $rcpt ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions -- fallback when wp_mail fails.
		$ok = @mail( $rcpt, '=?UTF-8?B?' . base64_encode( $subject ) . '?=', $body, implode( "\r\n", array_merge( $head, array( 'MIME-Version: 1.0', 'Content-Transfer-Encoding: 8bit' ) ) ), '-f' . $from ) && $ok;
	}
	return $ok;
}

/**
 * Handle a submission. Returns [ok(bool), message(string), retry(bool)]; retry = a new token is needed.
 *
 * @return array
 */
function bagus_handle_lead() {
	// Nonces are only meaningful for logged-in users; for visitors they would break
	// behind page caches, so visitors are protected by inc/guard.php and the honeypot.
	if ( is_user_logged_in() && ( ! isset( $_POST['_bagus_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_bagus_nonce'] ) ), 'bagus_lead' ) ) ) {
		return array( false, __( 'Session expired, please reload the page.', 'bagus' ) );
	}
	if ( ! empty( $_POST['website'] ) ) { // Honeypot.
		return array( true, '' );
	}
	$stop = bagus_guard_gate();
	if ( $stop ) {
		return array( false, $stop, true );
	}
	$email = isset( $_POST['email'] ) && is_string( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$type  = isset( $_POST['type'] ) && in_array( $_POST['type'], array( 'download', 'contact' ), true ) ? sanitize_key( $_POST['type'] ) : 'newsletter';
	$raw   = array(); // As sent: link code is still visible here.
	foreach ( array( 'name' => 120, 'subject' => 150, 'message' => 5000 ) as $k => $max ) {
		$raw[ $k ] = isset( $_POST[ $k ] ) && is_string( $_POST[ $k ] ) ? mb_substr( wp_unslash( $_POST[ $k ] ), 0, $max ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitised below.
	}
	$name = sanitize_text_field( $raw['name'] );
	$subj = sanitize_text_field( $raw['subject'] );
	$msg  = sanitize_textarea_field( $raw['message'] );
	if ( ! is_email( $email ) || ! bagus_guard_mail_domain_ok( $email ) ) {
		return array( false, __( 'Please enter a valid e-mail address.', 'bagus' ) );
	}
	if ( 'contact' === $type && ( '' === $name || '' === trim( $msg ) ) ) {
		return array( false, __( 'Please enter your name and message.', 'bagus' ) );
	}
	$consent = bagus_pdp_consent_record( $type ); // UU PDP Pasal 20–24.
	if ( is_wp_error( $consent ) ) {
		return array( false, $consent->get_error_message() );
	}

	// At most 6 messages an hour from one connection.
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	if ( bagus_guard_over( 'l', $ip, 6, HOUR_IN_SECONDS ) ) {
		return array( false, __( 'Too many attempts, please try again later or e-mail us directly.', 'bagus' ) );
	}
	bagus_guard_spend();
	$done = array( true, 'download' === $type ? __( 'Thank you! Your downloads are ready below.', 'bagus' ) : __( 'Thank you! Your e-mail has been received.', 'bagus' ) );
	if ( 'contact' === $type ) {
		$done[1] = __( 'Thank you! Your message has been sent. We will get back to you as soon as possible.', 'bagus' );
	}
	if ( bagus_guard_repeat( $email, $type . '|' . $subj . '|' . $msg ) ) {
		return $done; // Already received today.
	}
	$spam = bagus_guard_spam_reason( $email, $raw['name'], array( $raw['subject'], $raw['message'] ) );

	$leads   = get_option( 'bagus_leads', array() );
	$leads   = is_array( $leads ) ? $leads : array();
	$leads[] = array_filter( array( 'email' => $email, 'type' => $type, 'date' => current_time( 'mysql' ), 'name' => $name, 'subject' => $subj, 'message' => $msg, 'consent' => $consent, 'spam' => $spam ) );
	update_option( 'bagus_leads', bagus_leads_trim( $leads ), false );
	if ( $spam ) {
		return $done; // Kept under Tools → Bagus leads → Spam; no e-mail to anyone.
	}

	$to      = get_theme_mod( 'bagus_leads_email', '' );
	$to      = $to ? $to : get_option( 'admin_email' );
	$site    = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$page    = isset( $_POST['back'] ) ? esc_url_raw( wp_unslash( $_POST['back'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$details = sprintf( "E-mail: %s\nForm: %s\nPage: %s", $email, $type, $page )
		. ( $name ? "\nName: " . $name : '' ) . ( $subj ? "\nSubject: " . $subj : '' ) . ( $msg ? "\n\nMessage:\n" . $msg : '' )
		. "\n\nConsent: " . ( $consent['purposes'] ? implode( ', ', $consent['purposes'] ) : '-' ) . ' (' . $consent['version'] . ')';
	/* translators: 1: site name, 2: form type */
	bagus_send_mail( $to, sprintf( __( '[%1$s] New %2$s message', 'bagus' ), $site, $type ), $details, $email, $name );
	// The sender gets a copy of a contact message.
	if ( 'contact' === $type && bagus_guard_may_answer( $email ) ) {
		$ctrl = function_exists( 'bagus_pdp_controller' ) ? bagus_pdp_controller() : array( 'email' => $to );
		bagus_send_mail(
			$email,
			/* translators: %s: site name */
			sprintf( __( '%s — we received your message', 'bagus' ), $site ),
			sprintf(
				"Dear %s,\n\nThank you for contacting us. We will reply as soon as possible.\n\n%sWarm regards,\n%s\n",
				$name ? $name : 'guest',
				bagus_guard_links( $subj . ' ' . $msg ) ? '' : "Your message:\n" . ( $subj ? $subj . "\n" : '' ) . $msg . "\n\n", // Links are never mailed on to an unchecked address.
				$site
			),
			$ctrl['email'],
			$site
		);
	}

	return $done;
}

/** Keep the newest 2000 messages, of which at most 200 marked as spam and none of those older than 30 days. */
function bagus_leads_trim( $leads ) {
	$spam  = 0;
	$limit = strtotime( '-30 days', current_time( 'timestamp' ) ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp
	$keep  = array();
	foreach ( array_reverse( $leads ) as $l ) {
		if ( ! empty( $l['spam'] ) && ( ++$spam > 200 || strtotime( (string) ( $l['date'] ?? '' ) ) < $limit ) ) {
			continue;
		}
		$keep[] = $l;
	}
	return array_slice( array_reverse( $keep ), -2000 );
}

/** No-JS submit. */
function bagus_lead_post() {
	list( $ok ) = bagus_handle_lead();
	$back       = isset( $_POST['back'] ) ? esc_url_raw( wp_unslash( $_POST['back'] ) ) : home_url( '/' ); // phpcs:ignore WordPress.Security.NonceVerification
	$anchor     = array( 'download' => '#downloads', 'contact' => '#contact-form-title' )[ sanitize_key( $_POST['type'] ?? '' ) ] ?? '#newsletter'; // phpcs:ignore
	wp_safe_redirect( add_query_arg( 'bagus_lead', $ok ? 'ok' : 'error', $back ) . $anchor );
	exit;
}
add_action( 'admin_post_bagus_lead', 'bagus_lead_post' );
add_action( 'admin_post_nopriv_bagus_lead', 'bagus_lead_post' );

/** fetch() submit. */
function bagus_lead_ajax() {
	list( $ok, $msg, $retry ) = array_pad( bagus_handle_lead(), 3, false );
	$files            = ( $ok && isset( $_POST['type'] ) && 'download' === $_POST['type'] ) ? bagus_download_files() : array(); // phpcs:ignore WordPress.Security.NonceVerification
	wp_send_json( array( 'ok' => $ok, 'message' => $msg, 'files' => $files, 'retry' => $retry ), $ok ? 200 : 400 );
}
add_action( 'wp_ajax_bagus_lead', 'bagus_lead_ajax' );
add_action( 'wp_ajax_nopriv_bagus_lead', 'bagus_lead_ajax' );

/** Tools → Bagus leads (view + CSV export). */
add_action(
	'admin_menu',
	function () {
		add_management_page(
			__( 'Bagus leads', 'bagus' ),
			__( 'Bagus leads', 'bagus' ),
			'manage_options',
			'bagus-leads',
			function () {
				$all   = array_reverse( (array) get_option( 'bagus_leads', array() ) );
				$view  = isset( $_GET['view'] ) && 'spam' === $_GET['view'] ? 'spam' : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$spam  = array_filter( $all, fn( $l ) => ! empty( $l['spam'] ) );
				$leads = $view ? $spam : array_filter( $all, fn( $l ) => empty( $l['spam'] ) );
				$base  = admin_url( 'tools.php?page=bagus-leads' );
				echo '<div class="wrap"><h1>' . esc_html__( 'Bagus leads', 'bagus' ) . '</h1>';
				printf(
					'<ul class="subsubsub"><li><a href="%1$s"%2$s>%3$s (%4$d)</a> | </li><li><a href="%5$s"%6$s>%7$s (%8$d)</a></li></ul><br class="clear">',
					esc_url( $base ),
					$view ? '' : ' class="current"',
					esc_html__( 'Messages', 'bagus' ),
					count( $all ) - count( $spam ),
					esc_url( $base . '&view=spam' ),
					$view ? ' class="current"' : '',
					esc_html__( 'Spam', 'bagus' ),
					count( $spam )
				);
				if ( $view ) {
					echo '<p>' . esc_html__( 'Messages that look like spam. They were not e-mailed and are deleted after 30 days. Have a look now and then: a real guest can end up here.', 'bagus' ) . '</p>';
				}
				$csv = 'email,type,date,consent_purposes,consent_version,consent_time' . "\n";
				foreach ( $leads as $l ) {
					$c    = (array) ( $l['consent'] ?? array() );
					$csv .= sprintf( "%s,%s,%s,%s,%s,%s\n", preg_match( '/^[=+\-@]/', $l['email'] ) ? "'" . $l['email'] : $l['email'], $l['type'], $l['date'], implode( ' ', (array) ( $c['purposes'] ?? array() ) ), $c['version'] ?? '', $c['time'] ?? '' );
				}
				echo '<p><a class="button" download="leads.csv" href="data:text/csv;charset=utf-8,' . rawurlencode( $csv ) . '">' . esc_html__( 'Export CSV', 'bagus' ) . '</a></p>';
				echo '<table class="widefat striped"><thead><tr><th>Email</th><th>Form</th><th>Date</th><th>Name</th><th>Message</th><th>Consent</th></tr></thead><tbody>';
				foreach ( $leads as $l ) {
					$c = (array) ( $l['consent'] ?? array() );
					printf( '<tr><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>', esc_html( $l['email'] ), esc_html( $l['type'] ), esc_html( $l['date'] ), esc_html( $l['name'] ?? '' ), esc_html( trim( ( $l['subject'] ?? '' ) . ' ' . ( $l['message'] ?? '' ) . ( empty( $l['spam'] ) ? '' : ' [' . $l['spam'] . ']' ) ) ), esc_html( $c ? implode( ', ', (array) ( $c['purposes'] ?? array() ) ) . ' · v' . ( $c['version'] ?? '' ) : __( '(before notice)', 'bagus' ) ) );
				}
				echo '</tbody></table></div>';
			}
		);
	}
);

/** [bagus_contact_form subject="Wedding"] — native contact form anywhere in content. */
add_shortcode(
	'bagus_contact_form',
	function ( $atts ) {
		static $n = 0;
		$n++;
		$atts = shortcode_atts( array( 'subject' => '' ), $atts, 'bagus_contact_form' );
		if ( $atts['subject'] ) {
			$subject = sanitize_text_field( $atts['subject'] );
			add_filter( 'bagus_contact_subjects', $f = function ( $list ) use ( $subject ) {
				return array_values( array_unique( array_merge( array( $subject ), $list ) ) );
			} );
		}
		ob_start();
		echo '<div class="contact-form-card contact-form-card--inline">';
		bagus_lead_form( 'contact', 'cf' . $n );
		echo '</div>';
		if ( isset( $f ) ) {
			remove_filter( 'bagus_contact_subjects', $f );
		}
		return ob_get_clean();
	}
);

/* --------------------------------------------------------------------------
 * Comments: same check as the forms. Without a token, or with spam in it, a
 * visitor's comment goes to Comments → Spam. Pingbacks and trackbacks are off.
 * ------------------------------------------------------------------------ */

add_action(
	'comment_form',
	function () {
		if ( ! is_user_logged_in() ) {
			echo '<span hidden data-guard-ajax="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '"></span>';
		}
	}
);
add_filter(
	'pre_comment_approved',
	function ( $approved, $c ) {
		if ( is_wp_error( $approved ) || 'trash' === $approved || ! empty( $c['user_id'] ) ) {
			return $approved;
		}
		if ( in_array( $c['comment_type'] ?? '', array( 'pingback', 'trackback' ), true ) || bagus_guard_gate() ) {
			return 'spam';
		}
		bagus_guard_spend();
		return bagus_guard_spam_reason( $c['comment_author_email'] ?? '', $c['comment_author'] ?? '', array( $c['comment_content'] ?? '' ) ) ? 'spam' : $approved;
	},
	20,
	2
);
add_filter( 'pings_open', '__return_false' );
add_filter(
	'xmlrpc_methods',
	function ( $methods ) {
		unset( $methods['pingback.ping'], $methods['pingback.extensions.getPingbacks'] );
		return $methods;
	}
);
