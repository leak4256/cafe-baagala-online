<?php
/**
 * All event menus, filtered by audience. No prices here: quantities and prices are on each menu's page.
 */
get_header();
$for  = isset( $_GET['for'] ) ? sanitize_key( $_GET['for'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$base = get_post_type_archive_link( 'cb_menu' );
cb_t_phero( 'תפריטים לאירוע', 'נתאים עבורכם תפריט מדויק לאופי האירוע, כנס עסקי, ישיבה או חגיגה משפחתית, לפי הטעם, הסגנון והתקציב שלכם.', '', array( 67, 105 ) );
?>
<section class="band" style="padding-top:0"><div class="wrap">
	<div class="chips" style="margin-bottom:36px">
		<?php foreach ( array( '' => 'הכל', 'biz' => 'לעסקים', 'family' => 'לאירועים משפחתיים' ) as $k => $label ) : ?>
			<a class="chip<?php echo $for === $k ? ' on' : ''; ?>" href="<?php echo esc_url( $k ? add_query_arg( 'for', $k, $base ) : $base ); ?>"><?php echo esc_html( $label ); ?></a>
		<?php endforeach; ?>
	</div>
	<div class="cards c3">
		<?php
		while ( have_posts() ) :
			the_post();
			$menu = cb_menu( get_post() );
			$img  = cb_menu_image_urls( $menu )[0];
			?>
			<a class="pk" href="<?php echo esc_url( $menu['url'] ); ?>">
				<?php echo cb_t_ph( $img, $menu['title'], 'calc' === $menu['type'] ? 'studio' : 'missing' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<div class="pk-b">
					<span class="kick sm"><?php echo esc_html( $menu['tagline'] ); ?></span>
					<h3><?php echo esc_html( $menu['title'] ); ?></h3>
					<p class="d"><?php echo esc_html( $menu['description'] ); ?></p>
					<span class="more"><?php echo 'calc' === $menu['type'] ? 'לתפריט המלא' : 'לבחירת המנות'; ?> ←</span>
				</div>
			</a>
		<?php endwhile; ?>
	</div>
	<p class="note" style="margin-top:40px">לא מצאתם תפריט שמתאים? <a class="lnk" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">הרכיבו בעצמכם ממנות בודדות</a> או התקשרו אלינו: <span class="nw"><?php echo esc_html( cb_setting( 'phone' ) ); ?></span></p>
</div></section>
<?php
get_footer();
