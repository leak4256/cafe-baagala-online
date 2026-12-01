<?php
/**
 * Event menus (post type cb_menu).
 *
 * Two types:
 *  calc   – a fixed list of dishes. Each row has a rule, and the calculator turns guests into trays:
 *           mode "pieces": value = pieces per guest  → trays = ceil(guests × value ÷ pieces per tray)
 *           mode "ratio":  value = guests per tray   → trays = ceil(guests ÷ value)
 *           Rows apply to adults or to kids (5–12). Price = Σ trays × dish price. Paid online.
 *  choice – groups of options ("2 עיקריות לבחירה"). No prices yet, so the customer sends a quote request.
 */

defined( 'ABSPATH' ) || exit;

function cb_register_menu_post_type() {
	register_post_type( 'cb_menu', array(
		'labels'       => array(
			'name'          => 'תפריטים לאירוע',
			'singular_name' => 'תפריט לאירוע',
			'add_new_item'  => 'תפריט חדש',
			'edit_item'     => 'עריכת תפריט',
			'menu_name'     => 'תפריטים לאירוע',
		),
		'public'       => true,
		'has_archive'  => 'menus',
		'rewrite'      => array( 'slug' => 'menu', 'with_front' => false ),
		'menu_icon'    => 'dashicons-food',
		'supports'     => array( 'title', 'excerpt', 'page-attributes' ),
		'show_in_rest' => false,
	) );
}
add_action( 'init', 'cb_register_menu_post_type' );

/** Menus are listed in their manual order (the "סדר" field). */
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() && $q->is_main_query() && $q->is_post_type_archive( 'cb_menu' ) ) {
		$q->set( 'orderby', 'menu_order' );
		$q->set( 'order', 'ASC' );
		$q->set( 'posts_per_page', -1 );
		$aud = isset( $_GET['for'] ) ? sanitize_key( $_GET['for'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( in_array( $aud, array( 'biz', 'family' ), true ) ) {
			$q->set( 'meta_query', array( array( 'key' => '_cb_audience', 'value' => array( $aud, 'both' ), 'compare' => 'IN' ) ) );
		}
	}
} );

/* ---------- data access ---------- */

function cb_menu( $post ) {
	$post = get_post( $post );
	if ( ! $post || 'cb_menu' !== $post->post_type ) {
		return null;
	}
	$m = static function ( $key, $default = '' ) use ( $post ) {
		$v = get_post_meta( $post->ID, $key, true );
		return '' === $v || null === $v ? $default : $v;
	};
	return array(
		'id'          => $post->ID,
		'title'       => get_the_title( $post ),
		'url'         => get_permalink( $post ),
		'type'        => $m( '_cb_type', 'calc' ),
		'audience'    => $m( '_cb_audience', 'both' ),
		'min_guests'  => (int) $m( '_cb_min_guests', 10 ),
		'kids'        => (bool) $m( '_cb_kids', false ),
		'tagline'     => $m( '_cb_tagline' ),
		'description' => $post->post_excerpt,
		'rows'        => (array) $m( '_cb_rows', array() ),
		'groups'      => (array) $m( '_cb_groups', array() ),
		'images'      => array_map( 'intval', (array) $m( '_cb_images', array() ) ),
		'source'      => $m( '_cb_source' ),
	);
}

function cb_menu_image_urls( $menu, $size = 'medium_large' ) {
	$urls = array();
	foreach ( $menu['images'] as $id ) {
		$u = $id ? wp_get_attachment_image_url( $id, $size ) : '';
		$urls[] = $u ?: CB_URL . 'assets/placeholder.jpg';
	}
	return $urls ?: array( CB_URL . 'assets/placeholder.jpg' );
}

/**
 * Dishes a row may be swapped to: same first category and same unit kind, published and available.
 */
