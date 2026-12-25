<?php
/**
 * Work waiting for the worker (worker/worker.py), which asks for one job at a time.
 * A post's job is {kind: write|revise|check, state: queued|running|failed, at, note, error, hash} in _rtib_job.
 */
defined('ABSPATH') || exit;

const RTIB_PACES = [0 => 'Off', 1 => '1 draft a week', 2 => '2 drafts a week', 3 => '3 drafts a week', 7 => '1 draft a day'];
const RTIB_DEFAULT_PACE = 1;
const RTIB_WAITING_CAP = 3;   // no new automatic drafts while this many wait for a decision
const RTIB_MIN_IDEAS = 5;     // new ideas are found when fewer are left
const RTIB_IDEA_BATCH = 6;

function rtib_pace(): int {
    return (int) get_option('rtib_pace', RTIB_DEFAULT_PACE);
}

function rtib_queue(int $id, string $kind, string $note = ''): void {
    rtib_set($id, 'job', ['kind' => $kind, 'state' => 'queued', 'at' => time(), 'note' => $note]);
}

/** Starts researching and writing an idea. */
function rtib_start(int $id, string $why): void {
    if (rtib_stage($id) !== 'idea') throw new RuntimeException('Only a topic idea can be started.');
    rtib_move($id, 'draft', $why);
    rtib_queue($id, 'write');
}

/** Sends a written post back to the engine with a note. */
function rtib_request_changes(int $id, string $note): void {
    if (!in_array(rtib_stage($id), ['draft', 'review', 'approved'], true) || rtib_is_busy($id)) throw new RuntimeException('This post can’t be sent back right now.');
    if ($note === '') throw new RuntimeException('Say what should change.');
    rtib_move($id, 'draft', "Changes asked for: $note");
    rtib_unpublish($id);
    rtib_queue($id, 'revise', $note);
}

function rtib_with_job(string $state): array {
    return array_values(array_filter(
        get_posts(['post_type' => 'post', 'post_status' => 'any', 'numberposts' => -1, 'meta_key' => '_rtib_job', 'orderby' => 'ID', 'order' => 'ASC']),
        fn($p) => (rtib_get($p->ID, 'job')['state'] ?? '') === $state
    ));
}

/** The next job for the worker, marked as running, or null. */
function rtib_next_job(): ?array {
    // Only one worker runs at a time, so a job still marked as running belongs to one that died.
    foreach (rtib_with_job('running') as $p) rtib_fail($p->ID, 'The worker stopped before it finished.');
    $queued = rtib_with_job('queued');
    if (!$queued) rtib_autodraft();
    $queued = $queued ?: rtib_with_job('queued');
    if ($queued) {
        $id = $queued[0]->ID;
        $job = rtib_get($id, 'job');
        rtib_set($id, 'job', ['state' => 'running', 'at' => time(), 'hash' => rtib_hash($id)] + $job);
        return rtib_job_payload($id, $job);
    }
    $wanted = get_option('rtib_ideas_wanted');
    $low = rtib_pace() > 0 && count(rtib_posts('idea')) < RTIB_MIN_IDEAS && get_option('rtib_ideas_tried', 0) < time() - DAY_IN_SECONDS;
    if (!$wanted && !$low) return null;
    delete_option('rtib_ideas_error');
    update_option('rtib_ideas_tried', time(), false);
    return ['kind' => 'ideas', 'count' => RTIB_IDEA_BATCH, 'entries' => rtib_archive_digest(), 'taken' => rtib_taken_titles()];
}

/** Starts the oldest idea when the chosen pace says a draft is due. */
function rtib_autodraft(): void {
    $pace = rtib_pace();
    if (!$pace || (int) get_option('rtib_last_auto', 0) > time() - intdiv(WEEK_IN_SECONDS, $pace)) return;
    if (count(rtib_posts('draft')) + count(rtib_posts('review')) >= RTIB_WAITING_CAP) return;
    if (!$ideas = rtib_posts('idea', 1)) return;
    update_option('rtib_last_auto', time(), false);
    rtib_start($ideas[0]->ID, 'Research started on the weekly pace');
}

function rtib_job_payload(int $id, array $job): array {
    $p = get_post($id);
    $entry = get_post((int) get_post_meta($id, '_rtib_entry', true));
    if (!$entry) throw new RuntimeException("Post $id has no archive entry.");
    return [
        'id' => $id, 'kind' => $job['kind'], 'note' => $job['note'] ?? '',
        'title' => html_entity_decode($p->post_title), 'excerpt' => $p->post_excerpt, 'body' => rtib_to_text($p->post_content),
        'kept_text' => (object) rtib_kept_text($p->post_content),
        'brief' => (string) get_post_meta($id, '_rtib_brief', true),
        'sources' => rti_sources($id), 'weighed' => rtib_get($id, 'weighed'),
        'entry' => rtib_entry_digest($entry) + ['text' => rtib_entry_text($entry), 'sources' => rti_sources($entry->ID)],
        'links' => array_map(fn($e) => ['title' => html_entity_decode($e->post_title), 'path' => wp_parse_url(get_permalink($e), PHP_URL_PATH)], rti_entries()),
    ];
}

