<?php
/**
 * Checkout: event details, delivery or pickup with an area fee, and the order rules
 * (lead time, delivery hours, blocked days, minimum for single-dish orders).
 */

defined( 'ABSPATH' ) || exit;

/* ---------- billing fields: Israeli, short ---------- */
add_filter( 'woocommerce_checkout_fields', function ( $f ) {
	foreach ( array( 'billing_country', 'billing_state', 'billing_postcode', 'billing_address_2', 'billing_last_name' ) as $k ) {
		unset( $f['billing'][ $k ] );
	}
	$f['billing']['billing_first_name'] = array_merge( $f['billing']['billing_first_name'], array( 'label' => 'שם מלא', 'class' => array( 'form-row-first' ) ) );
	$f['billing']['billing_phone']      = array_merge( $f['billing']['billing_phone'], array( 'label' => 'טלפון', 'required' => true, 'class' => array( 'form-row-last' ) ) );
	$f['billing']['billing_email']      = array_merge( $f['billing']['billing_email'], array( 'label' => 'אימייל לקבלה', 'class' => array( 'form-row-first' ) ) );
	$f['billing']['billing_company']    = array_merge( $f['billing']['billing_company'] ?? array(), array( 'label' => 'חברה (לחשבונית, לא חובה)', 'required' => false, 'class' => array( 'form-row-last' ) ) );
	$f['billing']['cb_company_id']      = array( 'label' => 'ח.פ. / ע.מ. (לא חובה)', 'required' => false, 'class' => array( 'form-row-first' ), 'priority' => 35 );
	$f['billing']['billing_address_1']  = array_merge( $f['billing']['billing_address_1'], array( 'label' => 'כתובת האירוע', 'placeholder' => 'רחוב ומספר', 'required' => false, 'class' => array( 'form-row-wide', 'cb-delivery-only' ) ) );
	$f['billing']['billing_city']       = array_merge( $f['billing']['billing_city'], array( 'label' => 'יישוב', 'required' => false, 'class' => array( 'form-row-wide', 'cb-delivery-only' ) ) );
	$f['order']['order_comments']['label']       = 'הערות למטבח ולשליח';
	$f['order']['order_comments']['placeholder'] = 'למשל: אלרגיה לאגוזים, קומה, כניסה מהלובי האחורי';
	return $f;
} );
add_filter( 'woocommerce_checkout_get_value', function ( $v, $key ) {
	return 'billing_country' === $key ? 'IL' : $v;
}, 10, 2 );
add_filter( 'woocommerce_enable_order_notes_field', '__return_true' );

