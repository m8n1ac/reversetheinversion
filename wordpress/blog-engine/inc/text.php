<?php
/**
 * The worker reads and writes a post as plain marked text:
 *   ## heading, ### subheading, > quote, - list item, *italic*, **bold**, [words](/link/), [3] for source 3.
 * Any other block (a picture, a table, a numbered or nested list, a signed quote) travels as {{keep:N}} and comes back
 * untouched; its words go along separately, so the check reads them too.
 */
defined('ABSPATH') || exit;

/** Inline HTML to marked text. */
function rtib_inline_to_text(string $html): string {
    $html = preg_replace(['~<(strong|b)\b[^>]*>(.*?)</\1>~is', '~<(em|i)\b[^>]*>(.*?)</\1>~is', '~<br\s*/?>~i'], ['**$2**', '*$2*', ' '], $html);
    $html = preg_replace_callback('~<a\b[^>]*href="([^"]*)"[^>]*>(.*?)</a>~is', fn($m) => "[$m[2]](" . str_replace(home_url(), '', $m[1]) . ')', $html);
    return trim(preg_replace('/\s+/u', ' ', html_entity_decode(wp_strip_all_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
}

/** One block as marked text, or null when marked text can't hold it. */
function rtib_block_to_text(array $b): ?string {
    $only = fn(string $name) => $b['innerBlocks'] && !array_filter($b['innerBlocks'], fn($i) => $i['blockName'] !== $name || $i['innerBlocks']);
    return match (true) {
        $b['blockName'] === 'core/heading' && in_array($b['attrs']['level'] ?? 2, [2, 3], true) => (($b['attrs']['level'] ?? 2) === 2 ? '## ' : '### ') . rtib_inline_to_text($b['innerHTML']),
        $b['blockName'] === 'core/paragraph' => rtib_inline_to_text($b['innerHTML']),
        $b['blockName'] === 'core/quote' && $only('core/paragraph') && !str_contains($b['innerHTML'], '<cite') => '> ' . implode("\n> ", array_map(fn($p) => rtib_inline_to_text($p['innerHTML']), $b['innerBlocks'])),
        $b['blockName'] === 'core/list' && $only('core/list-item') && empty($b['attrs']['ordered']) => implode("\n", array_map(fn($li) => '- ' . rtib_inline_to_text($li['innerHTML']), $b['innerBlocks'])),
        default => null,
    };
}

/** Post content to marked text. */
function rtib_to_text(string $content): string {
    $out = [];
    foreach (parse_blocks($content) as $i => $b) {
        if (!$b['blockName'] && trim($b['innerHTML']) === '') continue;
        $out[] = rtib_block_to_text($b) ?? "{{keep:$i}}";
    }
    return implode("\n\n", array_filter($out, fn($t) => $t !== ''));
}

/** The words inside the blocks that travel as {{keep:N}}: [N => text]. */
function rtib_kept_text(string $content): array {
    $out = [];
    foreach (parse_blocks($content) as $i => $b) {
        if (rtib_block_to_text($b) !== null) continue;
        $words = preg_replace('~</(p|li|td|th|h[1-6]|figcaption|cite)>~i', "$0\n", serialize_block($b));
        if ($text = trim(preg_replace('/\s*\n\s*/', "\n", html_entity_decode(wp_strip_all_tags($words), ENT_QUOTES | ENT_HTML5, 'UTF-8')))) $out[$i] = $text;
    }
    return $out;
}

/** Marked text to inline HTML. Links lead to this site, or to an address the post already had. */
function rtib_inline_to_html(string $text, array $allowed_links): string {
    $html = htmlspecialchars($text, ENT_NOQUOTES);
    $html = preg_replace_callback('~\[([^\]]+)\]\(((?:[^()\s]|\([^()\s]*\))*)\)~', function ($m) use ($allowed_links) {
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

    // Runs of lines of the same kind form one block; a blank line ends the run.
    $runs = [];
    $last = '';
    foreach (preg_split('/\R/', $text) as $line) {
        $line = trim($line);
        [$kind, $words] = match (true) {
            $line === '' || $line === '>' => ['', ''],
            (bool) preg_match('/^(#{2,3})\s+(.+)$/', $line, $m) => ['h' . strlen($m[1]), $m[2]],
            (bool) preg_match('/^\{\{keep:(\d+)\}\}$/', $line, $m) => ['keep', $m[1]],
            $line[0] === '>' => ['quote', ltrim(substr($line, 1))],
            (bool) preg_match('/^[-*]\s+(.+)$/', $line, $m) => ['list', $m[1]],
            default => ['p', $line],
        };
        if ($kind && $kind === $last && in_array($kind, ['p', 'quote', 'list'], true)) $runs[array_key_last($runs)][1][] = $words;
        elseif ($kind) $runs[] = [$kind, [$words]];
        $last = $kind;
    }

    $wrap = fn(string $tag, string $name, string $html) => "<!-- wp:$name -->\n<$tag>$html</$tag>\n<!-- /wp:$name -->";
    $out = [];
    foreach ($runs as [$kind, $lines]) {
        $out[] = match ($kind) {
            'h2' => "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . $inline($lines[0]) . "</h2>\n<!-- /wp:heading -->",
            'h3' => "<!-- wp:heading {\"level\":3} -->\n<h3 class=\"wp-block-heading\">" . $inline($lines[0]) . "</h3>\n<!-- /wp:heading -->",
            'keep' => isset($old[(int) $lines[0]]) ? trim(serialize_block($old[(int) $lines[0]])) : throw new RuntimeException("The new text points to a picture or table that isn't in the post ({{keep:$lines[0]}})."),
            'quote' => "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\">" . implode("\n\n", array_map(fn($l) => $wrap('p', 'paragraph', $inline($l)), $lines)) . "</blockquote>\n<!-- /wp:quote -->",
            'list' => "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . implode("\n\n", array_map(fn($l) => $wrap('li', 'list-item', $inline($l)), $lines)) . "</ul>\n<!-- /wp:list -->",
            'p' => $wrap('p', 'paragraph', $inline(implode(' ', $lines))),
        };
    }
    return implode("\n\n", $out);
}
