<?php
/**
 * Takes out or recaptions cited media in entries, found by item id, without moving anything or touching the text:
 *   wp eval-file wordpress/apply-media-changes.php /path/to/changes.json [apply]
 * The file is {slug: {id: {"source": url, "set": null to remove, or {attribute: [old, new]}, "picture"?: item}}}.
 * An item under "picture" (as in the chapter media files) has its picture downloaded and put on the block.
 * Without "apply" it only reports. A block with another source, or an attribute that is neither old nor new,
 * was edited since the change was written: it is left alone and listed as SKIPPED.
 */
if (!defined('WP_CLI') || !WP_CLI) exit;
require __DIR__ . '/lib-entry.php';

/** The blocks with the changes made. $seen collects the ids found. */
function rti_change_media(array $blocks, array $changes, string $slug, array &$seen): array {
    $out = [];
    foreach ($blocks as $block) {
        if ($block['innerBlocks']) {
            $inner = $content = [];
            $i = 0;
            foreach ($block['innerContent'] as $piece) {
                if ($piece !== null) { $content[] = $piece; continue; }
                foreach (rti_change_media([$block['innerBlocks'][$i++]], $changes, $slug, $seen) as $b) { $inner[] = $b; $content[] = null; }
            }
            $block['innerBlocks'] = $inner;
            $block['innerContent'] = $content;
            // A "More evidence" group that loses its last item, with only the heading left, goes too.
            if (($block['attrs']['className'] ?? '') === 'more-media' && count($inner) < $i && !array_filter($inner, fn($b) => $b['blockName'] !== 'core/heading')) {
                WP_CLI::log("removed empty More evidence group $slug");
                continue;
            }
        }
        $ref = $block['blockName'] === 'rti/media' ? ($block['attrs']['ref'] ?? '') : '';
        if (!isset($changes[$ref])) { $out[] = $block; continue; }
        $seen[$ref] = true;
        $change = $changes[$ref];
        if (($block['attrs']['source'] ?? '') !== $change['source']) {
            WP_CLI::log("SKIPPED $slug $ref: another source: " . ($block['attrs']['source'] ?? ''));
            $out[] = $block;
            continue;
        }
        if ($change['set'] === null) { WP_CLI::log("removed $slug $ref"); continue; }
        foreach ($change['set'] as $attr => [$old, $new]) {
            $live = $block['attrs'][$attr] ?? '';
            if ($live === $new || ($live === '' && $attr === 'claim')) continue;
            if ($live !== $old) { WP_CLI::log("SKIPPED $slug $ref $attr, now: $live"); continue; }
            $block['attrs'][$attr] = $new;
            WP_CLI::log("changed $slug $ref $attr");
        }
        $out[] = $block;
    }
    return $out;
}

/** How many cited items each section holds, by the section's heading. */
function rti_media_by_section(array $blocks): array {
    $count = function (array $b) use (&$count): int {
        return (int) ($b['blockName'] === 'rti/media') + array_sum(array_map($count, $b['innerBlocks']));
    };
    $sections = [];
    foreach ($blocks as $i => $b) {
        if (($b['attrs']['className'] ?? '') !== 'segment') continue;
        $heading = current(array_filter($b['innerBlocks'], fn($x) => $x['blockName'] === 'core/heading'));
        $sections[$heading ? trim(wp_strip_all_tags($heading['innerHTML'])) : "section $i"] = $count($b);
    }
    return $sections;
}

$file = $args[0] ?? WP_CLI::error('Give the path of the changes file.');
$apply = ($args[1] ?? '') === 'apply';
foreach (json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR) as $slug => $changes) {
    $entry = get_page_by_path($slug, OBJECT, 'entry') ?? WP_CLI::error("No entry at /episode/$slug/.");
    $before = parse_blocks($entry->post_content);
    foreach ($changes as $ref => $change) {
        if (!isset($change['picture'])) continue;
        if ($apply) $changes[$ref]['set']['picture'] = ['', rti_media_file($change['picture'], $entry->ID)];
        else WP_CLI::log("to download $slug $ref: {$change['picture']['file_url']}");
    }
    $seen = [];
    $after = rti_change_media($before, $changes, $slug, $seen);
    if ($gone = array_diff(array_keys($changes), array_keys($seen))) WP_CLI::log("not on the page $slug: " . implode(' ', $gone));
    $had = rti_media_by_section($before);
    foreach (rti_media_by_section($after) as $heading => $n) {
        if (!$n && !empty($had[$heading])) WP_CLI::log("NO MEDIA LEFT $slug: $heading");
    }
    if (!$apply || $after == $before) continue;
    $saved = wp_update_post(wp_slash(['ID' => $entry->ID, 'post_content' => serialize_blocks($after)]), true);
    if (is_wp_error($saved)) WP_CLI::error($saved);
    WP_CLI::log("saved $slug");
}
WP_CLI::success($apply ? 'Changes applied.' : 'Dry run, nothing saved.');
