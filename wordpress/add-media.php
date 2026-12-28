<?php
/**
 * Puts cited media beside the text of entries, from a folder holding one JSON file per entry (<slug>.json):
 *   wp eval-file wordpress/add-media.php /path/to/folder <slug> [<slug> …]
 * Items sit beside their paragraph while there is room near it; the rest go to "More evidence" after the text.
 * An item about no one passage (empty place_after) also goes there. Any other item needs a place in the text, or nothing
 * in that entry changes. Items added by an earlier run are replaced;
 * the text itself, and media added by hand in WordPress, stay as they are.
 */
if (!defined('WP_CLI') || !WP_CLI) exit;
require __DIR__ . '/lib-entry.php';

/** Visible words with plain quotes, single spaces and no footnote numbers, for finding a paragraph by its opening words. */
function rti_words(string $html): string {
    $text = html_entity_decode(wp_strip_all_tags($html), ENT_QUOTES);
    $text = strtr(preg_replace('/\s*\[\d+\]/', '', $text), ['“' => '"', '”' => '"', '‘' => "'", '’' => "'"]);
    return trim(preg_replace('/\s+/u', ' ', $text));
}

/** Rebuilds a list of blocks, passing each one through $change, which returns the blocks to put in its place. */
function rti_map_blocks(array $blocks, callable $change): array {
    $out = [];
    foreach ($blocks as $block) {
        if ($block['innerBlocks']) {
            $inner = $content = [];
            $i = 0;
            foreach ($block['innerContent'] as $piece) {
                if ($piece !== null) { $content[] = $piece; continue; }
                foreach (rti_map_blocks([$block['innerBlocks'][$i++]], $change) as $b) { $inner[] = $b; $content[] = null; }
            }
            $block['innerBlocks'] = $inner;
            $block['innerContent'] = $content;
        }
        array_push($out, ...$change($block));
    }
    return $out;
}

