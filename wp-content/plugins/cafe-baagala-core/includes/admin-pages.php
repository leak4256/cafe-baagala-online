<?php
/**
 * Admin: "קפה בעגלא" menu with the order board (by event date), the kitchen prep list and settings.
 * The "מטבח" role sees only the board and the prep list, without prices or payments.
 */

defined( 'ABSPATH' ) || exit;

function cb_add_kitchen_role() {
	add_role( 'cb_kitchen', 'מטבח', array( 'read' => true, 'cb_view_kitchen' => true ) );
	foreach ( array( 'administrator', 'shop_manager' ) as $r ) {
		$role = get_role( $r );
		if ( $role ) {
			$role->add_cap( 'cb_view_kitchen' );
		}
	}
}
add_action( 'admin_init', function () {
	if ( get_option( 'cb_roles_version' ) !== CB_VERSION ) {
		cb_add_kitchen_role();
		update_option( 'cb_roles_version', CB_VERSION );
	}
} );

add_action( 'admin_menu', function () {
	add_menu_page( 'קפה בעגלא', 'קפה בעגלא', 'cb_view_kitchen', 'cb-board', 'cb_board_page', 'dashicons-coffee', 56 );
	add_submenu_page( 'cb-board', 'לוח הזמנות', 'לוח הזמנות', 'cb_view_kitchen', 'cb-board', 'cb_board_page' );
	add_submenu_page( 'cb-board', 'רשימת הכנה', 'רשימת הכנה', 'cb_view_kitchen', 'cb-prep', 'cb_prep_page' );
	add_submenu_page( 'cb-board', 'הגדרות', 'הגדרות', 'manage_woocommerce', 'cb-settings', 'cb_settings_page' );
} );

const CB_ACTIVE_STATUSES = array( 'processing', 'on-hold', 'cb-confirmed', 'cb-preparing', 'cb-on-way' );

function cb_orders_for_dates( $from, $to, $statuses ) {
	$orders = wc_get_orders( array(
		'limit'      => -1,
		'status'     => $statuses,
		'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array( 'key' => '_cb_event_date', 'value' => array( $from, $to ), 'compare' => 'BETWEEN' ),
		),
	) );
	usort( $orders, static function ( $a, $b ) {
		return strcmp( $a->get_meta( '_cb_event_date' ) . $a->get_meta( '_cb_event_time' ), $b->get_meta( '_cb_event_date' ) . $b->get_meta( '_cb_event_time' ) );
	} );
	return $orders;
}

function cb_order_summary( $order ) {
	$parts = array();
	foreach ( $order->get_items( array( 'line_item', 'fee' ) ) as $item ) {
		if ( $item->is_type( 'fee' ) && 0.0 !== (float) $item->get_total() ) {
			continue; // delivery fee
		}
		$parts[] = $item->get_name() . ( $item->is_type( 'line_item' ) && $item->get_quantity() > 1 ? ' × ' . $item->get_quantity() : '' );
	}
	return implode( ' · ', $parts );
}

