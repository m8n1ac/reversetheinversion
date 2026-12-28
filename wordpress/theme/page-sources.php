<?php
$groups = [];
foreach (rti_entries() as $e) if ($s = rti_sources($e->ID)) $groups[] = [$e, $s];
$kinds = array_count_values(array_column(array_merge(...array_column($groups, 1)), 'kind'));
$total = array_sum($kinds);
get_header(); ?>
<div class="sheet wide">
  <?php rti_page_header('The Archive', get_the_title(), "$total documents cited across " . rti_plural(count($groups), 'entry', 'entries') . '.'); ?>
  <div class="theme-filter" role="group" aria-label="Filter by type">
    <p class="tiny">Show</p>
    <ul class="chips">
      <li><button type="button" class="chip chip-lg" data-filter="all" aria-pressed="true">All <span><?php echo $total; ?></span></button></li>
      <?php foreach (RTI_SOURCE_KINDS as $k => $label) if (isset($kinds[$k])) : ?>
        <li><button type="button" class="chip chip-lg" data-filter="<?php echo $k; ?>" aria-pressed="false"><?php echo esc_html($label); ?> <span><?php echo $kinds[$k]; ?></span></button></li>
      <?php endif; ?>
    </ul>
  </div>
  <div class="library">
    <?php foreach ($groups as [$e, $sources]) : ?>
      <section class="source-group" aria-labelledby="src-<?php echo $e->post_name; ?>">
        <h2 id="src-<?php echo $e->post_name; ?>"><a href="<?php echo esc_url(get_permalink($e)); ?>#sources"><span class="num"><?php echo rti_pad($e->menu_order); ?></span> <?php echo esc_html(get_the_title($e)); ?></a></h2>
        <ol>
          <?php foreach ($sources as $s) : ?>
            <li data-kind="<?php echo $s['kind']; ?>"><?php if ($s['url']) : ?><a href="<?php echo esc_url($s['url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($s['title']); ?></a><?php else : ?><span class="source-title"><?php echo esc_html($s['title']); ?></span><?php endif; ?>
              <p><span class="tiny"><?php echo esc_html(RTI_SOURCE_KINDS[$s['kind']]); ?></span> <?php echo esc_html($s['supports']); ?></p></li>
          <?php endforeach; ?>
        </ol>
      </section>
    <?php endforeach; ?>
  </div>
</div>
<?php get_footer();
