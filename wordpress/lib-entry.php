<?php
/** Puts one entry in content.json's format into WordPress. Used by import.php and add-entries.php. */
if (!defined('WP_CLI') || !WP_CLI) exit;

require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

/** Plain entry copy to inline HTML: escaped, with *italics* and [links](/to/this/site or https://elsewhere). */
function rti_import_inline(string $t): string {
    return preg_replace(['/\*([^*]+)\*/', '~\[([^\]]+)\]\(((?:/|https://)[^)"]+)\)~'], ['<em>$1</em>', '<a href="$2">$1</a>'], htmlspecialchars($t, ENT_NOQUOTES));
}

function rti_import_post(array $post): int {
    $post += ['post_status' => 'publish', 'post_author' => get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID'])[0]];
    $id = wp_insert_post(wp_slash($post), true);
    if (is_wp_error($id)) WP_CLI::error($id);
    return $id;
}

/** Copies a document scan into the Media Library and returns its image block. */
function rti_import_scan(array $scan, int $post_id): string {
    $source = __DIR__ . '/../public' . $scan['src'];
    $tmp = wp_tempnam(basename($source));
    copy($source, $tmp);
    $id = media_handle_sideload(['name' => basename($source), 'tmp_name' => $tmp], $post_id, $scan['caption']);
    if (is_wp_error($id)) WP_CLI::error($id);
    update_post_meta($id, '_wp_attachment_image_alt', wp_slash($scan['alt']));
    $attrs = wp_json_encode(['id' => $id, 'sizeSlug' => 'full', 'linkDestination' => 'custom', 'className' => 'scan'], JSON_UNESCAPED_SLASHES);
    $page = esc_url($scan['page']);
    return sprintf(
        "<!-- wp:image %s -->\n<figure class=\"wp-block-image size-full scan\"><a href=\"%s\" target=\"_blank\" rel=\"noreferrer noopener\"><img src=\"%s\" alt=\"%s\" class=\"wp-image-%d\"/></a><figcaption class=\"wp-element-caption\">%s<br>%s <a href=\"%s\" target=\"_blank\" rel=\"noreferrer noopener\">Full size</a></figcaption></figure>\n<!-- /wp:image -->",
        $attrs, $page, esc_url(wp_get_attachment_url($id)), esc_attr($scan['alt']), $id, rti_import_inline($scan['caption']), rti_import_inline($scan['credit']), $page
    );
}

/** Creates the entry, or replaces the one that already has its number, keeping its date. Themes must exist. */
function rti_import_entry(array $e, string $date): int {
    $existing = array_values(array_filter(rti_entries(['post_status' => 'any']), fn($p) => $p->menu_order === $e['n']))[0]->ID ?? 0;
    $id = rti_import_post([
        'ID' => $existing, 'post_type' => 'entry', 'post_name' => $e['slug'], 'post_title' => htmlspecialchars($e['title'], ENT_NOQUOTES),
        'post_excerpt' => $e['blurb'], 'menu_order' => $e['n'], 'post_date' => $existing ? get_post($existing)->post_date : $date,
    ]);
    $blocks = [];
    if ($e['intro']) $blocks[] = "<!-- wp:paragraph {\"className\":\"entry-intro\"} -->\n<p class=\"entry-intro\">" . rti_import_inline($e['intro']) . "</p>\n<!-- /wp:paragraph -->";
    if ($e['scan']) $blocks[] = rti_import_scan($e['scan'], $id);
    foreach ($e['topics'] as $t) {
        $blocks[] = rti_segment_markup(
            isset($t['heading']) ? rti_import_inline($t['heading']) : null,
            rti_import_inline($t['conditioned']), array_map('rti_import_inline', $t['truth']), rti_import_inline($t['why'])
        );
    }
    $set = wp_set_object_terms($id, array_map(fn($slug) => get_term_by('slug', $slug, 'entry_theme')->term_id, $e['themes']), 'entry_theme');
    if (is_wp_error($set)) WP_CLI::error($set);
    update_post_meta($id, '_rti_main_theme', get_term_by('slug', $e['main_theme'] ?? $e['themes'][0], 'entry_theme')->term_id);
    foreach (['subtitle' => $e['subtitle'], 'topic' => $e['topic'], 'year_start' => (string) $e['years'][0], 'year_end' => (string) $e['years'][1]] as $k => $v) {
        update_post_meta($id, "_rti_$k", wp_slash($v));
    }
    update_post_meta($id, '_rti_sources', wp_slash(array_map(fn($s) => $s + ['also' => []], $e['sources'])));
    wp_update_post(wp_slash(['ID' => $id, 'post_content' => implode("\n\n", $blocks)])); // last, so the search text includes everything
    return $id;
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
