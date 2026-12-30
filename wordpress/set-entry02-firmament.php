<?php
/**
 * Entry 2: adds the firmament to the title, puts the [firmament_note] box after the composite sentence
 * and lists the Firmament site among the sources, once:
 *   wp eval-file wordpress/set-entry02-firmament.php
 * Changes nothing if the entry is not as expected.
 */
if (!defined('WP_CLI') || !WP_CLI) exit;

const RTI_AFTER = 'composite, built up from separate images';
const RTI_SITE = 'https://firmament.reversetheinversion.com/';

$entry = get_page_by_path('02-globe-flat-earth', OBJECT, 'entry') ?? WP_CLI::error('No entry 2.');
$content = $entry->post_content;
if (str_contains($content, '[firmament_note]')) WP_CLI::error('Already done.');
if (substr_count($content, RTI_AFTER) !== 1) WP_CLI::error('The composite sentence is not there exactly once.');
$end = '<!-- /wp:paragraph -->';
$at = strpos($content, $end, strpos($content, RTI_AFTER)) + strlen($end);
$content = substr($content, 0, $at) . "\n\n<!-- wp:shortcode -->\n[firmament_note]\n<!-- /wp:shortcode -->" . substr($content, $at);

$sources = rti_sources($entry->ID);
$sources[] = ['title' => 'The Firmament: Scripture, observations and the 3D model', 'url' => RTI_SITE, 'kind' => 'reference',
    'supports' => 'The full case for the firmament, with every verse and source', 'also' => []];
update_post_meta($entry->ID, '_rti_sources', wp_slash($sources));

$saved = wp_update_post(wp_slash(['ID' => $entry->ID, 'post_title' => 'The Shape of the Earth, the Firmament and the Moon Landings', 'post_content' => $content]), true);
if (is_wp_error($saved)) WP_CLI::error($saved);
WP_CLI::success('Entry 2 updated: ' . get_permalink($entry));