/* ---------- event details block ---------- */
function cb_checkout_values() {
	$src = array();
	if ( isset( $_POST['post_data'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- WooCommerce update_order_review.
		parse_str( wp_unslash( $_POST['post_data'] ), $src ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	} elseif ( isset( $_POST['cb_event_date'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$src = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput, WordPress.Security.NonceVerification
	}
	$saved = WC()->session ? (array) WC()->session->get( 'cb_checkout', array() ) : array();
	$vals  = array();
	foreach ( array( 'cb_event_date', 'cb_event_time', 'cb_guests', 'cb_fulfillment', 'cb_area' ) as $k ) {
		$vals[ $k ] = isset( $src[ $k ] ) ? sanitize_text_field( $src[ $k ] ) : ( $saved[ $k ] ?? '' );
	}
	if ( ! $vals['cb_fulfillment'] ) {
		$vals['cb_fulfillment'] = 'delivery';
	}
	if ( ! $vals['cb_guests'] ) {
		$vals['cb_guests'] = cb_cart_guests() ?: '';
	}
	if ( WC()->session ) {
		WC()->session->set( 'cb_checkout', $vals );
	}
	return $vals;
}

function cb_cart_guests() {
	$g = 0;
	foreach ( WC()->cart ? WC()->cart->get_cart() : array() as $item ) {
		if ( ! empty( $item['cb_menu'] ) ) {
			$g = max( $g, $item['cb_menu']['adults'] + $item['cb_menu']['kids'] );
		}
	}
	return $g;
}

function cb_cart_has_menu() {
	foreach ( WC()->cart ? WC()->cart->get_cart() : array() as $item ) {
		if ( ! empty( $item['cb_menu'] ) ) {
			return true;
		}
	}
	return false;
}

function cb_earliest_date() {
	$tz  = wp_timezone();
	$min = ( new DateTimeImmutable( 'now', $tz ) )->modify( '+' . (int) cb_setting( 'lead_hours' ) . ' hours' );
	return $min;
}

add_action( 'woocommerce_checkout_before_customer_details', function () {
	$v     = cb_checkout_values();
	$areas = array( '' => 'בחרו אזור' );
	foreach ( cb_delivery_areas() as $a ) {
		$areas[ $a['name'] ] = $a['name'] . ( $a['fee'] > 0 ? ' · ' . cb_money( $a['fee'] ) : ' · מחיר בתיאום' );
	}
	echo '<div class="cb-event panel"><h3>מתי ואיפה</h3>';
	echo '<div class="cb-seg" role="radiogroup" aria-label="משלוח או איסוף">';
	foreach ( array( 'delivery' => array( 'משלוח לאירוע', 'לפי אזור' ), 'pickup' => array( 'איסוף עצמי', cb_setting( 'pickup_address' ) ) ) as $k => $l ) {
		printf(
			'<label class="%s"><input type="radio" name="cb_fulfillment" value="%s" %s><b>%s</b><span>%s</span></label>',
			$v['cb_fulfillment'] === $k ? 'on' : '',
			esc_attr( $k ),
			checked( $v['cb_fulfillment'], $k, false ),
			esc_html( $l[0] ),
			esc_html( $l[1] )
		);
	}
	echo '</div><div class="cb-grid3">';
	woocommerce_form_field( 'cb_event_date', array(
		'type'              => 'date',
		'label'             => 'תאריך האירוע',
		'required'          => true,
		'custom_attributes' => array( 'min' => cb_earliest_date()->format( 'Y-m-d' ) ),
	), $v['cb_event_date'] );
	woocommerce_form_field( 'cb_event_time', array(
		'type'              => 'time',
		'label'             => 'שעת הגעה',
		'required'          => true,
		'description'       => sprintf( 'בין %s ל-%s', cb_setting( 'time_from' ), cb_setting( 'time_to' ) ),
		'custom_attributes' => array(
			'min'  => cb_setting( 'time_from' ),
			'max'  => cb_setting( 'time_to' ),
			'step' => 60 * (int) cb_setting( 'time_step_minutes' ),
		),
	), $v['cb_event_time'] );
	woocommerce_form_field( 'cb_guests', array(
		'type'              => 'number',
		'label'             => 'מספר אורחים',
		'required'          => false,
		'custom_attributes' => array( 'min' => 1 ),
	), $v['cb_guests'] );
	echo '</div>';
	woocommerce_form_field( 'cb_area', array(
		'type'     => 'select',
		'label'    => 'אזור משלוח',
		'required' => false,
		'class'    => array( 'form-row-wide', 'cb-delivery-only' ),
		'options'  => $areas,
	), $v['cb_area'] );
	printf( '<p class="note">משלוחים בין %s ל-%s. נתאם איתכם טלפונית את שעת ההגעה המדויקת.</p></div>', esc_html( cb_setting( 'time_from' ) ), esc_html( cb_setting( 'time_to' ) ) );
} );

/* ---------- delivery fee ---------- */
add_action( 'woocommerce_cart_calculate_fees', function ( $cart ) {
	if ( ! is_checkout() && ! wp_doing_ajax() ) {
		return;
	}
	$v = cb_checkout_values();
	if ( 'delivery' !== $v['cb_fulfillment'] || ! $v['cb_area'] ) {
		return;
	}
	foreach ( cb_delivery_areas() as $a ) {
		if ( $a['name'] === $v['cb_area'] && $a['fee'] > 0 ) {
			$free = (float) cb_setting( 'free_delivery_over' );
			if ( $free > 0 && $cart->get_subtotal() >= $free ) {
				return;
			}
			$cart->add_fee( 'משלוח ופריסה: ' . $a['name'], $a['fee'] );
		}
	}
} );

/* ---------- rules ---------- */

/** Minimum for orders of single dishes only (no event menu in the cart). */
function cb_min_order_shortfall() {
	$min = (float) cb_setting( 'min_items_order' );
	if ( $min <= 0 || ! WC()->cart || WC()->cart->is_empty() || cb_cart_has_menu() ) {
		return 0;
	}
	$sub = (float) WC()->cart->get_subtotal();
	return $sub < $min ? $min - $sub : 0;
}

add_action( 'woocommerce_check_cart_items', function () {
	$short = cb_min_order_shortfall();
	if ( $short > 0 ) {
		wc_add_notice( sprintf( 'מינימום הזמנה למנות בודדות הוא %s. חסרים עוד %s.', cb_money( cb_setting( 'min_items_order' ) ), cb_money( $short ) ), 'error' );
	}
} );

/**
 * Validates the event date and time. Returns an array of error messages (empty = OK).
 */
function cb_validate_event( $date, $time ) {
	$errors = array();
	$tz     = wp_timezone();
	$d      = DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $date, $tz );
	if ( ! $d ) {
		$errors[] = 'נא לבחור תאריך לאירוע.';
	}
	if ( ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', (string) $time ) ) {
		$errors[] = 'נא לבחור שעת הגעה.';
	} elseif ( $time < cb_setting( 'time_from' ) || $time > cb_setting( 'time_to' ) ) {
		$errors[] = sprintf( 'שעת ההגעה צריכה להיות בין %s ל-%s.', cb_setting( 'time_from' ), cb_setting( 'time_to' ) );
	}
	if ( $d && ! $errors ) {
		$at = DateTimeImmutable::createFromFormat( 'Y-m-d H:i', $date . ' ' . $time, $tz );
		if ( $at < cb_earliest_date() ) {
			$errors[] = sprintf( 'אפשר להזמין עד %d שעות לפני האירוע. לאירוע קרוב יותר, התקשרו אלינו: %s.', (int) cb_setting( 'lead_hours' ), cb_setting( 'phone' ) );
		}
		if ( in_array( (int) $d->format( 'w' ), array_map( 'intval', (array) cb_setting( 'blocked_weekdays' ) ), true ) || in_array( $d->format( 'Y-m-d' ), cb_blocked_dates(), true ) ) {
			$errors[] = 'אין משלוחים בתאריך הזה. נא לבחור תאריך אחר.';
		}
	}
	return $errors;
}

add_action( 'woocommerce_after_checkout_validation', function ( $data, $errors ) {
	$v = cb_checkout_values();
	foreach ( cb_validate_event( $v['cb_event_date'], $v['cb_event_time'] ) as $msg ) {
		$errors->add( 'cb_event', $msg );
	}
	if ( 'delivery' === $v['cb_fulfillment'] ) {
		if ( ! $v['cb_area'] ) {
			$errors->add( 'cb_area', 'נא לבחור אזור משלוח.' );
		}
		if ( empty( $data['billing_address_1'] ) || empty( $data['billing_city'] ) ) {
			$errors->add( 'cb_address', 'נא למלא כתובת ויישוב לאירוע.' );
		}
	}
	if ( cb_min_order_shortfall() > 0 ) {
		$errors->add( 'cb_min', sprintf( 'מינימום הזמנה למנות בודדות הוא %s.', cb_money( cb_setting( 'min_items_order' ) ) ) );
	}
}, 10, 2 );

add_action( 'woocommerce_checkout_create_order', function ( $order ) {
	$v = cb_checkout_values();
	$order->update_meta_data( '_cb_event_date', $v['cb_event_date'] );
	$order->update_meta_data( '_cb_event_time', $v['cb_event_time'] );
	$order->update_meta_data( '_cb_guests', absint( $v['cb_guests'] ) );
	$order->update_meta_data( '_cb_fulfillment', $v['cb_fulfillment'] );
	$order->update_meta_data( '_cb_area', 'delivery' === $v['cb_fulfillment'] ? $v['cb_area'] : '' );
	if ( ! empty( $_POST['cb_company_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- WooCommerce verifies the checkout nonce.
		$order->update_meta_data( '_cb_company_id', sanitize_text_field( wp_unslash( $_POST['cb_company_id'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	}
	if ( WC()->session ) {
		WC()->session->set( 'cb_checkout', array() );
	}
} );

add_action( 'wp_enqueue_scripts', function () {
	if ( function_exists( 'is_checkout' ) && is_checkout() ) {
		wp_enqueue_script( 'cb-checkout', CB_URL . 'assets/checkout.js', array( 'jquery', 'wc-checkout' ), CB_VERSION, true );
	}
} );
