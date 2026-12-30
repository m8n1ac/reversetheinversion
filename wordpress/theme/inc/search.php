<?php
/** /search/?q=… looks through the visible words of entries, their sources and blog posts. */
defined('ABSPATH') || exit;

/** Keeps each entry's and post's visible words in one field, so search never sees markup. */
function rti_index(int $id): void {
    $post = get_post($id);
    if (!in_array($post->post_type, ['entry', 'post', 'video'], true)) return;
    $parts = [$post->post_title, rti_meta($id, 'subtitle'), $post->post_excerpt, rti_plain($post->post_content), rti_meta($id, 'topic')];
    foreach (rti_sources($id) as $s) $parts[] = rti_sentences("Source: {$s['title']}\n{$s['supports']}");
    $text = rti_sentences(html_entity_decode(implode("\n", $parts), ENT_QUOTES));
    update_post_meta($id, '_rti_search', wp_slash($text));
}
add_action('save_post', fn($id) => wp_is_post_revision($id) || rti_index($id), 20); // after the details box has saved
add_action('rest_after_insert_entry', fn($post) => rti_index($post->ID)); // REST and the editor write the sources after save_post

/** Block markup to plain text, one line per block and no footnote numbers. */
function rti_plain(string $html): string {
    $html = strip_shortcodes($html);
    $text = wp_strip_all_tags(preg_replace('/<(\/(p|h\d|li|td|th|figcaption|blockquote)|br\s*\/?)>/i', "\n", $html));
    return preg_replace('/\s*\[\d+\]/', '', $text);
}

/** Lines to running text: a line without closing punctuation gets a full stop, so a heading never runs into what follows. */
function rti_sentences(string $lines): string {
    $lines = array_filter(array_map(fn($l) => trim(preg_replace('/\s+/u', ' ', $l)), explode("\n", $lines)), 'strlen');
    return implode(' ', array_map(fn($l) => preg_match('/[.!?:;,…—][\'"’”)\]]*$/u', $l) ? $l : "$l.", $lines));
}

/** The words to look for, without surrounding quotes and punctuation. */
function rti_search_words(string $q): array {
    $words = array_map(fn($w) => preg_replace('/^[^\p{L}\p{N}]+|[^\p{L}\p{N}]+$/u', '', $w), preg_split('/\s+/u', $q));
    return array_slice(array_values(array_filter($words, 'strlen')), 0, 8);
}

/** Published entries and posts containing every word, title matches first. */
function rti_search(string $q): array {
    global $wpdb;
    $words = rti_search_words($q);
    if (!$words) return [];
    $where = $title = [];
    foreach ($words as $w) {
        $like = '%' . $wpdb->esc_like($w) . '%';
        $where[] = $wpdb->prepare('m.meta_value LIKE %s', $like);
        $title[] = $wpdb->prepare('(p.post_title LIKE %s)', $like);
    }
    return array_map('get_post', $wpdb->get_col(
        "SELECT p.ID FROM $wpdb->posts p JOIN $wpdb->postmeta m ON m.post_id = p.ID AND m.meta_key = '_rti_search'
         WHERE p.post_type IN ('entry','post','video') AND p.post_status = 'publish' AND p.post_password = '' AND " . implode(' AND ', $where) . '
         ORDER BY (' . implode(' + ', $title) . ') DESC, p.post_type ASC, p.menu_order ASC, p.post_date DESC LIMIT 100'
    ));
}

/** A short passage around the first match, with the matched words marked. */
function rti_search_snippet(WP_Post $post, string $q): string {
    $words = rti_search_words($q);
    $text = get_post_meta($post->ID, '_rti_search', true);
    // The title is already shown above the passage, so look past it when the word appears again.
    $title_end = mb_strlen($post->post_title);
    $at = mb_stripos($text, $words[0], min($title_end, mb_strlen($text)));
    $from = $at === false ? $title_end : max($title_end, $at - 90);
    $cut = ltrim(mb_substr($text, $from, 240), '. ');
    if ($from > $title_end) $cut = '… ' . preg_replace('/^\S*\s/u', '', $cut);
    if ($from + 240 < mb_strlen($text)) $cut = preg_replace('/\s\S*$/u', '', $cut) . ' …';
    $pattern = '/(' . implode('|', array_map(fn($w) => preg_quote($w, '/'), $words)) . ')/iu';
    $html = '';
    foreach (preg_split($pattern, $cut, -1, PREG_SPLIT_DELIM_CAPTURE) as $i => $piece) {
        $html .= $i % 2 ? '<mark>' . esc_html($piece) . '</mark>' : esc_html($piece);
    }
    return $html;
}

// WordPress's own ?s= search goes to the same page.
add_action('template_redirect', function () {
    if (is_search()) {
        wp_safe_redirect(add_query_arg('q', rawurlencode(get_search_query(false)), home_url('/search/')), 301);
        exit;
    }
});
