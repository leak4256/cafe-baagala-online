<?php
/**
 * One event menu: the quantity calculator (calc) or the dish picker with a quote request (choice).
 */
get_header();
$menu   = cb_menu( get_queried_object() );
$guests = isset( $_GET['guests'] ) ? absint( $_GET['guests'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
$imgs   = array_slice( cb_menu_image_urls( $menu, 'large' ), 0, 3 );
$is_ph  = 'choice' === $menu['type'];
?>
<section class="band phero has-pics"><div class="wrap ph-in">
	<div class="ph-t">
		<a class="crumb" href="<?php echo esc_url( get_post_type_archive_link( 'cb_menu' ) ); ?>">→ כל התפריטים</a>
		<h1><?php echo esc_html( $menu['title'] ); ?></h1>
		<p><?php echo esc_html( $menu['description'] ); ?></p>
		<div class="facts"><span><?php echo esc_html( $menu['tagline'] ); ?></span><span>מינימום <?php echo esc_html( $menu['min_guests'] ); ?> אורחים</span><span>הזמנה עד <?php echo esc_html( cb_setting( 'lead_hours' ) ); ?> שעות מראש</span></div>
	</div>
	<div class="ph-pics<?php echo 1 === count( $imgs ) ? ' one' : ''; ?>" aria-hidden="true">
		<?php
		foreach ( array_slice( $imgs, 0, 2 ) as $i => $u ) {
			echo cb_t_ph( $u, '', $is_ph ? 'missing' : 'studio', $i ? 'pp-sub' : 'pp-main' ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		?>
	</div>
</div></section>

<?php
if ( 'calc' === $menu['type'] ) :
	// Prefill: editing a menu already in the cart, or the guest count chosen on the menus page.
	$edit = isset( $_GET['edit'] ) ? sanitize_key( $_GET['edit'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$prev = $edit && WC()->cart ? WC()->cart->get_cart_item( $edit ) : null;
	$data = $prev && ! empty( $prev['cb_menu'] ) && (int) $prev['cb_menu']['menu_id'] === $menu['id'] ? $prev['cb_menu'] : null;
	$a    = $data ? $data['adults'] : max( $menu['min_guests'], $guests ?: 30 );
	$k    = $data ? $data['kids'] : 0;
	$sw   = $data ? $data['swaps'] : array();
	$ov   = $data ? ( $data['qty'] ?? array() ) : array();
	$calc = cb_menu_calculate( $menu, $a, $k, $sw, $ov );
	?>
	<form id="cb-menu-form" method="post" class="band has-bar"><div class="pd-main">
		<?php wp_nonce_field( 'cb_add_menu', 'cb_nonce' ); ?>
		<input type="hidden" name="cb_menu_id" value="<?php echo esc_attr( $menu['id'] ); ?>">
		<?php if ( $data ) : ?><input type="hidden" name="cb_replace" value="<?php echo esc_attr( $edit ); ?>"><?php endif; ?>
		<?php foreach ( $sw as $i => $pid ) : ?><input type="hidden" name="cb_swap[<?php echo esc_attr( $i ); ?>]" value="<?php echo esc_attr( $pid ); ?>"><?php endforeach; ?>
		<?php foreach ( $calc['rows'] as $r ) : if ( $r['changed'] ) : ?><input type="hidden" name="cb_qty[<?php echo esc_attr( $r['index'] ); ?>]" value="<?php echo esc_attr( $r['qty'] ); ?>"><?php endif; endforeach; ?>
		<div>
			<?php wc_print_notices(); ?>
			<div class="panel" style="border-top:0;padding-top:0">
				<h3>כמה אורחים?</h3>
				<div class="guests">
					<div class="fld"><label for="cb-adults"><?php echo $menu['kids'] ? 'מבוגרים' : 'אורחים'; ?></label>
						<div class="step"><button type="button" data-step="adults" data-d="5" aria-label="עוד 5">+</button><input id="cb-adults" name="cb_adults" type="number" min="0" inputmode="numeric" value="<?php echo esc_attr( $a ); ?>"><button type="button" data-step="adults" data-d="-5" aria-label="פחות 5">−</button></div>
					</div>
					<?php if ( $menu['kids'] ) : ?>
						<div class="fld"><label for="cb-kids">ילדים (5–12)</label>
							<div class="step"><button type="button" data-step="kids" data-d="5" aria-label="עוד 5">+</button><input id="cb-kids" name="cb_kids" type="number" min="0" inputmode="numeric" value="<?php echo esc_attr( $k ); ?>"><button type="button" data-step="kids" data-d="-5" aria-label="פחות 5">−</button></div>
						</div>
					<?php endif; ?>
				</div>
				<p class="note">הכמויות מעוגלות כלפי מעלה למגש שלם, כך שתמיד יהיה מספיק. <span data-cb="min" <?php echo $a + $k >= $menu['min_guests'] ? 'hidden' : ''; ?> style="color:var(--wine)">התפריט מתאים ל-<?php echo esc_html( $menu['min_guests'] ); ?> אורחים לפחות.</span></p>
			</div>
			<div class="panel"><h3>מה מגיע ובאיזו כמות</h3>
				<p class="note" style="margin-top:-6px">הכמויות מחושבות לפי מספר האורחים. אפשר להוסיף או להוריד בכל מנה עם + ו־−.</p>
				<div class="cb-reset" data-cb="reset" hidden>
					<span>שיניתם כמות ב-<b data-cb="changed">0</b> מנות</span>
					<button type="button" class="btn">↺ חזרה לכמויות המומלצות</button>
				</div>
				<div id="cb-rows">
					<?php foreach ( $calc['rows'] as $r ) : $info = cb_dish_info( $r['product'] ); ?>
						<div class="qrow"><?php echo cb_t_ph( $info['image'], '', $info['image_source'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<div><b><?php echo esc_html( $r['name'] ); ?></b><div class="mut sm"><?php echo esc_html( trim( $info['label'] . ' · ' . cb_money( $r['price'] ), ' ·' ) ); ?></div></div>
							<div class="q"><b><?php echo esc_html( $r['qty'] ? $r['qty'] . ' ' . $r['word'] : 'ללא' ); ?></b><small><?php echo $r['pieces'] ? esc_html( $r['pieces'] . ' יחידות' ) : ''; ?></small></div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
			<div class="panel"><h3>התאמות תזונתיות</h3>
				<div class="diet">
					<?php foreach ( cb_diet_options() as $d ) : ?>
						<label><input type="checkbox" name="cb_diet[]" value="<?php echo esc_attr( $d ); ?>" <?php checked( $data && in_array( $d, $data['diet'], true ) ); ?>><?php echo esc_html( $d ); ?></label>
					<?php endforeach; ?>
				</div>
				<div class="fld" style="margin-top:18px"><label for="cb-note">הערה למטבח</label><textarea id="cb-note" name="cb_note" placeholder="למשל: 3 אורחים צליאקים"><?php echo esc_textarea( $data['note'] ?? '' ); ?></textarea></div>
				<p class="note">נתאים את המגשים ונאשר איתכם בטלפון לפני ההכנה.</p>
			</div>
		</div>
		<aside><div class="sum">
			<h3><?php echo esc_html( 'תפריט ' . $menu['title'] ); ?></h3>
			<dl style="margin-top:18px">
				<dt><span data-cb="trays">—</span> מגשים ל-<span data-cb="guests"><?php echo esc_html( $a + $k ); ?></span> אורחים</dt><dd></dd>
				<dt style="color:var(--ink);font-weight:600">סה״כ</dt><dd class="tot" data-cb="total"><?php echo esc_html( cb_money( $calc['total'] ) ); ?></dd>
			</dl>
			<p class="note" style="margin:-6px 0 16px"><span data-cb="pp"><?php echo esc_html( cb_money( ( $a + $k ) ? $calc['total'] / ( $a + $k ) : 0 ) ); ?></span> לאורח</p>
			<div class="cb-reset in-sum" data-cb="reset" hidden><span>כמויות שונו ב-<b data-cb="changed">0</b> מנות</span><button type="button" class="btn ghost wide">↺ חזרה לכמויות המומלצות</button></div>
			<button class="btn wide" type="submit" name="cb_add_menu" value="1"><?php echo $data ? 'עדכון ההזמנה' : 'הוספה להזמנה'; ?></button>
			<p class="note">שינויים בכמות אפשריים עד 7 ימי עבודה לפני האירוע.</p>
		</div></aside>
	</div>
	<div class="mbar show"><div><b data-cb="total"><?php echo esc_html( cb_money( $calc['total'] ) ); ?></b><div class="mut sm"><span data-cb="pp"></span> לאורח</div></div><button class="btn" type="submit" name="cb_add_menu" value="1"><?php echo $data ? 'עדכון' : 'הוספה להזמנה'; ?></button></div>
	</form>

<?php
else :
	$flash = cb_quote_flash();
	$in    = $flash['in'];
	$state = isset( $_GET['quote'] ) ? sanitize_key( $_GET['quote'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	?>
	<section class="band" id="quote"><div class="pd-main">
		<form method="post" action="<?php echo esc_url( $menu['url'] ); ?>">
			<?php if ( 'sent' === $state ) : ?>
				<div class="flash ok">הבקשה התקבלה. נחזור אליכם עם הצעת מחיר בהקדם.</div>
			<?php endif; ?>
			<?php foreach ( $flash['errors'] as $e ) : ?>
				<div class="flash err"><?php echo esc_html( $e ); ?></div>
			<?php endforeach; ?>
			<?php wp_nonce_field( 'cb_quote', 'cb_nonce' ); ?>
			<input type="hidden" name="cb_quote" value="<?php echo esc_attr( $menu['id'] ); ?>">
			<div class="groups">
				<?php foreach ( $menu['groups'] as $g => $group ) : ?>
					<div class="group" <?php echo $group['pick'] ? 'data-pick="' . esc_attr( $group['pick'] ) . '"' : ''; ?>>
						<h3><?php echo esc_html( $group['title'] ); ?> <small><?php echo $group['pick'] ? 'לבחור ' . esc_html( $group['pick'] ) . ' · <span class="cb-count"></span>' : 'כלול בתפריט'; // phpcs:ignore WordPress.Security.EscapeOutput ?></small></h3>
						<div class="opts">
							<?php foreach ( $group['options'] as $i => $o ) : ?>
								<?php if ( $group['pick'] ) : ?>
									<label><input type="checkbox" name="cb_pick[<?php echo esc_attr( $g ); ?>][]" value="<?php echo esc_attr( $i ); ?>" <?php checked( in_array( (string) $i, (array) ( $in['cb_pick'][ $g ] ?? array() ), true ) ); ?>><span><?php echo esc_html( $o['name'] ); ?></span><?php echo $o['note'] ? '<small>' . esc_html( $o['note'] ) . '</small>' : ''; ?></label>
								<?php else : ?>
									<label class="fixed"><span>✓</span><span><?php echo esc_html( $o['name'] ); ?></span><?php echo $o['note'] ? '<small>' . esc_html( $o['note'] ) . '</small>' : ''; ?></label>
								<?php endif; ?>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
			<p class="note">נשמח לתת אפשרות למנות נוספות לפי בקשתכם. כתבו לנו בהערות.</p>
			<div class="panel">
				<h3>פרטים לבקשה</h3>
				<div class="cb-grid3">
					<div class="fld"><label for="q-guests">מספר סועדים</label><input id="q-guests" name="cb_guests" type="number" min="<?php echo esc_attr( $menu['min_guests'] ); ?>" value="<?php echo esc_attr( $in['cb_guests'] ?? max( $menu['min_guests'], $guests ) ); ?>" required></div>
					<div class="fld"><label for="q-date">תאריך האירוע</label><input id="q-date" name="cb_date" type="date" value="<?php echo esc_attr( $in['cb_date'] ?? '' ); ?>"></div>
					<div class="fld"><label for="q-name">שם מלא</label><input id="q-name" name="cb_name" autocomplete="name" value="<?php echo esc_attr( $in['cb_name'] ?? '' ); ?>" required></div>
					<div class="fld"><label for="q-phone">טלפון</label><input id="q-phone" name="cb_phone" type="tel" autocomplete="tel" value="<?php echo esc_attr( $in['cb_phone'] ?? '' ); ?>" required></div>
					<div class="fld"><label for="q-email">אימייל</label><input id="q-email" name="cb_email" type="email" autocomplete="email" value="<?php echo esc_attr( $in['cb_email'] ?? '' ); ?>"></div>
				</div>
				<div class="fld"><label for="q-note">הערות ובקשות</label><textarea id="q-note" name="cb_note"><?php echo esc_textarea( $in['cb_note'] ?? '' ); ?></textarea></div>
				<button class="btn" type="submit">שליחת בקשה להצעת מחיר</button>
			</div>
		</form>
		<aside><div class="sum">
			<h3>איך זה עובד</h3>
			<ol class="steps" style="margin:16px 0 0">
				<li>בוחרים את המנות בכל קבוצה</li>
				<li>ממלאים מספר סועדים ותאריך</li>
				<li>נחזור אליכם עם הצעת מחיר ותיאום</li>
			</ol>
			<p class="note">כשרות מהודרת · בד״ץ בית יוסף</p>
		</div></aside>
	</div></section>
<?php endif; ?>
<?php
get_footer();
