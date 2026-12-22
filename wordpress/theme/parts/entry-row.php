<?php $e = $args['entry']; $sources = count(rti_sources($e->ID)); ?>
<li>
  <span class="num"><?php echo rti_pad($e->menu_order); ?></span>
  <div>
    <h2><a href="<?php echo esc_url(get_permalink($e)); ?>"><?php echo esc_html(get_the_title($e)); ?></a></h2>
    <p class="topic"><?php echo esc_html(rti_meta($e->ID, 'topic')); ?></p>
    <p class="blurb"><?php echo esc_html($e->post_excerpt); ?></p>
    <div class="row-foot"><?php rti_theme_chips($e->ID); ?><span class="tiny"><?php echo rti_plural($sources, 'source', 'sources'); ?></span></div>
  </div>
</li>
