<?php get_header(); ?>
<main id="main-content">
<section class="pagehead"><span class="eyebrow">Two ways to treat yourself</span><h1>Pickup or delivery?</h1><p>Order ahead and grab it on your way, or have Sugar &amp; Sass delivered with DoorDash.</p></section>
<section class="wrap section"><div class="choice-grid">
 <article class="choice-card"><div class="choice-photo"><?php echo sas_photo("Peppermint-Mocha.jpg", "Peppermint mocha cinnamon roll ready for pickup", "", "medium_large"); ?></div><span class="eyebrow">Order ahead</span><h2>Pickup</h2><p>Browse today’s menu, customize your treats and choose a pickup time at <?php echo esc_html(sas_opt('sas_street')); ?> in Crown Point.</p><p class="note">Secure checkout powered by Square.</p><?php sas_button('pickup', 'btn', 'Start a Pickup Order'); ?></article>
 <article class="choice-card"><div class="choice-photo"><?php echo sas_photo("Pepperoni-Pizza.jpg", "Pepperoni pizza roll from Sugar & Sass", "", "medium_large"); ?></div><span class="eyebrow">Delivered to your door</span><h2>DoorDash</h2><p>Get Sugar &amp; Sass delivered. Enter your address on DoorDash to see delivery times and fees for your area.</p><p class="note">Delivery fees and times are set by DoorDash.</p><?php sas_button('delivery', 'btn', 'Order on DoorDash'); ?></article>
</div></section>
<section class="band"><div class="wrap compact"><h2>Just browsing?</h2><p>See cinnamon rolls, breakfast favorites and seasonal specials.</p><a class="btn alt" href="<?php echo esc_url(sas_page_url('menu')); ?>">Browse Our Menu</a></div></section>
</main><?php get_footer(); ?>
