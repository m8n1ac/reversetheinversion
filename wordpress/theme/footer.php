</main>
<footer class="site-foot">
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
