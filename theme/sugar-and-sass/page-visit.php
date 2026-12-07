<?php get_header(); ?>
<main id="main-content">
<section class="pagehead"><span class="eyebrow">Hours &amp; location</span><h1>Your next sweet stop is in Crown Point.</h1><p><?php echo sas_open_daily() ? "Open seven days a week at " : "Find us at "; echo esc_html(sas_address_line()); ?>.</p></section>
<section class="wrap split section">
  <div><span class="eyebrow">Come find us</span><h2>A little sugar is closer than you think.</h2>
    <p>Follow your cravings to Sugar &amp; Sass in Crown Point, Indiana. Stop by to see what’s fresh, try a new cinnamon roll flavor, or grab a box to share.</p>
    <div class="visit-photo"><?php echo sas_photo("Apple-Cinnamon.jpg", "Apple cinnamon roll at Sugar & Sass in Crown Point", "", "medium_large"); ?></div>
    <div class="visit-detail"><strong>Address</strong><address><?php echo sas_address_html(); ?></address></div>
    <div class="visit-detail"><strong>Phone</strong><a class="text-link" href="<?php echo esc_attr(sas_tel()); ?>"><?php echo esc_html(sas_phone()); ?></a></div>
    <?php if (sas_social()) : ?><div class="visit-detail"><strong>Follow us</strong><?php sas_social_links(); ?></div><?php endif; ?>
    <div class="actions"><a class="btn" href="<?php echo esc_url(sas_maps_url()); ?>" target="_blank" rel="noopener">Get Directions</a><a class="btn alt" href="<?php echo esc_url(sas_pickup_url()); ?>">Order Ahead for Pickup</a></div>
  </div>
  <div class="panel"><span class="eyebrow">Store hours</span><h2>When we’re baking.</h2>
    <p class="today-line"><?php sas_open_status(); ?></p>
    <?php sas_hours_table(); ?>
    <p class="note">Holiday hours may vary. Popular flavors can sell out, so order ahead to guarantee your favorites.</p>
  </div>
</section>
<?php $map = sas_opt('sas_map_embed_url'); if ($map) : ?>
<section class="wrap section visit-map" aria-labelledby="visit-map-title"><div class="section-heading"><div><span class="eyebrow">Map &amp; drive times</span><h2 id="visit-map-title">Plan your trip to Sugar &amp; Sass.</h2></div><a class="text-link" href="<?php echo esc_url(sas_maps_url()); ?>" target="_blank" rel="noopener">Open in Google Maps →</a></div>
  <div class="map-frame"><iframe src="<?php echo esc_url($map); ?>" title="Map and commute times to Sugar &amp; Sass in Crown Point" width="100%" height="100%" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div>
</section>
<?php endif; ?>
<section class="band"><div class="wrap split"><div><span class="eyebrow">Your treats, your way</span><h2>Stop in, order ahead, or stay home.</h2></div>
  <div><p><strong>Stop in:</strong> see what’s fresh in the case today.</p><p><strong>Order pickup:</strong> pay online and choose a pickup time.</p><p><strong>Delivery:</strong> order through DoorDash.</p><p><strong>Planning a celebration?</strong> <a class="text-link" href="<?php echo esc_url(sas_page_url('large-orders')); ?>">Request a catering quote →</a></p><?php sas_order_buttons(); ?></div></div></section>
</main><?php get_footer(); ?>
