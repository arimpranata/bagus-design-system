<?php
/**
 * Built-in form templates (fields of the original resort forms).
 * Use them with [bagus_form template="wedding"] or "Add from template".
 *
 * @package BagusForms
 */

defined( 'ABSPATH' ) || exit;

/** Room types offered on this site (from the Bagus theme villas, else generic). */
function bagus_forms_room_types() {
	$names = array();
	if ( function_exists( 'bagus_data' ) ) {
		foreach ( (array) ( bagus_data( 'villas' )['items'] ?? array() ) as $v ) {
			if ( ! empty( $v['name'] ) ) {
				$names[] = wp_strip_all_tags( $v['name'] );
			}
		}
	}
	return apply_filters( 'bagus_forms_room_types', $names ? $names : array( 'Superior Chalet', 'Superior Villa', 'Deluxe Spa Villa' ) );
}

/** @return array<string,array{title:string,button:string,lines:string}> */
function bagus_forms_templates() {
	$rooms = '';
	foreach ( bagus_forms_room_types() as $r ) {
		$rooms .= "number* | {$r} | 25\n";
	}
	$planner = "heading | Planner Information\ntext* | Name of company / group | 50\ntext* | Leader / person in charge | 50\nemail* | Email | 50\ntel* | Phone or mobile number | 50\ncountry* | Country of origin | 50\nurl | Website | 50\n";
	$meals   = "radio | Meals special inquiry | 50 | Vegan; Vegetarian; Gluten-free; Healthy request\ntext | Diet restriction | 50\n";
	$t       = array(
		'retreat' => array(
			'title'  => __( 'Group Retreat', 'bagus-forms' ),
			'button' => 'Send Retreat Request',
			'lines'  => "heading | Retreat Plan\nselect* | Retreat Type | 50 | Yoga retreat; Meditation retreat; Spiritual and healing retreat; Yoga teacher training course; Meditation teacher training course; Life coaching retreat; Healing sound retreat; Prana chakra healing retreat; Qigong retreat; Tarot reading retreat; Palm reading retreat; Astrology retreat; Other (please specify)\ntextarea | Specify your retreat type | 50\nnumber* | Number of participants (Adult) | 25\nnumber* | Male | 25\nnumber* | Female | 25\nnumber* | Organizer | 25\nheading | Stay & Schedule\nheading | Number of rooms requested\n{$rooms}date* | Preferred start date | 25\ndate* | Preferred end date | 25\ntime* | Preferred time start | 25\ntime* | Preferred time end | 25\ntextarea* | Retreat details | 50\ntextarea | Travel arrangements (Local culture & activities tour request) | 50\n{$meals}date | Shala pavilion schedule | 33\ntime | Start time | 33\ntime | End time | 33\ntextarea | Special request | 100\n{$planner}",
		),
		'wedding' => array(
			'title'  => __( 'Wedding', 'bagus-forms' ),
			'button' => 'Send Wedding Request',
			'lines'  => "heading | Wedding Plan\nselect* | Weddings Type | 50 | Intimate wedding; Commitment ceremony; Full legal wedding; Balinese blessing ceremony; Couple wedding; Reception mocktail & healthy canape/lunch; Romantic dinner; Other (please specify)\ntextarea | Specify your wedding type (if Other selected) | 50\nnumber* | Number of attendees (Adult) | 25\nnumber* | Children | 25\ncountry* | Guest nationality | 25\ntext* | Bride & Groom Name | 25\ndate* | Ceremony date | 25\ntime* | Ceremony time | 25\ntextarea* | Additional services & arrangements | 50\nheading | Number of rooms requested\n{$rooms}heading | Planner Information\ntext* | Wedding planner company | 50\ntext* | Person in charge | 50\nemail* | Email | 50\ntel* | Phone or mobile number | 50\nurl | Website | 50\n",
		),
		'meeting' => array(
			'title'  => __( 'Meeting & Incentive', 'bagus-forms' ),
			'button' => 'Send Meeting Request',
			'lines'  => "heading | Meeting Plan\nselect* | Meeting Type | 50 | Seminar; BIMTEK; DIKLAT; Corporate Meeting; Executive Meeting; Training Meeting; Team-Building Meeting; Other (please specify)\ntextarea | Specify your meeting type (if Other selected) | 50\nselect* | Layout Type | 25 | Banquet; Classroom; U-Shape; Boardroom; Theater; Hollow Square; Reception\nselect | Benefit Inclusion Type | 25 | Half day meeting; Full day meeting; Half board meeting; Full board meeting\ndate* | Preferred start date | 25\ndate* | Preferred end date | 25\nheading | Number of participant\nnumber* | Number of participant | 25\nnumber* | Male | 25\nnumber* | Female | 25\nnumber* | Organizer | 25\nheading | Number of rooms requested\n{$rooms}heading | Food & Beverage Inquiry\nnumber* | Coffee Break | 25\nnumber* | Lunch Buffet | 25\nnumber* | Dinner Buffet | 25\nnumber* | BBQ Buffet | 25\n{$meals}textarea | Meeting details | 50\ntextarea | Travel arrangements (Local culture & activities tour request) | 50\ntextarea | Special Request | 100\n{$planner}text | Travel Planner Inquiry | 50\n",
		),
		'event'   => array(
			'title'  => __( 'Event', 'bagus-forms' ),
			'button' => 'Send Event Request',
			'lines'  => "heading | Event Plan\nselect* | Event Type | 50 | Leisure; Culture; Personal; Organization; Gathering; Celebration birthday/anniversary; Culture gala dinner; Product launching; Talk show; Other (please specify)\ntextarea | Specify your event type (if Other is selected) | 50\nnumber* | Number of participants (Adult) | 25\nnumber* | Children | 25\ntextarea* | Event details | 50\nheading | Preferred Stay Date\ndate* | Preferred start date | 33\ndate* | Preferred end date | 33\ntime | Preferred event time | 33\nheading | Number of rooms requested\n{$rooms}textarea | Special request | 100\nheading | Planner Information\ntext* | Name of company | 50\ntext* | Person in charge | 50\nemail* | Email | 50\ntel* | Phone or mobile number | 50\nurl | Website | 50\n",
		),
		'stay'    => array(
			'title'  => __( 'Simple Booking', 'bagus-forms' ),
			'button' => 'Send Booking Request',
			'lines'  => "heading | Stay Plan\ndate* | Check-in | 50\ndate* | Check-out | 50\nnumber* | Adults | 25\nnumber | Children | 25\nselect* | Villa type | 50 | " . implode( '; ', bagus_forms_room_types() ) . "\ntextarea | Special request | 100\nheading | Your Details\ntext* | Full name | 50\nemail* | Email | 50\ntel | Phone or mobile number | 50\ncountry | Country of origin | 50\n",
		),
	);
	return apply_filters( 'bagus_forms_templates', $t );
}

/** One template as a ready form definition. */
function bagus_forms_template( $slug ) {
	$all = bagus_forms_templates();
	if ( ! isset( $all[ $slug ] ) ) {
		return null;
	}
	return array(
		'id'      => 0,
		'slug'    => $slug,
		'title'   => $all[ $slug ]['title'],
		'button'  => $all[ $slug ]['button'],
		'fields'  => bagus_forms_text_to_fields( $all[ $slug ]['lines'] ),
		'email'   => '',
		'success' => '',
	);
}

/** Guess a template from a heading or page title ("Wedding & Event" → wedding). */
function bagus_forms_guess_template( $text ) {
	$t = strtolower( (string) $text );
	foreach ( array( 'wedding' => 'wedding|nikah|pernikahan', 'meeting' => 'meeting|mice|seminar|rapat', 'retreat' => 'retreat', 'event' => 'event|acara', 'stay' => 'book|reserv|stay' ) as $slug => $re ) {
		if ( preg_match( '/' . $re . '/', $t ) ) {
			return $slug;
		}
	}
	return '';
}
