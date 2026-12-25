<?php
$entries = rti_entries();
$groups = rti_groups($entries);
$numerals = ['conditioned' => 'I', 'truth' => 'II', 'why' => 'III'];
get_header(); ?>
<section class="hero wide">
  <nav class="hero-sites" aria-label="Linked sites">
    <a class="to-firmament" href="https://firmament.reversetheinversion.com/"><svg viewBox="0 0 32 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 17Q16 -10 30 17M1 17h30"/></svg> Firmament <span aria-hidden="true">&rarr;</span></a>
    <a class="to-covenant" href="https://covenant.reversetheinversion.com/">Covenant <span aria-hidden="true">&rarr;</span></a>
  </nav>
  <div class="hero-art">
    <?php // The picture is the Home page's featured image: Pages > Home > Featured image.
    the_post_thumbnail('full', ['loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'sync', 'sizes' => '(max-width: 1023px) 80vw, 45rem']); echo "\n"; ?>
  </div>
  <h1 aria-label="Reverse the Inversion">
    <span class="hero-top hero-rise" aria-hidden="true">REVERSE THE</span>
    <span class="hero-word" aria-hidden="true">INV<span>ERS</span>ION</span>
  </h1>
</section>
<script>document.querySelector('.hero').classList.add('go')</script>

<?php // The two linked sites, each in its own words and colours. The drawing is Plate I of the Firmament site, without its labels and windows. ?>
<div class="sites wide">
  <a class="site-panel firmament" href="https://firmament.reversetheinversion.com/" aria-labelledby="firmament-title">
    <div class="site-text">
      <p class="site-kicker">An enquiry into the form of the world</p>
      <h2 id="firmament-title">The Firmament</h2>
      <p class="site-line">Genesis describes a solid expanse hammered out above the earth, with water held above it, and a world below set on foundations so that it should not be moved. We think it means what it says.</p>
      <span class="site-enter">Enter The Firmament <span aria-hidden="true">&rarr;</span></span>
    </div>
    <svg class="site-art" viewBox="78 40 1316 730" fill="none" stroke="#a3a9b8" stroke-width="3" aria-hidden="true">
      <path d="M84 92Q736 10 1388 92M84 120Q736 38 1388 120M84 149Q736 67 1388 149"/>
      <path d="M125 658Q290 682 450 658T776 658T1100 658T1347 654M125 695Q290 719 450 695T776 695T1100 695T1347 691"/>
      <path d="M247 760H1225M308 612V760M736 612V760M1164 612V760" stroke-width="6"/>
      <path d="M125 612H1347" stroke="#e8ebf2" stroke-width="6"/>
      <path d="M125 612Q736 130 1347 612" stroke="#d8b05a" stroke-width="8"/>
      <circle cx="614" cy="308" r="27" stroke="#f0d28c" stroke-width="4"/><circle cx="614" cy="308" r="9" fill="#f0d28c" stroke="none"/>
      <circle cx="899" cy="361" r="20" stroke-width="4"/>
    </svg>
  </a>
  <a class="site-panel covenant" href="https://covenant.reversetheinversion.com/" aria-labelledby="covenant-title">
    <div class="site-text">
      <p class="site-kicker">A Theological Rebuttal to Modern Dispensationalism</p>
      <h2 id="covenant-title">The Covenant Fulfilled</h2>
      <p class="site-line">A comprehensive theological rebuttal to modern dispensationalist claims on Israel’s ongoing election</p>
    </div>
    <span class="site-enter">Enter The Covenant <span aria-hidden="true">&rarr;</span></span>
  </a>
</div>

<div class="home-body band wide">
  <section class="framework" aria-labelledby="framework-title">
    <h2 id="framework-title" class="band-title">The Framework <span>/</span> every entry, three questions</h2>
    <ol class="questions">
      <?php foreach (RTI_QUESTIONS as $key => $question) : ?>
        <li><span class="num"><?php echo $numerals[$key]; ?>.</span><p><?php echo $question; ?></p></li>
      <?php endforeach; ?>
    </ol>
  </section>

  <section aria-labelledby="archive-title">
    <h2 id="archive-title" class="band-title">The Archive <span>/</span> <?php echo count($entries); ?> entries</h2>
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
