<?php
/**
 * Cited media beside the text of an entry: the "Cited media" block (rti/media).
 * The block sits right before the paragraph it supports. On wide screens it hangs in the margin, level with
 * that paragraph; on smaller screens it follows the paragraph.
 */
defined('ABSPATH') || exit;

const RTI_MEDIA_KINDS = [
    'image'          => 'Image',
    'document'       => 'Document',
    'video'          => 'Video',
    'audio'          => 'Audio',
    'x_post'         => 'X post',
    'instagram_post' => 'Instagram post',
];

const RTI_MEDIA_FIELDS = ['kind', 'side', 'embed', 'title', 'caption', 'creator', 'date', 'credit', 'source', 'alt', 'claim', 'ref', 'preview'];

add_action('init', function () {
    $dir = get_template_directory();
    wp_register_script('rti-media-block', get_template_directory_uri() . '/assets/media-block.js',
        ['wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render'], filemtime("$dir/assets/media-block.js"), true);
    wp_add_inline_script('rti-media-block', 'window.rtiMediaKinds = ' . wp_json_encode(RTI_MEDIA_KINDS) . ';', 'before');
    register_block_type('rti/media', [
        'api_version'           => 3,
        'title'                 => 'Cited media',
        'description'           => 'A picture, document, video or post with its citation. Place it right before the paragraph it supports.',
        'category'              => 'media',
        'icon'                  => 'format-image',
        'supports'              => ['html' => false, 'customClassName' => false],
        'attributes'            => ['picture' => ['type' => 'integer', 'default' => 0], 'kind' => ['type' => 'string', 'default' => 'image']]
            + array_fill_keys(RTI_MEDIA_FIELDS, ['type' => 'string', 'default' => '']),
        'editor_script_handles' => ['rti-media-block'],
        'render_callback'       => 'rti_media_figure',
    ]);
});

/** How an address plays on the site: ['type' => iframe|x|instagram, 'id' => …, 'poster' => …], or null when it can only be linked. */
function rti_player(string $url): ?array {
    if (preg_match('~^https://(?:www\.|m\.)?(?:youtube(?:-nocookie)?\.com/(?:embed/|shorts/|live/|watch\?(?:.*&)?v=)|youtu\.be/)([\w-]{11})~', $url, $m)) {
        $start = preg_match('~[?&](?:start|t)=(\d+)~', $url, $s) ? "&start=$s[1]" : '';
        return ['type' => 'iframe', 'id' => "https://www.youtube-nocookie.com/embed/$m[1]?autoplay=1&rel=0$start", 'poster' => "https://i.ytimg.com/vi/$m[1]/hqdefault.jpg"];
    }
    if (preg_match('~^https://archive\.org/embed/([\w.-]+)~', $url, $m)) return ['type' => 'iframe', 'id' => add_query_arg('autoplay', 1, $url), 'poster' => "https://archive.org/services/img/$m[1]"];
    if (preg_match('~^https://www\.c-span\.org/video/standalone/~', $url)) return ['type' => 'iframe', 'id' => $url, 'poster' => ''];
    if (preg_match('~^https://(?:www\.)?(?:x|twitter)\.com/\w+/status/(\d+)~', $url, $m)) return ['type' => 'x', 'id' => $m[1], 'poster' => ''];
    if (preg_match('~^https://www\.instagram\.com/(?:[\w.]+/)?(p|reel|tv)/([\w-]+)~', $url, $m)) return ['type' => 'instagram', 'id' => "https://www.instagram.com/$m[1]/$m[2]/", 'poster' => ''];
    return null;
}

const RTI_ICON_PLAY = '<span class="play" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.5v13l11-6.5z"/></svg></span>';
const RTI_ICON_ZOOM = '<span class="zoom" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M14 4h6v6M10 20H4v-6M20 4l-7 7M4 20l7-7"/></svg></span>';