function cb_swap_options( $product_id ) {
	static $cache = array();
	if ( isset( $cache[ $product_id ] ) ) {
		return $cache[ $product_id ];
	}
	$base = cb_dish_info( $product_id );
	$out  = array();
	if ( $base ) {
		$term = get_term_by( 'name', $base['category'], 'product_cat' );
		if ( $term ) {
			$ids = wc_get_products( array(
				'status'   => 'publish',
				'limit'    => -1,
				'return'   => 'ids',
				'category' => array( $term->slug ),
			) );
			foreach ( $ids as $id ) {
				$info = cb_dish_info( $id );
				if ( $id !== $base['id'] && $info && $info['kind'] === $base['kind'] && $info['available'] ) {
					$out[] = $id;
				}
			}
		}
	}
	return $cache[ $product_id ] = $out;
}

/**
 * The calculation. Used by the menu page (via cb_menu_js_data), the cart and the order.
 *
 * @param array $swaps     row index => replacement product id (validated here).
 * @param array $overrides row index => quantity the customer set by hand (0–999; 0 = leave the dish out).
 * @return array{rows: array, total: float, adults: int, kids: int}
 */
function cb_menu_calculate( $menu, $adults, $kids = 0, $swaps = array(), $overrides = array() ) {
	$adults = max( 0, (int) $adults );
	$kids   = $menu['kids'] ? max( 0, (int) $kids ) : 0;
	$rows   = array();
	$total  = 0.0;
	foreach ( $menu['rows'] as $i => $row ) {
		$for    = $row['for'] ?? 'adults';
		$guests = 'kids' === $for ? $kids : ( 'all' === $for ? $adults + $kids : $adults );
		if ( $guests <= 0 ) {
			continue;
		}
		$pid = (int) $row['product'];
		if ( isset( $swaps[ $i ] ) && in_array( (int) $swaps[ $i ], cb_swap_options( $pid ), true ) ) {
			$pid = (int) $swaps[ $i ];
		}
		$info = cb_dish_info( $pid );
		if ( ! $info ) {
			continue;
		}
		$suggested = cb_row_quantity( $row['mode'], (float) $row['value'], $guests, $info['capacity'] );
		$changed   = isset( $overrides[ $i ] ) && (int) $overrides[ $i ] !== $suggested;
		$qty       = $changed ? max( 0, min( 999, (int) $overrides[ $i ] ) ) : $suggested;
		$subtotal  = $qty * $info['price'];
		$total    += $subtotal;
		$rows[]    = array(
			'index'     => $i,
			'for'       => $for,
			'product'   => $pid,
			'name'      => $info['name'],
			'qty'       => $qty,
			'suggested' => $suggested,
			'changed'   => $changed,
			'word'      => cb_unit_word( $info, $qty ),
			'pieces'    => 'units' === $info['kind'] ? $qty * $info['capacity'] : 0,
			'price'     => $info['price'],
			'subtotal'  => $subtotal,
		);
	}
	return array( 'rows' => $rows, 'total' => $total, 'adults' => $adults, 'kids' => $kids );
}

function cb_row_quantity( $mode, $value, $guests, $capacity ) {
	if ( $value <= 0 || $guests <= 0 ) {
		return 0;
	}
	$raw = 'pieces' === $mode ? $guests * $value / max( 1, $capacity ) : $guests / $value;
	return max( 1, (int) ceil( round( $raw, 6 ) ) );
}

/** Everything the menu page script needs to recalculate in the browser (same formula as above). */
function cb_menu_js_data( $menu ) {
	$dishes = array();
	$rows   = array();
	foreach ( $menu['rows'] as $i => $row ) {
		$pid    = (int) $row['product'];
		$alts   = cb_swap_options( $pid );
		$rows[] = array(
			'index'   => $i,
			'product' => $pid,
			'mode'    => $row['mode'],
			'value'   => (float) $row['value'],
			'for'     => $row['for'] ?? 'adults',
			'alts'    => $alts,
		);
		foreach ( array_merge( array( $pid ), $alts ) as $id ) {
			if ( ! isset( $dishes[ $id ] ) ) {
				$info = cb_dish_info( $id );
				if ( $info ) {
					$info['words'] = array( cb_unit_word( $info, 1 ), cb_unit_word( $info, 2 ) );
					$dishes[ $id ] = $info;
				}
			}
		}
	}
	return array(
		'id'        => $menu['id'],
		'minGuests' => $menu['min_guests'],
		'kids'      => $menu['kids'],
		'rows'      => $rows,
		'dishes'    => $dishes,
	);
}

