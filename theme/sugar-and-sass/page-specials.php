<?php get_header(); ?>
<main id="main-content">
<section class="pagehead"><span class="eyebrow">Limited-time favorites</span><h1>Fresh flavors. Extra sass.</h1><p>A new cinnamon roll flavor lineup every month at Sugar &amp; Sass in Crown Point, Indiana.</p></section>
<?php if (shortcode_exists('sass_monthly_flavors')) : ?><section class="wrap section monthly-section"><?php sas_monthly_flavors('limit="12"'); ?></section><?php endif; ?>
<section class="wrap section"><div class="section-heading"><div><span class="eyebrow">Seasonal menu</span><h2>Order seasonal favorites.</h2></div></div>
<?php sas_square_menu_section('category="Seasonal" show_unavailable="no" filters="no" ordering_link="no"'); ?>
<p class="note">Seasonal flavors are here for a limited time and often sell out. Order ahead to get yours.</p>
<?php sas_order_buttons(); ?></section>
<section class="band"><div class="wrap compact"><span class="eyebrow">Never miss a new flavor</span><h2>New flavors drop on social first.</h2><p>Follow Sugar &amp; Sass for seasonal rolls, specials and announcements.</p><?php sas_social_links('social-links social-buttons'); ?></div></section>
</main><?php get_footer(); ?>
