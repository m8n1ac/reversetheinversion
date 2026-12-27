<?php get_header(); the_post(); ?>
<article class="sheet read">
  <header class="post-head">
    <a class="back" href="/media/">&larr; Media</a>
    <?php echo rti_video_date(get_post()); ?>
    <h1><?php the_title(); ?></h1>
  </header>
  <div class="lead-image"><?php echo rti_video_frame(get_post(), true); ?></div>
  <div class="content"><?php the_content(); ?></div>
  <nav class="prev-next" aria-label="Video">
    <?php $older = get_previous_post(); $newer = get_next_post(); ?>
    <?php if ($older) : ?><a href="<?php echo esc_url(get_permalink($older)); ?>">&larr; Older <span><?php echo esc_html(get_the_title($older)); ?></span></a><?php else : ?><span></span><?php endif; ?>
    <?php if ($newer) : ?><a class="next" href="<?php echo esc_url(get_permalink($newer)); ?>"><span><?php echo esc_html(get_the_title($newer)); ?></span> Newer &rarr;</a><?php endif; ?>
  </nav>
</article>
<?php get_footer();
