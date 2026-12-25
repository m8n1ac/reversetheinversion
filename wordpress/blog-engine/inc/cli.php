<?php
/** What the worker calls. None of these can approve or publish. */
defined('ABSPATH') || exit;

WP_CLI::add_command('rti-blog', new class {
    /** Prints the next job as JSON, or nothing. */
    public function next(): void {
        if ($job = rtib_next_job()) WP_CLI::line(wp_json_encode($job, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    /** Saves a finished job. Reads its result as JSON from standard input. <id> is the post, or "ideas". */
    public function save(array $args): void {
        $r = json_decode(file_get_contents('php://stdin'), true, 512, JSON_THROW_ON_ERROR);
        try {
            if ($args[0] === 'ideas') WP_CLI::success(rtib_save_ideas($r['ideas']) . ' ideas added.');
            else {
                rtib_save_result((int) $args[0], $r);
                WP_CLI::success("Post $args[0] saved, now in " . RTIB_STAGES[rtib_stage((int) $args[0])] . '.');
            }
        } catch (RuntimeException $e) {
            WP_CLI::error($e->getMessage());
        }
    }

    /** Records that a job stopped. Reads the reason from standard input. */
    public function fail(array $args): void {
        $why = trim(file_get_contents('php://stdin'));
        if ($args[0] === 'ideas') {
            delete_option('rtib_ideas_wanted');
            update_option('rtib_ideas_error', $why, false);
        } else rtib_fail((int) $args[0], $why);
    }

    /** Asks for new ideas, starts an idea, or sends a draft back: wp rti-blog ask ideas | ask <id> | ask <id> "<what to change>" */
    public function ask(array $args): void {
        try {
            if ($args[0] === 'ideas') update_option('rtib_ideas_wanted', 1, false);
            elseif (isset($args[1])) rtib_request_changes((int) $args[0], $args[1]);
            else rtib_start((int) $args[0], 'Research started');
        } catch (RuntimeException $e) {
            WP_CLI::error($e->getMessage());
        }
        WP_CLI::success('Queued.');
    }

    /** Lists every engine post with its stage and what holds it back. */
    public function status(): void {
        $rows = [];
        foreach (RTIB_STAGES as $stage => $label) foreach (rtib_posts($stage) as $p) {
            $rows[] = ['id' => $p->ID, 'stage' => $label, 'wp_status' => $p->post_status, 'title' => $p->post_title, 'job' => rtib_get($p->ID, 'job')['state'] ?? '', 'holds' => in_array($stage, ['draft', 'review'], true) ? implode(' ', rtib_blockers($p->ID)) : ''];
        }
        WP_CLI\Utils\format_items('table', $rows, ['id', 'stage', 'wp_status', 'title', 'job', 'holds']);
    }
});