/* ---------- board ---------- */
function cb_board_page() {
	$tz    = wp_timezone();
	$from  = isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : ( new DateTimeImmutable( 'yesterday', $tz ) )->format( 'Y-m-d' ); // phpcs:ignore WordPress.Security.NonceVerification
	$to    = ( DateTimeImmutable::createFromFormat( '!Y-m-d', $from, $tz ) ?: new DateTimeImmutable( 'now', $tz ) )->modify( '+21 days' )->format( 'Y-m-d' );
	$money = current_user_can( 'manage_woocommerce' );
	$flow  = array( 'processing' => 'חדשה', 'cb-confirmed' => 'אושרה', 'cb-preparing' => 'בהכנה', 'cb-on-way' => 'בדרך', 'completed' => 'נמסרה' );
	$list  = cb_orders_for_dates( $from, $to, array_merge( CB_ACTIVE_STATUSES, array( 'completed', 'cb-quote' ) ) );
	?>
	<div class="wrap cb-admin">
		<h1>לוח הזמנות לפי מועד האירוע</h1>
		<form method="get"><input type="hidden" name="page" value="cb-board">
			<label>מתאריך <input type="date" name="from" value="<?php echo esc_attr( $from ); ?>"></label>
			<button class="button">הצגה</button> <span class="description">מוצגים 21 ימים.</span>
		</form>
		<table class="widefat striped" style="margin-top:14px">
			<thead><tr><th>מועד</th><th>הזמנה</th><th>לקוח</th><th>מה הוזמן</th><th>אורחים</th><th>אספקה</th><?php echo $money ? '<th>סכום</th>' : ''; ?><th>סטטוס</th></tr></thead>
			<tbody>
			<?php if ( ! $list ) : ?>
				<tr><td colspan="8">אין הזמנות בטווח התאריכים הזה.</td></tr>
			<?php endif; ?>
			<?php foreach ( $list as $o ) : ?>
				<tr>
					<td><strong><?php echo esc_html( $o->get_meta( '_cb_event_date' ) ); ?></strong><br><?php echo esc_html( $o->get_meta( '_cb_event_time' ) ); ?></td>
					<td><?php echo $money ? '<a href="' . esc_url( $o->get_edit_order_url() ) . '">#' . esc_html( $o->get_order_number() ) . '</a>' : '#' . esc_html( $o->get_order_number() ); ?></td>
					<td><?php echo esc_html( $o->get_billing_first_name() ); ?><br><?php echo esc_html( $o->get_billing_phone() ); ?></td>
					<td><?php echo esc_html( cb_order_summary( $o ) ); ?></td>
					<td><?php echo esc_html( (string) $o->get_meta( '_cb_guests' ) ); ?></td>
					<td><?php echo esc_html( cb_order_event( $o )['אספקה'] ?? '' ); ?><br><?php echo esc_html( trim( $o->get_billing_address_1() . ' ' . $o->get_billing_city() ) ); ?></td>
					<?php if ( $money ) : ?><td><?php echo wp_kses_post( $o->get_formatted_order_total() ); ?></td><?php endif; ?>
					<td>
						<?php if ( 'cb-quote' === $o->get_status() ) : ?>
							בקשת הצעת מחיר
						<?php else : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<?php wp_nonce_field( 'cb_status_' . $o->get_id() ); ?>
								<input type="hidden" name="action" value="cb_set_status"><input type="hidden" name="order" value="<?php echo esc_attr( $o->get_id() ); ?>">
								<select name="status" onchange="this.form.submit()">
									<?php foreach ( $flow as $k => $label ) : ?>
										<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $o->get_status(), $k ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</form>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}

add_action( 'admin_post_cb_set_status', function () {
	$id = absint( $_POST['order'] ?? 0 );
	check_admin_referer( 'cb_status_' . $id );
	$status = sanitize_key( $_POST['status'] ?? '' );
	$order  = wc_get_order( $id );
	if ( $order && current_user_can( 'cb_view_kitchen' ) && in_array( $status, array( 'processing', 'cb-confirmed', 'cb-preparing', 'cb-on-way', 'completed' ), true ) ) {
		$order->update_status( $status, 'עודכן מלוח ההזמנות.' );
	}
	wp_safe_redirect( wp_get_referer() ?: admin_url( 'admin.php?page=cb-board' ) );
	exit;
} );

/* ---------- prep list ---------- */

/** Totals per dish for one event date: [product_id => [name, qty, word, orders[]]]. */
function cb_prep_totals( $date ) {
	$totals = array();
	$add    = static function ( $pid, $qty, $order_no ) use ( &$totals ) {
		$info = cb_dish_info( $pid );
		if ( ! $info ) {
			return;
		}
		if ( ! isset( $totals[ $pid ] ) ) {
			$totals[ $pid ] = array( 'name' => $info['name'], 'qty' => 0, 'info' => $info, 'orders' => array() );
		}
		$totals[ $pid ]['qty']                 += $qty;
		$totals[ $pid ]['orders'][ $order_no ] = true;
	};
	foreach ( cb_orders_for_dates( $date, $date, array( 'processing', 'on-hold', 'cb-confirmed', 'cb-preparing' ) ) as $o ) {
		foreach ( $o->get_items() as $item ) {
			$calc = $item->get_meta( '_cb_calc' );
			if ( $calc && ! empty( $calc['rows'] ) ) {
				foreach ( $calc['rows'] as $r ) {
					if ( $r['qty'] <= 0 ) {
						continue;
					}
					$add( (int) $r['product'], (int) $r['qty'], $o->get_order_number() );
				}
			} elseif ( $item->get_product_id() && $item->get_product_id() !== cb_menu_product_id() ) {
				$add( $item->get_product_id(), (int) $item->get_quantity(), $o->get_order_number() );
			}
		}
	}
	uasort( $totals, static fn( $a, $b ) => strcmp( $a['info']['category'] . $a['name'], $b['info']['category'] . $b['name'] ) );
	return $totals;
}

