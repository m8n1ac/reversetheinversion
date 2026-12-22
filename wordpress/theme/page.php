<?php get_header(); the_post(); ?>
<article class="sheet read">
  <?php if (!is_page('about')) rti_page_header('Reverse the Inversion', get_the_title()); ?>
  <div class="content"><?php the_content(); ?></div>
</article>
<?php get_footer();
