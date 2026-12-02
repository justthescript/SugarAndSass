<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1">
<?php if (!has_site_icon()) : ?><link rel="icon" href="<?php echo esc_url(get_theme_file_uri('/assets/favicon.ico')); ?>" sizes="any"><?php endif; ?>
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>><?php wp_body_open(); ?>
<a class="skip-link" href="#main-content">Skip to content</a>
<div class="topbar"><div class="topbar-inner">
 <a class="topbar-hours" href="<?php echo esc_url(sas_page_url('visit')); ?>"><?php sas_open_status(); ?></a>
 <?php if (sas_opt('sas_announcement')) : ?><p class="topbar-note"><?php echo esc_html(sas_opt('sas_announcement')); ?></p><?php endif; ?>
 <a class="topbar-phone" href="<?php echo esc_attr(sas_tel()); ?>"><?php echo esc_html(sas_phone()); ?></a>
</div></div>
<header class="site-header"><div class="nav wrap-nav">
 <a class="brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="Sugar and Sass home"><img src="<?php echo esc_url(sas_logo_url()); ?>" alt="Sugar &amp; Sass bakery logo" width="112" height="72" decoding="async"><span>Sugar &amp; Sass</span></a>
 <button class="mobile-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" aria-label="Toggle navigation"><span></span><span></span><span></span></button>
 <nav id="primary-nav" aria-label="Primary navigation">
 <?php foreach (['home' => 'Home', 'menu' => 'Menu', 'specials' => 'Specials', 'large-orders' => 'Catering', 'about' => 'Our Story', 'visit' => 'Hours &amp; Location', 'faq' => 'FAQ'] as $slug => $label) : ?><a href="<?php echo esc_url(sas_page_url($slug)); ?>" <?php if (sas_is_current($slug)) echo 'aria-current="page"'; ?>><?php echo wp_kses($label, []); ?></a><?php endforeach; ?>
 </nav><div class="nav-orders"><?php sas_button('pickup', 'btn btn-sm', 'Order Pickup'); sas_button('delivery', 'btn alt btn-sm', 'DoorDash'); ?></div>
 </div></header>
