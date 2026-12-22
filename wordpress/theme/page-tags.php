<?php get_header(); ?>
<div class="sheet wide">
  <?php rti_page_header('The Archive', get_the_title()); ?>
  <ul class="theme-list">
    <?php foreach (get_terms(['taxonomy' => 'entry_theme', 'orderby' => 'term_id']) as $t) : ?>
      <li><a href="<?php echo esc_url(get_term_link($t)); ?>"><span><?php echo esc_html($t->name); ?></span><span class="tiny"><?php echo rti_plural($t->count, 'entry', 'entries'); ?></span></a></li>
    <?php endforeach; ?>
  </ul>
</div>
<?php get_footer();
