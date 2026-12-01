<?php
/**
 * Recipes are regular blog posts with extra fields: time, yield, ingredients, steps and the dish to order.
 */

defined( 'ABSPATH' ) || exit;

function cb_recipe( $post ) {
	$id   = is_object( $post ) ? $post->ID : (int) $post;
	$list = static fn( $k ) => array_values( array_filter( array_map( 'trim', preg_split( '/\R/', (string) get_post_meta( $id, $k, true ) ) ) ) );
	return array(
		'time'        => (string) get_post_meta( $id, '_cb_time', true ),
		'yield'       => (string) get_post_meta( $id, '_cb_yield', true ),
		'ingredients' => $list( '_cb_ingredients' ),
		'steps'       => $list( '_cb_steps' ),
		'dish'        => (int) get_post_meta( $id, '_cb_dish', true ),
		'sample'      => (bool) get_post_meta( $id, '_cb_sample', true ),
	);
}

add_action( 'add_meta_boxes_post', function () {
	add_meta_box( 'cb_recipe', 'פרטי המתכון', function ( $post ) {
		$r = cb_recipe( $post );
		wp_nonce_field( 'cb_recipe', 'cb_recipe_nonce' );
		?>
		<p><label>זמן הכנה <input type="text" name="cb_time" value="<?php echo esc_attr( $r['time'] ); ?>"></label>
		&nbsp; <label>כמות <input type="text" name="cb_yield" value="<?php echo esc_attr( $r['yield'] ); ?>"></label>
		&nbsp; <label>מזהה המנה להזמנה <input type="number" name="cb_dish" value="<?php echo esc_attr( $r['dish'] ?: '' ); ?>" style="width:90px"></label>
		&nbsp; <label><input type="checkbox" name="cb_sample" value="1" <?php checked( $r['sample'] ); ?>> מתכון לדוגמה (לא אמיתי)</label></p>
		<p><label>מצרכים (שורה לכל מצרך)<br><textarea name="cb_ingredients" rows="6" class="large-text"><?php echo esc_textarea( implode( "\n", $r['ingredients'] ) ); ?></textarea></label></p>
		<p><label>אופן ההכנה (שורה לכל שלב)<br><textarea name="cb_steps" rows="6" class="large-text"><?php echo esc_textarea( implode( "\n", $r['steps'] ) ); ?></textarea></label></p>
		<?php
	}, 'post', 'normal', 'high' );
} );

add_action( 'save_post_post', function ( $post_id ) {
	if ( ! isset( $_POST['cb_recipe_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['cb_recipe_nonce'] ), 'cb_recipe' ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	update_post_meta( $post_id, '_cb_time', sanitize_text_field( wp_unslash( $_POST['cb_time'] ?? '' ) ) );
	update_post_meta( $post_id, '_cb_yield', sanitize_text_field( wp_unslash( $_POST['cb_yield'] ?? '' ) ) );
	update_post_meta( $post_id, '_cb_dish', absint( $_POST['cb_dish'] ?? 0 ) );
	update_post_meta( $post_id, '_cb_sample', empty( $_POST['cb_sample'] ) ? 0 : 1 );
	update_post_meta( $post_id, '_cb_ingredients', sanitize_textarea_field( wp_unslash( $_POST['cb_ingredients'] ?? '' ) ) );
	update_post_meta( $post_id, '_cb_steps', sanitize_textarea_field( wp_unslash( $_POST['cb_steps'] ?? '' ) ) );
} );
