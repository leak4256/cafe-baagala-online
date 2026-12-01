<?php
/**
 * Template Name: מגשי אירוח
 * Gallery of the trays by category; each category opens the online order filtered to it.
 */
get_header();
$shop  = wc_get_page_permalink( 'shop' );
$trays = array(
	array( 'פינגר פוד', 'קנאפס, קרוסטיני, מיני קישים ושוטים אישיים. ביס אחד, הרבה טעם.', array( 0, 7, 1, 6 ) ),
	array( 'כריכונים וטורטיות', 'לחמניות ביס, כריכי קרואסון וראפים בחיתוך סושי, במגוון מילויים.', array( 61, 2, 63, 60 ) ),
	array( 'קישים ולזניות', 'קישים על בצק פריך, מגיעים חמים ופרוסים, עם אפשרות לטבעוני וללא גלוטן.', array( 73, 72, 74, 71 ) ),
	array( 'ירקות וסלטים', 'קערות סלט טריות ופלטות ירקות צבעוניות, מתובלות ברגע האחרון.', array( 47, 51, 44, 42 ) ),
	array( 'גבינות, לחמים וממרחים', 'גבינות בוטיק, לחמי מחמצת, פוקצ׳ות וממרחים ביתיים.', array( 54, 57, 56, 55 ) ),
	array( 'פינגר פוד מתוק', 'פטיפורים, פחזניות, טראפלס ושוטים מתוקים לסיום מושלם.', array( 95, 97, 94, 100 ) ),
	array( 'עוגות מוס וקרם', 'עוגות חגיגיות בקוטר 26, עם שלט שוקולד בכיתוב אישי ללא תוספת.', array( 114, 112, 120, 110 ) ),
);
cb_t_phero(
	'מגשי אירוח',
	'מחפשים פתרון אלגנטי, מרשים וטעים לכל אירוע? המגשים שלנו מוכנים להגשה ומעוצבים עד הפרטים הקטנים, כדי שהשולחן ייראה כמו שדמיינתם, ואתם תהיו פנויים לאורחים.',
	'<ul class="hfeat"><li>חלבי ובשרי</li><li>טבעוני וללא גלוטן</li><li>בר שתייה, כלים וריהוט</li><li>כשרות בד״ץ בית יוסף</li></ul>'
);
?>
<section class="band"><div class="wrap">
	<?php foreach ( $trays as $t ) : $url = add_query_arg( 'cat', rawurlencode( $t[0] ), $shop ); ?>
		<div class="trow">
			<div><h2><?php echo esc_html( $t[0] ); ?></h2><p class="mut"><?php echo esc_html( $t[1] ); ?></p><a class="lnk" href="<?php echo esc_url( $url ); ?>">להזמנת <?php echo esc_html( $t[0] ); ?> ←</a></div>
			<div class="strip">
				<?php foreach ( $t[2] as $id ) : $d = cb_t_dish( $id, 'medium_large' ); ?>
					<a href="<?php echo esc_url( $url ); ?>"><?php echo cb_t_ph( $d['url'], $d['name'], $d['source'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( $d['name'] ); ?></span></a>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endforeach; ?>
</div></section>
<section class="band" style="background:var(--stone)"><div class="wrap cta2">
	<h2>מעדיפים שנרכיב בשבילכם?</h2>
	<p class="mut">התפריטים המוכנים שלנו מחשבים לבד כמה מגשים צריך לפי מספר האורחים.</p>
	<a class="btn" href="<?php echo esc_url( get_post_type_archive_link( 'cb_menu' ) ); ?>">לתפריטים לאירוע</a>
</div></section>
<?php
get_footer();
