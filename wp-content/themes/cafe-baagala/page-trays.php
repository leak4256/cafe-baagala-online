<?php
/**
 * Template Name: מגשי אירוח
 * The old site's "מגשי אירוח" text word for word, then the trays by category; each opens the online order filtered to it.
 */
get_header();
$shop  = wc_get_page_permalink( 'shop' );
$trays = array(
	array( 'פינגר פוד', array( 0, 7, 1, 6 ) ),
	array( 'כריכונים וטורטיות', array( 61, 2, 63, 60 ) ),
	array( 'קישים ולזניות', array( 73, 72, 74, 71 ) ),
	array( 'ירקות וסלטים', array( 47, 51, 44, 42 ) ),
	array( 'גבינות, לחמים וממרחים', array( 54, 57, 56, 55 ) ),
	array( 'פינגר פוד מתוק', array( 95, 97, 94, 100 ) ),
	array( 'עוגות מוס וקרם', array( 114, 112, 120, 110 ) ),
);
cb_t_phero(
	'מגשי אירוח',
	'מחפשים פתרון אלגנטי, מרשים וטעים לכל אירוע? מגשי האירוח של "קפה בעגלא" הם הבחירה המושלמת לאירוח מוקפד וללא דאגות.',
	'',
	array( 2, 0 ),
	'חוויה - טעם - שירות'
);
?>
<section class="band" style="padding-top:0"><article class="tale">
	<p class="tl1">המגשים שלנו מוכנים להגשה ומעוצבים עד הפרטים הקטנים, כדי להעניק חוויה קולינרית יוצאת דופן.</p>
	<h2>מה מחכה לכם?</h2>
	<ul class="ticks">
		<li>מנות פינגר פוד מסוגננות ואסתטיות</li>
		<li>מבחר עשיר של מאפים, סלטים וקינוחים מרהיבים</li>
		<li>תפריטים חלביים ובשריים עם אפשרויות טבעוניות וללא גלוטן</li>
		<li>אפשרות להזמנת בר שתייה חמה וקרה, כלים וריהוט בהתאמה לאירוע</li>
	</ul>
	<p class="tend">כשרות מהודרת – בד"ץ בית יוסף</p>
</article></section>
<section class="band soft"><div class="wrap">
	<?php foreach ( $trays as $t ) : $url = add_query_arg( 'cat', rawurlencode( $t[0] ), $shop ); ?>
		<div class="trow">
			<div class="trow-h"><h2><?php echo esc_html( $t[0] ); ?></h2><a class="btn ghost" href="<?php echo esc_url( $url ); ?>">להזמנה ←</a></div>
			<div class="strip">
				<?php foreach ( $t[1] as $id ) : $d = cb_t_dish( $id, 'medium_large' ); ?>
					<a href="<?php echo esc_url( $url ); ?>"><?php echo cb_t_ph( $d['url'], $d['name'], $d['source'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( $d['name'] ); ?></span></a>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endforeach; ?>
</div></section>
<?php
get_footer();
