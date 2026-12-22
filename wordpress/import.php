<?php
/**
 * Fills a new WordPress site with the archive. Run once, with the theme active:
 *   wp eval-file wordpress/import.php
 * Stops if entries already exist, so it never overwrites edits made in WordPress.
 */
if (!defined('WP_CLI') || !WP_CLI) exit;
if (get_stylesheet() !== 'reverse-the-inversion') WP_CLI::error('Activate the reverse-the-inversion theme first.');
if (rti_entries(['post_status' => 'any'])) WP_CLI::error('Entries already exist; nothing imported.');

require __DIR__ . '/lib-entry.php';

$data = json_decode(file_get_contents(__DIR__ . '/content.json'), true, 512, JSON_THROW_ON_ERROR);

// ── Themes ──
foreach ($data['themes'] as $slug => $name) {
    $term = wp_insert_term($name, 'entry_theme', ['slug' => $slug]);
    if (is_wp_error($term)) WP_CLI::error($term);
}

// ── Entries, dated by when each group first appeared on the site ──
foreach ($data['entries'] as $e) {
    $day = $e['n'] <= 13 ? '2026-06-05' : ($e['n'] <= 20 ? '2026-12-01' : '2026-12-12');
    rti_import_entry($e, sprintf('%s 08:%02d:00', $day, $e['n']));
}

require __DIR__ . '/set-groups.php';

// ── Pages ──
$q = fn(string $key, string $label, string $text) => "<!-- wp:group {\"className\":\"q q-$key\"} -->\n<div class=\"wp-block-group q q-$key\"><!-- wp:heading {\"level\":3,\"className\":\"q-label\"} -->\n<h3 class=\"wp-block-heading q-label\">$label</h3>\n<!-- /wp:heading -->\n\n<!-- wp:paragraph -->\n<p>$text</p>\n<!-- /wp:paragraph --></div>\n<!-- /wp:group -->";
$about = implode("\n\n", [
    "<!-- wp:paragraph {\"className\":\"kicker\"} -->\n<p class=\"kicker\">The Archive</p>\n<!-- /wp:paragraph -->",
    "<!-- wp:heading {\"level\":1,\"className\":\"statement\"} -->\n<h1 class=\"wp-block-heading statement\">Everything you were taught.<br><em>The record, reconsidered.</em></h1>\n<!-- /wp:heading -->",
    "<!-- wp:paragraph -->\n<p><strong>REVERSE THE INVERSION</strong> is a structured archive of alternative historical accounts. Each entry isolates a major institutional or scientific narrative and reconstructs the case against the received version using the same three-question structure.</p>\n<!-- /wp:paragraph -->",
    "<!-- wp:heading {\"className\":\"section-label\"} -->\n<h2 class=\"wp-block-heading section-label\">The Method / three questions, fixed order</h2>\n<!-- /wp:heading -->",
    $q('conditioned', 'I. What were we conditioned to believe?', 'The official or mainstream account as transmitted through education, media, and institutional channels. This section states the narrative that the majority of the population accepts as settled.'),
    $q('truth', 'II. What is the actual truth?', 'The counter-record: documents, physical observations, timelines, and institutional actions that contradict or undermine the conditioned account. Presented as the operative reality.'),
    $q('why', 'III. Why?', 'The structural incentives, mechanisms of suppression, and beneficiaries that explain why the conditioned account persists and why the counter-record is excluded from official channels.'),
    "<!-- wp:paragraph -->\n<p><a href=\"/episodes/\">Enter the Archive →</a></p>\n<!-- /wp:paragraph -->",
]);
$pages = [];
foreach ([
    'home'     => ['Home', '', ''],
    'blog'     => ['Blog', '', ''],
    'about'    => ['About', 'Reverse the Inversion — a structured presentation of alternative historical accounts.', $about],
    'tags'     => ['Themes', 'The Reverse the Inversion archive grouped by theme: intelligence agencies, finance, war, science and space, public health, media, history and religion.', ''],
    'timeline' => ['Timeline', 'Every Reverse the Inversion entry placed by the years of the events it documents.', ''],
    'sources'  => ['Sources', 'Every document cited across the Reverse the Inversion archive, by entry and type.', ''],
    'search'   => ['Search', 'Search every entry, source and blog post in the Reverse the Inversion archive.', ''],
] as $slug => [$title, $description, $content]) {
    $pages[$slug] = rti_import_post(['post_type' => 'page', 'post_name' => $slug, 'post_title' => $title, 'post_excerpt' => $description, 'post_content' => $content]);
}

// ── Settings ──
foreach ([
    'blogname' => 'Reverse the Inversion',
    'blogdescription' => 'A structured archive of alternative historical accounts. The record reconsidered.',
    'show_on_front' => 'page', 'page_on_front' => $pages['home'], 'page_for_posts' => $pages['blog'],
    'category_base' => 'blog/category', 'tag_base' => 'blog/tag',
    'default_comment_status' => 'closed', 'default_ping_status' => 'closed', 'default_pingback_flag' => '',
    'rss_use_excerpt' => 1, 'timezone_string' => 'America/Phoenix', 'users_can_register' => 0,
    'permalink_structure' => '/blog/%postname%/',
] as $option => $value) update_option($option, $value);

// WordPress's sample post, page and comment.
foreach (['hello-world' => 'post', 'sample-page' => 'page', 'privacy-policy' => 'page'] as $slug => $type) {
    if ($p = get_page_by_path($slug, OBJECT, $type)) wp_delete_post($p->ID, true);
}

WP_CLI::success(sprintf('%d entries, %d sources, %d pages imported. Now run: wp rewrite flush', count($data['entries']), count(array_merge(...array_column($data['entries'], 'sources'))), count($pages)));
