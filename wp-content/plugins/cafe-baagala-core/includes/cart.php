<?php
/**
 * A calculated menu goes into the cart as one line: the hidden product "תפריט לאירוע"
 * plus the menu, guests and swaps. Its price is always recalculated on the server.
 */

defined( 'ABSPATH' ) || exit;

function cb_menu_product_id() {
	return (int) get_option( 'cb_menu_product_id' );
}

/** Reads and validates the menu form. Returns [menu, data] or WP_Error. */
function cb_read_menu_form( $src ) {
	$menu = cb_menu( absint( $src['cb_menu_id'] ?? 0 ) );
	if ( ! $menu || 'calc' !== $menu['type'] ) {
		return new WP_Error( 'menu', 'התפריט לא נמצא.' );
	}
	$adults = absint( $src['cb_adults'] ?? 0 );
	$kids   = $menu['kids'] ? absint( $src['cb_kids'] ?? 0 ) : 0;
	if ( $adults + $kids < $menu['min_guests'] ) {
		/* translators: %d: minimum guests */
		return new WP_Error( 'guests', sprintf( 'התפריט מתאים ל-%d אורחים לפחות.', $menu['min_guests'] ) );
	}
	$swaps = array();
	foreach ( (array) ( $src['cb_swap'] ?? array() ) as $i => $pid ) {
		if ( absint( $pid ) ) {
			$swaps[ absint( $i ) ] = absint( $pid );
		}
	}
	$qty = array();
	foreach ( (array) ( $src['cb_qty'] ?? array() ) as $i => $n ) {
		if ( '' !== $n && null !== $n && is_numeric( $n ) ) {
			$qty[ absint( $i ) ] = max( 0, min( 999, (int) $n ) );
		}
	}
	$diet = array_values( array_intersect( array_map( 'sanitize_text_field', (array) ( $src['cb_diet'] ?? array() ) ), cb_diet_options() ) );
	return array( $menu, array(
		'menu_id' => $menu['id'],
		'adults'  => $adults,
		'kids'    => $kids,
		'swaps'   => $swaps,
		'qty'     => $qty,
		'diet'    => $diet,
		'note'    => sanitize_textarea_field( $src['cb_note'] ?? '' ),
	) );
}

function cb_diet_options() {
	return array( 'פרווה', 'טבעוני', 'ללא גלוטן', 'ללא סוכר' );
}

/** "a · b · c" as one line per item, for screens (emails in plain text keep the dots). */
function cb_lines_html( $value ) {
	$parts = array_map( 'esc_html', explode( ' · ', (string) $value ) );
	return count( $parts ) > 2 ? '<span class="cb-lines">' . implode( '<br>', $parts ) . '</span>' : implode( ' · ', $parts );
}

add_filter( 'woocommerce_order_item_display_meta_value', function ( $display, $meta ) {
	return 'מה מגיע' === $meta->key ? cb_lines_html( wp_strip_all_tags( $display ) ) : $display;
}, 10, 2 );

