<?php
/**
 * Admin: קפה בעגלא → ייבוא נתונים. Runs CB_Importer step by step over AJAX, dishes in small
 * batches, so it works on hosts without WP-CLI and with short time limits.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_submenu_page( 'cb-board', 'ייבוא נתונים', 'ייבוא נתונים', 'manage_options', 'cb-import', 'cb_import_page' );
}, 20 );

function cb_import_page() {
	$dir = CB_Importer::default_dir();
	?>
	<div class="wrap" dir="rtl">
		<h1>ייבוא נתונים</h1>
		<?php if ( ! class_exists( 'WooCommerce' ) ) : ?>
			<div class="notice notice-error"><p>צריך להתקין ולהפעיל את WooCommerce לפני הייבוא.</p></div>
		<?php elseif ( ! $dir ) : ?>
			<div class="notice notice-error"><p>תיקיית הנתונים לא נמצאה בתוסף. השתמשו בקובץ ה-zip של התוסף שכולל אותה.</p></div>
		<?php else : ?>
			<p style="font-size:15px;max-width:46em">מייבא את המנות עם התמונות, התפריטים לאירוע, מתכוני הבלוג, הדפים והגדרות החנות. אפשר להריץ שוב בכל עדכון: דברים קיימים מתעדכנים ולא משוכפלים. הזמנות לא נמחקות.</p>
			<p style="font-size:15px;max-width:46em"><b>שימו לב:</b> הייבוא דורס הגדרות חנות (מטבע, אמצעי תשלום זמני, דף הבית) ואת תוכן המנות והתפריטים לפי הקבצים. שינויים שנעשו ידנית במנות ובתפריטים יוחלפו.</p>
			<p><button type="button" class="button button-primary button-hero" id="cb-import-go">התחלת ייבוא</button></p>
			<div id="cb-import-progress" style="max-width:520px;display:none">
				<div style="background:#e5e5e5;height:12px;border-radius:6px;overflow:hidden"><div id="cb-import-bar" style="background:#7a1426;height:100%;width:0;transition:width .3s"></div></div>
				<p id="cb-import-msg" style="font-size:15px"></p>
			</div>
			<script>
			(function () {
				var go = document.getElementById('cb-import-go'), bar = document.getElementById('cb-import-bar'), msg = document.getElementById('cb-import-msg');
				var steps = <?php echo wp_json_encode( CB_Importer::STEPS ); ?>, names = { settings: 'הגדרות חנות', dishes: 'מנות ותמונות', menu_product: 'מוצר התפריט', menus: 'תפריטים', recipes: 'מתכונים', pages: 'דפים', finish: 'סיום' };
				function run(i, offset) {
					if (i >= steps.length) { bar.style.width = '100%'; msg.innerHTML = 'הייבוא הסתיים. <a href="<?php echo esc_url( home_url( '/' ) ); ?>">לצפייה באתר</a>'; go.disabled = false; return; }
					msg.textContent = names[steps[i]] + '…' + (offset ? ' (' + offset + ')' : '');
					var body = new FormData();
					body.append('action', 'cb_import_step'); body.append('step', steps[i]); body.append('offset', offset);
					body.append('_wpnonce', '<?php echo esc_js( wp_create_nonce( 'cb_import' ) ); ?>');
					fetch(ajaxurl, { method: 'POST', body: body, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
						if (!r || !r.success) throw new Error(r && r.data ? r.data : 'שגיאה');
						bar.style.width = Math.round(((i + (r.data.next ? 0.5 : 1)) / steps.length) * 100) + '%';
						if (r.data.next) run(i, r.data.next); else run(i + 1, 0);
					}).catch(function (e) { msg.textContent = 'הייבוא נעצר: ' + e.message + '. אפשר ללחוץ שוב, הוא ימשיך בלי לשכפל.'; go.disabled = false; });
				}
				go.addEventListener('click', function () { go.disabled = true; document.getElementById('cb-import-progress').style.display = 'block'; run(0, 0); });
			})();
			</script>
		<?php endif; ?>
	</div>
	<?php
}

add_action( 'wp_ajax_cb_import_step', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( 'cb_import', '_wpnonce', false ) ) {
		wp_send_json_error( 'אין הרשאה' );
	}
	$step = sanitize_key( $_POST['step'] ?? '' );
	if ( ! in_array( $step, CB_Importer::STEPS, true ) ) {
		wp_send_json_error( 'שלב לא מוכר' );
	}
	$importer = new CB_Importer( CB_Importer::default_dir() );
	if ( ! $importer->valid() ) {
		wp_send_json_error( 'תיקיית הנתונים לא נמצאה' );
	}
	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 120 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions
	}
	$next = $importer->step( $step, absint( $_POST['offset'] ?? 0 ), 12 );
	wp_send_json_success( array( 'next' => $next ) );
} );
