<?php
/**
 * Puts the splashdown section first on entry 9, in both views, with its picture and sources:
 *   wp eval-file wordpress/set-entry09-splashdown.php --user=darrin
 * Its sources go after the entry's own, and Standard's "Full detail" links move down one section.
 * Nothing is written unless every check passes. It also stops if entry 43, loaded next, is already taken.
 */
if (!defined('WP_CLI') || !WP_CLI) exit;
require __DIR__ . '/lib-entry.php';

$new = json_decode(file_get_contents(__DIR__ . '/night-writing/moon.json'), true, 512, JSON_THROW_ON_ERROR);
$entries = array_column(rti_entries(['post_status' => 'any', 'has_password' => null]), null, 'menu_order');
$entry = $entries[9] ?? WP_CLI::error('No entry number 9.');
if (isset($entries[43])) WP_CLI::error('Entry number 43 is taken.');
if (!get_term_by('slug', 'public-health', 'entry_theme')) WP_CLI::error('No public-health theme.');
if (str_contains($entry->post_content, $new['segment']['heading'])) WP_CLI::error('Entry 9 already has this section.');
$standard = get_post_meta($entry->ID, '_rti_standard', true);
if (!$standard) WP_CLI::error('Entry 9 has no Standard text.');
$blocks = parse_blocks($entry->post_content);
$segments = array_keys(array_filter($blocks, fn($b) => ($b['attrs']['className'] ?? '') === 'segment'));
if (!$segments) WP_CLI::error('Entry 9 has no sections.');

$sources = rti_sources($entry->ID);
$offset = count($sources);
$text = fn(string $t) => rti_import_inline(preg_replace_callback('/\[(\d+)\]/', fn($m) => '[' . ($m[1] + $offset) . ']', $t));

$p = $new['picture'];
$picture = rti_media_file(['id' => 'splashdown picture', 'file_url' => $p['url'], 'type' => 'image', 'title' => 'Orion parachute test over Yuma', 'alt' => $p['alt']], $entry->ID);
$media = serialize_block(['blockName' => 'rti/media', 'innerBlocks' => [], 'innerHTML' => '', 'innerContent' => [], 'attrs' => [
    'picture' => $picture, 'kind' => 'image', 'title' => 'Orion parachute test over Yuma', 'caption' => $p['caption'],
    'credit' => $p['credit'], 'source' => $p['page'], 'alt' => $p['alt'], 'preview' => 'whole',
]]);
$s = $new['segment'];
$markup = rti_segment_markup($text($s['heading']), $text($s['conditioned']), array_map($text, $s['truth']), $text($s['why']), "$media\n\n");
array_splice($blocks, $segments[0], 0, parse_blocks("$markup\n\n"));

foreach ($standard['segments'] as &$old) $old['part']++;
unset($old);
$s = $new['standard'];
array_unshift($standard['segments'], [
    'part' => 1, 'heading' => $text($s['heading']), 'conditioned' => $text($s['conditioned']),
    'truth' => array_map($text, $s['truth']), 'why' => $text($s['why']), 'quote' => null,
]);

update_post_meta($entry->ID, '_rti_sources', wp_slash(array_merge($sources, array_map(fn($x) => $x + ['also' => []], $new['sources']))));
update_post_meta($entry->ID, '_rti_standard', wp_slash($standard));
$saved = wp_update_post(wp_slash(['ID' => $entry->ID, 'post_content' => serialize_blocks($blocks)]), true); // last, so the search text includes everything
if (is_wp_error($saved)) WP_CLI::error($saved);
WP_CLI::success('Splashdown section set: ' . get_permalink($entry));
