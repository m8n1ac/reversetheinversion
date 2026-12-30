<?php
/**
 * Entries live at /episode/<slug>/, listed at /episodes/ and grouped by theme at /tags/<theme>/.
 * The entry number is the post's menu_order. The short summary is its excerpt.
 */
defined('ABSPATH') || exit;

const RTI_SOURCE_KINDS = [
    'primary'     => 'Primary document',
    'official'    => 'Official record',
    'court'       => 'Court record',
    'legislative' => 'Congressional or parliamentary record',
    'research'    => 'Research',
    'book'        => 'Book',
    'journalism'  => 'Journalism',
    'proponent'   => 'Proponent argument',
    'reference'   => 'Reference',
];
/** Kinds that carry their own authority get the gold badge. */
const RTI_DOCUMENTARY = ['primary', 'official', 'court', 'legislative'];

// The home page: the entry set apart at the top of The Files, and two entries shown side by side as one story.
const RTI_HOME_LEAD = 2;
const RTI_HOME_PAIR = [12, 40];

const RTI_QUESTIONS = [
    'conditioned' => 'What were we conditioned to believe?',
    'truth'       => 'What is the actual truth?',
    'why'         => 'Why?',
];

add_action('init', function () {
    register_post_type('entry', [
        'labels' => [
            'name' => 'Entries', 'singular_name' => 'Entry', 'add_new' => 'Add new entry', 'add_new_item' => 'Add new entry',
            'edit_item' => 'Edit entry', 'new_item' => 'New entry', 'view_item' => 'View entry',
            'all_items' => 'All entries', 'search_items' => 'Search entries', 'not_found' => 'No entries found',
        ],
        'public'       => true,
        'show_in_rest' => true,
        'menu_icon'    => 'dashicons-media-document',
        'menu_position' => 4,
        'supports'     => ['title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'custom-fields'], // custom-fields: REST carries the fields of inc/meta.php
        'has_archive'  => 'episodes',
        'rewrite'      => ['slug' => 'episode', 'with_front' => false, 'feeds' => false],
        'template'     => array_merge(
            [['core/paragraph', ['className' => 'entry-intro', 'placeholder' => 'Opening paragraph. Cite sources by number, like [1].']]],
            [rti_segment_template()]
        ),
    ]);

    register_taxonomy('entry_theme', 'entry', [
        'labels' => [
            'name' => 'Themes', 'singular_name' => 'Theme', 'add_new_item' => 'Add new theme',
            'edit_item' => 'Edit theme', 'all_items' => 'All themes',
        ],
        'public'            => true,
        'hierarchical'      => true,
        'show_in_rest'      => true,
        'show_admin_column' => true,
        'rewrite'           => ['slug' => 'tags', 'with_front' => false],
    ]);

    // "Three questions" pattern, for adding another segment to an entry.
    register_block_pattern_category('rti', ['label' => 'Reverse the Inversion']);
    register_block_pattern('rti/segment', [
        'title'      => 'Segment: the three questions',
        'categories' => ['rti'],
        'postTypes'  => ['entry'],
        'content'    => rti_segment_markup('Segment heading', 'What people were taught.', ['The counter-record, with sources [1].'], 'Who benefits, and how.'),
    ]);
});

/** Starting blocks for a new entry's first segment. */
function rti_segment_template(): array {
    $inner = [['core/heading', ['level' => 2, 'placeholder' => 'Segment heading']]];
    foreach (RTI_QUESTIONS as $key => $label) {
        $inner[] = ['core/group', ['className' => "q q-$key"], [
            ['core/heading', ['level' => 3, 'className' => 'q-label', 'content' => $label]],
            ['core/paragraph', []],
        ]];
    }
    return ['core/group', ['tagName' => 'section', 'className' => 'segment'], $inner];
}

/** Block markup for one segment. $texts hold inline HTML; $lead and $tail are blocks before and after the truth paragraphs, $foot ends the segment. */
function rti_segment_markup(?string $heading, string $conditioned, array $truth, string $why, string $lead = '', string $tail = '', string $foot = ''): string {
    $paras = ['conditioned' => [$conditioned], 'truth' => $truth, 'why' => [$why]];
    $out = "<!-- wp:group {\"tagName\":\"section\",\"className\":\"segment\"} -->\n<section class=\"wp-block-group segment\">";
    if ($heading !== null) {
        $out .= "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">$heading</h2>\n<!-- /wp:heading -->\n\n";
    }
    foreach (RTI_QUESTIONS as $key => $label) {
        $out .= "<!-- wp:group {\"className\":\"q q-$key\"} -->\n<div class=\"wp-block-group q q-$key\">"
            . "<!-- wp:heading {\"level\":3,\"className\":\"q-label\"} -->\n<h3 class=\"wp-block-heading q-label\">$label</h3>\n<!-- /wp:heading -->\n\n"
            . ($key === 'truth' ? $lead : '')
            . implode("\n\n", array_map(fn($p) => "<!-- wp:paragraph -->\n<p>$p</p>\n<!-- /wp:paragraph -->", $paras[$key]))
            . ($key === 'truth' ? $tail : '')
            . "</div>\n<!-- /wp:group -->\n\n";
    }
    return rtrim($out) . "$foot</section>\n<!-- /wp:group -->";
}

/** All published entries in number order. */
function rti_entries(array $args = []): array {
    return get_posts($args + [
        'post_type' => 'entry', 'numberposts' => -1, 'has_password' => is_admin() ? null : false,
        'orderby' => ['menu_order' => 'ASC', 'date' => 'ASC'],
    ]);
}

/** Sources of an entry: [title, url, kind, supports, also => [[title, url], …]]. */
function rti_sources(int $id): array {
    return get_post_meta($id, '_rti_sources', true) ?: [];
}

function rti_meta(int $id, string $key): string {
    return (string) get_post_meta($id, "_rti_$key", true);
}

/** Themes of an entry, in the order the themes were created. */
function rti_themes(int $id): array {
    return wp_get_object_terms($id, 'entry_theme', ['orderby' => 'term_id']);
}

/** The theme an entry is grouped under on the home page: the one chosen for it, or else its first theme. */
function rti_main_theme(int $id): ?WP_Term {
    $themes = rti_themes($id);
    $chosen = (int) rti_meta($id, 'main_theme');
    foreach ($themes as $t) if ($t->term_id === $chosen) return $t;
    return $themes[0] ?? null;
}

/** Entries grouped by main theme, the themes in alphabetical order, each group by the year its story starts: [[WP_Term|null, entries], …]. Entries with no theme come last. */
function rti_groups(array $entries): array {
    $groups = [];
    foreach (get_terms(['taxonomy' => 'entry_theme', 'orderby' => 'name']) as $t) $groups[$t->term_id] = [$t, []];
    $groups[0] = [null, []];
    $year = fn($e) => (int) (rti_meta($e->ID, 'year_start') ?: 9999);
    usort($entries, fn($a, $b) => $year($a) <=> $year($b) ?: $a->menu_order <=> $b->menu_order);
    foreach ($entries as $e) $groups[rti_main_theme($e->ID)?->term_id ?? 0][1][] = $e;
    return array_values(array_filter($groups, fn($g) => $g[1]));
}

/** Up to three other entries sharing the most themes, nearest number first on ties. */
function rti_related(WP_Post $entry): array {
    $mine = wp_get_object_terms($entry->ID, 'entry_theme', ['fields' => 'ids']);
    if (!$mine) return [];
    $scored = [];
    foreach (rti_entries(['exclude' => [$entry->ID]]) as $other) {
        $shared = count(array_intersect($mine, wp_get_object_terms($other->ID, 'entry_theme', ['fields' => 'ids'])));
        if ($shared) $scored[] = [$other, $shared, abs($other->menu_order - $entry->menu_order)];
    }
    usort($scored, fn($a, $b) => $b[1] <=> $a[1] ?: $a[2] <=> $b[2]);
    return array_column(array_slice($scored, 0, 3), 0);
}

// Archive and theme pages list every entry in number order.
add_action('pre_get_posts', function (WP_Query $q) {
    if (is_admin() || !$q->is_main_query() || $q->is_feed()) return;
    if ($q->is_post_type_archive('entry') || $q->is_tax('entry_theme')) {
        $q->set('posts_per_page', -1);
        $q->set('orderby', ['menu_order' => 'ASC', 'date' => 'ASC']);
    }
});