/** The Media Library id of an item's file, downloaded once. */
function rti_media_file(array $item, int $post_id): int {
    $known = get_posts(['post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => '_rti_media_file', 'meta_value' => $item['file_url'], 'fields' => 'ids', 'numberposts' => 1]);
    if ($known) return $known[0];
    $tmp = download_url($item['file_url'], 120);
    if (is_wp_error($tmp)) WP_CLI::error("{$item['id']}: " . $tmp->get_error_message());
    $whole = fn($limit) => $item['type'] === 'document' ? false : $limit; // a tall page shrunk to WordPress's limit can't be read
    add_filter('big_image_size_threshold', $whole);
    $name = sanitize_file_name(urldecode(basename(wp_parse_url($item['file_url'], PHP_URL_PATH))));
    $name = mb_substr(pathinfo($name, PATHINFO_FILENAME), 0, 100) . '.' . pathinfo($name, PATHINFO_EXTENSION); // WordPress refuses a file whose address passes 255 characters
    $id = media_handle_sideload(['name' => $name, 'tmp_name' => $tmp], $post_id, $item['title']);
    remove_filter('big_image_size_threshold', $whole);
    if (is_wp_error($id)) WP_CLI::error("{$item['id']}: " . $id->get_error_message());
    update_post_meta($id, '_rti_media_file', wp_slash($item['file_url']));
    update_post_meta($id, '_wp_attachment_image_alt', wp_slash($item['alt']));
    return $id;
}

/** Heights on a wide screen, in pixels, measured from the finished pages; characters are per line. */
const RTI_LINE = 37;
const RTI_LINE_CHARS = 80;
const RTI_NOTE_LINE = 26;
const RTI_NOTE_LINE_CHARS = 38;
const RTI_DRIFT = 180; // how far below the top of its paragraph an item may start

/** The height an item takes in the margin. */
function rti_item_height(array $item): int {
    $frame = match (true) {
        $item['delivery'] === 'host' => 260,
        $item['type'] === 'instagram_post' => 800,
        $item['type'] === 'x_post' => 520,
        $item['delivery'] === 'embed' => 200,
        default => 90,
    };
    return $frame + 56 + RTI_NOTE_LINE * (ceil(mb_strlen($item['caption']) / RTI_NOTE_LINE_CHARS) + ceil(mb_strlen($item['credit_line']) / RTI_NOTE_LINE_CHARS));
}

/**
 * Sorts items into the margins and the grid after the text. Going down the page, each item takes the side that is free
 * sooner, pictures and films first, as long as it starts near its paragraph and the text is long enough to hold it.
 * Returns [paragraph number => [[item, side], …], items for the grid].
 */
function rti_arrange(array $blocks, array $places): array {
    $tops = [];
    $y = 0;
    $walk = function (array $blocks) use (&$walk, &$tops, &$y) {
        foreach ($blocks as $b) {
            if ($b['blockName'] === 'core/paragraph') {
                $tops[] = $y;
                $y += RTI_LINE * ceil(mb_strlen(rti_words($b['innerHTML'])) / RTI_LINE_CHARS) + 24;
            } elseif ($b['blockName'] === 'core/heading') $y += ($b['attrs']['level'] ?? 2) === 2 ? 190 : 85;
            elseif ($b['blockName'] === 'core/image') $y += 900;
            $walk($b['innerBlocks']);
        }
    };
    $walk($blocks);
    $free = ['left' => 0, 'right' => 0];
    $beside = $more = [];
    foreach ($tops as $n => $top) {
        $here = $places[$n] ?? [];
        usort($here, fn($a, $b) => ($a['delivery'] === 'link') <=> ($b['delivery'] === 'link'));
        foreach ($here as $item) {
            $side = $free['left'] <= $free['right'] || $free['left'] <= $top ? 'left' : 'right';
            $start = max($top, $free[$side]);
            $end = $start + rti_item_height($item);
            if ($start - $top > RTI_DRIFT || $end > $y + RTI_DRIFT) { $more[] = $item; continue; }
            $free[$side] = $end;
            $beside[$n][] = [$item, $side];
        }
    }
    return [$beside, $more];
}

$folder = $args[0] ?? WP_CLI::error('Give the folder of JSON files, then the entries to fill.');
$slugs = array_slice($args, 1) ?: WP_CLI::error('Name at least one entry.');

foreach ($slugs as $slug) {
    $data = json_decode(file_get_contents("$folder/$slug.json"), true, 512, JSON_THROW_ON_ERROR);
    $items = $data['items'];
    $claims = array_column($data['claims'], 'text', 'id');
    $entry = get_page_by_path($slug, OBJECT, 'entry') ?? WP_CLI::error("No entry at /episode/$slug/.");
    $by_hand = $blocks = []; // $by_hand: what someone added to "More evidence" in WordPress
    foreach (parse_blocks($entry->post_content) as $b) {
        if (($b['attrs']['className'] ?? '') !== 'more-media') { $blocks[] = $b; continue; }
        foreach ($b['innerBlocks'] as $i) if (empty($i['attrs']['ref']) && rti_words($i['innerHTML']) !== 'More evidence') $by_hand[] = $i;
    }

    // Where each item goes: the one paragraph that opens with its words.
    $paragraphs = [];
    rti_map_blocks($blocks, function (array $b) use (&$paragraphs) {
        if ($b['blockName'] === 'core/paragraph') $paragraphs[] = rti_words($b['innerHTML']);
        return [$b];
    });
    $places = $general = [];
    foreach ($items as $item) {
        if ($item['delivery'] === 'embed' && !rti_player($item['embed_url'])) WP_CLI::error("{$item['id']}: no player for {$item['embed_url']}");
        if ($item['place_after'] === '') { $general[] = $item; continue; }
        $found = array_keys(array_filter($paragraphs, fn($p) => str_contains($p, rti_words($item['place_after']))));
        if (count($found) !== 1) WP_CLI::error(sprintf('%s: %d paragraphs contain "%s".', $item['id'], count($found), $item['place_after']));
        $places[$found[0]][] = $item;
    }

    $block = fn($item, $side = '', $claim = '') => [
        'blockName' => 'rti/media', 'innerBlocks' => [], 'innerHTML' => '', 'innerContent' => [],
        'attrs' => array_filter([
            'picture' => $item['delivery'] === 'host' ? rti_media_file($item, $entry->ID) : 0,
            'kind' => $item['type'], 'side' => $side, 'embed' => $item['delivery'] === 'embed' ? $item['embed_url'] : '',
            'title' => $item['title'], 'caption' => $item['caption'], 'creator' => $item['creator'],
            'date' => $item['date'] === 'Not stated' ? '' : $item['date'], 'credit' => $item['credit_line'],
            'source' => $item['source_url'], 'alt' => $item['alt'], 'claim' => $claim, 'ref' => $item['id'], 'preview' => $item['preview'] ?? '',
        ]),
    ];
    [$beside, $more] = rti_arrange($blocks, $places);
    $more = [...$more, ...$general];

    $n = 0;
    $blocks = rti_map_blocks($blocks, function (array $b) use ($beside, $block, &$n) {
        if ($b['blockName'] === 'rti/media' && !empty($b['attrs']['ref'])) return [];
        if ($b['blockName'] !== 'core/paragraph') return [$b];
        return [...array_map(fn($spot) => $block(...$spot), $beside[$n++] ?? []), $b];
    });
    if ($more || $by_hand) {
        $open = '<section class="wp-block-group more-media">';
        $heading = parse_blocks("<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">More evidence</h2>\n<!-- /wp:heading -->")[0];
        $inner = [$heading, ...array_map(fn($item) => $block($item, '', $claims[$item['claim_id']] ?? ''), $more), ...$by_hand];
        $blocks[] = [
            'blockName' => 'core/group', 'attrs' => ['tagName' => 'section', 'className' => 'more-media'], 'innerBlocks' => $inner,
            'innerHTML' => "$open</section>", 'innerContent' => [$open, ...array_fill(0, count($inner), null), '</section>'],
        ];
    }
    $saved = wp_update_post(wp_slash(['ID' => $entry->ID, 'post_content' => serialize_blocks($blocks)]), true);
    if (is_wp_error($saved)) WP_CLI::error($saved);
    WP_CLI::success(sprintf('%s: %d items beside the text, %d after it.', $slug, count($items) - count($more), count($more)));
}
