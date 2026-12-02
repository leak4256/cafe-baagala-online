<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main">דילוג לתוכן</a>
<header class="top"><div class="top-in">
	<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="קפה בעגלא, קייטרינג ומגשי אירוח, לדף הבית"><img class="lg-full" src="<?php echo esc_url( cb_t_img( 'logo-full.png' ) ); ?>" alt="קפה בעגלא, קייטרינג ומגשי אירוח" width="138" height="60"><img class="lg-text" src="<?php echo esc_url( cb_t_img( 'logo.png' ) ); ?>" alt="קפה בעגלא, קייטרינג ומגשי אירוח" width="160" height="40"></a>
	<nav class="nav" id="nav" aria-label="ניווט ראשי">
		<?php foreach ( cb_t_nav() as $label => $item ) : ?>
			<a href="<?php echo esc_url( $item[0] ); ?>" class="<?php echo $item[1] ? 'on' : ''; ?>"<?php echo $item[1] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
		<?php endforeach; ?>
	</nav>
	<a class="cartb" href="<?php echo esc_url( wc_get_cart_url() ); ?>">ההזמנה שלי <i id="cb-count"><?php echo esc_html( WC()->cart ? WC()->cart->get_cart_contents_count() : 0 ); ?></i></a>
	<button class="burger" type="button" aria-label="תפריט ניווט" aria-expanded="false" aria-controls="nav"><i></i></button>
</div></header>
<main id="main">
