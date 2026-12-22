</main>
<footer class="site-foot">
  <img class="foot-art" src="<?php echo esc_url(get_theme_file_uri('assets/cross-infinity.webp')); ?>" width="1280" height="720" alt="A glowing cross standing before an infinity loop of dark stone" loading="lazy" decoding="async">
  <div class="wide">
    <p>reversetheinversion.com</p>
    <ul>
      <?php foreach (RTI_NAV + ['/rss.xml' => 'RSS'] as $path => $label) : ?>
        <li><a href="<?php echo $path; ?>"><?php echo $label; ?></a></li>
      <?php endforeach; ?>
    </ul>
  </div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