add_action( 'wp_enqueue_scripts', function () {
	if ( is_singular( 'cb_menu' ) ) {
		$menu = cb_menu( get_queried_object_id() );
		wp_enqueue_script( 'cb-menu', CB_URL . 'assets/menu.js', array(), CB_VERSION, true );
		wp_localize_script( 'cb-menu', 'CB_MENU', 'calc' === $menu['type'] ? cb_menu_js_data( $menu ) : array( 'id' => $menu['id'], 'groups' => $menu['groups'] ) );
	} elseif ( is_post_type_archive( 'cb_menu' ) ) {
		// The menus page prices every calculated menu for adults only, default dishes (as cb_t_menu_price).
		$list = array();
		foreach ( get_posts( array( 'post_type' => 'cb_menu', 'numberposts' => -1, 'post_status' => 'publish' ) ) as $post ) {
			$menu = cb_menu( $post );
			if ( ! $menu || 'calc' !== $menu['type'] ) {
				continue;
			}
			$rows = array();
			foreach ( $menu['rows'] as $row ) {
				$info = cb_dish_info( (int) $row['product'] );
				if ( $info ) {
					$rows[] = array( 'mode' => $row['mode'], 'value' => (float) $row['value'], 'for' => $row['for'] ?? 'adults', 'price' => (float) $info['price'], 'capacity' => (int) $info['capacity'] );
				}
			}
			$list[ $menu['id'] ] = array( 'minGuests' => $menu['min_guests'], 'rows' => $rows );
		}
		wp_enqueue_script( 'cb-menu', CB_URL . 'assets/menu.js', array(), CB_VERSION, true );
		wp_localize_script( 'cb-menu', 'CB_MENUS', $list );
	}
} );

/* ---------- admin editing ---------- */

add_action( 'add_meta_boxes_cb_menu', function () {
	add_meta_box( 'cb_menu_main', 'הגדרות התפריט', 'cb_menu_meta_box', 'cb_menu', 'normal', 'high' );
} );

