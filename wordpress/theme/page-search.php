<?php
$q = is_string($_GET['q'] ?? null) ? mb_substr(trim(wp_check_invalid_utf8(wp_unslash($_GET['q']))), 0, 200) : '';
$results = $q === '' ? [] : rti_search($q);
get_header(); ?>
<div class="sheet wide">
  <?php rti_page_header('The Archive', get_the_title()); ?>
  <form class="search-form" role="search" action="/search/" method="get">
    <label class="sr-only" for="q">Search the archive</label>
    <input type="search" id="q" name="q" value="<?php echo esc_attr($q); ?>" placeholder="Search entries, sources, videos and blog posts"<?php if ($q === '') echo ' autofocus'; ?>>
    <button type="submit">Search</button>
  </form>
  <?php if ($q !== '') : ?>
    <p class="lede" role="status"><?php echo $results ? rti_plural(count($results), 'result', 'results') : 'No results'; ?> for “<?php echo esc_html($q); ?>”</p>
    <ol class="results">
      <?php foreach ($results as $r) : ?>
        <li>
          <p class="tiny"><?php echo match ($r->post_type) { 'entry' => 'Entry ' . rti_pad($r->menu_order), 'video' => 'Video', default => 'Blog' }; ?></p>
          <h2><a href="<?php echo esc_url(get_permalink($r)); ?>"><?php echo esc_html(get_the_title($r)); ?></a></h2>
          <p class="blurb"><?php echo rti_search_snippet($r, $q); ?></p>
        </li>
      <?php endforeach; ?>
    </ol>
  <?php endif; ?>
</div>
<?php get_footer();
