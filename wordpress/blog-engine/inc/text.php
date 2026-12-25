<?php
/**
 * The worker reads and writes a post as plain marked text:
 *   ## heading, ### subheading, > quote, - list item, *italic*, **bold**, [words](/link/), [3] for source 3.
 * Anything else in the post (a picture, a video) travels as {{keep:N}} and comes back untouched.
 */
defined('ABSPATH') || exit;

/** Inline HTML to marked text. */
function rtib_inline_to_text(string $html): string {
    $html = preg_replace(['~<(strong|b)\b[^>]*>(.*?)</\1>~is', '~<(em|i)\b[^>]*>(.*?)</\1>~is', '~<br\s*/?>~i'], ['**$2**', '*$2*', ' '], $html);
    $html = preg_replace_callback('~<a\b[^>]*href="([^"]*)"[^>]*>(.*?)</a>~is', fn($m) => "[$m[2]](" . str_replace(home_url(), '', $m[1]) . ')', $html);
    return trim(preg_replace('/\s+/u', ' ', html_entity_decode(wp_strip_all_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
}

/** Post content to marked text. */
function rtib_to_text(string $content): string {
    $out = [];
    foreach (parse_blocks($content) as $i => $b) {
        if (!$b['blockName'] && trim($b['innerHTML']) === '') continue;
        $out[] = match ($b['blockName']) {
            'core/heading' => (($b['attrs']['level'] ?? 2) === 2 ? '## ' : '### ') . rtib_inline_to_text($b['innerHTML']),
            'core/paragraph' => rtib_inline_to_text($b['innerHTML']),
            'core/quote' => '> ' . implode("\n> ", array_map(fn($p) => rtib_inline_to_text($p['innerHTML']), $b['innerBlocks'])),
            'core/list' => implode("\n", array_map(fn($li) => '- ' . rtib_inline_to_text($li['innerHTML']), $b['innerBlocks'])),
            default => "{{keep:$i}}",
        };
    }
    return implode("\n\n", array_filter($out, fn($t) => $t !== ''));
}

/** Marked text to inline HTML. Links lead to this site, or to an address the post already had. */
function rtib_inline_to_html(string $text, array $allowed_links): string {
    $html = htmlspecialchars($text, ENT_NOQUOTES);
    $html = preg_replace_callback('~\[([^\]]+)\]\(([^)\s]+)\)~', function ($m) use ($allowed_links) {
        $url = html_entity_decode($m[2]);
        $ok = preg_match('~^/(?!/)~', $url) || in_array($url, $allowed_links, true);
        return $ok ? sprintf('<a href="%s">%s</a>', esc_url($url), $m[1]) : $m[1];
    }, $html);
    return preg_replace(['~\*\*(.+?)\*\*~s', '~\*(.+?)\*~s'], ['<strong>$1</strong>', '<em>$1</em>'], $html);
}

/** Marked text to post content. $previous is the content that any {{keep:N}} points into. */
function rtib_to_blocks(string $text, string $previous = ''): string {
    preg_match_all('~href="([^"]+)"~', $previous, $links);
    $inline = fn(string $t) => rtib_inline_to_html(trim($t), array_map('html_entity_decode', $links[1]));
    $old = parse_blocks($previous);
    $out = [];
    foreach (preg_split('/\R\s*\R/', trim($text)) as $chunk) {
        $chunk = trim($chunk);
        if ($chunk === '') continue;
        if (preg_match('/^(#{2,3}) (.+)$/s', $chunk, $m)) {
            $level = strlen($m[1]);
            $out[] = sprintf("<!-- wp:heading%s -->\n<h%d class=\"wp-block-heading\">%s</h%d>\n<!-- /wp:heading -->", $level === 2 ? '' : ' {"level":3}', $level, $inline($m[2]), $level);
        } elseif (preg_match('/^\{\{keep:(\d+)\}\}$/', $chunk, $m)) {
            if (!isset($old[(int) $m[1]])) throw new RuntimeException("The new text points to a picture or video that isn't in the post ($chunk).");
            $out[] = trim(serialize_block($old[(int) $m[1]]));
        } elseif ($chunk[0] === '>') {
            $ps = array_map(fn($l) => "<!-- wp:paragraph -->\n<p>" . $inline(ltrim($l, '> ')) . "</p>\n<!-- /wp:paragraph -->", preg_split('/\R/', $chunk));
            $out[] = "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\">" . implode("\n\n", $ps) . "</blockquote>\n<!-- /wp:quote -->";
        } elseif (str_starts_with($chunk, '- ')) {
            $lis = array_map(fn($l) => "<!-- wp:list-item -->\n<li>" . $inline(preg_replace('/^- /', '', trim($l))) . "</li>\n<!-- /wp:list-item -->", preg_split('/\R(?=- )/', $chunk));
            $out[] = "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . implode("\n\n", $lis) . "</ul>\n<!-- /wp:list -->";
        } else {
            $out[] = "<!-- wp:paragraph -->\n<p>" . $inline(preg_replace('/\s*\R\s*/', ' ', $chunk)) . "</p>\n<!-- /wp:paragraph -->";
        }
    }
    return implode("\n\n", $out);
}
