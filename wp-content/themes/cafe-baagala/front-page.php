<?php
/**
 * Home: a full photo opening, a facts strip, the catering text from the old site, then one section per area.
 */
get_header();
$menus    = get_post_type_archive_link( 'cb_menu' );
$sections = array(
	array( home_url( '/trays/' ), 'מגשי אירוח', 'פינגר פוד יצירתי, מאפים, סלטים וקינוחים מרהיבים. כל מגש מעוצב עד הפרטים הקטנים ומגיע מוכן להגשה.', 'לגלריית המגשים', array( 2, 54, 95, 27 ) ),
	array( wc_get_page_permalink( 'shop' ), 'הזמנה אונליין', 'צריכים רק מגש קישים לישיבה, עוגה לשולחן השבת או כמה שוטים מתוקים? כל מנה שלנו אפשר להזמין לבד, בכמה לחיצות.', 'להזמנה לפי מנה', array( 1, 112, 94, 73 ) ),
	array( get_permalink( get_option( 'page_for_posts' ) ), 'בלוג המתכונים', 'המנות שהכי הרבה מבקשים מאיתנו את המתכון שלהן, כדי שתוכלו להכין קצת מהקסם גם בבית.', 'לבלוג', array( 23, 72, 100, 78 ) ),
	array( home_url( '/story/' ), 'הסיפור שלנו', 'כשמשלבים חומרי גלם מעולים, צוות מסור ושירות מוקפד – נוצרת חוויה ששמה קפה בעגלא.', 'להכיר אותנו', array( 105, 61, 7, 95 ) ),
);
?>
<section class="hero">
	<div class="hero-in">
		<img class="hero-img" src="<?php echo esc_url( cb_t_img( 'hero.jpg' ) ); ?>" srcset="<?php echo esc_url( cb_t_img( 'hero-1000.jpg' ) ); ?> 1000w, <?php echo esc_url( cb_t_img( 'hero.jpg' ) ); ?> 2001w" sizes="100vw" alt="כריכי קרואסון, פירות יער וקפה על שולחן אירוח" fetchpriority="high">
		<div class="hero-t">
			<span class="kick glass">קייטרינג ומגשי אירוח · כשרות בד״ץ בית יוסף</span>
			<h1>האוכל מספר את הסיפור של האירוע</h1>
			<p>מגשי אירוח וקייטרינג מוקפדים לכנסים, ישיבות ושמחות משפחתיות. מוכנים להגשה, מגיעים בזמן, ונראים בדיוק כמו שדמיינתם.</p>
			<div class="hero-b">
				<a class="btn" href="<?php echo esc_url( $menus ); ?>">לתפריטים לאירוע</a>
				<a class="btn glass" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">הזמנה אונליין</a>
			</div>
		</div>
	</div>
</section>
<section class="facts3"><div><b>כשרות מהודרת</b><span>בד״ץ בית יוסף</span></div><div><b>בכל הארץ</b><span>משלוח והקמה לאירוע</span></div><div><b>התאמה אישית</b><span>טבעוני, ללא גלוטן וללא סוכר</span></div></section>

<?php /* Catering: the text of the "קייטרינג" page on the old site, word for word. */ ?>
<section class="band hsec cater"><div class="wrap hs">
	<div class="hs-t">
		<span class="kick">חוויה - טעם - שירות</span>
		<h2>קייטרינג</h2>
		<p class="lead">קפה בעגלא - האוכל מספר את הסיפור של האירוע – מוקפד, מרשים ובלתי נשכח.</p>
		<p>אנו ערוכים לכל סביבה – הטבע הפתוח או חלל סגור - אנחנו כאן כדי שתוכלו להגיע לאירוע בראש שקט, עם מנות מוקפדות שמוכנות להגשה מושלמת.</p>
		<p>נתאים עבורכם תפריט מדויק לאופי האירוע - כנס עסקי, ישיבה, או חגיגה משפחתית – בדיוק לפי הטעם, הסגנון והתקציב שלכם.</p>
		<ul class="ticks">
			<li>אנשי הצוות שלנו מקצועיים, אדיבים וקשובים</li>
			<li>תפריטים מגוונים: בשרי וחלבי</li>
			<li>אפשרויות טבעוניות וללא גלוטן</li>
			<li>ניתן להזמין בר שתיה חמה וקרה, כלים והריהוט</li>
			<li>כשרות מהודרת - בד״ץ בית יוסף</li>
		</ul>
		<a class="btn" href="<?php echo esc_url( $menus ); ?>">לתפריטים</a>
	</div>
	<a class="hs-pic" href="<?php echo esc_url( $menus ); ?>" tabindex="-1" aria-hidden="true"><?php echo cb_t_rot( cb_t_dish_urls( array( 67, 17, 0, 105 ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
</div></section>

<?php foreach ( $sections as $i => $s ) : ?>
	<section class="band hsec<?php echo 0 === $i % 2 ? ' flip' : ''; ?>"><div class="wrap hs">
		<div class="hs-t"><span class="num">0<?php echo esc_html( $i + 2 ); ?></span><h2><?php echo esc_html( $s[1] ); ?></h2><p><?php echo esc_html( $s[2] ); ?></p><a class="btn ghost" href="<?php echo esc_url( $s[0] ); ?>"><?php echo esc_html( $s[3] ); ?> ←</a></div>
		<a class="hs-pic" href="<?php echo esc_url( $s[0] ); ?>" tabindex="-1" aria-hidden="true"><?php echo cb_t_rot( cb_t_dish_urls( $s[4] ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
	</div></section>
<?php endforeach; ?>
<?php
get_footer();
