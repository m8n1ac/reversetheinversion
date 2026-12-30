<?php
/**
 * An entry's sources and its short Standard text: post meta that the block editor's sidebar panels and the REST API
 * both write. A source's number is its place in the list, and [3] in the entry's text or in its Standard text links to
 * source 3. The entry's picture is its featured image, which WordPress already offers in both places.
 * REST also writes what the "Entry details" box does, to the same places: subtitle and topic line as post meta, the entry
 * number (rti_number) and the years (rti_years) as fields of their own.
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

const RTI_LINE_MAX = 300; // characters in a subtitle or topic line

add_action('init', function () {
    foreach (['_rti_subtitle' => 'Shown under the title.', '_rti_topic' => 'Small caps line on cards.'] as $key => $description) {
        register_post_meta('entry', $key, [
            'type' => 'string', 'single' => true, 'description' => $description,
            'auth_callback' => fn($allowed, $key, $post_id) => current_user_can('edit_post', $post_id),
            'sanitize_callback' => 'sanitize_text_field',
            'show_in_rest' => ['schema' => ['maxLength' => RTI_LINE_MAX]],
        ]);
    }
});

add_action('rest_api_init', function () {
    // The number is the post's menu_order. It is written after everything else in the request has been accepted, so a refused
    // request never leaves a half-made draft with a number.
    register_rest_field('entry', 'rti_number', [
        'schema' => ['type' => 'integer', 'minimum' => 1, 'description' => 'Entry number, unique among published entries. 0 when read: not set yet.'],
        'get_callback' => fn($data) => get_post($data['id'])->menu_order,
        'update_callback' => function ($number, WP_Post $post) {
            if ((int) $number === get_post($post->ID)->menu_order) return true;
            $done = wp_update_post(['ID' => $post->ID, 'menu_order' => (int) $number], true);
            return is_wp_error($done) ? $done : true;
        },
    ]);
    // The timeline and the home page sort by the first and last year, so those stay two numbers in storage.
    register_rest_field('entry', 'rti_years', [
        'schema' => ['type' => 'string', 'description' => 'One year or a range, like 1967 or 1917–1959. Empty: not on the timeline.'],
        'get_callback' => function ($data) {
            [$from, $to] = [rti_meta($data['id'], 'year_start'), rti_meta($data['id'], 'year_end')];
            return $to === '' || $to === $from ? $from : "{$from}–{$to}";
        },
        'update_callback' => function ($years, WP_Post $post) {
            [$from, $to] = rti_parse_years($years);
            update_post_meta($post->ID, '_rti_year_start', $from);
            update_post_meta($post->ID, '_rti_year_end', $to);
        },
    ]);
});

/** "1917–1959" to ['1917', '1959'], "1967" to ['1967', '1967'], '' to ['', '']; null when it is none of these. */
function rti_parse_years(string $years): ?array {
    $years = trim($years);
    if ($years === '') return ['', ''];
    if (!preg_match('/^([1-9]\d{0,3})(?:\s*[-–—]\s*([1-9]\d{0,3}))?$/u', $years, $m)) return null;
    $to = $m[2] ?? $m[1];
    return (int) $to < (int) $m[1] ? null : [$m[1], $to];
}

// WordPress saves the post before it checks its meta. These are checked first, so a refused request changes nothing.
add_filter('rest_pre_insert_entry', function ($prepared, WP_REST_Request $request) {
    if (is_wp_error($prepared)) return $prepared;
    foreach (['_rti_subtitle', '_rti_topic'] as $key) {
        if (!isset($request['meta'][$key])) continue;
        $valid = rest_validate_value_from_schema($request['meta'][$key], ['type' => 'string', 'maxLength' => RTI_LINE_MAX], "meta.$key");
        if (is_wp_error($valid)) return new WP_Error('rest_invalid_param', $valid->get_error_message(), ['status' => 400]);
    }
    if (isset($request['rti_years']) && !rti_parse_years($request['rti_years'])) {
        return new WP_Error('rti_years_invalid', 'rti_years must be one year or a range from earlier to later, like 1967 or 1917–1959.', ['status' => 400]);
    }
    if (isset($request['rti_number'])) {
        $taken = get_posts([
            'post_type' => 'entry', 'post_status' => 'publish', 'numberposts' => 1, // drafts never hold a number
            'menu_order' => (int) $request['rti_number'], 'exclude' => [(int) $request['id']],
        ]);
        if ($taken) {
            return new WP_Error('rti_number_taken', sprintf('Entry number %d is already used by published entry ID %d.', $request['rti_number'], $taken[0]->ID), ['status' => 409]);
        }
    }
    return $prepared;
}, 10, 2);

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
