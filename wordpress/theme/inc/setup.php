<?php
defined('ABSPATH') || exit;

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('responsive-embeds');
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
    add_theme_support('automatic-feed-links');
    add_theme_support('editor-styles');
    add_editor_style('assets/editor.css');
    add_post_type_support('page', 'excerpt'); // a page's excerpt is its search-engine description
    $GLOBALS['content_width'] = 1000;
});

add_action('wp_enqueue_scripts', function () {
    $dir = get_template_directory();
    wp_enqueue_style('rti', get_template_directory_uri() . '/assets/site.css', ['wp-block-library'], filemtime("$dir/assets/site.css"));
    wp_enqueue_script('rti', get_template_directory_uri() . '/assets/site.js', [], filemtime("$dir/assets/site.js"), ['strategy' => 'defer', 'in_footer' => true]);
});

// Text appears exactly as typed: no automatic curly quotes or dashes.
add_filter('run_wptexturize', '__return_false');

// Head clutter the site doesn't use.
remove_action('wp_head', 'wp_generator');
remove_action('wp_head', 'rsd_link');
remove_action('wp_head', 'wlwmanifest_link');
remove_action('wp_head', 'wp_shortlink_wp_head');
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');

// Comments, pingbacks and XML-RPC are off: this is a one-author archive.
add_filter('comments_open', '__return_false');
add_filter('pings_open', '__return_false');
add_filter('xmlrpc_enabled', '__return_false');

// Don't publish the login name: no author archives, no public user list.
add_action('template_redirect', function () {
    if (is_author() || isset($_GET['author'])) {
        global $wp_query;
        $wp_query->set_404();
        status_header(404);
    }
}, 1);
add_filter('rest_endpoints', function ($endpoints) {
    if (!is_user_logged_in()) {
        unset($endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)']);
    }
    return $endpoints;
});
add_filter('oembed_response_data', function ($data) {
    unset($data['author_name'], $data['author_url']);
    return $data;
});
