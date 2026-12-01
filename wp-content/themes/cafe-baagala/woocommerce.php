<?php
/**
 * WooCommerce wrapper. The shop and category pages are the "הזמנה אונליין" catalog;
 * a single product page shows the dish and an add-to-cart.
 */
get_header();

if ( is_shop() || is_product_taxonomy() ) :
	$menu_pid = cb_menu_product_id();
	$products = wc_get_products( array( 'status' => 'publish', 'limit' => -1, 'visibility' => 'catalog', 'orderby' => 'menu_order title', 'order' => 'ASC', 'exclude' => array( $menu_pid ) ) );
	// Dishes with a photo first; placeholders at the end of each category.
	usort( $products, static fn( $a, $b ) => (int) ( 'missing' === $a->get_meta( '_cb_image_source' ) ) <=> (int) ( 'missing' === $b->get_meta( '_cb_image_source' ) ) );
	$cats     = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) );
	$start    = isset( $_GET['cat'] ) ? sanitize_text_field( wp_unslash( $_GET['cat'] ) ) : ( is_product_category() ? single_term_title( '', false ) : 'הכל' ); // phpcs:ignore WordPress.Security.NonceVerification
	cb_t_phero( 'הזמנה אונליין', sprintf( 'כל המנות שלנו, אחת אחת. מגש קישים לישיבת הבוקר, עוגה לשולחן השבת או כמה שוטים מתוקים להפתעה במשרד: בוחרים, משלמים, ומקבלים מוכן להגשה.%s', (float) cb_setting( 'min_items_order' ) > 0 ? ' מינימום הזמנה ' . cb_money( cb_setting( 'min_items_order' ) ) . '.' : '' ), '', array( 1, 112 ) );
	?>
	<section class="band" style="padding-top:12px"><div class="wrap" id="shop" data-start="<?php echo esc_attr( $start ); ?>">
		<?php woocommerce_output_all_notices(); ?>
		<div class="tools">
			<input class="search" id="sq" type="search" placeholder="חיפוש מנה, למשל קיש או סלמון" aria-label="חיפוש מנה">
			<div class="cats" role="toolbar" aria-label="קטגוריות">
				<button type="button" class="chip" data-cat="הכל">הכל</button>
				<?php foreach ( $cats as $c ) : ?>
					<button type="button" class="chip" data-cat="<?php echo esc_attr( $c->name ); ?>"><?php echo esc_html( $c->name ); ?></button>
				<?php endforeach; ?>
			</div>
		</div>
		<p class="mut sm" style="margin-bottom:14px"><span id="cnt2"><?php echo count( $products ); ?></span> מנות</p>
		<div class="cards" id="grid">
			<?php
			foreach ( $products as $p ) :
				$info  = cb_dish_info( $p );
				$names = wp_list_pluck( get_the_terms( $p->get_id(), 'product_cat' ) ?: array(), 'name' );
				$qty   = 'single' === $info['kind'] ? 10 : 1;
				?>
				<div class="pk prod" data-cats="<?php echo esc_attr( implode( '|', $names ) ); ?>" data-text="<?php echo esc_attr( $p->get_name() . ' ' . wp_strip_all_tags( $p->get_short_description() ) ); ?>">
					<button type="button" class="qv-open" style="all:unset;cursor:pointer;display:block" aria-label="פרטים על <?php echo esc_attr( $p->get_name() ); ?>"
						data-name="<?php echo esc_attr( $p->get_name() ); ?>" data-desc="<?php echo esc_attr( wp_strip_all_tags( $p->get_short_description() ) ); ?>"
						data-label="<?php echo esc_attr( $info['label'] ); ?>" data-price="<?php echo esc_attr( cb_money( $info['price'] ) ); ?>"
						data-img="<?php echo esc_attr( cb_dish_image_url( $p, 'large' ) ); ?>" data-src="<?php echo esc_attr( $info['image_source'] ); ?>" data-cat="<?php echo esc_attr( $names[0] ?? '' ); ?>">
						<?php echo cb_t_ph( $info['image'], $p->get_name(), $info['image_source'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</button>
					<div class="pk-b">
						<h3><?php echo esc_html( $p->get_name() ); ?></h3>
						<p class="d"><?php echo esc_html( wp_strip_all_tags( $p->get_short_description() ) ); ?></p>
						<p class="unit"><?php echo esc_html( $info['label'] ); ?></p>
						<div class="row">
							<b><?php echo esc_html( cb_money( $info['price'] ) ); ?></b>
							<?php if ( $info['available'] ) : ?>
								<a href="<?php echo esc_url( $p->add_to_cart_url() ); ?>" data-quantity="<?php echo esc_attr( $qty ); ?>" data-product_id="<?php echo esc_attr( $p->get_id() ); ?>" class="button add_to_cart_button ajax_add_to_cart" rel="nofollow" aria-label="הוספת <?php echo esc_attr( $p->get_name() ); ?> להזמנה"><?php echo 10 === $qty ? 'הוספת 10' : 'הוספה'; ?></a>
							<?php else : ?>
								<span class="out">לא זמין כרגע</span>
							<?php endif; ?>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<p class="mut" id="none" hidden>לא נמצאו מנות. נסו מילה אחרת.</p>
	</div></section>
	<div class="qv" id="qv" hidden></div>
	<?php
else :
	?>
	<section class="band"><div class="wrap"><?php woocommerce_content(); ?></div></section>
	<?php
endif;

get_footer();
