<?php
/** Small helpers shared by the templates. */
defined('ABSPATH') || exit;

// The menu bar, in this order. The footer lists the same links and then RTI_FOOT_NAV.
const RTI_NAV = [
    '/timeline/' => 'Timeline',
    '/episodes/' => 'Data',
    '/blog/'     => 'Blog',
    '/media/'    => 'Media',
    '/sources/'  => 'Sources',
    '/search/'   => 'Search',
];
const RTI_FOOT_NAV = [
    '/tags/'   => 'Themes',
    '/about/'  => 'About',
    '/rss.xml' => 'RSS',
];

/** A picture and a few words that lead to one of the sites. */
function rti_site_box(string $url, string $picture, string $alt, string $title, string $go): string {
    return sprintf('<a class="map-box" href="%s">'
        . '<img src="%s" width="820" height="547" alt="%s" loading="lazy" decoding="async">'
        . '<span class="map-words"><strong>%s</strong>'
        . '<span class="map-go">%s<span aria-hidden="true">&nbsp;&rarr;</span></span></span></a>',
        esc_url($url), esc_url(get_theme_file_uri($picture)), esc_attr($alt), esc_html($title), esc_html($go));
}

const RTI_VAULT_ALT = 'The flat earth under a hammered vault of glass with water above it, sun, moon and stars inside, standing on stone pillars in the great deep';

function rti_firmament_box(): string {
    return rti_site_box('https://firmament.reversetheinversion.com/', 'assets/firmament-vault.webp', RTI_VAULT_ALT,
        'The single largest inversion of all time', 'Explore the Firmament');
}

function rti_covenant_box(): string {
    return rti_site_box('https://covenant.reversetheinversion.com/', 'assets/covenant-scroll.webp',
        'An open scroll of Greek scripture, Galatians 3:24 to 29, lit by a flame', 'The promise to Abraham stands', 'Enter the Covenant');
}

function rti_awareness_box(): string {
    return rti_site_box('https://discernedawareness.com/', 'assets/cross-infinity.webp',
        'A glowing cross standing before an infinity loop of dark stone', 'Knowing is the key', 'Enter Discerned Awareness');
}

// [firmament_note] in an entry: the box, the owner's note and a direct link to the 3D model.
add_shortcode('firmament_note', fn() => '<div class="firmament-note">' . rti_firmament_box()
    . '<p>I believe this is the lynchpin to all their lies, so I created a dedicated site specifically for this topic. '
    . '<a href="https://firmament.reversetheinversion.com/map/">Open the 3D flat earth model &rarr;</a></p></div>');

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

/** An entry's card on the home page. */
function rti_home_card(WP_Post $e): void {
    ?>
        <a class="card" href="<?php echo esc_url(get_permalink($e)); ?>">
          <span class="num"><?php echo rti_pad($e->menu_order); ?></span>
          <h4><?php echo esc_html(get_the_title($e)); ?></h4>
          <p class="topic"><?php echo esc_html(rti_meta($e->ID, 'topic')); ?></p>
          <p class="blurb"><?php echo esc_html($e->post_excerpt); ?></p>
          <span class="more">Examine <span>&rarr;</span></span>
        </a>
    <?php
}

/** The entry set apart at the top of The Files, with its doors into the Firmament. */
function rti_lead_card(WP_Post $e): void {
    ?>
    <article class="lead-entry">
      <a class="lead-picture" href="<?php echo esc_url(get_permalink($e)); ?>" tabindex="-1" aria-hidden="true">
        <img src="<?php echo esc_url(get_theme_file_uri('assets/firmament-vault.webp')); ?>" width="1640" height="1094" alt="" decoding="async">
      </a>
      <div class="lead-words">
        <p class="eyebrow"><?php echo rti_pad($e->menu_order); ?> &middot; The lynchpin</p>
        <h3><a href="<?php echo esc_url(get_permalink($e)); ?>"><?php echo esc_html(get_the_title($e)); ?></a></h3>
        <p class="blurb"><?php echo esc_html($e->post_excerpt); ?></p>
        <ul class="lead-links">
          <li><a class="lead-go" href="<?php echo esc_url(get_permalink($e)); ?>">Examine &rarr;</a></li>
          <li><a href="https://firmament.reversetheinversion.com/">The Firmament &rarr;</a></li>
          <li><a href="https://firmament.reversetheinversion.com/map/">3D flat earth model &rarr;</a></li>
        </ul>
      </div>
    </article>
    <?php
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
