<?php
/**
 * Template Name: הסיפור שלנו
 * The business's own text, word for word, with the photos from the old site's story page.
 */
get_header();

/** A photo from the old site's story page (assets/img/story/). */
$pic = static function ( $file, $class = '' ) {
	return sprintf( '<figure class="st-ph%s"><img src="%s" alt="" loading="lazy"></figure>', $class ? ' ' . esc_attr( $class ) : '', esc_url( cb_t_img( 'story/' . $file . '.jpg' ) ) );
};
?>
<section class="band st-head"><div class="wrap">
	<p class="st-kick">קפה בעגלא</p>
	<h1>הסיפור שלנו</h1>
	<p class="st-lead">כשמשלבים חומרי גלם מעולים, צוות מסור ושירות מוקפד – נוצרת חוויה ששמה קפה בעגלא.</p>
</div></section>

<section class="band st-band"><div class="wrap st-row">
	<div class="st-txt">
		<h2>מגשי אירוח יוקרתיים ואסתטיים</h2>
		<p>קפה בעגלא מתמחה במגשי אירוח יוקרתיים ואסתטיים לאירועים וכנסים.</p>
		<p>הכל מתחיל מבחירת חומרי גלם איכותיים והכנה מדויקת, ומסתיים בהגשה מרהיבה שמותאמת בדיוק לסגנון שלכם.</p>
	</div>
	<?php echo $pic( 'buffet', 'wide' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
</div></section>

<section class="band st-band"><div class="wrap st-row flip">
	<div class="st-txt">
		<h2>חזון פשוט</h2>
		<p>החברה החלה את דרכה עם חזון פשוט – ליצור חוויית אירוח בלתי נשכחת.</p>
		<p>בזכות הקפדה על כל פרט, הפכנו לשם מוכר בעולם הקייטרינג העסקי, עם לקוחות הכוללים את הארגונים המובילים בישראל, לצד אירועים פרטיים בכל רחבי הארץ – בריתות, בר/בת מצווה, חתונות ושמחות משפחתיות.</p>
	</div>
	<?php echo $pic( 'table' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
</div></section>

<section class="band st-band"><div class="wrap">
	<h2 class="st-h">מה מייחד אותנו?</h2>
	<ol class="st-four">
		<li>פינגר פוד יצירתי ומגשי אירוח מוכנים להגשה</li>
		<li>קינוחים מרהיבים שהופכים כל שולחן לחגיגה</li>
		<li>התאמה אישית, כולל מנות טבעוניות וללא גלוטן</li>
		<li>כשרות בד"ץ בית יוסף ושירות בפריסה ארצית</li>
	</ol>
</div></section>

<section class="band st-band"><div class="wrap st-gal">
	<?php
	foreach ( array( 'canapes' => 'tall', 'prep' => '', 'sandwiches' => 'tall', 'cake' => '', 'maamoul' => '', 'truffles' => '', 'rolls' => 'last' ) as $file => $class ) {
		echo $pic( $file, $class ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	?>
</div></section>

<section class="band st-end"><div class="wrap">
	<p>מכנסים ועד אירועים פרטיים – אנחנו כאן כדי להפוך כל רגע לחוויה מרגשת, במראה ובטעם.</p>
	<a class="btn ghost" href="<?php echo esc_url( get_post_type_archive_link( 'cb_menu' ) ); ?>">לתפריטים</a>
	<img class="st-logo" src="<?php echo esc_url( cb_t_img( 'logo-full-lg.png' ) ); ?>" alt="הלוגו של קפה בעגלא: איש עם עגלת קפה" width="520" height="226" loading="lazy">
</div></section>
<?php
get_footer();
