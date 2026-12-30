<?php
/**
 * The owner's notes of Dec 30: hides entries 15, 22, 25, 26 and 27 (kept as drafts) and retitles 23 and 40.
 *   wp eval-file wordpress/set-night-notes.php --user=darrin
 * Every entry is checked by number and title before anything is written. To bring one back, publish it again.
 */
if (!defined('WP_CLI') || !WP_CLI) exit;
if (!current_user_can('unfiltered_html')) WP_CLI::error('Run with --user=darrin.');

$hide = [15 => 'Fluoridation and the Aluminum Industry', 22 => 'COINTELPRO and the Burglary That Exposed It',
    25 => 'Operation Gladio and the Armies That Stayed Behind', 26 => 'The Business Plot and the General Who Refused',
    27 => 'Human Radiation Experiments and Project Sunshine'];
$retitle = [23 => ['Iraq WMD and the Curveball Source', 'Manufactured Source'],
    40 => ['The Hidden Element: Aether and the Last Reset', 'The Hidden Element: Aether, Free Energy and the Last Reset']];

$live = [];
foreach (rti_entries() as $p) $live[$p->menu_order] = $p;

$changes = [];
foreach ($hide as $n => $title) {
    if (($live[$n]->post_title ?? '') !== $title) WP_CLI::error("No published entry $n titled \"$title\". Nothing written.");
    $changes[] = ['ID' => $live[$n]->ID, 'post_status' => 'draft'];
}
foreach ($retitle as $n => [$old, $new]) {
    if (($live[$n]->post_title ?? '') !== $old) WP_CLI::error("No published entry $n titled \"$old\". Nothing written.");
    $changes[] = ['ID' => $live[$n]->ID, 'post_title' => $new];
}
foreach ($changes as $c) {
    $done = wp_update_post(wp_slash($c), true);
    if (is_wp_error($done)) WP_CLI::error($done);
}
WP_CLI::success('Hidden 15, 22, 25, 26, 27; retitled 23 and 40. Published entries: ' . count(rti_entries()));
