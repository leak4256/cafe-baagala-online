<?php
/**
 * All event menus, filtered by audience, priced for the number of guests the visitor enters.
 */
get_header();
$for    = isset( $_GET['for'] ) ? sanitize_key( $_GET['for'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$guests = isset( $_GET['guests'] ) ? max( 1, absint( $_GET['guests'] ) ) : 40; // phpcs:ignore WordPress.Security.NonceVerification
$base   = get_post_type_archive_link( 'cb_menu' );
cb_t_phero( 'תפריטים לאירוע', 'נתאים עבורכם תפריט מדויק לאופי האירוע, כנס עסקי, ישיבה או חגיגה משפחתית, לפי הטעם, הסגנון והתקציב שלכם. בוחרים תפריט, מזינים כמה אורחים, ואנחנו מחשבים בדיוק כמה מגשים צריך.' );
?>
<section class="band" style="padding-bottom:0"><div class="wrap sec-h" style="margin:0;align-items:center">
	<div class="chips">
		<?php foreach ( array( '' => 'הכל', 'biz' => 'לעסקים', 'family' => 'לאירועים משפחתיים' ) as $k => $label ) : ?>
			<a class="chip<?php echo $for === $k ? ' on' : ''; ?>" data-keep-guests href="<?php echo esc_url( add_query_arg( array( 'for' => $k ?: false, 'guests' => $guests ), $base ) ); ?>"><?php echo esc_html( $label ); ?></a>
		<?php endforeach; ?>
	</div>
	<form method="get" action="<?php echo esc_url( $base ); ?>" class="guests">
		<?php if ( $for ) : ?><input type="hidden" name="for" value="<?php echo esc_attr( $for ); ?>"><?php endif; ?>
		<div class="fld"><label for="mG">מספר אורחים</label>
			<div class="step"><button type="button" data-step-for="mG" data-d="5" aria-label="עוד 5">+</button><input id="mG" name="guests" type="number" min="1" inputmode="numeric" value="<?php echo esc_attr( $guests ); ?>"><button type="button" data-step-for="mG" data-d="-5" aria-label="פחות 5">−</button></div>
		</div>
	</form>
</div></section>
<section class="band"><div class="wrap cards c3">
	<?php
	while ( have_posts() ) :
		the_post();
		$menu = cb_menu( get_post() );
		$img  = cb_menu_image_urls( $menu )[0];
		?>
		<a class="pk" data-keep-guests href="<?php echo esc_url( add_query_arg( 'guests', $guests, $menu['url'] ) ); ?>">
			<?php echo cb_t_ph( $img, $menu['title'], 'calc' === $menu['type'] ? 'studio' : 'missing' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<div class="pk-b">
				<h3><?php echo esc_html( $menu['title'] ); ?></h3>
				<p class="d"><?php echo esc_html( $menu['description'] ); ?></p>
				<p class="mut sm"><?php echo esc_html( $menu['tagline'] ); ?> · מינימום <?php echo esc_html( $menu['min_guests'] ); ?> אורחים</p>
				<div class="price"<?php echo 'calc' === $menu['type'] ? ' data-menu-price="' . esc_attr( $menu['id'] ) . '"' : ''; ?>>
					<?php if ( 'calc' === $menu['type'] ) : $pr = cb_t_menu_price( $menu, $guests ); ?>
						<b data-p="pp"><?php echo esc_html( cb_money( $pr['pp'] ) ); ?></b><span class="mut">לאורח · <span data-p="total"><?php echo esc_html( cb_money( $pr['total'] ) ); ?></span> ל-<span data-p="guests"><?php echo esc_html( $pr['guests'] ); ?></span></span>
					<?php else : ?>
						<b>הצעת מחיר אישית</b><span class="mut">בוחרים מנות ונחזור אליכם</span>
					<?php endif; ?>
				</div>
			</div>
		</a>
	<?php endwhile; ?>
</div>
<p class="note" style="margin-top:32px">לא מצאתם תפריט שמתאים? <a class="lnk" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">הרכיבו בעצמכם ממנות בודדות</a> או התקשרו אלינו: <span class="nw"><?php echo esc_html( cb_setting( 'phone' ) ); ?></span></p>
</section>
<?php
get_footer();
