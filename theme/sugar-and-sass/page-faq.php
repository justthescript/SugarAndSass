<?php get_header(); ?>
<main id="main-content">
<section class="pagehead"><span class="eyebrow">Bakery questions, answered</span><h1>Good to know.</h1><p>Hours, ordering, delivery and catering at Sugar &amp; Sass in Crown Point.</p></section>
<section class="wrap section faq-list"><h2>Frequently asked questions</h2>
<?php
$links = [
	0 => ['Get directions', sas_maps_url()],
	1 => ['See hours & location', sas_page_url('visit')],
	2 => ['Start a pickup order', sas_pickup_url()],
	3 => ['Order on DoorDash', sas_delivery_url()],
	4 => ['See current specials', sas_page_url('specials')],
	5 => ['Request a catering quote', sas_page_url('large-orders')],
];
foreach (sas_faq_items() as $i => $qa) :
	$link = $links[$i] ?? null; ?>
<details<?php echo $i === 0 ? ' open' : ''; ?>><summary><?php echo esc_html($qa[0]); ?></summary><p><?php echo esc_html($qa[1]); ?><?php if ($link && $link[1]) printf(' <a href="%s">%s</a>', esc_url($link[1]), esc_html($link[0])); ?></p><?php if ($i === 6) sas_social_links(); ?></details>
<?php endforeach; ?>
<div class="actions faq-cta"><a class="btn" href="<?php echo esc_url(sas_page_url('order')); ?>">Order Online</a><a class="btn alt" href="<?php echo esc_url(sas_page_url('visit')); ?>">Hours &amp; Location</a></div>
</section></main><?php get_footer(); ?>
