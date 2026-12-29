<?php
$entries = rti_entries();
$groups = rti_groups($entries);
$numerals = ['conditioned' => 'I', 'truth' => 'II', 'why' => 'III'];
get_header(); the_post(); ?>
<section class="hero wide">
  <div class="hero-art">
    <?php // The picture is the Home page's featured image: Pages > Home > Featured image.
    the_post_thumbnail('full', ['loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'sync', 'sizes' => '(max-width: 1023px) 80vw, 45rem']); echo "\n"; ?>
  </div>
  <div class="hero-lead">
    <h1 aria-label="Reverse the Inversion">
      <span class="hero-top hero-rise" aria-hidden="true">REVERSE THE</span>
      <span class="hero-word" aria-hidden="true">INV<span>ERS</span>ION</span>
    </h1>
    <a class="map-box" href="https://firmament.reversetheinversion.com/map/">
      <img src="<?php echo esc_url(get_theme_file_uri('assets/biblical-model.webp')); ?>" width="820" height="547" alt="A hammered golden firmament holds back the waters above, with sun, moon and stars over a flat earth set on pillars in the great deep">
      <span class="map-words">
        <strong>The single largest inversion of all time</strong>
        <span class="map-go">The Firmament map<span aria-hidden="true">&nbsp;&rarr;</span></span>
      </span>
    </a>
  </div>
</section>
<script>document.querySelector('.hero').classList.add('go')</script>

<?php // The text of the Home page itself, such as a quote: Pages > Home.
if (get_the_content()) : ?>
<div class="home-text wide"><?php the_content(); ?></div>
<?php endif; ?>

<div class="home-body band wide">
  <section class="framework" aria-labelledby="framework-title">
    <h2 id="framework-title" class="band-title">Framework</h2>
    <ol class="questions">
      <?php foreach (RTI_QUESTIONS as $key => $question) : ?>
        <li><span class="num"><?php echo $numerals[$key]; ?>.</span><p><?php echo $question; ?></p></li>
      <?php endforeach; ?>
    </ol>
  </section>

  <section aria-labelledby="files-title">
    <h2 id="files-title" class="band-title">The Files <span>/</span> <?php echo count($entries); ?> entries</h2>
    <nav class="group-nav" aria-label="Jump to a group">
      <ul class="chips">
        <?php foreach ($groups as [$theme, $list]) : ?>
          <li><a class="chip chip-lg" href="#group-<?php echo $theme->slug ?? 'more'; ?>"><?php echo esc_html($theme->name ?? 'More entries'); ?> <span><?php echo count($list); ?></span></a></li>
        <?php endforeach; ?>
      </ul>
    </nav>
    <?php foreach ($groups as [$theme, $list]) : ?>
    <section class="group" id="group-<?php echo $theme->slug ?? 'more'; ?>">
      <h3 class="group-title"><?php echo esc_html($theme->name ?? 'More entries'); ?></h3>
      <?php if ($theme?->description) : ?><p class="group-line"><?php echo esc_html($theme->description); ?></p><?php endif; ?>
      <div class="cards">
      <?php foreach ($list as $e) : ?>
        <a class="card" href="<?php echo esc_url(get_permalink($e)); ?>">
          <span class="num"><?php echo rti_pad($e->menu_order); ?></span>
          <h4><?php echo esc_html(get_the_title($e)); ?></h4>
          <p class="topic"><?php echo esc_html(rti_meta($e->ID, 'topic')); ?></p>
          <p class="blurb"><?php echo esc_html($e->post_excerpt); ?></p>
          <span class="more">Examine <span>&rarr;</span></span>
        </a>
      <?php endforeach; ?>
      </div>
    </section>
    <?php endforeach; ?>
  </section>
</div>
<?php get_footer();
