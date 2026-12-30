<?php
$entries = rti_entries();
$lead = array_values(array_filter($entries, fn($e) => $e->menu_order === RTI_HOME_LEAD))[0] ?? null;
$first = array_values(array_filter($entries, fn($e) => $e->menu_order === RTI_HOME_FIRST))[0] ?? null;
$groups = rti_groups(array_filter($entries, fn($e) => $e !== $lead && $e !== $first));
$numerals = ['conditioned' => 'I', 'truth' => 'II', 'why' => 'III'];
get_header(); the_post(); ?>
<details class="build-note" open>
  <summary>Under construction</summary>
  <p>Check sources; more content to be provided/expanded. <span>First Pass. Share the Truth. &#10013;&#xFE0E;</span></p>
</details>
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
    <?php if ($first) : ?>
      <div class="cards cards-first"><?php rti_home_card($first); ?></div>
    <?php endif; ?>
    <?php if ($lead) rti_lead_card($lead); ?>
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
      <?php
      $pair = array_values(array_filter($list, fn($e) => in_array($e->menu_order, RTI_HOME_PAIR, true)));
      if (count($pair) === 2) :
          usort($pair, fn($x, $y) => array_search($x->menu_order, RTI_HOME_PAIR) <=> array_search($y->menu_order, RTI_HOME_PAIR));
          $list = array_filter($list, fn($e) => !in_array($e, $pair, true)); ?>
        <div class="pair">
          <p class="pair-label">Tartaria + Aether</p>
          <?php array_map('rti_home_card', $pair); ?>
        </div>
      <?php endif;
      array_map('rti_home_card', array_values($list)); ?>
      </div>
    </section>
    <?php endforeach; ?>
  </section>
</div>
<?php get_footer();