function cb_menu_meta_box( $post ) {
	$menu = cb_menu( $post );
	wp_nonce_field( 'cb_menu_save', 'cb_menu_nonce' );
	$products = wc_get_products( array( 'status' => 'publish', 'limit' => -1, 'orderby' => 'title', 'order' => 'ASC', 'return' => 'objects' ) );
	?>
	<style>
		.cb-mb table{width:100%;border-collapse:collapse}.cb-mb td,.cb-mb th{padding:6px;border-bottom:1px solid #eee;text-align:right}
		.cb-mb input[type=number]{width:90px}.cb-mb .grp{border:1px solid #ddd;padding:10px;margin:10px 0;background:#fafafa}
		.cb-mb textarea{width:100%;min-height:90px}
	</style>
	<div class="cb-mb">
		<p>
			<label>סוג התפריט:
				<select name="cb[type]">
					<option value="calc" <?php selected( $menu['type'], 'calc' ); ?>>מחושב לפי אורחים (תשלום באתר)</option>
					<option value="choice" <?php selected( $menu['type'], 'choice' ); ?>>מנות לבחירה (בקשת הצעת מחיר)</option>
				</select>
			</label>
			&nbsp; <label>קהל:
				<select name="cb[audience]">
					<option value="biz" <?php selected( $menu['audience'], 'biz' ); ?>>עסקים</option>
					<option value="family" <?php selected( $menu['audience'], 'family' ); ?>>אירועים משפחתיים</option>
					<option value="both" <?php selected( $menu['audience'], 'both' ); ?>>שניהם</option>
				</select>
			</label>
			&nbsp; <label>מינימום אורחים: <input type="number" min="1" name="cb[min_guests]" value="<?php echo esc_attr( $menu['min_guests'] ); ?>"></label>
			&nbsp; <label><input type="checkbox" name="cb[kids]" value="1" <?php checked( $menu['kids'] ); ?>> כולל ספירת ילדים</label>
		</p>
		<p><label>שורת תיאור קצרה: <input type="text" class="widefat" name="cb[tagline]" value="<?php echo esc_attr( $menu['tagline'] ); ?>"></label></p>
		<p><label>הערה פנימית (מקור הכמויות): <input type="text" class="widefat" name="cb[source]" value="<?php echo esc_attr( $menu['source'] ); ?>"></label></p>
		<p><label>מזהי תמונות (מספרי קבצים מספריית המדיה, מופרדים בפסיק): <input type="text" class="widefat" name="cb[images]" value="<?php echo esc_attr( implode( ',', $menu['images'] ) ); ?>"></label></p>

		<h3>מנות ומקדמי כמות (לתפריט מחושב)</h3>
		<p class="description">"יחידות לאורח": כמה יחידות מהמנה לכל אורח. "אורחים ליחידה": מגש/קערה אחד לכל כמה אורחים.</p>
		<table id="cb-rows">
			<thead><tr><th>מנה</th><th>שיטה</th><th>ערך</th><th>עבור</th><th></th></tr></thead>
			<tbody>
			<?php
			$rows = $menu['rows'] ?: array();
			$rows[] = array( 'product' => 0, 'mode' => 'ratio', 'value' => '', 'for' => 'adults', '_template' => true );
			foreach ( $rows as $i => $row ) :
				$tpl = ! empty( $row['_template'] );
				?>
				<tr <?php echo $tpl ? 'class="cb-template" style="display:none"' : ''; ?>>
					<td><select name="cb[rows][<?php echo $tpl ? '__i__' : (int) $i; ?>][product]">
						<option value="">—</option>
						<?php foreach ( $products as $p ) : ?>
							<option value="<?php echo esc_attr( $p->get_id() ); ?>" <?php selected( (int) $row['product'], $p->get_id() ); ?>><?php echo esc_html( $p->get_name() . ' · ' . cb_money( $p->get_price() ) ); ?></option>
						<?php endforeach; ?>
					</select></td>
					<td><select name="cb[rows][<?php echo $tpl ? '__i__' : (int) $i; ?>][mode]">
						<option value="pieces" <?php selected( $row['mode'], 'pieces' ); ?>>יחידות לאורח</option>
						<option value="ratio" <?php selected( $row['mode'], 'ratio' ); ?>>אורחים ליחידה</option>
					</select></td>
					<td><input type="number" step="0.01" min="0" name="cb[rows][<?php echo $tpl ? '__i__' : (int) $i; ?>][value]" value="<?php echo esc_attr( $row['value'] ); ?>"></td>
					<td><select name="cb[rows][<?php echo $tpl ? '__i__' : (int) $i; ?>][for]">
						<option value="adults" <?php selected( $row['for'], 'adults' ); ?>>מבוגרים</option>
						<option value="kids" <?php selected( $row['for'], 'kids' ); ?>>ילדים</option>
						<option value="all" <?php selected( $row['for'], 'all' ); ?>>כולם</option>
					</select></td>
					<td><button type="button" class="button-link-delete cb-del">הסרה</button></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p><button type="button" class="button" id="cb-add-row">+ הוספת מנה</button></p>

		<h3>קבוצות בחירה (לתפריט "מנות לבחירה")</h3>
		<p class="description">שורה ראשונה: כותרת הקבוצה | כמה בוחרים (0 = הכל כלול). שאר השורות: מנה · הערה.</p>
		<?php
		$groups   = $menu['groups'] ?: array();
		$groups[] = array( 'title' => '', 'pick' => 0, 'options' => array() );
		foreach ( $groups as $g ) :
			$text = '' === $g['title'] ? '' : $g['title'] . ' | ' . (int) $g['pick'] . "\n" . implode( "\n", array_map( static function ( $o ) {
				return $o['name'] . ( $o['note'] ? ' · ' . $o['note'] : '' );
			}, $g['options'] ) );
			?>
			<div class="grp"><textarea name="cb[groups][]"><?php echo esc_textarea( $text ); ?></textarea></div>
		<?php endforeach; ?>
	</div>
	<script>
	(function(){
		var body=document.querySelector('#cb-rows tbody'),tpl=body.querySelector('.cb-template'),n=body.children.length+100;
		document.getElementById('cb-add-row').onclick=function(){var r=tpl.cloneNode(true);r.classList.remove('cb-template');r.style.display='';r.innerHTML=r.innerHTML.replace(/__i__/g,n++);r.querySelectorAll('select,input').forEach(function(el){el.disabled=false;});body.insertBefore(r,tpl);};
		body.addEventListener('click',function(e){if(e.target.classList.contains('cb-del'))e.target.closest('tr').remove();});
		tpl.querySelectorAll('select,input').forEach(function(el){el.disabled=true;});
	})();
	</script>
	<?php
}

add_action( 'save_post_cb_menu', function ( $post_id ) {
	if ( ! isset( $_POST['cb_menu_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['cb_menu_nonce'] ), 'cb_menu_save' ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$in = isset( $_POST['cb'] ) ? wp_unslash( $_POST['cb'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized per field below.
	update_post_meta( $post_id, '_cb_type', in_array( $in['type'] ?? '', array( 'calc', 'choice' ), true ) ? $in['type'] : 'calc' );
	update_post_meta( $post_id, '_cb_audience', in_array( $in['audience'] ?? '', array( 'biz', 'family', 'both' ), true ) ? $in['audience'] : 'both' );
	update_post_meta( $post_id, '_cb_min_guests', max( 1, absint( $in['min_guests'] ?? 10 ) ) );
	update_post_meta( $post_id, '_cb_kids', empty( $in['kids'] ) ? 0 : 1 );
	update_post_meta( $post_id, '_cb_tagline', sanitize_text_field( $in['tagline'] ?? '' ) );
	update_post_meta( $post_id, '_cb_source', sanitize_text_field( $in['source'] ?? '' ) );
	update_post_meta( $post_id, '_cb_images', array_values( array_filter( array_map( 'absint', explode( ',', (string) ( $in['images'] ?? '' ) ) ) ) ) );

	$rows = array();
	foreach ( (array) ( $in['rows'] ?? array() ) as $r ) {
		$pid = absint( $r['product'] ?? 0 );
		$val = (float) ( $r['value'] ?? 0 );
		if ( $pid && $val > 0 ) {
			$rows[] = array(
				'product' => $pid,
				'mode'    => 'pieces' === ( $r['mode'] ?? '' ) ? 'pieces' : 'ratio',
				'value'   => $val,
				'for'     => in_array( $r['for'] ?? '', array( 'adults', 'kids', 'all' ), true ) ? $r['for'] : 'adults',
			);
		}
	}
	update_post_meta( $post_id, '_cb_rows', $rows );
	update_post_meta( $post_id, '_cb_groups', cb_parse_groups( (array) ( $in['groups'] ?? array() ) ) );
} );

/** Parses the admin textareas ("כותרת | 2" + one option per line) into groups. */
function cb_parse_groups( $texts ) {
	$groups = array();
	foreach ( $texts as $text ) {
		$lines = array_values( array_filter( array_map( 'trim', preg_split( '/\R/', sanitize_textarea_field( $text ) ) ) ) );
		if ( ! $lines ) {
			continue;
		}
		$head    = array_map( 'trim', explode( '|', array_shift( $lines ) ) );
		$options = array();
		foreach ( $lines as $line ) {
			$parts     = array_map( 'trim', explode( '·', $line, 2 ) );
			$options[] = array( 'name' => $parts[0], 'note' => $parts[1] ?? '' );
		}
		$groups[] = array( 'title' => $head[0], 'pick' => absint( $head[1] ?? 0 ), 'options' => $options );
	}
	return $groups;
}