function rtib_entry_text(WP_Post $entry): string {
    return trim(preg_replace('/\n\s*\n+/', "\n\n", html_entity_decode(wp_strip_all_tags(preg_replace('~</(p|h2|h3|li)>~', "$0\n\n", $entry->post_content)), ENT_QUOTES)));
}

function rtib_entry_digest(WP_Post $e): array {
    return ['entry_id' => $e->ID, 'number' => $e->menu_order, 'title' => html_entity_decode($e->post_title), 'summary' => $e->post_excerpt, 'path' => wp_parse_url(get_permalink($e), PHP_URL_PATH)];
}

/** What the archive covers, for finding ideas: each entry's title, summary and segment headings, and how many posts it has already led to. */
function rtib_archive_digest(): array {
    $used = array_count_values(array_map(fn($p) => (int) get_post_meta($p->ID, '_rtib_entry', true), get_posts(['post_type' => 'post', 'post_status' => 'any', 'numberposts' => -1, 'meta_key' => '_rtib_stage'])));
    return array_map(function ($e) use ($used) {
        preg_match_all('~<h2[^>]*>(.*?)</h2>~s', $e->post_content, $m);
        return rtib_entry_digest($e) + ['segments' => array_map('wp_strip_all_tags', $m[1]), 'posts_so_far' => $used[$e->ID] ?? 0];
    }, rti_entries());
}

/** Every post and idea there has been, rejected ones too, so none comes back. */
function rtib_taken_titles(): array {
    return array_map(fn($p) => html_entity_decode($p->post_title), get_posts(['post_type' => 'post', 'post_status' => 'any', 'numberposts' => -1]));
}

function rtib_add_idea(string $title, int $entry_id, string $brief, string $why): int {
    if (get_post_type($entry_id) !== 'entry') throw new RuntimeException('Choose the archive entry this idea comes from.');
    if (trim($title) === '') throw new RuntimeException('An idea needs a title.');
    $id = wp_insert_post(wp_slash([
        'post_type' => 'post', 'post_status' => 'draft', 'post_title' => htmlspecialchars($title, ENT_NOQUOTES),
        'post_author' => get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID'])[0],
        'meta_input' => ['_rtib_stage' => 'idea', '_rtib_entry' => $entry_id, '_rtib_brief' => $brief],
    ]), true);
    if (is_wp_error($id)) throw new RuntimeException($id->get_error_message());
    rtib_log($id, $why);
    return $id;
}

/** Takes the worker's ideas, skipping any title already used. */
function rtib_save_ideas(array $ideas): int {
    delete_option('rtib_ideas_wanted');
    $key = fn($t) => sanitize_title($t);
    $taken = array_map($key, rtib_taken_titles());
    $added = 0;
    foreach ($ideas as $i) {
        if (in_array($key($i['title']), $taken, true) || get_post_type((int) $i['entry_id']) !== 'entry') continue;
        rtib_add_idea($i['title'], (int) $i['entry_id'], $i['brief'], 'Suggested from the archive');
        $taken[] = $key($i['title']);
        $added++;
    }
    return $added;
}

/** Takes a finished write, revise or check from the worker. */
function rtib_save_result(int $id, array $r): void {
    $job = rtib_get($id, 'job');
    if (($job['state'] ?? '') !== 'running') throw new RuntimeException("Post $id has no running job.");
    if ($job['hash'] !== rtib_hash($id)) {
        if ($job['kind'] !== 'check') throw new RuntimeException("Post $id changed while the engine rewrote it.");
        rtib_queue($id, 'check'); // edited meanwhile: the new version gets its own check
        return;
    }
    if ($job['kind'] !== 'check') {
        $content = rtib_to_blocks($r['body'], get_post($id)->post_content);
        define('RTIB_ENGINE_SAVE', true);
        kses_remove_filters(); // the text is escaped above, and kept blocks are the editor's own
        delete_post_meta($id, '_rtib_kept'); // reasons given for the old text don't carry over
        update_post_meta($id, '_rti_sources', wp_slash(rti_clean_sources(array_map(fn($s) => ['also' => ''] + $s, $r['sources']))));
        rtib_set($id, 'weighed', $r['weighed']);
        $result = wp_update_post(wp_slash([
            'ID' => $id, 'post_title' => htmlspecialchars($r['title'], ENT_NOQUOTES), 'post_excerpt' => sanitize_text_field($r['excerpt']),
            'post_name' => wp_unique_post_slug(sanitize_title($r['title']), $id, 'publish', 'post', 0), 'post_content' => $content,
        ]), true);
        if (is_wp_error($result)) throw new RuntimeException($result->get_error_message());
    }
    rtib_set($id, 'check', ['hash' => rtib_hash($id), 'at' => time()] + $r['check']);
    delete_post_meta($id, '_rtib_job');
    rtib_log($id, match ($job['kind']) { 'write' => 'Researched, written and checked', 'revise' => 'Rewritten to your note and checked', 'check' => 'Checked again' });
    rtib_settle($id);
}

function rtib_fail(int $id, string $error): void {
    rtib_set($id, 'job', ['state' => 'failed', 'error' => $error] + rtib_get($id, 'job'));
    rtib_log($id, "Stopped: $error");
}
