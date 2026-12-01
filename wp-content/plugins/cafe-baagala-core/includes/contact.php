<?php
/**
 * Footer form "רעבים? נשמח לשמוע מכם": emails the business and returns to the page.
 */

defined( 'ABSPATH' ) || exit;

function cb_contact_handle() {
	$back = wp_get_referer() ?: home_url( '/' );
	if ( ! isset( $_POST['cb_contact_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['cb_contact_nonce'] ), 'cb_contact' ) ) {
		wp_safe_redirect( $back );
		exit;
	}
	// Honeypot: real people leave this empty.
	if ( ! empty( $_POST['cb_website'] ) ) {
		wp_safe_redirect( add_query_arg( 'contact', 'sent', $back ) . '#contact' );
		exit;
	}
	$name  = sanitize_text_field( wp_unslash( $_POST['cb_name'] ?? '' ) );
	$phone = sanitize_text_field( wp_unslash( $_POST['cb_phone'] ?? '' ) );
	$msg   = sanitize_textarea_field( wp_unslash( $_POST['cb_message'] ?? '' ) );
	if ( ! $name || ! $phone ) {
		wp_safe_redirect( add_query_arg( 'contact', 'missing', $back ) . '#contact' );
		exit;
	}
	wp_mail( cb_setting( 'business_email' ), 'פנייה מהאתר: ' . $name, "שם: {$name}\nטלפון: {$phone}\n\n{$msg}" );
	wp_safe_redirect( add_query_arg( 'contact', 'sent', $back ) . '#contact' );
	exit;
}
add_action( 'admin_post_nopriv_cb_contact', 'cb_contact_handle' );
add_action( 'admin_post_cb_contact', 'cb_contact_handle' );
