<?php get_header(); ?>
<main id="main-content">
<section class="pagehead"><span class="eyebrow">Catering &amp; large orders</span><h1>Big plans? Let’s talk treats.</h1><p>Cinnamon rolls and bakery treats for offices, parties and holiday gatherings in Crown Point and Northwest Indiana.</p></section>
<section class="wrap split section">
  <div><span class="eyebrow">For occasions worth celebrating</span><h2>Make your gathering a little sweeter.</h2>
    <p>Office breakfasts, client meetings, birthdays, showers, team celebrations and holiday mornings: a spread of Sugar &amp; Sass cinnamon rolls makes any get-together better.</p>
    <p>Tell us your date, headcount and favorite flavors. We’ll follow up to confirm what’s possible, pricing and pickup details.</p>
    <ul class="photo-strip" aria-label="Catering favorites"><li><?php echo sas_photo("Turtle-Cheesecake.jpg", "Turtle cheesecake cinnamon rolls", "", "medium"); ?></li><li><?php echo sas_photo("Lemon-Curd.jpg", "Lemon curd cinnamon rolls", "", "medium"); ?></li><li><?php echo sas_photo("Cinnamon-Roll-Waffle.jpg", "Cinnamon roll waffle", "", "medium"); ?></li></ul>
    <div class="panel"><h3>Helpful to include</h3><ul class="check-list"><li>Date and preferred pickup time</li><li>Approximate number of people or items</li><li>Favorite flavors or product ideas</li><li>Anything else we should know</li></ul></div>
  </div>
  <div class="panel" id="inquiry-form"><h2>Request a catering quote</h2><p>Fill out the form and we’ll get back to you.</p>
    <?php if (shortcode_exists('sass_large_order_form')) { echo do_shortcode('[sass_large_order_form]'); } else { ?>
      <div class="sas-form-feedback error"><p>Our inquiry form is temporarily unavailable. Please call <a href="<?php echo esc_attr(sas_tel()); ?>"><?php echo esc_html(sas_phone()); ?></a> to talk about your order.</p></div>
    <?php } ?>
  </div>
</section>
<section class="soft-section"><div class="wrap compact"><h2>Just need a few treats today?</h2><p>Order ahead for pickup and skip the wait.</p><?php sas_button('pickup', 'btn', 'Order Pickup'); ?></div></section>
</main><?php get_footer(); ?>
