<?php
/**
 * Puts the Bukele quote on the home page, under the headline, and the picture of his post on the About page.
 * Safe to run again: a page that already has it stays as it is. Afterwards both are edited in WordPress, under Pages.
 *   wp eval-file wordpress/set-quote.php
 */
if (!defined('WP_CLI') || !WP_CLI) exit;
foreach (['media', 'file', 'image'] as $f) require_once ABSPATH . "wp-admin/includes/$f.php";

const RTI_POST = 'https://x.com/nayibbukele/status/2137317927066165531';

$save = function (WP_Post $page, string $content) {
    $id = wp_update_post(wp_slash(['ID' => $page->ID, 'post_content' => $content]), true);
    if (is_wp_error($id)) WP_CLI::error($id);
};
$link = fn(string $words) => sprintf('<a href="%s" target="_blank" rel="noreferrer noopener">%s</a>', RTI_POST, $words);
$home = get_post((int) get_option('page_on_front')) ?? WP_CLI::error('No home page is set.');
$about = get_page_by_path('about') ?? WP_CLI::error('No About page.');

if (!str_contains($about->post_content, RTI_POST)) {
    $next = '<!-- wp:heading {"className":"section-label"} -->'; // the picture goes between the introduction and "The Method"
    if (substr_count($about->post_content, $next) !== 1) WP_CLI::error('The About page has changed; place the picture by hand.');
    $alt = 'Screenshot of a post on X by Nayib Bukele, @nayibbukele, 2:41 PM, December 27, 2026: “Much of what you’ve been taught to believe is a lie. And the veil is finally lifting.”';
    $tmp = wp_tempnam('bukele-post.jpeg');
    copy(__DIR__ . '/media/bukele-post.jpeg', $tmp);
    $id = media_handle_sideload(['name' => 'bukele-post.jpeg', 'tmp_name' => $tmp], $about->ID, 'Post on X by Nayib Bukele, December 27, 2026');
    if (is_wp_error($id)) WP_CLI::error($id);
    update_post_meta($id, '_wp_attachment_image_alt', $alt);
    $image = sprintf(
        "<!-- wp:image {\"id\":%d,\"sizeSlug\":\"full\",\"linkDestination\":\"custom\",\"className\":\"scan\"} -->\n<figure class=\"wp-block-image size-full scan\"><a href=\"%s\" target=\"_blank\" rel=\"noreferrer noopener\"><img src=\"%s\" alt=\"%s\" class=\"wp-image-%d\"/></a><figcaption class=\"wp-element-caption\">Nayib Bukele, President of El Salvador, on X, December 27, 2026. %s</figcaption></figure>\n<!-- /wp:image -->",
        $id, RTI_POST, esc_url(wp_get_attachment_url($id)), esc_attr($alt), $id, $link('View the post')
    );
    $save($about, str_replace($next, "$image\n\n$next", $about->post_content));
}

if (!str_contains($home->post_content, RTI_POST)) {
    $save($home, trim("$home->post_content\n\n<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\"><!-- wp:paragraph -->\n<p>“Much of what you’ve been taught to believe is a lie.<br>And the veil is finally lifting.”</p>\n<!-- /wp:paragraph --><cite>Nayib Bukele, President of El Salvador<br>{$link('Post on X, December 27, 2026')}</cite></blockquote>\n<!-- /wp:quote -->"));
}
WP_CLI::success('The quote is on the home page and the picture is on the About page.');