function cb_prep_page() {
	$tz     = wp_timezone();
	$date   = isset( $_GET['date'] ) ? sanitize_text_field( wp_unslash( $_GET['date'] ) ) : ( new DateTimeImmutable( 'tomorrow', $tz ) )->format( 'Y-m-d' ); // phpcs:ignore WordPress.Security.NonceVerification
	$totals = cb_prep_totals( $date );
	?>
	<div class="wrap cb-admin">
		<h1>רשימת הכנה ל-<?php echo esc_html( $date ); ?></h1>
		<form method="get" class="no-print"><input type="hidden" name="page" value="cb-prep">
			<label>תאריך <input type="date" name="date" value="<?php echo esc_attr( $date ); ?>"></label>
			<button class="button">הצגה</button> <button type="button" class="button" onclick="window.print()">הדפסה</button>
		</form>
		<p class="description">סכום כל המגשים מכל ההזמנות שאושרו לתאריך הזה (חדשות, אושרו ובהכנה).</p>
		<table class="widefat striped" style="max-width:760px">
			<thead><tr><th>מנה</th><th>כמות</th><th>הזמנות</th></tr></thead>
			<tbody>
			<?php if ( ! $totals ) : ?>
				<tr><td colspan="3">אין הזמנות לתאריך הזה.</td></tr>
			<?php endif; ?>
			<?php foreach ( $totals as $t ) : ?>
				<tr>
					<td><?php echo esc_html( $t['name'] ); ?></td>
					<td><strong><?php echo esc_html( $t['qty'] . ' ' . cb_unit_word( $t['info'], $t['qty'] ) ); ?></strong><?php echo 'units' === $t['info']['kind'] ? ' <span class="description">(' . esc_html( $t['qty'] * $t['info']['capacity'] ) . ' יח׳)</span>' : ''; ?></td>
					<td><?php echo esc_html( '#' . implode( ', #', array_keys( $t['orders'] ) ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<style>@media print{.no-print,#adminmenumain,#wpadminbar,#wpfooter{display:none}#wpcontent{margin:0}}</style>
	</div>
	<?php
}

/* ---------- settings ---------- */
function cb_settings_page() {
	$weekdays = array( 'ראשון', 'שני', 'שלישי', 'רביעי', 'חמישי', 'שישי', 'שבת' );
	$blocked  = array_map( 'intval', (array) cb_setting( 'blocked_weekdays' ) );
	?>
	<div class="wrap cb-admin">
		<h1>הגדרות קפה בעגלא</h1>
		<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?><div class="notice notice-success"><p>נשמר.</p></div><?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'cb_settings' ); ?><input type="hidden" name="action" value="cb_save_settings">
			<table class="form-table">
				<tr><th>מייל העסק להזמנות</th><td><input type="email" class="regular-text" name="s[business_email]" value="<?php echo esc_attr( cb_setting( 'business_email' ) ); ?>"></td></tr>
				<tr><th>טלפון</th><td><input type="text" name="s[phone]" value="<?php echo esc_attr( cb_setting( 'phone' ) ); ?>"></td></tr>
				<tr><th>זמן הזמנה מראש (שעות)</th><td><input type="number" min="0" name="s[lead_hours]" value="<?php echo esc_attr( cb_setting( 'lead_hours' ) ); ?>"></td></tr>
				<tr><th>שעות משלוח</th><td>מ-<input type="time" name="s[time_from]" value="<?php echo esc_attr( cb_setting( 'time_from' ) ); ?>"> עד <input type="time" name="s[time_to]" value="<?php echo esc_attr( cb_setting( 'time_to' ) ); ?>"> בקפיצות של <input type="number" min="5" step="5" name="s[time_step_minutes]" value="<?php echo esc_attr( cb_setting( 'time_step_minutes' ) ); ?>" style="width:70px"> דקות</td></tr>
				<tr><th>מינימום להזמנת מנות בודדות (₪)</th><td><input type="number" min="0" name="s[min_items_order]" value="<?php echo esc_attr( cb_setting( 'min_items_order' ) ); ?>"> <span class="description">0 = בלי מינימום</span></td></tr>
				<tr><th>משלוח חינם מעל (₪)</th><td><input type="number" min="0" name="s[free_delivery_over]" value="<?php echo esc_attr( cb_setting( 'free_delivery_over' ) ); ?>"> <span class="description">0 = אין משלוח חינם</span></td></tr>
				<tr><th>אזורי משלוח</th><td><textarea name="s[areas]" rows="6" class="large-text"><?php echo esc_textarea( cb_setting( 'areas' ) ); ?></textarea><p class="description">שורה לכל אזור: שם | מחיר משלוח ופריסה. מחיר 0 = "מחיר בתיאום".</p></td></tr>
				<tr><th>ימים בלי משלוחים</th><td><?php foreach ( $weekdays as $i => $w ) : ?><label style="margin-left:12px"><input type="checkbox" name="s[blocked_weekdays][]" value="<?php echo esc_attr( $i ); ?>" <?php checked( in_array( $i, $blocked, true ) ); ?>> <?php echo esc_html( $w ); ?></label><?php endforeach; ?></td></tr>
				<tr><th>תאריכים חסומים</th><td><textarea name="s[blocked_dates]" rows="3" class="large-text" placeholder="2026-12-25"><?php echo esc_textarea( cb_setting( 'blocked_dates' ) ); ?></textarea><p class="description">תאריך בכל שורה (חגים, ימים מלאים).</p></td></tr>
				<tr><th>כתובת לאיסוף עצמי</th><td><input type="text" class="regular-text" name="s[pickup_address]" value="<?php echo esc_attr( cb_setting( 'pickup_address' ) ); ?>"></td></tr>
			</table>
			<?php submit_button( 'שמירה' ); ?>
		</form>
	</div>
	<?php
}

add_action( 'admin_post_cb_save_settings', function () {
	check_admin_referer( 'cb_settings' );
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'אין הרשאה.' );
	}
	$in  = isset( $_POST['s'] ) ? wp_unslash( $_POST['s'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized below.
	$out = array(
		'business_email'     => sanitize_email( $in['business_email'] ?? '' ),
		'phone'              => sanitize_text_field( $in['phone'] ?? '' ),
		'lead_hours'         => absint( $in['lead_hours'] ?? 48 ),
		'time_from'          => preg_match( '/^\d\d:\d\d$/', $in['time_from'] ?? '' ) ? $in['time_from'] : '07:00',
		'time_to'            => preg_match( '/^\d\d:\d\d$/', $in['time_to'] ?? '' ) ? $in['time_to'] : '21:00',
		'time_step_minutes'  => max( 5, absint( $in['time_step_minutes'] ?? 15 ) ),
		'min_items_order'    => (float) ( $in['min_items_order'] ?? 0 ),
		'free_delivery_over' => (float) ( $in['free_delivery_over'] ?? 0 ),
		'areas'              => sanitize_textarea_field( $in['areas'] ?? '' ),
		'blocked_weekdays'   => array_map( 'absint', (array) ( $in['blocked_weekdays'] ?? array() ) ),
		'blocked_dates'      => sanitize_textarea_field( $in['blocked_dates'] ?? '' ),
		'pickup_address'     => sanitize_text_field( $in['pickup_address'] ?? '' ),
	);
	update_option( 'cb_settings', $out );
	wp_safe_redirect( admin_url( 'admin.php?page=cb-settings&saved=1' ) );
	exit;
} );
