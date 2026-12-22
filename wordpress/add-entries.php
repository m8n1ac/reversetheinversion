<?php
/**
 * Adds entries from a JSON file: a list in the same format as content.json's "entries".
 *   wp eval-file wordpress/add-entries.php /path/to/entries.json
 * An entry with a number already in use replaces that entry, and its old address leads to the new one.
 */
if (!defined('WP_CLI') || !WP_CLI) exit;
require __DIR__ . '/lib-entry.php';

$file = $args[0] ?? WP_CLI::error('Give the path of the JSON file.');
foreach (json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR) as $e) {
    $id = rti_import_entry($e, current_time('mysql'));
    WP_CLI::log(sprintf('Entry %02d: %s', $e['n'], get_permalink($id)));
}
WP_CLI::success('Done.');
