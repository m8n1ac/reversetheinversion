<?php
get_header();
the_post();
$entry = get_post();
$n = $entry->menu_order;
$sources = post_password_required() ? [] : rti_sources($entry->ID);
$related = rti_related($entry);
$all = rti_entries();
$i = array_search($entry->ID, array_column($all, 'ID'), true);
$prev = $i ? $all[$i - 1] : null;
$next = $i !== false ? ($all[$i + 1] ?? null) : null;
$short = post_password_required() ? '' : rti_standard_html($entry);
$full = apply_filters('the_content', get_the_content());
if ($short) {
    $full = rti_part_ids($full);
    rti_view_bar(rti_minutes($short), rti_minutes($full));
}
?>
<nav class="side-arrows" aria-label="Previous and next entry">
  <?php if ($prev) : ?><a class="side-arrow side-prev" href="<?php echo esc_url(get_permalink($prev)); ?>" aria-label="Previous entry: <?php echo esc_attr(get_the_title($prev)); ?>" title="<?php echo esc_attr(get_the_title($prev)); ?>">&larr;</a><?php endif; ?>
  <?php if ($next) : ?><a class="side-arrow side-next" href="<?php echo esc_url(get_permalink($next)); ?>" aria-label="Next entry: <?php echo esc_attr(get_the_title($next)); ?>" title="<?php echo esc_attr(get_the_title($next)); ?>">&rarr;</a><?php endif; ?>
</nav>
<article class="sheet read<?php if (rti_has_media()) echo ' has-media'; ?>">
  <header class="entry-head">
    <a class="back" href="/episodes/">&larr; All entries</a>
    <div class="entry-title">
      <span class="entry-n"><?php echo rti_pad($n); ?></span>
      <div>
        <h1><?php the_title(); ?></h1>
        <p class="subtitle"><?php echo esc_html(rti_meta($entry->ID, 'subtitle')); ?></p>
        <?php rti_theme_chips($entry->ID); ?>
      </div>
    </div>
  </header>

  <?php if ($short) : ?>
    <div class="content view-standard">
      <?php echo $short; ?>
      <div class="view-end">
        <p>That's the short version. The full text has every detail.</p>
        <button type="button" data-view-set="extended">Switch to Extended <small><?php echo rti_minutes($full); ?> min read</small></button>
      </div>
    </div>
  <?php endif; ?>
  <div class="content<?php if ($short) echo ' view-extended'; ?>"><?php echo $full; ?></div>

  <?php if ($sources) : ?>
    <section id="sources" class="end-section" aria-labelledby="sources-heading">
      <h2 id="sources-heading" class="band-title">Sources <span>(<?php echo count($sources); ?>)</span></h2>
      <ol class="source-list" role="doc-endnotes">
        <?php foreach ($sources as $k => $s) : ?>
          <li id="source-<?php echo $k + 1; ?>">
            <span class="num"><?php echo $k + 1; ?></span>
            <div>
              <?php if ($s['url']) : ?><a href="<?php echo esc_url($s['url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($s['title']); ?></a><?php else : ?><span class="source-title"><?php echo esc_html($s['title']); ?></span><?php endif; ?>
              <?php foreach ($s['also'] as $a) : ?> · <a class="also" href="<?php echo esc_url($a['url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($a['title']); ?></a><?php endforeach; ?>
              <p><span class="kind<?php echo in_array($s['kind'], RTI_DOCUMENTARY, true) ? ' kind-gold' : ''; ?>"><?php echo esc_html(RTI_SOURCE_KINDS[$s['kind']]); ?></span> <span><?php echo esc_html($s['supports']); ?></span></p>
            </div>
          </li>
        <?php endforeach; ?>
      </ol>
    </section>
  <?php endif; ?>

  <?php if ($related) : ?>
    <section class="end-section" aria-labelledby="thread-heading">
      <h2 id="thread-heading" class="band-title">Continue the thread</h2>
      <ul class="related">
        <?php foreach ($related as $r) : ?>
          <li><span class="num"><?php echo rti_pad($r->menu_order); ?></span><div><a href="<?php echo esc_url(get_permalink($r)); ?>"><?php echo esc_html(get_the_title($r)); ?></a><p><?php echo esc_html($r->post_excerpt); ?></p></div></li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>

  <nav class="prev-next" aria-label="Entry">
    <?php if ($prev) : ?><a href="<?php echo esc_url(get_permalink($prev)); ?>">&larr; <?php echo rti_pad($prev->menu_order); ?> <span><?php echo esc_html(get_the_title($prev)); ?></span></a><?php else : ?><span></span><?php endif; ?>
    <?php if ($next) : ?><a class="next" href="<?php echo esc_url(get_permalink($next)); ?>"><span><?php echo esc_html(get_the_title($next)); ?></span> <?php echo rti_pad($next->menu_order); ?> &rarr;</a><?php endif; ?>
  </nav>
</article>
<?php get_footer();
