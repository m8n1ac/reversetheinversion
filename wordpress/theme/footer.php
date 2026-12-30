</main>
<footer class="site-foot">
  <div class="wide foot-sites">
    <?php echo rti_firmament_box(), rti_covenant_box(), rti_awareness_box(); ?>
  </div>
  <div class="wide">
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
