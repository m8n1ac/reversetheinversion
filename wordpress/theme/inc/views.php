<?php
/**
 * Two views of an entry. Extended is the entry's own text. Standard is a short version of it, loaded with
 * set-standard.php and kept with the entry as ['intro' => inline HTML, 'segments' => [...]].
 * An entry with no Standard text has one view and no switch.
 */
defined('ABSPATH') || exit;

const RTI_WORDS_PER_MINUTE = 230;

/** The top-level "three questions" segments of an entry's content, in order. */
function rti_segment_blocks(string $content): array {
    return array_values(array_filter(parse_blocks($content), fn($b) => ($b['attrs']['className'] ?? '') === 'segment'));
}

/** The cited pictures and films, and the firmament note, inside a block, in order. */
function rti_visuals(array $block): array {
    if ($block['blockName'] === 'core/shortcode' && str_contains($block['innerHTML'], '[firmament_note]')) return [$block];
    if ($block['blockName'] === 'rti/media') return !empty($block['attrs']['picture']) || rti_player($block['attrs']['embed'] ?? '') ? [$block] : [];
    return array_merge([], ...array_map('rti_visuals', $block['innerBlocks']));
}

/** The Standard view of the current entry, rendered like its full text, or '' when it has none. */
function rti_standard_html(WP_Post $entry): string {
    $standard = get_post_meta($entry->ID, '_rti_standard', true);
    if (!$standard) return '';
    $parts = rti_segment_blocks($entry->post_content);
    $blocks = ["<!-- wp:paragraph {\"className\":\"entry-intro\"} -->\n<p class=\"entry-intro\">{$standard['intro']}</p>\n<!-- /wp:paragraph -->"];
    $unused = array_map('rti_visuals', $parts); // each picture or film shows once, beside the first point that leads to its part
    foreach ($standard['segments'] as $s) {
        $visual = empty($unused[$s['part'] - 1]) ? null : array_shift($unused[$s['part'] - 1]);
        $quote = empty($s['quote']) ? '' : "\n\n<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\"><!-- wp:paragraph -->\n<p>{$s['quote']['text']}</p>\n<!-- /wp:paragraph --><cite>{$s['quote']['by']}</cite></blockquote>\n<!-- /wp:quote -->";
        $blocks[] = rti_segment_markup($s['heading'], $s['conditioned'], $s['truth'], $s['why'],
            $visual ? serialize_block($visual) . "\n\n" : '', $quote,
            sprintf('<p class="full-detail"><a href="#part-%d">Full detail <span aria-hidden="true">&rarr;</span></a></p>', $s['part']));
    }
    return apply_filters('the_content', implode("\n\n", $blocks));
}

/** Gives each segment of the full text the address Standard's "Full detail" links lead to. */
function rti_part_ids(string $html): string {
    $i = 0;
    return preg_replace_callback('/<section class="wp-block-group segment/', function () use (&$i) {
        return '<section id="part-' . ++$i . '" class="wp-block-group segment';
    }, $html);
}

function rti_minutes(string $html): int {
    return max(1, (int) ceil(str_word_count(wp_strip_all_tags($html)) / RTI_WORDS_PER_MINUTE));
}

/** An arrow to the neighboring entry, or an empty place for it at the first and last one. */
function rti_side_arrow(?WP_Post $entry, string $label, string $arrow): void {
    if (!$entry) {
        echo '<span class="side-arrow" aria-hidden="true"></span>';
        return;
    }
    $title = get_the_title($entry);
    printf('<a class="side-arrow" href="%s" aria-label="%s" title="%s">%s</a>',
        esc_url(get_permalink($entry)), esc_attr("$label: $title"), esc_attr($title), $arrow);
}

/** The bar under the site header: an arrow at each end and, when there are two views, the Standard / Extended switch. */
function rti_view_bar(?WP_Post $prev, ?WP_Post $next, ?array $minutes): void {
    ?>
<div class="view-bar">
  <div class="wide">
    <?php rti_side_arrow($prev, 'Previous entry', '&larr;'); ?>
    <?php if ($minutes) : ?>
    <p class="view-note"><span class="note-standard">You're reading the short version.</span><span class="note-extended">You're reading the full text.</span></p>
    <div class="view-switch" role="group" aria-label="How much to show">
      <button type="button" data-view-set="standard">Standard <small><?php echo $minutes[0]; ?> min</small></button>
      <button type="button" data-view-set="extended">Extended <small><?php echo $minutes[1]; ?> min</small></button>
    </div>
    <?php endif; ?>
    <?php rti_side_arrow($next, 'Next entry', '&rarr;'); ?>
  </div>
</div>
    <?php
}
