<?php
/**
 * Home: black opening with three rotating arches, a facts strip, then one section per area of the site.
 */
get_header();
$sections = array(
	array( get_post_type_archive_link( 'cb_menu' ), 'תפריטים לאירוע', 'כנס עסקי, ישיבה או חגיגה משפחתית: בוחרים תפריט, מזינים כמה אורחים, ואנחנו מחשבים בדיוק כמה מגשים צריך. בלי לנחש ובלי שיחסר.', 'לתפריטים', array( 67, 17, 0, 105 ) ),
	array( home_url( '/trays/' ), 'מגשי אירוח', 'פינגר פוד יצירתי, מאפים, סלטים וקינוחים מרהיבים. כל מגש מעוצב עד הפרטים הקטנים ומגיע מוכן להגשה.', 'לגלריית המגשים', array( 2, 54, 95, 27 ) ),
	array( wc_get_page_permalink( 'shop' ), 'הזמנה אונליין', 'צריכים רק מגש קישים לישיבה, עוגה לשולחן השבת או כמה שוטים מתוקים? כל מנה שלנו אפשר להזמין לבד, בכמה לחיצות.', 'להזמנה לפי מנה', array( 1, 112, 94, 73 ) ),
	array( get_permalink( get_option( 'page_for_posts' ) ), 'בלוג המתכונים', 'המנות שהכי הרבה מבקשים מאיתנו את המתכון שלהן, כדי שתוכלו להכין קצת מהקסם גם בבית.', 'לבלוג', array( 23, 72, 100, 78 ) ),
	array( home_url( '/story/' ), 'הסיפור שלנו', 'התחלנו עם חזון פשוט: ליצור חוויית אירוח בלתי נשכחת. היום אנחנו מאכילים ארגונים מובילים בישראל ושמחות משפחתיות בכל רחבי הארץ.', 'להכיר אותנו', array( 105, 61, 7, 95 ) ),
);
?>
<section class="band night"><div class="wrap hh">
	<div class="hh-t">
		<h1>האוכל מספר את הסיפור של האירוע</h1>
		<p>מגשי אירוח וקייטרינג מוקפדים לכנסים, ישיבות ושמחות משפחתיות. מוכנים להגשה, מגיעים בזמן, ונראים בדיוק כמו שדמיינתם.</p>
		<a class="btn" href="<?php echo esc_url( get_post_type_archive_link( 'cb_menu' ) ); ?>">לתפריטים</a>
	</div>
	<div class="arches" aria-hidden="true">
		<?php foreach ( array( array( 67, 0, 8, 7 ), array( 105, 54, 27, 42 ), array( 95, 97, 100, 94 ) ) as $set ) : ?>
			<figure><?php echo cb_t_rot( cb_t_dish_urls( $set ), 'arch' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></figure>
		<?php endforeach; ?>
	</div>
</div></section>
<section class="facts3"><div><b>כשרות מהודרת</b><span>בד״ץ בית יוסף</span></div><div><b>בכל הארץ</b><span>משלוח והקמה לאירוע</span></div><div><b>התאמה אישית</b><span>טבעוני, ללא גלוטן וללא סוכר</span></div></section>
<?php foreach ( $sections as $i => $s ) : ?>
	<a class="band hsec<?php echo $i % 2 ? ' flip' : ''; ?>" href="<?php echo esc_url( $s[0] ); ?>"><div class="wrap hs">
		<div class="hs-t"><h2><?php echo esc_html( $s[1] ); ?></h2><p><?php echo esc_html( $s[2] ); ?></p><span class="lnk"><?php echo esc_html( $s[3] ); ?> ←</span></div>
		<?php echo cb_t_rot( cb_t_dish_urls( $s[4] ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</div></a>
<?php endforeach; ?>
<?php
get_footer();
