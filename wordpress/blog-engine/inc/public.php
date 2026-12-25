<?php
/** What the engine adds to its posts on the site: linked citations, the claims table, the numbered sources and the way back to the archive. */
defined('ABSPATH') || exit;

add_filter('the_content', function (string $html): string {
    if (!is_singular('post') || !in_the_loop() || !is_main_query()) return $html;
    $id = get_the_ID();
    if (!rtib_stage($id) || !$sources = rti_sources($id)) return $html;
    $html = preg_replace('/\s+(?=\[\d+\])/', '', $html); // the number sits against its word
    return rti_cite($html, count($sources)) . rtib_weighed_html(rtib_get($id, 'weighed'), count($sources)) . rtib_archive_html($id) . rtib_sources_html($sources);
}, 20);

function rtib_weighed_html(array $claims, int $source_count): string {
    if (!$claims) return '';
    $rows = '';
    foreach ($claims as $c) {
        $rows .= sprintf('<li><span class="rtib-standing rtib-%s">%s</span><div><p class="rtib-claim">%s</p><p>%s</p></div></li>',
            esc_attr($c['standing']), esc_html(RTIB_STANDINGS[$c['standing']]), esc_html($c['claim']), rti_cite(preg_replace('/\s+(?=\[\d+\])/', '', esc_html($c['why'])), $source_count));
    }
    return "<section class=\"rtib-end\" aria-labelledby=\"claims-heading\"><h2 id=\"claims-heading\" class=\"band-title\">The claims, weighed</h2><ul class=\"rtib-weighed\">$rows</ul></section>";
}

function rtib_archive_html(int $id): string {
    $entry = get_post((int) get_post_meta($id, '_rtib_entry', true));
    if (!$entry || $entry->post_status !== 'publish') return '';
    return sprintf('<p class="rtib-archive">From the archive: <a href="%s">Entry %s, %s</a></p>', esc_url(get_permalink($entry)), rti_pad($entry->menu_order), esc_html(get_the_title($entry)));
}

function rtib_sources_html(array $sources): string {
    $rows = '';
    foreach ($sources as $i => $s) {
        $rows .= sprintf('<li id="source-%1$d"><span class="num">%1$d</span><div><a href="%2$s" target="_blank" rel="noopener noreferrer">%3$s</a><p><span class="kind%4$s">%5$s</span> <span>%6$s</span></p></div></li>',
            $i + 1, esc_url($s['url']), esc_html($s['title']), in_array($s['kind'], RTI_DOCUMENTARY, true) ? ' kind-gold' : '', esc_html(RTI_SOURCE_KINDS[$s['kind']]), esc_html($s['supports']));
    }
    return sprintf('<section id="sources" class="rtib-end" aria-labelledby="sources-heading"><h2 id="sources-heading" class="band-title">Sources <span>(%d)</span></h2><ol class="source-list" role="doc-endnotes">%s</ol></section>', count($sources), $rows);
}

// The review screen shows the post in a frame, without the admin bar.
add_filter('show_admin_bar', fn($show) => $show && ($_SERVER['HTTP_SEC_FETCH_DEST'] ?? '') !== 'iframe');

add_action('wp_enqueue_scripts', function () {
    if (is_singular('post') && rtib_stage(get_queried_object_id())) wp_enqueue_style('rtib', plugins_url('assets/post.css', __DIR__), ['rti'], filemtime(__DIR__ . '/../assets/post.css'));
}, 20);
