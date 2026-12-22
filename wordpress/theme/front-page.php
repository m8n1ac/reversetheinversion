<?php
$entries = rti_entries();
$numerals = ['conditioned' => 'I', 'truth' => 'II', 'why' => 'III'];
get_header(); ?>
<section class="hero wide">
  <h1 aria-label="Reverse the Inversion">
    <span class="hero-top hero-rise" aria-hidden="true">REVERSE THE</span>
    <span class="hero-word" aria-hidden="true">INV<span>ERS</span>ION</span>
  </h1>
  <div class="gold-rule" aria-hidden="true"></div>
  <p class="hero-line hero-rise">Everything you were taught. The record reconsidered.</p>
  <p class="hero-sub hero-rise">A structured archive of alternative accounts.</p>
</section>

<section class="band wide">
  <h2 class="band-title">The Framework <span>/</span> every entry, three questions</h2>
  <div class="questions">
    <?php foreach (RTI_QUESTIONS as $key => $question) : ?>
      <div class="panel"><span class="num"><?php echo $numerals[$key]; ?>.</span><p><?php echo $question; ?></p></div>
    <?php endforeach; ?>
  </div>
</section>

<section class="band wide">
  <h2 class="band-title">The Archive <span>/</span> <?php echo count($entries); ?> entries</h2>
  <div class="cards">
    <?php foreach ($entries as $e) : ?>
      <a class="card" href="<?php echo esc_url(get_permalink($e)); ?>">
        <span class="num"><?php echo rti_pad($e->menu_order); ?></span>
        <h3><?php echo esc_html(get_the_title($e)); ?></h3>
        <p class="topic"><?php echo esc_html(rti_meta($e->ID, 'topic')); ?></p>
        <p class="blurb"><?php echo esc_html($e->post_excerpt); ?></p>
        <span class="more">Examine <span>&rarr;</span></span>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<?php get_footer();
