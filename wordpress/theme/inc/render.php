<?php
/** Small helpers shared by the templates. */
defined('ABSPATH') || exit;

// The menu bar, in this order. The footer lists the same links and then RTI_FOOT_NAV.
const RTI_NAV = [
    '/timeline/' => 'Timeline',
    '/sources/'  => 'Sources',
    '/episodes/' => 'Archive',
    '/blog/'     => 'Blog',
    '/media/'    => 'Media',
    '/search/'   => 'Search',
];
const RTI_FOOT_NAV = [
    '/tags/'   => 'Themes',
    '/about/'  => 'About',
    '/rss.xml' => 'RSS',
];

function rti_pad(int $n): string {
    return str_pad((string) $n, 2, '0', STR_PAD_LEFT);
}

function rti_plural(int $n, string $one, string $many): string {
    return "$n " . ($n === 1 ? $one : $many);
}

/** aria-current and active state for a navigation path on this request. */
function rti_nav_active(string $path): bool {
    $here = wp_parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    return str_starts_with(trailingslashit($here), $path);
}

/** Standard page heading. */
function rti_page_header(string $eyebrow, string $title, string $lede = ''): void {
    printf('<header class="page-head"><p class="eyebrow">%s</p><h1 class="page-title">%s</h1>%s</header>',
        esc_html($eyebrow), esc_html($title), $lede ? '<p class="lede">' . wp_kses_post($lede) . '</p>' : '');
}

function rti_theme_chips(int $id): void {
    $themes = rti_themes($id);
    if (!$themes) return;
    echo '<ul class="chips" aria-label="Themes">';
    foreach ($themes as $t) printf('<li><a class="chip" href="%s">%s</a></li>', esc_url(get_term_link($t)), esc_html($t->name));
    echo '</ul>';
}

/** Archive rows, used by the archive and theme pages. */
function rti_entry_list(array $entries): void {
    echo '<ol class="entry-list">';
    foreach ($entries as $e) get_template_part('parts/entry-row', null, ['entry' => $e]);
    echo '</ol>';
}

/** Footnote links: turns [3] in the visible text of an entry into a link to source 3. */
function rti_cite(string $html, int $source_count): string {
    $parts = wp_html_split($html);
    foreach ($parts as &$part) {
        if ($part === '' || $part[0] === '<') continue;
        $part = preg_replace_callback('/\[(\d+)\]/', function ($m) use ($source_count) {
            $n = (int) $m[1];
            if ($n < 1 || $n > $source_count) return $m[0];
            return "<sup class=\"cite\"><a href=\"#source-$n\" role=\"doc-noteref\" aria-label=\"Source $n\">$n</a></sup>";
        }, $part);
    }
    return implode('', $parts);
}

/** Labels each segment "Segment 01 / 03" when an entry has more than one. */
function rti_number_segments(string $html): string {
    $open = '/<section class="wp-block-group segment[^"]*">/';
    $total = preg_match_all($open, $html);
    if ($total < 2) return $html;
    $i = 0;
    return preg_replace_callback($open, function ($m) use (&$i, $total) {
        $i++;
        return $m[0] . sprintf('<p class="segment-count">Segment <span>%s</span> / %s</p>', rti_pad($i), rti_pad($total));
    }, $html);
}

add_filter('the_content', function (string $html): string {
    if (get_post_type() !== 'entry' || !in_the_loop() || !is_singular('entry')) return $html;
    return rti_number_segments(rti_cite($html, count(rti_sources(get_the_ID()))));
}, 20);
