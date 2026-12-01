<?php
/**
 * Recipe blog: a lead recipe, the rest in arches, filtered by type (post tag).
 */
get_header();
$tag   = isset( $_GET['type'] ) ? sanitize_text_field( wp_unslash( $_GET['type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$posts = get_posts( array( 'numberposts' => -1, 'tag' => $tag ? sanitize_title( $tag ) : '' ) );
$types = get_terms( array( 'taxonomy' => 'post_tag', 'hide_empty' => true ) );
$base  = get_permalink( get_option( 'page_for_posts' ) );
cb_t_phero( 'בלוג המתכונים', 'המנות שהכי הרבה מבקשים מאיתנו את המתכון שלהן, כפי שאנחנו מכינים אותן במטבח בגמזו. כדי שתוכלו להכין קצת מהקסם גם בבית.', '', array( 23, 100 ) );

$meta = static function ( $p ) {
	$r = cb_recipe( $p );
	return '<span class="bm">' . ( $r['time'] ? '<span>' . esc_html( $r['time'] ) . '</span>' : '' ) . ( $r['yield'] ? '<span>' . esc_html( $r['yield'] ) . '</span>' : '' ) . ( $r['ingredients'] ? '<span>' . count( $r['ingredients'] ) . ' מצרכים</span>' : '' ) . '</span>';
};
$tagname = static function ( $p ) {
	$t = get_the_tags( $p );
	return $t ? $t[0]->name : '';
};
?>
<section class="band"><div class="wrap">
	<div class="chips bchips">
		<a class="chip<?php echo $tag ? '' : ' on'; ?>" href="<?php echo esc_url( $base ); ?>">הכל</a>
		<?php foreach ( $types as $t ) : ?>
			<a class="chip<?php echo $tag === $t->slug || $tag === $t->name ? ' on' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'type', $t->slug, $base ) ); ?>"><?php echo esc_html( $t->name ); ?></a>
		<?php endforeach; ?>
	</div>
	<?php if ( ! $posts ) : ?>
		<p class="mut">אין עדיין מתכונים בקטגוריה הזו.</p>
	<?php else : $f = array_shift( $posts ); ?>
		<a class="bfeat" href="<?php echo esc_url( get_permalink( $f ) ); ?>">
			<?php echo cb_t_rot( array( get_the_post_thumbnail_url( $f, 'large' ) ?: cb_t_img( 'placeholder.jpg' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<div>
				<span class="bk"><?php echo esc_html( $tagname( $f ) ); ?></span>
				<h2><?php echo esc_html( get_the_title( $f ) ); ?></h2>
				<p><?php echo esc_html( get_the_excerpt( $f ) ); ?></p>
				<?php echo $meta( $f ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<span class="lnk">למתכון המלא ←</span>
			</div>
		</a>
		<?php if ( $posts ) : ?>
			<div class="bgrid">
				<?php foreach ( $posts as $p ) : ?>
					<a class="bcard" href="<?php echo esc_url( get_permalink( $p ) ); ?>">
						<?php echo cb_t_ph( get_the_post_thumbnail_url( $p, 'medium_large' ) ?: cb_t_img( 'placeholder.jpg' ), get_the_title( $p ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<span class="bk"><?php echo esc_html( $tagname( $p ) ); ?></span>
						<h3><?php echo esc_html( get_the_title( $p ) ); ?></h3>
						<p><?php echo esc_html( get_the_excerpt( $p ) ); ?></p>
						<?php echo $meta( $p ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	<?php endif; ?>
</div></section>
<?php
get_footer();
