<?php
$dated = array_filter(rti_entries(), fn($e) => rti_meta($e->ID, 'year_start') !== '');
usort($dated, fn($a, $b) => (int) rti_meta($a->ID, 'year_start') <=> (int) rti_meta($b->ID, 'year_start') ?: $a->menu_order <=> $b->menu_order);
$century = null;
get_header(); ?>
<div class="sheet wide">
  <?php rti_page_header('The Archive', get_the_title(), 'Each entry placed by the years of the events it documents.'); ?>
  <ol class="timeline">
    <?php foreach ($dated as $e) :
        $from = (int) rti_meta($e->ID, 'year_start');
        $to = (int) rti_meta($e->ID, 'year_end') ?: $from;
        if ($century !== intdiv($from, 100)) : $century = intdiv($from, 100); ?>
          <li class="century" aria-hidden="true"><?php echo $century; ?>00s</li>
        <?php endif; ?>
      <li>
        <p class="years"><?php echo $from === $to ? $from : "{$from}–{$to}"; ?></p>
        <div>
          <h2><a href="<?php echo esc_url(get_permalink($e)); ?>"><span class="num"><?php echo rti_pad($e->menu_order); ?></span> <?php echo esc_html(get_the_title($e)); ?></a></h2>
          <p class="blurb"><?php echo esc_html($e->post_excerpt); ?></p>
          <?php rti_theme_chips($e->ID); ?>
        </div>
      </li>
    <?php endforeach; ?>
  </ol>
</div>
<?php get_footer();
