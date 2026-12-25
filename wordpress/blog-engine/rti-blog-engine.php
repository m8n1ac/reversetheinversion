<?php
/**
 * Plugin Name: Reverse the Inversion blog engine
 * Description: Turns the archive's entries into researched, cited blog drafts that wait for approval. It never publishes on its own.
 * Version: 1.0
 * Requires PHP: 8.1
 *
 * Works with the reverse-the-inversion theme, whose source list and [3] citations it reuses.
 */
defined('ABSPATH') || exit;

require __DIR__ . '/inc/text.php';       // a post's text as plain marked text, and back to blocks
require __DIR__ . '/inc/lifecycle.php';  // stages, checks, approval and the publishing guard
require __DIR__ . '/inc/queue.php';      // work for the worker: ideas, drafts, revisions, checks
require __DIR__ . '/inc/public.php';     // sources, claims and the archive link on a published post
if (is_admin()) require __DIR__ . '/inc/admin.php';
if (defined('WP_CLI') && WP_CLI) require __DIR__ . '/inc/cli.php';
