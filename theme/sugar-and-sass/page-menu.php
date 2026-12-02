<?php get_header(); ?>
<main id="main-content">
<section class="pagehead"><span class="eyebrow">Sugar &amp; Sass bakery menu</span><h1>Meet your cravings.</h1><p>Cinnamon rolls, breakfast favorites and seasonal treats, baked in Crown Point.</p></section>
<section class="wrap section"><div class="section-heading"><div><span class="eyebrow">Fresh from the oven</span><h2>Browse the menu</h2></div><a class="text-link" href="<?php echo esc_url(sas_pickup_url()); ?>">Order pickup →</a></div>
<?php sas_square_menu_section('show_unavailable="yes" filters="yes" ordering_link="no"'); ?>
<p class="note">Popular flavors sell out, so order ahead to guarantee yours. Final prices and options are shown at checkout.</p>
<?php sas_order_buttons(); ?></section>
<?php if (shortcode_exists('sass_flavor_gallery')) : ?><section class="wrap section"><div class="section-heading"><div><span class="eyebrow">Flavor lookbook</span><h2>Flavors we’ve baked up.</h2><p>Our flavors rotate every month. Highlighted ones are on this month’s list.</p></div><a class="text-link" href="<?php echo esc_url(sas_page_url('specials')); ?>">This month’s flavors →</a></div><?php echo do_shortcode('[sass_flavor_gallery]'); ?></section><?php endif; ?>
<section class="soft-section"><div class="wrap compact"><span class="eyebrow">Catering &amp; large orders</span><h2>Ordering for a group?</h2><p>Office breakfasts, parties and holiday gatherings: tell us what you need and we’ll follow up with options.</p><a class="btn alt" href="<?php echo esc_url(sas_page_url('large-orders')); ?>">Request a Catering Quote</a></div></section>
</main><?php get_footer(); ?>
