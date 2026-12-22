<?php
/**
 * Home page groups: gives each theme its one-line description and each entry its main theme.
 * Runs as part of import.php, and once on a copy set up before groups existed:
 *   wp eval-file wordpress/set-groups.php
 * Only fills in what is empty, so choices made in WordPress stay.
 */
if (!defined('WP_CLI') || !WP_CLI) exit;

$lines = [
    'intelligence' => 'Covert programs, disputed cases and what the agencies recorded.',
    'finance' => 'Central banking and the money behind political power.',
    'war' => 'How wars were financed, provoked and explained to the public.',
    'science-space' => 'The shape of the Earth, the Moon landings, weather programs and unexplained craft.',
    'public-health' => 'Experiments, additives and the research behind official advice.',
    'media' => 'How the press was used to shape what people believed.',
    'architecture-history' => 'Old buildings, underground works and the calendar we live by.',
    'religion' => 'How scripture and its interpreters shaped belief and policy.',
];
foreach ($lines as $slug => $line) {
    $term = get_term_by('slug', $slug, 'entry_theme');
    if ($term && $term->description === '') wp_update_term($term->term_id, 'entry_theme', ['description' => $line]);
}

$main = array_column(array_map(fn($e) => [$e['n'], $e['themes'][0]], json_decode(file_get_contents(__DIR__ . '/content.json'), true)['entries']), 1, 0);
$main = [4 => 'war', 31 => 'war'] + $main; // the two world wars
foreach (rti_entries(['post_status' => 'any']) as $e) {
    if (rti_meta($e->ID, 'main_theme') === '' && isset($main[$e->menu_order])) {
        update_post_meta($e->ID, '_rti_main_theme', get_term_by('slug', $main[$e->menu_order], 'entry_theme')->term_id);
    }
}
foreach (rti_groups(rti_entries()) as [$theme, $list]) WP_CLI::log(sprintf('%-28s %d', $theme->name ?? 'More entries', count($list)));
