<?php
/**
 * WooCommerce wrapper. The shop and category pages are the "הזמנה אונליין" catalog, in one section per category;
 * a single product page shows the dish and an add-to-cart.
 */
get_header();

if ( is_shop() || is_product_taxonomy() ) :
	$menu_pid = cb_menu_product_id();
	$products = wc_get_products( array( 'status' => 'publish', 'limit' => -1, 'visibility' => 'catalog', 'orderby' => 'menu_order title', 'order' => 'ASC', 'exclude' => array( $menu_pid ) ) );
	// Dishes with a photo first; placeholders at the end of each section.
	usort( $products, static fn( $a, $b ) => (int) ( 'missing' === $a->get_meta( '_cb_image_source' ) ) <=> (int) ( 'missing' === $b->get_meta( '_cb_image_source' ) ) );
	// One section per category, in the order set by the import; each dish once, in its primary category.
	$cats  = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) );
	$by    = array();
	foreach ( $products as $p ) {
		$primary          = (int) $p->get_meta( '_cb_primary_cat' ) ?: ( $p->get_category_ids()[0] ?? 0 );
		$by[ $primary ][] = $p;
	}
	$cats  = array_values( array_filter( $cats, static fn( $c ) => ! empty( $by[ $c->term_id ] ) ) );
	$start = isset( $_GET['cat'] ) ? sanitize_text_field( wp_unslash( $_GET['cat'] ) ) : ( is_product_category() ? single_term_title( '', false ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification
	cb_t_phero( 'הזמנה אונליין', sprintf( 'כל המנות שלנו, אחת אחת. מגש קישים לישיבת הבוקר, עוגה לשולחן השבת או כמה שוטים מתוקים להפתעה במשרד: בוחרים, משלמים, ומקבלים מוכן להגשה.%s', (float) cb_setting( 'min_items_order' ) > 0 ? ' מינימום הזמנה ' . cb_money( cb_setting( 'min_items_order' ) ) . '.' : '' ), '', array( 1, 112 ) );
	?>
	<section class="band" style="padding-top:8px"><div class="wrap shop" id="shop" data-start="<?php echo esc_attr( $start ); ?>">
		<?php woocommerce_output_all_notices(); ?>
		<nav class="cnav" id="cnav" aria-label="קטגוריות">
			<?php foreach ( $cats as $c ) : ?>
				<a href="#c-<?php echo esc_attr( $c->term_id ); ?>" data-sec="c-<?php echo esc_attr( $c->term_id ); ?>" data-name="<?php echo esc_attr( $c->name ); ?>"><?php echo esc_html( $c->name ); ?> <small><?php echo count( $by[ $c->term_id ] ); ?></small></a>
			<?php endforeach; ?>
		</nav>
		<div class="shop-main">
			<div class="stools">
				<input class="search" id="sq" type="search" placeholder="חיפוש מנה, למשל קיש או סלמון" aria-label="חיפוש מנה">
				<label class="vegan"><input type="checkbox" id="vg"> טבעוני בלבד</label>
				<p class="mut sm" aria-live="polite"><span id="cnt2"><?php echo count( $products ); ?></span> מנות</p>
			</div>
			<?php foreach ( $cats as $c ) : ?>
				<section class="csec" id="c-<?php echo esc_attr( $c->term_id ); ?>" aria-labelledby="h-<?php echo esc_attr( $c->term_id ); ?>">
					<h2 id="h-<?php echo esc_attr( $c->term_id ); ?>"><?php echo esc_html( $c->name ); ?></h2>
					<div class="cards">
						<?php
						foreach ( $by[ $c->term_id ] as $p ) :
							$info  = cb_dish_info( $p );
							$names = wp_list_pluck( get_the_terms( $p->get_id(), 'product_cat' ) ?: array(), 'name' );
							$qty   = 'single' === $info['kind'] ? 10 : 1;
							?>
							<div class="pk prod" data-cats="<?php echo esc_attr( implode( '|', $names ) ); ?>" data-text="<?php echo esc_attr( $p->get_name() . ' ' . wp_strip_all_tags( $p->get_short_description() ) ); ?>">
								<button type="button" class="qv-open" style="all:unset;cursor:pointer;display:block" aria-label="פרטים על <?php echo esc_attr( $p->get_name() ); ?>"
									data-name="<?php echo esc_attr( $p->get_name() ); ?>" data-desc="<?php echo esc_attr( wp_strip_all_tags( $p->get_short_description() ) ); ?>"
									data-label="<?php echo esc_attr( $info['label'] ); ?>" data-price="<?php echo esc_attr( cb_money( $info['price'] ) ); ?>"
									data-img="<?php echo esc_attr( cb_dish_image_url( $p, 'large' ) ); ?>" data-src="<?php echo esc_attr( $info['image_source'] ); ?>" data-cat="<?php echo esc_attr( $c->name ); ?>">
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
				</section>
			<?php endforeach; ?>
			<p class="mut" id="none" hidden>לא נמצאו מנות. נסו מילה אחרת.</p>
		</div>
	</div></section>
	<div class="qv" id="qv" hidden></div>
	<?php
else :
	?>
	<section class="band"><div class="wrap"><?php woocommerce_content(); ?></div></section>
	<?php
endif;

get_footer();
