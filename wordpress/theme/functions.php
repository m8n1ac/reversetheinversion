<?php
/** Reverse the Inversion theme. Each concern lives in its own file under inc/. */
defined('ABSPATH') || exit;

require __DIR__ . '/inc/setup.php';      // theme supports, assets, clean-up
require __DIR__ . '/inc/entries.php';    // the Entry content type, its themes and stored fields
require __DIR__ . '/inc/meta.php';       // an entry's sources and Standard text, in the editor and over REST
require __DIR__ . '/inc/admin.php';      // edit-screen box for an entry's details
require __DIR__ . '/inc/render.php';     // small template helpers
require __DIR__ . '/inc/media.php';      // the cited media block beside an entry's text
require __DIR__ . '/inc/views.php';      // the short Standard view beside an entry's full, Extended text
require __DIR__ . '/inc/videos.php';     // the video blog at /media/
require __DIR__ . '/inc/search.php';     // /search/ results
require __DIR__ . '/inc/seo.php';        // titles, share cards, structured data, feed, sitemap
