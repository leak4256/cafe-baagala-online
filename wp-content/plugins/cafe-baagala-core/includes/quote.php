<?php
/**
 * "Choice" menus (the meat menus) have no prices yet. The customer picks dishes and sends a
 * quote request; it is saved as an order with the status "בקשת הצעת מחיר" and emailed to the business.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_loaded', function () {
	if ( empty( $_POST['cb_quote'] ) ) {
		return;
	}
	if ( ! isset( $_POST['cb_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['cb_nonce'] ), 'cb_quote' ) ) {
		return;
	}
	$in   = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized per field below.
	$menu = cb_menu( absint( $in['cb_quote'] ) );
	if ( ! $menu || 'choice' !== $menu['type'] ) {
		return;
	}
	$errors = array();
	$guests = absint( $in['cb_guests'] ?? 0 );
	$name   = sanitize_text_field( $in['cb_name'] ?? '' );
	$phone  = sanitize_text_field( $in['cb_phone'] ?? '' );
	$email  = sanitize_email( $in['cb_email'] ?? '' );
	$date   = sanitize_text_field( $in['cb_date'] ?? '' );
	$note   = sanitize_textarea_field( $in['cb_note'] ?? '' );
	if ( $guests < $menu['min_guests'] ) {
		$errors[] = sprintf( 'התפריט מתאים ל-%d אורחים לפחות.', $menu['min_guests'] );
	}
	if ( ! $name || ! $phone ) {
		$errors[] = 'נא למלא שם וטלפון.';
	}
	$picked = array();
	foreach ( $menu['groups'] as $g => $group ) {
		$chosen = array_values( array_intersect( array_map( 'absint', (array) ( $in['cb_pick'][ $g ] ?? array() ) ), array_keys( $group['options'] ) ) );
		if ( $group['pick'] > 0 && count( $chosen ) !== $group['pick'] ) {
			$errors[] = sprintf( 'ב"%s" יש לבחור %d.', $group['title'], $group['pick'] );
		}
		$names = $group['pick'] > 0
			? array_map( static fn( $i ) => $group['options'][ $i ]['name'], $chosen )
			: array_map( static fn( $o ) => $o['name'], $group['options'] );
		$picked[ $group['title'] ] = $names;
	}
	if ( $errors ) {
		set_transient( 'cb_quote_err_' . md5( wp_get_session_token() . ( $_SERVER['REMOTE_ADDR'] ?? '' ) ), array( 'errors' => $errors, 'in' => $in ), 300 );
		wp_safe_redirect( add_query_arg( 'quote', 'error', $menu['url'] ) . '#quote' );
		exit;
	}

	$order = wc_create_order();
	$fee   = new WC_Order_Item_Fee();
	$fee->set_name( 'בקשת הצעת מחיר: ' . $menu['title'] );
	$fee->set_total( 0 );
	foreach ( $picked as $title => $names ) {
		$fee->add_meta_data( $title, implode( ', ', $names ) );
	}
	$order->add_item( $fee );
	$order->set_billing_first_name( $name );
	$order->set_billing_phone( $phone );
	$order->set_billing_email( $email );
	$order->update_meta_data( '_cb_event_date', $date );
	$order->update_meta_data( '_cb_guests', $guests );
	$order->update_meta_data( '_cb_quote_menu', $menu['id'] );
	if ( $note ) {
		$order->set_customer_note( $note );
	}
	$order->calculate_totals( false );
	$order->set_status( 'cb-quote', 'בקשת הצעת מחיר מהאתר.' );
	$order->save();

	$body = sprintf( "בקשת הצעת מחיר #%d\nתפריט: %s\nאורחים: %d\nתאריך: %s\nשם: %s\nטלפון: %s\nמייל: %s\n\n", $order->get_id(), $menu['title'], $guests, $date, $name, $phone, $email );
	foreach ( $picked as $title => $names ) {
		$body .= $title . ': ' . implode( ', ', $names ) . "\n";
	}
	$body .= $note ? "\nהערות: {$note}\n" : '';
	wp_mail( cb_setting( 'business_email' ), 'בקשת הצעת מחיר: ' . $menu['title'], $body );
	if ( $email ) {
		wp_mail( $email, 'קיבלנו את הבקשה שלך · קפה בעגלא', "שלום {$name},\n\nקיבלנו את בקשת הצעת המחיר ל{$menu['title']} ונחזור אליך בהקדם.\n\n" . $body . "\nקפה בעגלא · " . cb_setting( 'phone' ) );
	}
	wp_safe_redirect( add_query_arg( 'quote', 'sent', $menu['url'] ) . '#quote' );
	exit;
} );

/** Errors and previous input for the quote form after a failed submit. */
function cb_quote_flash() {
	$key = 'cb_quote_err_' . md5( wp_get_session_token() . ( $_SERVER['REMOTE_ADDR'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$val = get_transient( $key );
	if ( $val ) {
		delete_transient( $key );
	}
	return $val ?: array( 'errors' => array(), 'in' => array() );
}
