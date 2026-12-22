<?php get_header(); global $wp_query; ?>
<div class="sheet wide">
  <?php rti_page_header('The Archive', 'Entries', count($wp_query->posts) . ' entries. Three questions each. <em>Examine in any order. The record is interconnected.</em>'); ?>
  <nav class="theme-filter" aria-label="Themes">
    <p class="tiny">Browse by theme</p>
    <ul class="chips">
      <?php foreach (get_terms(['taxonomy' => 'entry_theme', 'orderby' => 'term_id']) as $t) : ?>
        <li><a class="chip chip-lg" href="<?php echo esc_url(get_term_link($t)); ?>"><?php echo esc_html($t->name); ?> <span><?php echo $t->count; ?></span></a></li>
      <?php endforeach; ?>
    </ul>
  </nav>
  <?php rti_entry_list($wp_query->posts); ?>
</div>
<?php get_footer();
