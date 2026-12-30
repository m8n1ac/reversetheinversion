</main>
<footer class="site-foot">
  <a class="foot-art" href="https://discernedawareness.com/" aria-label="Discerned Awareness">
    <img src="<?php echo esc_url(get_theme_file_uri('assets/cross-infinity.webp')); ?>" width="1280" height="720" alt="A glowing cross standing before an infinity loop of dark stone" loading="lazy" decoding="async">
  </a>
  <div class="wide">
    <p>reversetheinversion.com</p>
    <ul>
      <?php foreach (RTI_NAV + RTI_FOOT_NAV as $path => $label) : ?>
        <li><a href="<?php echo $path; ?>"><?php echo $label; ?></a></li>
      <?php endforeach; ?>
    </ul>
  </div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
