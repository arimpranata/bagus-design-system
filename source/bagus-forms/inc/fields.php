<?php
/**
 * Field definitions.
 *
 * A form is a list of fields: { id, type, label, width, required, options[], min, sensitive }.
 * In the admin they are edited as one line per field:
 *
 *     type* | Label | width | option 1; option 2 | min
 *
 * `*` after the type marks the field required. Types: heading, text, email, tel,
 * url, country, number, date, time, select, radio, checkbox, textarea.
 *
 * @package BagusForms
 */

defined( 'ABSPATH' ) || exit;

/** Allowed field types. */
function bagus_forms_types() {
	return array( 'heading', 'text', 'email', 'tel', 'url', 'country', 'number', 'date', 'time', 'select', 'radio', 'checkbox', 'textarea' );
}

/**
 * Labels that point to health / diet data (data pribadi spesifik, UU PDP Pasal 4 (2) a).
 * A value in such a field needs explicit consent (Pasal 20 (2) a).
 */
function bagus_forms_is_sensitive_label( $label ) {
	return (bool) preg_match( '/diet|allerg|alergi|health|medical|medis|kesehatan|disab|pregnan/i', (string) $label );
}

/**
 * Clean one field and infer the best input type from its label
 * (old forms used "text" for e-mail and phone, "date" for a time…).
 *
 * @param array $f Raw field.
 * @return array|null
 */
function bagus_forms_normalize_field( $f ) {
	$type  = strtolower( trim( (string) ( $f['type'] ?? 'text' ) ) );
	$label = trim( wp_strip_all_tags( (string) ( $f['label'] ?? '' ) ) );
	$label = trim( preg_replace( '/\s*\*?\s*:?\s*$/', '', $label ) ); // "Email*:" → "Email".
	$map   = array( 'html' => 'heading', 'tel' => 'tel', 'acceptance' => 'checkbox', 'step' => 'heading', 'upload' => '', 'password' => '', 'recaptcha' => '', 'recaptcha_v3' => '', 'honeypot' => '', 'hidden' => '' );
	if ( isset( $map[ $type ] ) ) {
		$type = $map[ $type ];
	}
	if ( '' === $type || ( '' === $label && 'heading' !== $type ) ) {
		return null;
	}
	if ( ! in_array( $type, bagus_forms_types(), true ) ) {
		$type = 'text';
	}
	$l = strtolower( $label );
	if ( 'text' === $type ) {
		if ( preg_match( '/e-?mail/', $l ) ) {
			$type = 'email';
		} elseif ( preg_match( '/phone|mobile|whats ?app|telp|hp\b/', $l ) ) {
			$type = 'tel';
		} elseif ( preg_match( '/website|url\b/', $l ) ) {
			$type = 'url';
		} elseif ( preg_match( '/country|nationality|kewarganegaraan|negara/', $l ) ) {
			$type = 'country';
		}
	}
	if ( 'date' === $type && preg_match( '/\btime$/', $l ) ) {
		$type = 'time';
	}
	$options = $f['options'] ?? array();
	if ( is_string( $options ) ) {
		$options = preg_split( '/\r\n|\r|\n|;/', $options );
	}
	$options = array_values(
		array_filter(
			array_map(
				function ( $o ) {
					$o = trim( (string) $o );
					$o = false !== strpos( $o, '|' ) ? trim( explode( '|', $o )[0] ) : $o;
					return preg_match( '/^-{2,}.*-{1,}$|^select\b/i', $o ) ? '' : $o; // Drop "--- Select … --" prompts.
				},
				(array) $options
			),
			'strlen'
		)
	);
	$width = (int) ( $f['width'] ?? 100 );
	$width = $width >= 100 || $width <= 0 ? 100 : ( $width >= 50 ? 50 : ( $width >= 33 ? 33 : 25 ) );
	$req   = ! empty( $f['required'] ) && 'heading' !== $type;
	if ( 'url' === $type ) {
		$req = false; // Not everyone has a website (data minimisation, UU PDP Pasal 16 (2) a).
	}
	$min = isset( $f['min'] ) && '' !== $f['min'] ? (int) $f['min'] : null;
	if ( 'number' === $type ) {
		// Only the head count needs at least one; room / meal counts may stay 0.
		$min = preg_match( '/adult|participant|attendee|guest|peserta|dewasa/', $l ) && ! preg_match( '/male|female|organi[sz]er|child/', $l ) ? 1 : 0;
	}
	return array(
		'type'      => $type,
		// Headings: the visible text is the HTML content; the label is only an editor note ("Panner"…).
		'label'     => 'heading' === $type ? ( '' !== trim( wp_strip_all_tags( (string) ( $f['html'] ?? '' ) ) ) ? trim( wp_strip_all_tags( (string) $f['html'] ) ) : $label ) : $label,
		'width'     => in_array( $type, array( 'heading', 'textarea' ), true ) && 100 === $width ? 100 : $width,
		'required'  => $req,
		'options'   => in_array( $type, array( 'select', 'radio', 'checkbox' ), true ) ? $options : array(),
		'min'       => $min,
		'sensitive' => bagus_forms_is_sensitive_label( $label ),
	);
}

