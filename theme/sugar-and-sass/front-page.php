<?php get_header(); ?>
<main id="main-content">
<section class="hero wrap">
 <div class="hero-copy">
  <span class="eyebrow">Your neighborhood bakery · Crown Point, Indiana</span>
  <h1>Crown Point’s cinnamon rolls, with a little extra <em>sass.</em></h1>
  <p>Creative cinnamon rolls, breakfast favorites and rotating seasonal treats, baked for your morning coffee, your office and every celebration in between.</p>
  <?php sas_order_buttons(); ?>
  <a class="text-link" href="<?php echo esc_url(sas_page_url('menu')); ?>">Explore the bakery menu <span aria-hidden="true">→</span></a>
 </div>
 <div class="photo hero-photo"><?php if (sas_hero_url()) echo sas_photo(sas_hero_url(), "A frosted cinnamon roll from Sugar & Sass bakery in Crown Point", "", "large", true); ?></div>
</section>
<div class="ribbon">CINNAMON ROLLS ✦ NEW FLAVORS EVERY MONTH ✦ GLUTEN-FREE OPTIONS ✦ CROWN POINT, IN</div>

<?php if (shortcode_exists('sass_monthly_flavors')) : ?><section class="wrap section monthly-section"><?php sas_monthly_flavors('limit="8"'); ?></section><?php endif; ?>

<?php if (sas_square_live()) : ?><section class="wrap section"><div class="section-heading"><div><span class="eyebrow">Customer favorites</span><h2>Find your next craving.</h2></div><a class="text-link" href="<?php echo esc_url(sas_page_url('menu')); ?>">Full menu →</a></div>
<?php sas_square_menu_section('featured="yes" limit="3" show_unavailable="no" filters="no" ordering_link="no"'); ?></section><?php endif; ?>

<section class="band"><div class="wrap split"><div><span class="eyebrow">Skip the wait</span><h2>Order ahead. Grab and go.</h2><p>Pick your treats online, choose a pickup time and pay ahead, so your order is ready when you walk in. Staying in? We deliver with DoorDash.</p><?php sas_order_buttons(); ?></div>
<div class="feature-steps"><div><b>01</b><strong>Choose your treats</strong><p>Browse today’s pickup menu.</p></div><div><b>02</b><strong>Pick a time</strong><p>Choose an available pickup time at checkout.</p></div><div><b>03</b><strong>Come say hello</strong><p>Pick up at <?php echo esc_html(sas_opt('sas_street')); ?> in Crown Point.</p></div></div></div></section>

<?php $seasonal = sas_square_live() && shortcode_exists('sass_square_menu') ? do_shortcode('[sass_square_menu category="Seasonal" limit="3" show_unavailable="no" filters="no" ordering_link="no" hide_empty="yes"]') : ''; if ($seasonal) : ?><section class="wrap section"><div class="section-heading"><div><span class="eyebrow">Limited time</span><h2>A sweet reason to come back.</h2></div><a class="text-link" href="<?php echo esc_url(sas_page_url('specials')); ?>">See specials →</a></div>
<?php echo $seasonal; ?></section><?php endif; ?>

<section class="soft-section"><div class="wrap split catering-teaser"><div><span class="eyebrow">Catering &amp; large orders</span><h2>Feeding a crowd?</h2><p>Office breakfasts, birthdays, showers and holiday gatherings: a box of cinnamon rolls makes everyone happy. Tell us what you’re planning and we’ll follow up with options.</p><a class="btn" href="<?php echo esc_url(sas_page_url('large-orders')); ?>">Request a Catering Quote</a></div>
<div class="panel teaser-panel"><div class="teaser-photo"><?php echo sas_photo("Cookies-and-Cream.jpg", "Cookies and cream cinnamon rolls from Sugar & Sass", "", "medium_large"); ?></div><span class="eyebrow">Follow along</span><h3>New flavors drop on social first.</h3><p>Follow us for seasonal rolls, specials and behind-the-scenes baking.</p><?php sas_social_links('social-links social-buttons'); ?></div></div></section>

<section class="wrap section location-strip"><div><span class="eyebrow"><?php echo sas_open_daily() ? "Open 7 days a week" : "Come see us"; ?></span><h2>Find us in Crown Point.</h2><p><?php echo esc_html(sas_address_line()); ?> · <a href="<?php echo esc_attr(sas_tel()); ?>"><?php echo esc_html(sas_phone()); ?></a></p><p class="today-line"><?php sas_open_status(); ?></p></div>
<div class="actions"><a class="btn" href="<?php echo esc_url(sas_maps_url()); ?>" target="_blank" rel="noopener">Get Directions</a><a class="btn alt" href="<?php echo esc_url(sas_page_url('visit')); ?>">Hours &amp; Location</a></div></section>
</main><?php get_footer(); ?>
