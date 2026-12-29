<?php
/**
 * Loads the short "Standard" text of entries from a JSON file:
 *   wp eval-file wordpress/set-standard.php /path/to/standard.json
 * A list of {"n", "intro", "segments": [{"part", "heading", "conditioned", "truth": [], "why", "quote"?: {"text", "by"}}]}.
 * "n" is the entry number, "part" the segment of the full text a point leads to. Text may hold *italics*,
 * [links](/on/this/site) and source numbers like [3]. Every entry is checked before any is written.
 */
if (!defined('WP_CLI') || !WP_CLI) exit;
require __DIR__ . '/lib-entry.php';

$file = $args[0] ?? WP_CLI::error('Give the path of the JSON file.');
$entries = array_column(rti_entries(['post_status' => 'any', 'has_password' => null]), null, 'menu_order');
$only = function (array $object, array $keys, string $at): void {
    if ($unknown = array_diff(array_keys($object), $keys)) WP_CLI::error("$at has unknown keys: " . implode(', ', $unknown));
};
$ready = [];
foreach (json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR) as $e) {
    $entry = $entries[$e['n']] ?? WP_CLI::error("No entry number {$e['n']}.");
    $only($e, ['n', 'intro', 'segments'], "Entry {$e['n']}");
    $sources = count(rti_sources($entry->ID));
    $parts = count(rti_segment_blocks($entry->post_content));
    $text = function (mixed $t, string $field) use ($e, $sources): string {
        if (!is_string($t) || trim($t) === '') WP_CLI::error("Entry {$e['n']}: $field is missing.");
        preg_match_all('/\[(\d+)\](?!\()/', $t, $cites);
        foreach ($cites[1] as $k) {
            if ($k < 1 || $k > $sources) WP_CLI::error("Entry {$e['n']}: $field cites source $k, and the entry has $sources.");
        }
        return rti_import_inline($t);
    };
    if (empty($e['segments'])) WP_CLI::error("Entry {$e['n']}: segments is missing.");
    $segments = [];
    foreach ($e['segments'] as $i => $s) {
        $at = 'segment ' . ($i + 1);
        $only($s, ['part', 'heading', 'conditioned', 'truth', 'why', 'quote'], "Entry {$e['n']}: $at");
        if (isset($s['quote'])) $only($s['quote'], ['text', 'by'], "Entry {$e['n']}: $at quote");
        $part = $s['part'] ?? 0;
        if (!is_int($part) || $part < 1 || $part > $parts) WP_CLI::error("Entry {$e['n']}: $at needs a part from 1 to $parts.");
        if (empty($s['truth']) || !is_array($s['truth'])) WP_CLI::error("Entry {$e['n']}: $at truth needs a list of paragraphs.");
        $segments[] = [
            'part'        => $part,
            'heading'     => $text($s['heading'] ?? null, "$at heading"),
            'conditioned' => $text($s['conditioned'] ?? null, "$at conditioned"),
            'truth'       => array_map(fn($p) => $text($p, "$at truth"), $s['truth']),
            'why'         => $text($s['why'] ?? null, "$at why"),
            'quote'       => isset($s['quote']) ? ['text' => $text($s['quote']['text'] ?? null, "$at quote"), 'by' => $text($s['quote']['by'] ?? null, "$at quote by")] : null,
        ];
    }
    $ready[$entry->ID] = ['intro' => $text($e['intro'] ?? null, 'intro'), 'segments' => $segments];
}
foreach ($ready as $id => $standard) {
    update_post_meta($id, '_rti_standard', wp_slash($standard));
    WP_CLI::log('Standard text set: ' . get_permalink($id));
}
WP_CLI::success(count($ready) . ' entries.');
