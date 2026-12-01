<?php
/**
 * DEV ONLY, installed by scripts/setup-dev.sh as a must-use plugin: emails are not sent,
 * they are written to dev-mail.log at the repository root (ignored by git).
 */
add_filter( 'pre_wp_mail', function ( $null, $atts ) {
	$to = is_array( $atts['to'] ) ? implode( ', ', $atts['to'] ) : $atts['to'];
	file_put_contents( dirname( __DIR__, 2 ) . '/dev-mail.log', wp_date( 'Y-m-d H:i' ) . "\nאל: {$to}\nנושא: {$atts['subject']}\n\n" . trim( wp_strip_all_tags( $atts['message'] ) ) . "\n\n────────────\n\n", FILE_APPEND );
	return true;
}, 10, 2 );
