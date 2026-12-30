<?php
/**
 * Entry 2: puts the firmament section first in both views and adds its dictionary source, once:
 *   wp eval-file wordpress/set-entry02-lynchpin.php
 * Changes nothing if the entry is not as expected.
 */
if (!defined('WP_CLI') || !WP_CLI) exit;
require __DIR__ . '/lib-entry.php';

const RTI_SEGMENT = '<!-- wp:group {"tagName":"section","className":"segment"} -->';

$entry = get_page_by_path('02-globe-flat-earth', OBJECT, 'entry') ?? WP_CLI::error('No entry 2.');
$new = json_decode(file_get_contents(__DIR__ . '/entry02-lynchpin.json'), true, 512, JSON_THROW_ON_ERROR);
$content = $entry->post_content;
$sources = rti_sources($entry->ID);
$standard = get_post_meta($entry->ID, '_rti_standard', true) ?: WP_CLI::error('Entry 2 has no Standard text.');
if (str_contains($content, $new['extended']['heading'])) WP_CLI::error('Already done.');
if (count($sources) !== 10) WP_CLI::error('Expected 10 sources, found ' . count($sources) . '.');
$parts = count(rti_segment_blocks($content));
if ($parts !== 4 || count($standard['segments']) < 1) WP_CLI::error("Expected 4 segments, found $parts.");
$at = strpos($content, RTI_SEGMENT);
if ($at === false) WP_CLI::error('No segment to put it before.');

$x = $new['extended'];
$content = substr($content, 0, $at) . rti_segment_markup($x['heading'], $x['conditioned'], $x['truth'], $x['why']) . "\n\n" . substr($content, $at);

$s = $new['standard']['segment'];
$first = [
    'part'        => 1,
    'heading'     => rti_import_inline($s['heading']),
    'conditioned' => rti_import_inline($s['conditioned']),
    'truth'       => array_map('rti_import_inline', $s['truth']),
    'why'         => rti_import_inline($s['why']),
    'quote'       => array_map('rti_import_inline', $s['quote']),
];
$rest = array_map(fn($p) => ['part' => $p['part'] + 1] + $p, $standard['segments']);
$standard = ['intro' => rti_import_inline($new['standard']['intro']), 'segments' => [$first, ...$rest]];

$sources[] = $new['source'] + ['also' => []];
update_post_meta($entry->ID, '_rti_sources', wp_slash($sources));
update_post_meta($entry->ID, '_rti_standard', wp_slash($standard));
$saved = wp_update_post(wp_slash(['ID' => $entry->ID, 'post_content' => $content]), true); // last, so the search text includes everything
if (is_wp_error($saved)) WP_CLI::error($saved);
WP_CLI::success('Entry 2 updated: ' . get_permalink($entry));
