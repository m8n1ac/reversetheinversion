<?php
/** /search/?q=… looks through entries, their sources, blog posts and nothing else. */
defined('ABSPATH') || exit;

/** Published entries and posts matching every word of $q, title matches first. */
function rti_search(string $q): array {
    global $wpdb;
    $words = array_slice(preg_split('/\s+/u', trim($q), -1, PREG_SPLIT_NO_EMPTY), 0, 8);
    if (!$words) return [];
    $where = $title = [];
    foreach ($words as $w) {
        $like = '%' . $wpdb->esc_like($w) . '%';
        $where[] = $wpdb->prepare(
            "(p.post_title LIKE %s OR p.post_excerpt LIKE %s OR p.post_content LIKE %s
              OR EXISTS (SELECT 1 FROM $wpdb->postmeta m WHERE m.post_id = p.ID
                         AND m.meta_key IN ('_rti_sources','_rti_subtitle','_rti_topic') AND m.meta_value LIKE %s))",
            $like, $like, $like, $like
        );
        $title[] = $wpdb->prepare('(p.post_title LIKE %s)', $like);
    }
    $ids = $wpdb->get_col(
        "SELECT p.ID FROM $wpdb->posts p
         WHERE p.post_type IN ('entry','post') AND p.post_status = 'publish' AND p.post_password = '' AND " . implode(' AND ', $where) . "
         ORDER BY (" . implode(' + ', $title) . ") DESC, p.post_type ASC, p.menu_order ASC, p.post_date DESC LIMIT 100"
    );
    return array_map('get_post', $ids);
}

/** A short passage around the first match, with the matched words marked. */
function rti_search_snippet(WP_Post $post, string $q): string {
    $words = preg_split('/\s+/u', trim($q), -1, PREG_SPLIT_NO_EMPTY);
    $texts = [preg_replace('/\s*\[\d+\]/', '', html_entity_decode(wp_strip_all_tags(preg_replace('/<\/(p|h\d|li)>/', ' ', strip_shortcodes(excerpt_remove_blocks($post->post_content) ?: $post->post_content))), ENT_QUOTES))];
    foreach (rti_sources($post->ID) as $s) $texts[] = "Source: {$s['title']}. {$s['supports']}";
    $texts[] = $post->post_excerpt;
    $text = $texts[0];
    $at = false;
    foreach ($texts as $candidate) {
        $at = mb_stripos($candidate, $words[0]);
        if ($at !== false) { $text = $candidate; break; }
    }
    $text = trim(preg_replace('/\s+/u', ' ', $text));
    $at = (int) mb_stripos($text, $words[0]);
    $from = max(0, $at - 90);
    $cut = mb_substr($text, $from, 240);
    if ($from > 0) $cut = '… ' . preg_replace('/^\S*\s/u', '', $cut);
    if ($from + 240 < mb_strlen($text)) $cut = preg_replace('/\s\S*$/u', '', $cut) . ' …';
    $pattern = '/(' . implode('|', array_map(fn($w) => preg_quote(esc_html($w), '/'), $words)) . ')/iu';
    return preg_replace($pattern, '<mark>$1</mark>', esc_html($cut));
}

// WordPress's own ?s= search goes to the same page.
add_action('template_redirect', function () {
    if (is_search()) {
        wp_safe_redirect(add_query_arg('q', rawurlencode(get_search_query(false)), home_url('/search/')), 301);
        exit;
    }
});
