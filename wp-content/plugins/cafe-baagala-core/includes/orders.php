<?php
/**
 * Order statuses for the kitchen flow, event details on every order screen and email,
 * and the business copy of each new order.
 *
 * Flow: בטיפול (paid, new) → אושרה → בהכנה → בדרך → הושלמה (delivered).
 * Quote requests from choice menus get "בקשת הצעת מחיר".
 */

defined( 'ABSPATH' ) || exit;

function cb_custom_statuses() {
	return array(
		'wc-cb-quote'     => 'בקשת הצעת מחיר',
		'wc-cb-confirmed' => 'אושרה',
		'wc-cb-preparing' => 'בהכנה',
		'wc-cb-on-way'    => 'בדרך',
	);
}

add_action( 'init', function () {
	foreach ( cb_custom_statuses() as $key => $label ) {
		register_post_status( $key, array(
			'label'                     => $label,
			'public'                    => false,
			'exclude_from_search'       => false,
			'show_in_admin_all_list'    => true,
			'show_in_admin_status_list' => true,
			/* translators: %s: count */
			'label_count'               => _n_noop( $label . ' <span class="count">(%s)</span>', $label . ' <span class="count">(%s)</span>' ), // phpcs:ignore WordPress.WP.I18n
		) );
	}
} );

add_filter( 'wc_order_statuses', function ( $statuses ) {
	$out = array();
	foreach ( $statuses as $k => $v ) {
		$out[ $k ] = $v;
		if ( 'wc-processing' === $k ) {
			$out += array_diff_key( cb_custom_statuses(), array( 'wc-cb-quote' => 1 ) );
		}
	}
	$out['wc-cb-quote'] = cb_custom_statuses()['wc-cb-quote'];
	return $out;
} );

/* Confirmed / preparing / on the way are paid states (keeps stock and reports right). */
add_filter( 'woocommerce_order_is_paid_statuses', function ( $s ) {
	return array_merge( $s, array( 'cb-confirmed', 'cb-preparing', 'cb-on-way' ) );
} );

/** Event details of an order as label => value. */
function cb_order_event( $order ) {
	$date = $order->get_meta( '_cb_event_date' );
	$out  = array();
	if ( $date ) {
		$d             = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
		$out['תאריך'] = $d ? wp_date( 'l, j בF Y', $d->getTimestamp() ) : $date;
	}
	if ( $order->get_meta( '_cb_event_time' ) ) {
		$out['שעת הגעה'] = $order->get_meta( '_cb_event_time' );
	}
	if ( $order->get_meta( '_cb_guests' ) ) {
		$out['אורחים'] = (int) $order->get_meta( '_cb_guests' );
	}
	$f = $order->get_meta( '_cb_fulfillment' );
	if ( $f ) {
		$out['אספקה'] = 'pickup' === $f ? 'איסוף עצמי' : 'משלוח: ' . $order->get_meta( '_cb_area' );
	}
	if ( $order->get_meta( '_cb_company_id' ) ) {
		$out['ח.פ.'] = $order->get_meta( '_cb_company_id' );
	}
	return $out;
}

add_action( 'woocommerce_admin_order_data_after_billing_address', function ( $order ) {
	$ev = cb_order_event( $order );
	if ( $ev ) {
		echo '<h3>פרטי האירוע</h3><p>';
		foreach ( $ev as $k => $v ) {
			echo '<strong>' . esc_html( $k ) . ':</strong> ' . esc_html( $v ) . '<br>';
		}
		echo '</p>';
	}
} );

add_filter( 'woocommerce_email_order_meta_fields', function ( $fields, $sent_to_admin, $order ) {
	foreach ( cb_order_event( $order ) as $k => $v ) {
		$fields[ 'cb_' . md5( $k ) ] = array( 'label' => $k, 'value' => $v );
	}
	return $fields;
}, 10, 3 );

add_action( 'woocommerce_order_details_after_order_table', function ( $order ) {
	$ev = cb_order_event( $order );
	if ( $ev ) {
		echo '<section class="cb-recap">';
		foreach ( $ev as $k => $v ) {
			echo '<div><span>' . esc_html( $k ) . '</span><b>' . esc_html( $v ) . '</b></div>';
		}
		echo '</section>';
	}
} );

/* Every new order also goes to the business mailbox. */
add_filter( 'woocommerce_email_recipient_new_order', function ( $recipient ) {
	$biz = cb_setting( 'business_email' );
	return false === strpos( (string) $recipient, $biz ) ? trim( $recipient . ',' . $biz, ',' ) : $recipient;
} );

/* ---------- orders list: event date column ---------- */
function cb_orders_columns( $cols ) {
	$out = array();
	foreach ( $cols as $k => $v ) {
		$out[ $k ] = $v;
		if ( 'order_number' === $k ) {
			$out['cb_event'] = 'מועד האירוע';
		}
	}
	return $out;
}
function cb_orders_column_value( $column, $order ) {
	if ( 'cb_event' !== $column ) {
		return;
	}
	$order = is_numeric( $order ) ? wc_get_order( $order ) : $order;
	if ( $order && $order->get_meta( '_cb_event_date' ) ) {
		echo esc_html( $order->get_meta( '_cb_event_date' ) . ' ' . $order->get_meta( '_cb_event_time' ) );
	}
}
add_filter( 'manage_woocommerce_page_wc-orders_columns', 'cb_orders_columns' );
add_action( 'manage_woocommerce_page_wc-orders_custom_column', 'cb_orders_column_value', 10, 2 );
add_filter( 'manage_edit-shop_order_columns', 'cb_orders_columns' );
add_action( 'manage_shop_order_posts_custom_column', 'cb_orders_column_value', 10, 2 );
