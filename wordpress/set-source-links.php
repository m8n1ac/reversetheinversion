<?php
/**
 * Replaces four dead source links with working pages that carry the same facts, once:
 *   wp eval-file wordpress/set-source-links.php
 * Stops without saving anything if one of the old links isn't there exactly once.
 */
if (!defined('WP_CLI') || !WP_CLI) exit;

$changes = [ // entry => [old link => [new title, new link]]
    '17-weather' => [
        'https://archive-disarmament.unoda.org/enmod' => ['ENMOD Convention, full text (University of Minnesota Human Rights Library)', 'https://hrlibrary.umn.edu/peace/docs/conenvironmodification.html'],
        'https://stateaffairs.com/tennessee/agriculture/chemtrails-bill-signed' => ['LegiScan: Tennessee SB 2691, signed by the governor April 11, 2024', 'https://legiscan.com/TN/bill/SB2691/2023'],
    ],
    '35-jet-fuel' => [
        'https://ctie.monash.edu/hargrave/tatin.html' => ['Octave Chanute, Progress in Flying Machines, December 1892: Tatin\'s airplane', 'https://invention.psychology.msstate.edu/i/Chanute/library/Prog_Aero_Dec1892.html'],
    ],
    '38-vatican-three-popes' => [
        'https://www.catholic.com/encyclopedia/illuminati' => ['Catholic Encyclopedia: Illuminati (New Advent)', 'https://www.newadvent.org/cathen/07661b.htm'],
    ],
];

$save = [];
foreach ($changes as $slug => $links) {
    $entry = get_page_by_path($slug, OBJECT, 'entry') ?? WP_CLI::error("No entry at /episode/$slug/.");
    $sources = rti_sources($entry->ID);
    foreach ($links as $old => [$title, $url]) {
        $at = array_keys(array_column($sources, 'url'), $old, true);
        if (count($at) !== 1) WP_CLI::error("$slug: expected $old once; nothing saved.");
        $sources[$at[0]] = ['title' => $title, 'url' => $url] + $sources[$at[0]];
    }
    $save[$entry->ID] = $sources;
}
foreach ($save as $id => $sources) update_post_meta($id, '_rti_sources', wp_slash($sources));
WP_CLI::success('Four source links replaced.');