/** One cited item. */
function rti_media_figure(array $a): string {
    $player = rti_player($a['embed']);
    $link = $a['source'] ?: $a['embed'];
    $title = esc_html($a['title']);
    $label = esc_attr($a['title'] ?: $a['caption']);
    $caption = preg_replace('~\[([^\]]+)\]\((https://[^\s)"]+)\)~', '<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>', esc_html($a['caption'])); // [words](https://…) is a link

    if ($player && $player['type'] !== 'iframe') {
        $frame = sprintf('<div class="frame post" data-%s="%s"><a class="open quote" href="%s" target="_blank" rel="noopener noreferrer"><q>%s</q><span>%s</span></a></div>',
            $player['type'], esc_attr($player['id']), esc_url($link), $title, esc_html($a['creator']));
    } elseif ($player) {
        $picture = $a['picture'] ? wp_get_attachment_image($a['picture'], 'medium_large', false, ['alt' => '', 'sizes' => RTI_MEDIA_SIZES])
            : ($player['poster'] && $a['preview'] !== 'plain' ? sprintf('<img src="%s" alt="" loading="lazy" decoding="async">', esc_url($player['poster'])) : "<span class=\"tile-title\">$title</span>");
        $frame = sprintf('<a class="frame open film" href="%s" data-iframe="%s" aria-label="Play: %s" target="_blank" rel="noopener noreferrer">%s%s</a>',
            esc_url($link), esc_url($player['id']), $label, $picture, RTI_ICON_PLAY);
    } elseif ($a['picture']) {
        $file = wp_get_attachment_url($a['picture']);
        $frame = wp_attachment_is('video', $a['picture'])
            ? sprintf('<a class="frame open film" href="%1$s" data-file="%1$s" aria-label="Play: %2$s">%3$s%4$s</a>', esc_url($file), $label, rti_first_frame($file), RTI_ICON_PLAY)
            : sprintf('<a class="frame open picture%s" href="%s" data-image="%s" aria-label="Enlarge: %s">%s%s</a>', $a['preview'] === 'whole' ? ' whole' : '', esc_url($file), esc_attr($a['kind']), $label,
                wp_get_attachment_image($a['picture'], 'medium_large', false, ['alt' => $a['alt'], 'sizes' => RTI_MEDIA_SIZES, 'style' => sprintf('max-width:%dpx', wp_get_attachment_metadata($a['picture'])['width'])]), RTI_ICON_ZOOM);
    } else {
        $frame = ''; // a source that can only be linked: its title leads the citation instead
    }

    $kind = ($frame ? RTI_MEDIA_KINDS[$a['kind']] : 'Linked ' . lcfirst(RTI_MEDIA_KINDS[$a['kind']])) . ($a['date'] ? ' · ' . $a['date'] : '');
    return sprintf('<figure class="ev%s">%s<figcaption><span class="ev-kind">%s</span>%s<span class="ev-caption">%s</span>%s<span class="ev-credit">%s <a href="%s" target="_blank" rel="noopener noreferrer">View source<span class="sr-only">: %s</span>&nbsp;&#8599;</a></span></figcaption></figure>',
        (in_array($a['side'], ['left', 'right'], true) ? " ev-$a[side]" : '') . ($frame ? '' : ' ev-link'), $frame, esc_html($kind), $frame ? '' : sprintf('<a class="ev-title" href="%s" target="_blank" rel="noopener noreferrer">%s</a>', esc_url($link), $title), $caption,
        $a['claim'] ? sprintf('<span class="ev-claim">On the passage: %s</span>', esc_html($a['claim'])) : '', esc_html($a['credit']), esc_url($link), $title);
}

const RTI_MEDIA_SIZES = '(min-width: 1280px) 22vw, (min-width: 640px) 45vw, 92vw';

/** A film's own opening frame, for films with no picture of their own. */
function rti_first_frame(string $file): string {
    return sprintf('<video src="%s#t=1" preload="metadata" muted playsinline aria-hidden="true"></video>', esc_url($file));
}

function rti_has_media(): bool {
    return !post_password_required() && has_block('rti/media');
}

// Items without a side of their own take the margins in turn, and each is tied to the paragraph it precedes.
add_filter('the_content', function (string $html): string {
    if (get_post_type() !== 'entry' || !is_singular('entry') || !in_the_loop()) return $html;
    $n = 0;
    $html = preg_replace_callback('/<figure class="ev(?! ev-(?:left|right))/', function ($m) use (&$n) {
        return $m[0] . ($n++ % 2 ? ' ev-right' : ' ev-left');
    }, $html);
    return preg_replace('~((?:<figure class="ev (?:(?!</figure>).)*+</figure>\s*)+)(<p\b(?:(?!</p>).)*+</p>)~s', '<div class="beside">$1$2</div>', $html);
}, 25);

// The viewer and the embeds load only on pages that show media.
add_action('wp_enqueue_scripts', function () {
    if (!(is_singular('entry') && rti_has_media()) && !is_post_type_archive('video') && !is_singular('video')) return;
    $file = '/assets/media.js';
    wp_enqueue_script('rti-media', get_template_directory_uri() . $file, [], filemtime(get_template_directory() . $file), ['strategy' => 'defer', 'in_footer' => true]);
});
