<?php
/** Titles, descriptions, share cards, structured data, feed and sitemap. */
defined('ABSPATH') || exit;

add_filter('document_title_separator', fn() => '—');
add_filter('document_title_parts', function (array $parts): array {
    $title = match (true) {
        is_front_page() => 'Home',
        is_post_type_archive('entry') => 'Archive',
        is_post_type_archive('video') => 'Media',
        default => $parts['title'],
    };
    $entry = is_singular('entry') ? 'Entry ' . rti_pad(get_queried_object()->menu_order) : '';
    return array_filter([$title, $entry, $parts['page'] ?? '', get_bloginfo('name')]);
});

/** Description for the current page. */
function rti_description(): string {
    $entries = fn() => (int) wp_count_posts('entry')->publish;
    if (is_front_page()) return 'Reverse the Inversion — The record reconsidered. Almost everything you KNOW is a LIE';
    if (is_post_type_archive('entry')) return "All {$entries()} entries of the Reverse the Inversion archive. Alternative historical accounts in structured entries.";
    if (is_tax('entry_theme')) return rti_plural(get_queried_object()->count, 'Reverse the Inversion entry', 'Reverse the Inversion entries') . ' on ' . mb_strtolower(get_queried_object()->name) . '.';
    if (is_home()) return 'The Reverse the Inversion blog.';
    if (is_post_type_archive('video')) return 'The Reverse the Inversion video blog.';
    if (is_singular()) return wp_strip_all_tags(get_the_excerpt(get_queried_object()));
    return get_bloginfo('description');
}

/** Share picture: [url, width, height, alt]. Featured image, then the entry's own card, then the site card (always, for the home page). */
function rti_share_image(): array {
    if (is_singular() && !is_front_page()) {
        $post = get_queried_object();
        if ($img = get_the_post_thumbnail_url($post, 'full')) {
            $meta = wp_get_attachment_metadata(get_post_thumbnail_id($post));
            return [$img, $meta['width'] ?? 0, $meta['height'] ?? 0, get_the_title()];
        }
        $card = "/og/{$post->post_name}.png";
        if ($post->post_type === 'entry' && file_exists(ABSPATH . $card)) return [home_url($card), 1200, 630, get_the_title()];
    }
    return [home_url('/og.png'), 1200, 630, 'Reverse the Inversion. A glass prism above its inverted gold outline. Everything you were taught. The record reconsidered.'];
}

function rti_canonical(): string {
    return home_url(user_trailingslashit(strtok($GLOBALS['wp']->request, '?')));
}

add_action('wp_head', function () {
    if (is_404()) return;
    $title = wp_get_document_title();
    $desc = rti_description();
    [$img, $w, $h, $alt] = rti_share_image();
    $url = rti_canonical();
    if (!is_singular()) printf("<link rel=\"canonical\" href=\"%s\">\n", esc_url($url));
    printf("<meta name=\"description\" content=\"%s\">\n", esc_attr($desc));
    $og = [
        'og:type' => is_singular(['entry', 'post']) ? 'article' : 'website',
        'og:site_name' => get_bloginfo('name'),
        'og:title' => $title, 'og:description' => $desc, 'og:url' => $url, 'og:image' => $img,
        'og:image:width' => $w, 'og:image:height' => $h,
        'og:image:alt' => $alt,
    ];
    if (is_singular('post')) $og['article:published_time'] = get_the_date('c');
    foreach (array_filter($og) as $k => $v) printf("<meta property=\"%s\" content=\"%s\">\n", $k, esc_attr($v));
    foreach (['card' => 'summary_large_image', 'title' => $title, 'description' => $desc, 'image' => $img] as $k => $v) {
        printf("<meta name=\"twitter:%s\" content=\"%s\">\n", $k, esc_attr($v));
    }
    foreach (rti_json_ld($url, $img) as $data) {
        echo '<script type="application/ld+json">' . wp_json_encode($data, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "</script>\n";
    }
}, 5);

function rti_json_ld(string $url, string $img): array {
    $site = ['@type' => 'WebSite', 'name' => 'Reverse the Inversion', 'url' => home_url('/')];
    if (is_front_page()) {
        return [['@context' => 'https://schema.org'] + $site + ['potentialAction' => [
            '@type' => 'SearchAction', 'target' => home_url('/search/?q={search_term_string}'), 'query-input' => 'required name=search_term_string',
        ]]];
    }
    if (!is_singular(['entry', 'post'])) return [];
    $post = get_queried_object();
    $is_entry = $post->post_type === 'entry';
    $title = html_entity_decode(get_the_title($post), ENT_QUOTES);
    $article = [
        '@context' => 'https://schema.org', '@type' => $is_entry ? 'Article' : 'BlogPosting', 'headline' => $title,
        'description' => rti_description(), 'url' => $url, 'image' => $img, 'isPartOf' => $site,
    ];
    if ($is_entry) {
        $article['alternativeHeadline'] = rti_meta($post->ID, 'subtitle');
        $article['citation'] = array_map(fn($s) => array_filter(['@type' => 'CreativeWork', 'name' => $s['title'], 'url' => $s['url']]), rti_sources($post->ID));
    } else {
        $article['datePublished'] = get_the_date('c', $post);
        $article['dateModified'] = get_the_modified_date('c', $post);
    }
    $crumbs = [['Home', home_url('/')], $is_entry ? ['Archive', home_url('/episodes/')] : ['Blog', home_url('/blog/')], [$title, $url]];
    return [$article, ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => array_map(
        fn($c, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1]], $crumbs, array_keys($crumbs)
    )]];
}

