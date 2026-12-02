<?php get_header(); ?>
<main id="main-content">
<section class="pagehead"><span class="eyebrow">Our Story · Crown Point, Indiana</span><h1>Not your ordinary cinnamon roll.</h1><p>A little imagination, a lot of heart, and just the right amount of sass.</p></section>
<section class="wrap split section">
  <div class="photo story-photo"><?php echo sas_photo("Cinnamon-Roll-French-Toast.jpg", "Cinnamon roll French toast from Sugar & Sass in Crown Point"); ?></div>
  <div><span class="eyebrow">Meet the people behind the sweetness</span><h2>Kathy, her husband, and a deliciously different idea.</h2>
    <p>For Kathy and her husband, a cinnamon roll was never meant to be ordinary. They imagined taking a comforting classic and turning it into something that could surprise you with every bite: playful flavors, creative toppings, and the kind of treat that makes people stop and say, “You have to try this.”</p>
    <p>What started as a shared idea became a hands-on adventure. They began bringing their creations to local markets, meeting neighbors face-to-face, sharing samples, and discovering which unexpected combinations made customers smile. Every market brought new conversations, new inspiration, and more encouragement to keep baking.</p>
  </div>
</section>
<section class="soft-section"><div class="wrap compact story-prose"><span class="eyebrow">From market tables to a storefront</span><h2>A dream with a front door.</h2>
  <p>As the word spread, so did their dream. Kathy and her husband pictured a place where familiar bakery favorites could share the spotlight with bold new ideas, a welcoming space built around the simple joy of a really good cinnamon roll.</p>
  <p>That journey led them from local markets to a place of their own in Crown Point. Today, Sugar &amp; Sass is about more than one recipe. It is about making the ordinary a little more exciting, bringing a little sweetness to the community, and giving every visit a reason to try something new.</p>
  <p><strong>Same cozy cinnamon-roll comfort. A whole lot more personality.</strong></p>
  <div class="actions"><a class="btn" href="<?php echo esc_url(sas_page_url('menu')); ?>">Explore Our Menu</a><a class="btn alt" href="<?php echo esc_url(sas_page_url('visit')); ?>">Come Visit Us</a></div>
</div></section>
<section class="wrap section"><span class="eyebrow">Let's make today sweeter</span><h2>Find your new favorite.</h2><p>Stop in, order ahead for pickup, or get Sugar &amp; Sass delivered with DoorDash.</p><?php sas_order_buttons(); ?></section>
</main><?php get_footer(); ?>