/**
 * Normalise a list and give each field a stable, unique id.
 *
 * @param array $fields Raw fields.
 * @return array
 */
function bagus_forms_normalize( $fields ) {
	$out  = array();
	$seen = array();
	foreach ( (array) $fields as $f ) {
		$f = bagus_forms_normalize_field( (array) $f );
		if ( ! $f || ( 'heading' === $f['type'] && '' === $f['label'] ) ) {
			continue;
		}
		$base = substr( sanitize_key( str_replace( ' ', '_', remove_accents( $f['label'] ) ) ), 0, 40 );
		$base = $base ? $base : 'field';
		$id   = $base;
		$i    = 2;
		while ( isset( $seen[ $id ] ) ) {
			$id = $base . '_' . $i++;
		}
		$seen[ $id ] = true;
		$out[]       = array( 'id' => $id ) + $f;
	}
	return $out;
}

/** Fields → editable lines. */
function bagus_forms_fields_to_text( $fields ) {
	$lines = array();
	foreach ( (array) $fields as $f ) {
		$parts = array( $f['type'] . ( ! empty( $f['required'] ) ? '*' : '' ), $f['label'] );
		if ( 'heading' !== $f['type'] ) {
			$parts[] = (string) $f['width'];
			$parts[] = implode( '; ', (array) $f['options'] );
		}
		$lines[] = rtrim( implode( ' | ', $parts ), ' |' );
	}
	return implode( "\n", $lines );
}

/** Editable lines → fields. */
function bagus_forms_text_to_fields( $text ) {
	$raw = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
		$line = trim( $line );
		if ( '' === $line || '#' === $line[0] ) {
			continue;
		}
		$p     = array_map( 'trim', explode( '|', $line ) );
		$type  = $p[0];
		$raw[] = array(
			'type'     => rtrim( $type, '*' ),
			'required' => '*' === substr( $type, -1 ),
			'label'    => $p[1] ?? '',
			'width'    => $p[2] ?? 100,
			'options'  => $p[3] ?? '',
		);
	}
	return bagus_forms_normalize( $raw );
}

/** Short name of the form's kind: "Wedding", "Meeting", "Retreat", "Event"… */
function bagus_forms_kind( $title ) {
	$slug = function_exists( 'bagus_forms_guess_template' ) ? bagus_forms_guess_template( $title ) : '';
	$map  = array( 'wedding' => 'Wedding', 'meeting' => 'Meeting', 'retreat' => 'Retreat', 'event' => 'Event', 'stay' => 'Stay' );
	if ( isset( $map[ $slug ] ) ) {
		return $map[ $slug ];
	}
	$w = preg_split( '/[^A-Za-z]+/', trim( (string) $title ) );
	return ucfirst( strtolower( (string) ( $w[0] ?? 'Request' ) ) );
}

/**
 * Step titles people read: the first step is "<Kind> Plan" (Wedding Plan, Meeting Plan…);
 * a "Planner …" / typo heading for the contact block reads "Planner Information".
 */
function bagus_forms_step_title( $label, $index, $form_title ) {
	$l = trim( (string) $label );
	if ( 0 === $index && ( '' === $l || preg_match( '/^(plan\b|plann?ing\b|pann?er$|plann?er$)/i', $l ) ) ) {
		return bagus_forms_kind( $form_title ) . ' Plan';
	}
	if ( preg_match( '/^(pann?er|plann?er)(\s+info(rmation)?)?$/i', $l ) ) {
		return 'Planner Information';
	}
	return $l;
}

/**
 * Split fields into steps. A heading starts a new step when the current step
 * already holds a few fields, or when it introduces the contact block.
 *
 * @param array $fields Normalised fields.
 * @return array<int,array{title:string,fields:array}>
 */
function bagus_forms_steps( $fields ) {
	$steps = array();
	$cur   = array( 'title' => '', 'fields' => array() );
	$count = 0;
	foreach ( $fields as $f ) {
		if ( 'heading' === $f['type'] ) {
			$contact = (bool) preg_match( '/planner|contact|information|your details|data diri|kontak|pemesan/i', $f['label'] );
			if ( $count && ( $count >= 5 || $contact ) ) {
				$steps[] = $cur;
				$cur     = array( 'title' => $f['label'], 'fields' => array() );
				$count   = 0;
				continue;
			}
			if ( ! $count && '' === $cur['title'] ) {
				$cur['title'] = $f['label'];
				continue;
			}
			$cur['fields'][] = $f; // Sub-heading inside a step.
			continue;
		}
		$cur['fields'][] = $f;
		$count++;
	}
	if ( $cur['fields'] ) {
		$steps[] = $cur;
	}
	return $steps;
}
