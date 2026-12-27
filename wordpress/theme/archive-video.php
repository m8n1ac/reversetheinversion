<?php /* The video blog: /media/. The newest video leads the first page. */
get_header();
$lead = !is_paged(); ?>
<div class="sheet wide">
  <?php rti_page_header('Reverse the Inversion', 'Media'); ?>
  <?php if (have_posts()) : ?>
    <?php if ($lead) : the_post(); ?>
      <article class="lead-video">
        <?php echo rti_video_frame(get_post(), true); ?>
        <div>
          <?php echo rti_video_date(get_post()); ?>
          <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
          <p class="blurb"><?php echo esc_html(get_the_excerpt()); ?></p>
        </div>
      </article>
    <?php endif; ?>
    <?php if (have_posts()) : ?>
      <ol class="videos">
        <?php while (have_posts()) : the_post(); ?>
          <li>
            <?php echo rti_video_frame(get_post(), false); ?>
            <?php echo rti_video_date(get_post()); ?>
            <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
            <p class="blurb"><?php echo esc_html(get_the_excerpt()); ?></p>
          </li>
        <?php endwhile; ?>
      </ol>
    <?php endif; ?>
    <?php the_posts_pagination(['prev_text' => '&larr; Newer', 'next_text' => 'Older &rarr;', 'class' => 'pages']); ?>
  <?php else : ?>
    <p class="lede">No videos yet.</p>
  <?php endif; ?>
</div>
<?php get_footer();
