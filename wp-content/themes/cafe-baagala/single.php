<?php
/**
 * A recipe: photo, steps, ingredients, and the dish to order instead.
 */
get_header();
the_post();
$r    = cb_recipe( get_post() );
$dish = $r['dish'] ? wc_get_product( $r['dish'] ) : null;
$meta = '<p class="pmeta">' . ( $r['time'] ? '<span>זמן הכנה: ' . esc_html( $r['time'] ) . '</span>' : '' ) . ( $r['yield'] ? '<span>כמות: ' . esc_html( $r['yield'] ) . '</span>' : '' ) . ( $r['sample'] ? '<span class="sample" style="color:var(--nmut);border-color:var(--nline)">מתכון לדוגמה</span>' : '' ) . '</p>';
cb_t_phero( get_the_title(), get_the_excerpt(), $meta );
?>
<section class="band"><div class="wrap recipe">
	<div>
		<?php echo cb_t_ph( get_the_post_thumbnail_url( null, 'large' ) ?: cb_t_img( 'placeholder.jpg' ), get_the_title() ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php if ( $r['steps'] ) : ?>
			<h2 style="margin-top:36px">אופן ההכנה</h2>
			<ol class="steps"><?php foreach ( $r['steps'] as $s ) : ?><li><?php echo esc_html( $s ); ?></li><?php endforeach; ?></ol>
		<?php else : ?>
			<div class="entry" style="margin-top:32px"><?php the_content(); ?></div>
		<?php endif; ?>
		<a class="lnk" href="<?php echo esc_url( get_permalink( get_option( 'page_for_posts' ) ) ); ?>">→ לכל המתכונים</a>
	</div>
	<aside>
		<?php if ( $r['ingredients'] ) : ?>
			<div class="box"><h3>מצרכים</h3><ul class="ing"><?php foreach ( $r['ingredients'] as $i ) : ?><li><?php echo esc_html( $i ); ?></li><?php endforeach; ?></ul></div>
		<?php endif; ?>
		<?php if ( $dish && $dish->is_purchasable() ) : ?>
			<div class="box">
				<p class="mut sm">אין זמן לבשל?</p>
				<h3><?php echo esc_html( $dish->get_name() ); ?></h3>
				<p class="mut"><?php echo esc_html( trim( $dish->get_meta( '_cb_unit_label' ) . ' · ' . cb_money( $dish->get_price() ), ' ·' ) ); ?></p>
				<a class="btn wide" style="margin-top:14px" href="<?php echo esc_url( add_query_arg( 'add-to-cart', $dish->get_id(), wc_get_cart_url() ) ); ?>">הזמינו מאיתנו</a>
			</div>
		<?php endif; ?>
	</aside>
</div></section>
<?php
get_footer();
