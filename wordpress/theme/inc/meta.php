<?php
/**
 * An entry's sources and its short Standard text: post meta that the block editor's sidebar panels and the REST API
 * both write. A source's number is its place in the list, and [3] in the entry's text or in its Standard text links to
 * source 3. The entry's picture is its featured image, which WordPress already offers in both places.
 */
defined('ABSPATH') || exit;

add_action('init', function () {
    $object = fn(array $properties, array $required = []) => [
        'type' => 'object', 'properties' => $properties, 'required' => $required, 'additionalProperties' => false,
    ];
    $text = ['type' => 'string'];
    $can_edit = fn($allowed, $key, $post_id) => current_user_can('edit_post', $post_id);

    register_post_meta('entry', '_rti_sources', [
        'type' => 'array', 'single' => true,
        'description' => 'Numbered sources in display order. A source\'s number is its place in the list, starting at 1.',
        'auth_callback' => $can_edit,
        'sanitize_callback' => 'rti_clean_sources',
        'show_in_rest' => ['schema' => ['items' => $object([
            'title'    => $text,
            'url'      => $text,
            'kind'     => ['type' => 'string', 'enum' => array_keys(RTI_SOURCE_KINDS)],
            'supports' => $text, // the note shown under the source
            'also'     => ['type' => 'array', 'items' => $object(['title' => $text, 'url' => $text], ['url'])], // more copies
        ], ['title'])]],
    ]);

    register_post_meta('entry', '_rti_standard', [
        'type' => 'object', 'single' => true,
        'description' => 'The short Standard view. Text is inline HTML and may cite sources, like [3]. Empty: the entry has one view.',
        'auth_callback' => $can_edit,
        'sanitize_callback' => 'rti_clean_standard',
        'show_in_rest' => ['schema' => $object([
            'intro'    => $text,
            'segments' => ['type' => 'array', 'items' => $object([
                'part'        => ['type' => 'integer', 'minimum' => 1], // the segment of the full text this leads to
                'heading'     => $text,
                'conditioned' => $text,
                'truth'       => ['type' => 'array', 'items' => $text],
                'why'         => $text,
                'quote'       => ['type' => ['object', 'null']] + $object(['text' => $text, 'by' => $text], ['text', 'by']),
            ], ['part', 'heading', 'conditioned', 'truth', 'why'])],
        ])],
    ]);
});

/** Sanitised source rows with every field present; rows with no title and no link are dropped. */
function rti_clean_sources(mixed $rows): array {
    $out = [];
    foreach (is_array($rows) ? $rows : [] as $row) {
        $title = sanitize_text_field($row['title'] ?? '');
        $url = esc_url_raw(trim($row['url'] ?? ''), ['http', 'https']);
        if ($title === '' && $url === '') continue;
        $also = [];
        foreach ($row['also'] ?? [] as $a) {
            $u = esc_url_raw(trim($a['url'] ?? ''), ['http', 'https']);
            if ($u) $also[] = ['title' => sanitize_text_field($a['title'] ?? '') ?: 'copy', 'url' => $u];
        }
        $out[] = [
            'title' => $title ?: $url, 'url' => $url,
            'kind' => isset(RTI_SOURCE_KINDS[$row['kind'] ?? '']) ? $row['kind'] : 'reference',
            'supports' => sanitize_text_field($row['supports'] ?? ''), 'also' => $also,
        ];
    }
    return $out;
}

/** Standard text with only inline markup left in it, or [] when nothing is filled in. */
function rti_clean_standard(mixed $standard): array {
    $inline = fn($t) => wp_kses(trim((string) $t), ['a' => ['href' => true, 'target' => true, 'rel' => true], 'em' => [], 'strong' => [], 'i' => [], 'b' => [], 'br' => []]);
    $standard = is_array($standard) ? $standard : [];
    $segments = array_map(fn($s) => [
        'part' => max(1, (int) ($s['part'] ?? 1)),
        'heading' => $inline($s['heading'] ?? ''),
        'conditioned' => $inline($s['conditioned'] ?? ''),
        'truth' => array_values(array_filter(array_map($inline, $s['truth'] ?? []), 'strlen')),
        'why' => $inline($s['why'] ?? ''),
        'quote' => empty($s['quote']['text']) ? null : ['text' => $inline($s['quote']['text']), 'by' => $inline($s['quote']['by'] ?? '')],
    ], array_values($standard['segments'] ?? []));
    $intro = $inline($standard['intro'] ?? '');
    return $intro === '' && !$segments ? [] : ['intro' => $intro, 'segments' => $segments];
}

// WordPress sends registered fields of a password-protected post to everyone. Its page hides them, so REST does too.
add_filter('rest_prepare_entry', function (WP_REST_Response $response, WP_Post $post) {
    if ($post->post_password !== '' && !current_user_can('edit_post', $post->ID)) unset($response->data['meta']);
    return $response;
}, 10, 2);

add_action('enqueue_block_editor_assets', function () {
    if (get_current_screen()?->post_type !== 'entry') return;
    $file = '/assets/entry-panels.js';
    wp_enqueue_script('rti-entry-panels', get_template_directory_uri() . $file, ['wp-plugins', 'wp-editor', 'wp-element', 'wp-components', 'wp-data'], filemtime(get_template_directory() . $file), true);
    $kinds = array_map(fn($value, $label) => compact('value', 'label'), array_keys(RTI_SOURCE_KINDS), RTI_SOURCE_KINDS);
    wp_add_inline_script('rti-entry-panels', 'window.rtiSourceKinds = ' . wp_json_encode($kinds, JSON_HEX_TAG) . ';', 'before');
});
