<?php /* The blog: /blog/, and its categories, tags and dates through index.php. */
get_header(); ?>
<div class="sheet wide">
  <?php if (is_home()) rti_page_header('Reverse the Inversion', 'Blog');
  else rti_page_header('Blog', wp_strip_all_tags(get_the_archive_title())); ?>
  <?php if (have_posts()) : ?>
    <ol class="post-list">
      <?php while (have_posts()) : the_post(); ?>
        <li<?php if (has_post_thumbnail()) echo ' class="has-thumb"'; ?>>
          <?php if (has_post_thumbnail()) : ?><a class="thumb" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php the_post_thumbnail('medium_large'); ?></a><?php endif; ?>
          <div>
            <p class="tiny"><time datetime="<?php echo get_the_date('c'); ?>"><?php echo get_the_date(); ?></time></p>
            <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
            <p class="blurb"><?php echo esc_html(get_the_excerpt()); ?></p>
          </div>
        </li>
      <?php endwhile; ?>
    </ol>
    <?php the_posts_pagination(['prev_text' => '&larr; Newer', 'next_text' => 'Older &rarr;', 'class' => 'pages']); ?>
  <?php else : ?>
    <p class="lede">No posts yet.</p>
  <?php endif; ?>
</div>
<?php get_footer();
