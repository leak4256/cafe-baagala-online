<?php
/**
 * Business settings. Every value here is editable in the admin (WooCommerce → הגדרות קפה בעגלא).
 * Defaults marked "לבירור" are placeholders until the business confirms them.
 */

defined( 'ABSPATH' ) || exit;

function cb_setting_defaults() {
	return array(
		'business_email'     => 'shulamit@cafebaagala.co.il',
		'lead_hours'         => 48,          // לבירור
		'time_from'          => '07:00',
		'time_to'            => '21:00',
		'time_step_minutes'  => 15,
		'min_items_order'    => 350,         // לבירור
		'free_delivery_over' => 0,           // 0 = אין משלוח חינם. לבירור
		'areas'              => "גמזו והסביבה הקרובה|120\nמודיעין והשפלה|0\nמרכז (גוש דן)|550\nירושלים|500",
		'blocked_weekdays'   => array( 6 ), // שבת. לבירור
		'blocked_dates'      => '',
		'pickup_address'     => 'מושב גמזו, רחוב הברוש 73',
		'phone'              => '08-9285511',
	);
}

function cb_setting( $key ) {
	$saved    = get_option( 'cb_settings', array() );
	$defaults = cb_setting_defaults();
	return array_key_exists( $key, (array) $saved ) ? $saved[ $key ] : ( $defaults[ $key ] ?? null );
}

/**
 * Delivery areas as [ ['name' => ..., 'fee' => float], ... ]. A fee of 0 means "price to be confirmed by phone".
 */
function cb_delivery_areas() {
	$areas = array();
	foreach ( preg_split( '/\R/', (string) cb_setting( 'areas' ) ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line ) );
		if ( '' === $parts[0] ) {
			continue;
		}
		$areas[] = array( 'name' => $parts[0], 'fee' => isset( $parts[1] ) ? (float) $parts[1] : 0.0 );
	}
	return $areas;
}

function cb_blocked_dates() {
	return array_values( array_filter( array_map( 'trim', preg_split( '/[\s,]+/', (string) cb_setting( 'blocked_dates' ) ) ) ) );
}

/** Formats an amount the way the site shows prices: ₪1,234. */
function cb_money( $amount ) {
	return '₪' . number_format( (float) $amount, 0, '.', ',' );
}
