<?php get_header(); the_post(); ?>
<article class="sheet read">
  <header class="post-head">
    <a class="back" href="/blog/">&larr; Blog</a>
    <p class="tiny"><time datetime="<?php echo get_the_date('c'); ?>"><?php echo get_the_date(); ?></time></p>
    <h1><?php the_title(); ?></h1>
    <?php if (has_excerpt()) : ?><p class="subtitle"><?php echo esc_html(get_the_excerpt()); ?></p><?php endif; ?>
  </header>
  <?php if (has_post_thumbnail()) : ?><figure class="lead-image"><?php the_post_thumbnail('large'); if ($c = get_the_post_thumbnail_caption()) echo '<figcaption>' . wp_kses_post($c) . '</figcaption>'; ?></figure><?php endif; ?>
  <div class="content"><?php the_content(); wp_link_pages(); ?></div>
  <nav class="prev-next" aria-label="Post">
    <?php $older = get_previous_post(); $newer = get_next_post(); ?>
    <?php if ($older) : ?><a href="<?php echo esc_url(get_permalink($older)); ?>">&larr; Older <span><?php echo esc_html(get_the_title($older)); ?></span></a><?php else : ?><span></span><?php endif; ?>
    <?php if ($newer) : ?><a class="next" href="<?php echo esc_url(get_permalink($newer)); ?>"><span><?php echo esc_html(get_the_title($newer)); ?></span> Newer &rarr;</a><?php endif; ?>
  </nav>
</article>
<?php get_footer();
