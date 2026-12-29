<?php
/**
 * Renames "The Archive" to "The Files" in the text of the About page, once:
 *   wp eval-file wordpress/set-files.php
 * Stops without saving if either text isn't there exactly once.
 */
if (!defined('WP_CLI') || !WP_CLI) exit;

$page = get_page_by_path('about') ?? WP_CLI::error('No About page.');
$text = $page->post_content;
foreach (['>The Archive</p>' => '>The Files</p>', 'Enter the Archive →' => 'Enter the Files →'] as $old => $new) {
    if (substr_count($text, $old) !== 1) WP_CLI::error("Expected \"$old\" once; nothing saved.");
    $text = str_replace($old, $new, $text);
}
$done = wp_update_post(wp_slash(['ID' => $page->ID, 'post_content' => $text]), true);
is_wp_error($done) ? WP_CLI::error($done) : WP_CLI::success('The About page says "The Files".');
