<?php
/**
 * Generic page (also cart, checkout and account, which hold WooCommerce shortcodes).
 */
get_header();
the_post();
$intro = array(
	'cart'     => 'כאן אפשר לעבור על ההזמנה, לערוך תפריט או להוסיף מנות לפני התשלום.',
	'checkout' => 'עוד צעד קטן: מתי ואיפה האירוע, פרטי המזמין ותשלום.',
);
$slug = get_post_field( 'post_name' );
if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
	cb_t_phero( 'ההזמנה התקבלה, תודה!', 'אישור וקבלה נשלחו למייל שמסרתם. נעדכן אתכם כשהמטבח מאשר את ההזמנה.' );
} else {
	cb_t_phero( get_the_title(), $intro[ $slug ] ?? ( has_excerpt() ? get_the_excerpt() : '' ) );
}
?>
<section class="band"><div class="wrap<?php echo isset( $intro[ $slug ] ) ? '' : ' entry'; ?>">
	<?php the_content(); ?>
</div></section>
<?php
get_footer();
