<?php
/**
 * Extra fields on each dish (a WooCommerce product): how it is packed and how many it serves.
 * The menu calculator reads these.
 *
 * unit_kind: units  = a tray of N pieces (capacity = pieces per tray)
 *            serves = a tray / bowl / pan for N people (capacity = people)
 *            single = priced per single item (capacity = 1)
 */

defined( 'ABSPATH' ) || exit;

const CB_UNIT_KINDS = array(
	'units'  => 'מגש של יחידות',
	'serves' => 'מגש / קערה לכמות אנשים',
	'single' => 'מחיר ליחידה',
);

add_action( 'woocommerce_product_options_general_product_data', function () {
	echo '<div class="options_group">';
	woocommerce_wp_select( array(
		'id'      => '_cb_unit_kind',
		'label'   => 'סוג יחידה',
		'options' => CB_UNIT_KINDS,
	) );
	woocommerce_wp_text_input( array(
		'id'                => '_cb_capacity',
		'label'             => 'תכולה',
		'description'       => 'יחידות במגש, או לכמה אנשים המגש מספיק',
		'desc_tip'          => true,
		'type'              => 'number',
		'custom_attributes' => array( 'min' => 1, 'step' => 1 ),
	) );
	woocommerce_wp_text_input( array(
		'id'          => '_cb_unit_label',
		'label'       => 'תיאור תכולה',
		'placeholder' => 'למשל: 20 יח׳ במגש',
	) );
	woocommerce_wp_select( array(
		'id'      => '_cb_image_source',
		'label'   => 'מקור התמונה',
		'options' => array(
			'studio'  => 'צילום',
			'ai'      => 'נוצרה ב-AI (מוצגת "תמונה להמחשה")',
			'missing' => 'אין תמונה (מוצג שומר מקום)',
		),
	) );
	echo '</div>';
} );

add_action( 'woocommerce_admin_process_product_object', function ( $product ) {
	foreach ( array( '_cb_unit_kind', '_cb_unit_label', '_cb_image_source' ) as $key ) {
		if ( isset( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- WooCommerce verifies the product nonce.
			$product->update_meta_data( $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
		}
	}
	if ( isset( $_POST['_cb_capacity'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$product->update_meta_data( '_cb_capacity', max( 1, absint( $_POST['_cb_capacity'] ) ) );
	}
} );

/**
 * Packing info for a dish, with safe defaults.
 */
function cb_dish_info( $product ) {
	$product = is_numeric( $product ) ? wc_get_product( $product ) : $product;
	if ( ! $product ) {
		return null;
	}
	$kind = $product->get_meta( '_cb_unit_kind' ) ?: 'serves';
	$cats = wc_get_product_terms( $product->get_id(), 'product_cat', array( 'fields' => 'names' ) );
	return array(
		'id'           => $product->get_id(),
		'name'         => $product->get_name(),
		'price'        => (float) $product->get_price(),
		'kind'         => $kind,
		'capacity'     => max( 1, (int) ( $product->get_meta( '_cb_capacity' ) ?: 1 ) ),
		'label'        => (string) $product->get_meta( '_cb_unit_label' ),
		'image_source' => $product->get_meta( '_cb_image_source' ) ?: 'studio',
		'category'     => $cats ? $cats[0] : '',
		'image'        => cb_dish_image_url( $product, 'medium_large' ),
		'available'    => $product->is_purchasable() && $product->is_in_stock(),
	);
}

function cb_dish_image_url( $product, $size = 'medium_large' ) {
	$id = $product->get_image_id();
	return $id ? wp_get_attachment_image_url( $id, $size ) : CB_URL . 'assets/placeholder.jpg';
}

/**
 * The Hebrew word for N units of a dish: "מגש" / "3 קערות" / "2 קישים".
 */
function cb_unit_word( $info, $n ) {
	$one  = 1 === (int) $n;
	$name = $info['name'];
	if ( 'single' === $info['kind'] ) {
		return 'יח׳';
	}
	if ( preg_match( '/^(פלטת|מגש)/u', $name ) ) {
		return $one ? 'מגש' : 'מגשים';
	}
	if ( false !== mb_strpos( $info['category'], 'סלטים' ) || preg_match( '/^(סלט|קערת)/u', $name ) ) {
		return $one ? 'קערה' : 'קערות';
	}
	if ( preg_match( '/^קיש /u', $name ) ) {
		return $one ? 'קיש' : 'קישים';
	}
	if ( preg_match( '/^(עוגת|עוגה|קראנצ׳)/u', $name ) ) {
		return $one ? 'עוגה' : 'עוגות';
	}
	if ( preg_match( '/^לחמי/u', $name ) ) {
		return $one ? 'כיכר' : 'כיכרות';
	}
	if ( false !== mb_strpos( $info['label'], 'גסטרונום' ) ) {
		return $one ? 'גסטרונום' : 'גסטרונומים';
	}
	return $one ? 'מגש' : 'מגשים';
}
