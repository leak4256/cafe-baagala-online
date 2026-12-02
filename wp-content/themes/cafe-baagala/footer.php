</main>
<footer class="band site" id="contact"><div class="foot">
	<div>
		<img class="flogo" src="<?php echo esc_url( cb_t_img( 'logo-full-light.png' ) ); ?>" alt="קפה בעגלא, קייטרינג ומגשי אירוח" width="212" height="92" loading="lazy">
		<p class="mut">מגשי אירוח וקייטרינג לאירועים, כנסים ושמחות משפחתיות. חוויה, טעם, שירות.</p>
		<p class="mut" style="margin-top:12px">כשרות בד״ץ בית יוסף</p>
	</div>
	<div><h4>האתר</h4>
		<?php foreach ( cb_t_nav() as $label => $item ) : ?>
			<a href="<?php echo esc_url( $item[0] ); ?>"><?php echo esc_html( $label ); ?></a>
		<?php endforeach; ?>
		<a href="<?php echo esc_url( home_url( '/terms/' ) ); ?>">תקנון ומדיניות ביטולים</a>
	</div>
	<div><h4>צרו קשר</h4>
		<p class="nw"><a href="tel:<?php echo esc_attr( preg_replace( '/\D/', '', cb_setting( 'phone' ) ) ); ?>" style="display:inline"><?php echo esc_html( cb_setting( 'phone' ) ); ?></a></p>
		<p>office@cafebaagala.co.il</p>
		<p>הברוש 73, מושב גמזו</p>
		<p class="mut">א׳–ה׳ 07:00–17:00</p>
	</div>
	<form class="cform" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<h4 style="margin:0">רעבים? נשמח לשמוע מכם</h4>
		<?php
		$cb_contact = isset( $_GET['contact'] ) ? sanitize_key( $_GET['contact'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'sent' === $cb_contact ) {
			echo '<p class="mut">תודה! ניצור איתכם קשר בהקדם.</p>';
		} elseif ( 'missing' === $cb_contact ) {
			echo '<p style="color:#e3c58f">נא למלא שם וטלפון.</p>';
		}
		?>
		<input type="hidden" name="action" value="cb_contact">
		<?php wp_nonce_field( 'cb_contact', 'cb_contact_nonce' ); ?>
		<div class="g2">
			<label>שם<input name="cb_name" autocomplete="name" required></label>
			<label>טלפון<input name="cb_phone" type="tel" autocomplete="tel" required></label>
		</div>
		<label>ספרו לנו על האירוע<textarea name="cb_message"></textarea></label>
		<label class="hp" aria-hidden="true">אתר<input name="cb_website" tabindex="-1" autocomplete="off"></label>
		<button class="btn" type="submit">שליחה</button>
	</form>
	<p class="small">© <?php echo esc_html( wp_date( 'Y' ) ); ?> קפה בעגלא · יגאל בן ציון יזמות בע״מ · <a href="<?php echo esc_url( admin_url() ); ?>" style="display:inline">כניסת מנהלת</a></p>
</div></footer>
<?php wp_footer(); ?>
</body>
</html>
