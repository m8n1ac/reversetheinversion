<?php get_header(); global $wp_query; ?>
<div class="sheet wide">
  <header class="page-head">
    <a class="back" href="/tags/">&larr; All themes</a>
    <h1 class="page-title"><?php single_term_title(); ?></h1>
    <p class="lede"><?php echo rti_plural(count($wp_query->posts), 'entry', 'entries'); ?></p>
  </header>
  <?php rti_entry_list($wp_query->posts); ?>
</div>
<?php get_footer();