/* The form posts to the menu page itself; handled once WooCommerce's cart is loaded. */
add_action( 'wp_loaded', function () {
	if ( empty( $_POST['cb_add_menu'] ) || ! function_exists( 'WC' ) || ! WC()->cart ) {
		return;
	}
	if ( ! isset( $_POST['cb_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['cb_nonce'] ), 'cb_add_menu' ) ) {
		wc_add_notice( 'פג תוקף הטופס. נסו שוב.', 'error' );
		return;
	}
	$res = cb_read_menu_form( wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized in cb_read_menu_form.
	if ( is_wp_error( $res ) ) {
		wc_add_notice( $res->get_error_message(), 'error' );
		return;
	}
	list( $menu, $data ) = $res;
	if ( cb_menu_calculate( $menu, $data['adults'], $data['kids'], $data['swaps'], $data['qty'] )['total'] <= 0 ) {
		wc_add_notice( 'לא נבחרו מנות בתפריט.', 'error' );
		return;
	}
	$replace = sanitize_key( $_POST['cb_replace'] ?? '' );
	if ( $replace && WC()->cart->get_cart_item( $replace ) ) {
		WC()->cart->remove_cart_item( $replace );
	}
	$data['uid'] = wp_generate_uuid4();
	WC()->cart->add_to_cart( cb_menu_product_id(), 1, 0, array(), array( 'cb_menu' => $data ) );
	wc_add_notice( sprintf( 'התפריט "%s" נוסף להזמנה.', $menu['title'] ) );
	wp_safe_redirect( wc_get_cart_url() );
	exit;
}, 20 );

/* The hidden menu product cannot be bought on its own. */
add_filter( 'woocommerce_add_to_cart_validation', function ( $ok, $product_id ) {
	if ( (int) $product_id === cb_menu_product_id() && empty( $_POST['cb_add_menu'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		wc_add_notice( 'כדי להזמין תפריט, בחרו אותו מעמוד התפריטים.', 'error' );
		return false;
	}
	return $ok;
}, 10, 2 );

/** Calculation for a cart line (cached per request). */
function cb_cart_calc( $data ) {
	static $cache = array();
	$key = md5( wp_json_encode( $data ) );
	if ( ! isset( $cache[ $key ] ) ) {
		$menu          = cb_menu( $data['menu_id'] );
		$cache[ $key ] = $menu ? cb_menu_calculate( $menu, $data['adults'], $data['kids'], $data['swaps'], $data['qty'] ?? array() ) : null;
	}
	return $cache[ $key ];
}

add_action( 'woocommerce_before_calculate_totals', function ( $cart ) {
	foreach ( $cart->get_cart() as $key => $item ) {
		if ( empty( $item['cb_menu'] ) ) {
			continue;
		}
		$calc = cb_cart_calc( $item['cb_menu'] );
		if ( ! $calc ) {
			$cart->remove_cart_item( $key );
			continue;
		}
		$item['data']->set_price( $calc['total'] );
		if ( 1 !== (int) $item['quantity'] ) {
			$cart->set_quantity( $key, 1, false );
		}
	}
}, 20 );

add_filter( 'woocommerce_cart_item_name', function ( $name, $item ) {
	if ( ! empty( $item['cb_menu'] ) ) {
		$menu = cb_menu( $item['cb_menu']['menu_id'] );
		if ( ! $menu ) {
			return $name;
		}
		$edit = is_cart() ? sprintf( ' <a class="cb-edit" href="%s">עריכת התפריט</a>', esc_url( add_query_arg( 'edit', $item['key'], $menu['url'] ) ) ) : '';
		return sprintf( '<a href="%s">תפריט %s</a>%s', esc_url( $menu['url'] ), esc_html( $menu['title'] ), $edit );
	}
	return $name;
}, 10, 2 );

add_filter( 'woocommerce_cart_item_quantity', function ( $html, $key, $item ) {
	return empty( $item['cb_menu'] ) ? $html : '1';
}, 10, 3 );

add_filter( 'woocommerce_cart_item_thumbnail', function ( $thumb, $item ) {
	if ( ! empty( $item['cb_menu'] ) ) {
		$menu = cb_menu( $item['cb_menu']['menu_id'] );
		if ( $menu ) {
			return sprintf( '<img src="%s" alt="" width="96" height="72" style="object-fit:cover">', esc_url( cb_menu_image_urls( $menu, 'thumbnail' )[0] ) );
		}
	}
	return $thumb;
}, 10, 2 );

/** Lines shown under the menu in the cart, checkout and emails. */
function cb_menu_summary_lines( $data, $calc ) {
	$lines   = array();
	$guests  = $data['adults'] . ' מבוגרים' . ( $data['kids'] ? ' · ' . $data['kids'] . ' ילדים' : '' );
	$lines[] = array( 'key' => 'אורחים', 'value' => $guests );
	if ( $data['diet'] ) {
		$lines[] = array( 'key' => 'התאמות', 'value' => implode( ', ', $data['diet'] ) );
	}
	if ( $data['note'] ) {
		$lines[] = array( 'key' => 'הערה', 'value' => $data['note'] );
	}
	$items   = array();
	$removed = array();
	$changed = 0;
	foreach ( $calc['rows'] as $r ) {
		$changed += $r['changed'] ? 1 : 0;
		if ( $r['qty'] <= 0 ) {
			$removed[] = $r['name'];
			continue;
		}
		$items[] = $r['name'] . ': ' . $r['qty'] . ' ' . $r['word'] . ( 'kids' === $r['for'] ? ' (ילדים)' : '' );
	}
	if ( $changed ) {
		$lines[] = array( 'key' => 'כמויות', 'value' => 1 === $changed ? 'שונתה ידנית במנה אחת' : 'שונו ידנית ב-' . $changed . ' מנות' );
	}
	if ( $removed ) {
		$lines[] = array( 'key' => 'הוסרו', 'value' => implode( ', ', $removed ) );
	}
	$lines[] = array( 'key' => 'מה מגיע', 'value' => implode( ' · ', $items ) );
	return $lines;
}

add_filter( 'woocommerce_get_item_data', function ( $out, $item ) {
	if ( empty( $item['cb_menu'] ) ) {
		return $out;
	}
	$calc = cb_cart_calc( $item['cb_menu'] );
	if ( ! $calc ) {
		return $out;
	}
	foreach ( cb_menu_summary_lines( $item['cb_menu'], $calc ) as $l ) {
		$out[] = array( 'key' => $l['key'], 'value' => $l['value'], 'display' => cb_lines_html( $l['value'] ) );
	}
	return $out;
}, 10, 2 );

add_action( 'woocommerce_checkout_create_order_line_item', function ( $order_item, $key, $values ) {
	if ( empty( $values['cb_menu'] ) ) {
		return;
	}
	$data = $values['cb_menu'];
	$calc = cb_cart_calc( $data );
	$menu = cb_menu( $data['menu_id'] );
	$order_item->set_name( 'תפריט ' . $menu['title'] );
	foreach ( cb_menu_summary_lines( $data, $calc ) as $l ) {
		$order_item->add_meta_data( $l['key'], $l['value'] );
	}
	$order_item->add_meta_data( '_cb_menu', $data );
	$order_item->add_meta_data( '_cb_calc', $calc );
}, 10, 3 );