// /rss.xml keeps its address and now carries entries and blog posts together.
add_action('init', fn() => add_rewrite_rule('^rss\.xml$', 'index.php?feed=rss2&rti_all=1', 'top'));
add_filter('query_vars', fn($vars) => [...$vars, 'rti_all']);
add_filter('redirect_canonical', fn($to) => get_query_var('rti_all') ? false : $to);
add_action('pre_get_posts', function (WP_Query $q) {
    if ($q->is_main_query() && $q->get('rti_all')) {
        $q->set('post_type', ['entry', 'post']);
        $q->set('posts_per_rss', 50);
        $q->set('ignore_sticky_posts', true);
    }
});
add_filter('the_title_rss', function (string $title): string {
    return get_post_type() === 'entry' ? 'Entry ' . rti_pad(get_post()->menu_order) . ": $title" : $title;
});
// The site has one feed: every other feed address leads to it.
add_action('template_redirect', function () {
    if (is_feed() && !get_query_var('rti_all')) {
        wp_safe_redirect(home_url('/rss.xml'), 301);
        exit;
    }
}, 0);
// This server runs PHP with cgi.fix_pathinfo off, which leaves PHP_SELF empty. WordPress then fills it with the
// requested address, takes every unknown address for its own script and redirects to the home page instead of a 404.
$_SERVER['PHP_SELF'] = $_SERVER['SCRIPT_NAME'];
// The feed names the site as author, never the login.
add_filter('the_author', fn($name) => is_feed() ? get_bloginfo('name') : $name);
add_filter('the_generator', '__return_empty_string');
// Browsers are pointed at the one combined feed.
remove_action('wp_head', 'feed_links', 2);
remove_action('wp_head', 'feed_links_extra', 3);
add_action('wp_head', fn() => printf("<link rel=\"alternate\" type=\"application/rss+xml\" title=\"Reverse the Inversion\" href=\"%s\">\n", esc_url(home_url('/rss.xml'))));

// Sitemap: WordPress's own, with the archive page, without authors, categories and post tags.
add_filter('wp_sitemaps_add_provider', fn($provider, $name) => $name === 'users' ? false : $provider, 10, 2);
add_filter('wp_sitemaps_taxonomies', fn($t) => array_diff_key($t, ['category' => 1, 'post_tag' => 1]));
add_action('init', fn() => wp_register_sitemap_provider('archive', new class extends WP_Sitemaps_Provider {
    public function __construct() { $this->name = 'archive'; $this->object_type = 'archive'; }
    public function get_url_list($page_num, $object_subtype = '') { return [['loc' => home_url('/episodes/')], ['loc' => home_url('/media/')]]; }
    public function get_max_num_pages($object_subtype = '') { return 1; }
}));
// The old sitemap addresses lead to the new one.
add_action('template_redirect', function () {
    if (in_array($GLOBALS['wp']->request, ['sitemap-index.xml', 'sitemap-0.xml'], true)) {
        wp_safe_redirect(home_url('/wp-sitemap.xml'), 301);
        exit;
    }
}, 0);
