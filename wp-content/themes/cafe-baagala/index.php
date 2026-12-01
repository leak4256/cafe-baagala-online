<?php
/**
 * Fallback (search, archives, 404).
 */
get_header();
cb_t_phero( is_404() ? 'הדף לא נמצא' : wp_strip_all_tags( get_the_archive_title() ), is_404() ? 'אולי הקישור השתנה. אפשר להתחיל מהתפריטים או מההזמנה האונליין.' : '' );
?>
<section class="band"><div class="wrap">
	<?php if ( have_posts() ) : ?>
		<div class="cards c3">
			<?php while ( have_posts() ) : the_post(); ?>
				<a class="pk" href="<?php the_permalink(); ?>"><?php echo cb_t_ph( get_the_post_thumbnail_url( null, 'medium_large' ) ?: cb_t_img( 'placeholder.jpg' ), get_the_title() ); // phpcs:ignore WordPress.Security.EscapeOutput ?><div class="pk-b"><h3><?php the_title(); ?></h3></div></a>
			<?php endwhile; ?>
		</div>
	<?php else : ?>
		<a class="btn" href="<?php echo esc_url( get_post_type_archive_link( 'cb_menu' ) ); ?>">לתפריטים</a>
	<?php endif; ?>
</div></section>
<?php
get_footer();
