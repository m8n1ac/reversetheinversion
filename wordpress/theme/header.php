<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<script>if (localStorage.getItem('theme') === 'light') document.documentElement.dataset.theme = 'light';
document.documentElement.dataset.view = location.hash.startsWith('#part-') || localStorage.getItem('view') === 'extended' ? 'extended' : 'standard';</script>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#0a0a0a">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#content">Skip to content</a>
<header class="site-head">
  <nav class="site-nav wide" aria-label="Main">
    <a href="/" class="wordmark" aria-label="Reverse the Inversion — home">REVERSE THE <b>INV<span>ERS</span>ION</b></a>
    <ul class="nav-links" id="site-menu">
      <?php foreach (RTI_NAV as $path => $label) : $on = rti_nav_active($path); ?>
        <li><a href="<?php echo $path; ?>"<?php if ($on) echo ' aria-current="page"'; ?>><?php echo $label; ?></a></li>
      <?php endforeach; ?>
    </ul>
    <div class="nav-buttons">
      <a class="to-firmament" href="https://firmament.reversetheinversion.com/"><svg viewBox="0 0 32 20" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M2 17Q16 -10 30 17M1 17h30"/></svg>Firmament</a>
      <button id="theme-toggle" type="button" aria-label="Switch to light mode">
        <svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
        <svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/></svg>
      </button>
      <button id="nav-toggle" type="button" aria-expanded="false" aria-controls="site-menu" aria-label="Open menu"><span></span><span></span><span></span></button>
    </div>
  </nav>
</header>
<main id="content">
