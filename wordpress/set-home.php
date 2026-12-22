<?php
/**
 * The tagline, the picture at the top of the home page and the site icon. Safe to run again:
 * a picture or icon chosen in WordPress stays; the first poster gives way to the prism.
 *   wp eval-file wordpress/set-home.php
 */
if (!defined('WP_CLI') || !WP_CLI) exit;
require_once ABSPATH . 'wp-admin/includes/admin.php';

$add = function (string $file, string $title, string $alt): int {
    $tmp = wp_tempnam($file);
    copy(__DIR__ . "/media/$file", $tmp);
    $id = media_handle_sideload(['name' => $file, 'tmp_name' => $tmp], 0, $title);
    if (is_wp_error($id)) WP_CLI::error($id);
    update_post_meta($id, '_wp_attachment_image_alt', $alt);
    return $id;
};

update_option('blogdescription', 'Almost everything you KNOW is a LIE');
$home = (int) get_option('page_on_front');
if (!$home) WP_CLI::error('No home page is set.');
if (!has_post_thumbnail($home) || get_the_title(get_post_thumbnail_id($home)) === 'Reverse the Inversion poster') {
    set_post_thumbnail($home, $add('prism.webp', 'Prism', 'A beam of light enters a glass prism and spreads into colors, above the prism\'s inverted outline in gold'));
}
if (!get_option('site_icon')) {
    // Cut the exact icon sizes (32, 180, 192, 270) as the WordPress icon screen does.
    require_once ABSPATH . 'wp-admin/includes/class-wp-site-icon.php';
    add_filter('intermediate_image_sizes_advanced', [new WP_Site_Icon(), 'additional_sizes']);
    update_option('site_icon', $add('site-icon.png', 'Site icon', ''));
}
WP_CLI::success('Tagline, home page picture and site icon are set.');
