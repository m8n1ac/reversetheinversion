<?php
/**
 * Topic idea → Draft → In review → Approved → Published → Retired, or Rejected.
 *
 * The stage is kept in _rtib_stage. Until a post is published WordPress holds it as a draft, or as a scheduled post
 * once approved for a later date. Only a signed-in person can approve, and approval is tied to the exact version
 * that passed the claims check: rtib_guard() stops every other way of publishing an engine post.
 */
defined('ABSPATH') || exit;

const RTIB_STAGES = [
    'review'    => 'In review',
    'idea'      => 'Topic ideas',
    'draft'     => 'Drafts',
    'approved'  => 'Approved',
    'published' => 'Published',
    'rejected'  => 'Rejected',
    'retired'   => 'Retired',
];
const RTIB_STANDINGS = ['documented' => 'Documented', 'disputed' => 'Disputed', 'unproven' => 'Unproven', 'false' => 'False'];
const RTIB_CAP = 'manage_options'; // approving is the owner's alone

function rtib_stage(int $id): string {
    return (string) get_post_meta($id, '_rtib_stage', true);
}

function rtib_get(int $id, string $key): array {
    return get_post_meta($id, "_rtib_$key", true) ?: [];
}

function rtib_set(int $id, string $key, array|string $value): void {
    update_post_meta($id, "_rtib_$key", wp_slash($value));
}

function rtib_log(int $id, string $what): void {
    $who = wp_get_current_user()->display_name ?: 'Engine';
    rtib_set($id, 'log', [...rtib_get($id, 'log'), ['at' => time(), 'who' => $who, 'what' => $what]]);
}

/** Moves a post to a stage and records why. */
function rtib_move(int $id, string $stage, string $what): void {
    if (!isset(RTIB_STAGES[$stage])) throw new InvalidArgumentException("Unknown stage $stage");
    rtib_set($id, 'stage', $stage);
    rtib_log($id, $what);
}

/** Fingerprint of everything a reader will see. A check and an approval belong to one fingerprint. */
function rtib_hash(int $id): string {
    $p = get_post($id);
    $sources = array_map(fn($s) => [$s['title'], $s['url'], $s['kind'], $s['supports']], rti_sources($id));
    return md5(wp_json_encode([$p->post_title, $p->post_excerpt, $p->post_content, $sources, rtib_get($id, 'weighed')]));
}

/** Checked sentences that failed and weren't kept with a reason: [index => item]. */
function rtib_failed_claims(int $id): array {
    $kept = rtib_get($id, 'kept');
    return array_filter(rtib_get($id, 'check')['claims'] ?? [], fn($c) => $c['verdict'] !== 'supported' && !isset($kept[md5($c['sentence'])]));
}

/** How many sentences in the latest check failed and stay on the editor's word. */
function rtib_kept_count(int $id): int {
    $kept = rtib_get($id, 'kept');
    return count(array_filter(rtib_get($id, 'check')['claims'] ?? [], fn($c) => $c['verdict'] !== 'supported' && isset($kept[md5($c['sentence'])])));
}

/** True while a job for this post is waiting or running. */
function rtib_is_busy(int $id): bool {
    return in_array(rtib_get($id, 'job')['state'] ?? '', ['queued', 'running'], true);
}

/** True while the engine is replacing the text, when a hand edit would be lost. */
function rtib_is_rewriting(int $id): bool {
    $job = rtib_get($id, 'job');
    return ($job['state'] ?? '') === 'running' && $job['kind'] !== 'check';
}

/** Why a post can't be approved yet. Empty means it can. */
function rtib_blockers(int $id): array {
    $p = get_post($id);
    $check = rtib_get($id, 'check');
    $out = [];
    if ($job = rtib_get($id, 'job')) return [$job['state'] === 'failed' ? 'The last run stopped: ' . $job['error'] : 'The engine is working on it.'];
    if (trim($p->post_content) === '') return ['It hasn’t been written yet.'];
    if (trim($p->post_title) === '') $out[] = 'It has no title.';
    if (trim($p->post_excerpt) === '') $out[] = 'It has no summary.';
    if (!$check || $check['hash'] !== rtib_hash($id)) return [...$out, 'This version hasn’t been checked yet.'];
    foreach ($check['sources'] as $s) if (!$s['ok']) $out[] = "Source {$s['n']} failed: {$s['note']}";
    foreach ($check['problems'] as $problem) $out[] = $problem;
    if ($n = count(rtib_failed_claims($id))) $out[] = $n === 1 ? '1 sentence failed the claims check.' : "$n sentences failed the claims check.";
    return $out;
}

/** Puts a checked post in front of the reviewer, or leaves it in Drafts when something still fails. */
function rtib_settle(int $id): void {
    if (rtib_stage($id) !== 'draft') return;
    if (!rtib_blockers($id)) rtib_move($id, 'review', 'Passed every check and moved to In review');
}

/** Approves the version the reviewer had on screen ($seen is its rtib_hash), to publish now or at $when. */
function rtib_approve(int $id, string $seen, ?DateTimeImmutable $when): void {
    if (!current_user_can(RTIB_CAP)) throw new RuntimeException('Only a signed-in editor can approve a post.');
    if (rtib_stage($id) !== 'review') throw new RuntimeException('Only a post in review can be approved.');
    if (!hash_equals(rtib_hash($id), $seen)) throw new RuntimeException('Not approved: the post changed after you opened it. This is the new version.');
    if ($b = rtib_blockers($id)) throw new RuntimeException('Not approved: ' . implode(' ', $b));
    $now = current_datetime();
    $later = $when && $when > $now;
    $date = ($later ? $when : $now)->format('Y-m-d H:i:s');
    rtib_set($id, 'approval', ['hash' => rtib_hash($id), 'user' => get_current_user_id(), 'at' => time()]);
    rtib_move($id, 'approved', $later ? 'Approved, to publish on ' . wp_date('M j, Y, g:i A', $when->getTimestamp()) : 'Approved');
    $result = wp_update_post(['ID' => $id, 'post_status' => $later ? 'future' : 'publish', 'post_date' => $date, 'post_date_gmt' => get_gmt_from_date($date), 'edit_date' => true], true);
    if (is_wp_error($result)) throw new RuntimeException($result->get_error_message());
}

/** Takes a post off the site or off the schedule, back to a WordPress draft. */
function rtib_unpublish(int $id): void {
    delete_post_meta($id, '_rtib_approval');
    if (get_post_status($id) !== 'draft') wp_update_post(['ID' => $id, 'post_status' => 'draft']);
}

/** True when this version of the post carries a person's approval. */
function rtib_is_approved(int $id): bool {
    $a = rtib_get($id, 'approval');
    return $a && $a['hash'] === rtib_hash($id);
}

// The guard: an engine post goes live, or on the schedule, only with an approval for the version in the database.
add_filter('wp_insert_post_data', function (array $data, array $postarr) {
    $id = (int) ($postarr['ID'] ?? 0);
    if (!$id || !rtib_stage($id)) return $data;
    $now = get_post($id);
    $approved = rtib_is_approved($id) && wp_unslash($data['post_content']) === $now->post_content && wp_unslash($data['post_title']) === $now->post_title;
    if (in_array($data['post_status'], ['publish', 'future', 'private'], true) && $now->post_status !== 'publish' && !$approved) $data['post_status'] = 'draft';
    return $data;
}, 20, 2);

// The same rule in the WordPress editor, said out loud.
add_filter('rest_pre_insert_post', function ($prepared, WP_REST_Request $request) {
    $id = (int) ($prepared->ID ?? 0);
    if (!$id || !rtib_stage($id)) return $prepared;
    if (rtib_is_rewriting($id)) return new WP_Error('rtib_busy', 'The blog engine is rewriting this post. Edit it once it’s back.', ['status' => 409]);
    $now = get_post_status($id);
    if (in_array($prepared->post_status ?? $now, ['publish', 'future', 'private'], true) && $now !== 'publish' && ($prepared->post_status ?? $now) !== $now) {
        return new WP_Error('rtib_approve', 'Save your changes here, then approve the post on the Blog engine screen.', ['status' => 409]);
    }
    return $prepared;
}, 10, 2);

// A scheduled post whose approval no longer matches doesn't go out.
add_action('publish_future_post', function (int $id) {
    if (rtib_stage($id) && !rtib_is_approved($id)) {
        rtib_move($id, 'draft', 'Taken off the schedule: it changed after it was approved');
        rtib_unpublish($id);
        rtib_queue($id, 'check');
    }
}, 1);

// The stage follows what WordPress does to the post.
add_action('transition_post_status', function (string $new, string $old, WP_Post $post) {
    $id = $post->ID;
    $stage = rtib_stage($id);
    if (!$stage || $new === $old) return;
    if ($new === 'publish' && rtib_is_approved($id)) rtib_move($id, 'published', 'Published');
    elseif ($new === 'publish') {
        rtib_move($id, 'draft', 'Taken straight back down: something other than an approval tried to publish it');
        rtib_unpublish($id);
    } elseif ($stage === 'published' || ($stage === 'approved' && $new !== 'future')) {
        rtib_move($id, 'draft', $stage === 'published' ? 'Taken off the site in WordPress' : 'Taken off the schedule in WordPress');
        delete_post_meta($id, '_rtib_approval');
        rtib_settle($id);
    }
}, 10, 3);

// An edit in the WordPress editor makes a new version, so the check runs again. A live post stays live meanwhile.
add_action('wp_after_insert_post', function (int $id, WP_Post $post) {
    if (defined('RTIB_ENGINE_SAVE') || wp_is_post_revision($id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) return;
    $stage = rtib_stage($id);
    $check = rtib_get($id, 'check');
    if (!in_array($stage, ['draft', 'review', 'approved', 'published'], true) || !$check || rtib_is_busy($id) || $check['hash'] === rtib_hash($id)) return;
    rtib_log($id, 'Edited by hand; the claims check runs again');
    rtib_queue($id, 'check');
    if ($stage !== 'published') {
        rtib_set($id, 'stage', 'draft');
        rtib_unpublish($id);
    }
}, 20, 2);

// In WordPress's own Posts list, say where an engine post stands.
add_filter('display_post_states', function (array $states, WP_Post $post) {
    $stage = rtib_stage($post->ID);
    return $stage && $stage !== 'published' ? ['rtib' => 'Blog engine: ' . RTIB_STAGES[$stage]] : $states;
}, 10, 2);

// An engine draft has no Publish button in the WordPress editor; approval has one place.
add_action('enqueue_block_editor_assets', function () {
    $id = (int) ($GLOBALS['post']->ID ?? 0);
    if (!$id || !rtib_stage($id) || get_post_status($id) !== 'draft') return;
    wp_register_style('rtib-editor', false);
    wp_enqueue_style('rtib-editor');
    wp_add_inline_style('rtib-editor', '.editor-post-publish-panel__toggle, .editor-post-publish-button__button { display: none !important; }');
    wp_add_inline_script('wp-editor', sprintf("wp.domReady(() => wp.data.dispatch('core/notices').createInfoNotice('Save your changes here. You approve the post on the Blog engine screen.', { isDismissible: false, actions: [{ label: 'Go there', url: %s }] }));", wp_json_encode(admin_url("admin.php?page=rti-blog&post=$id"))));
});

/** Engine posts in a stage, newest change first; ideas oldest first, the order they're drafted in. */
function rtib_posts(string $stage, int $limit = -1): array {
    return get_posts([
        'post_type' => 'post', 'post_status' => 'any', 'numberposts' => $limit,
        'meta_key' => '_rtib_stage', 'meta_value' => $stage,
        'orderby' => $stage === 'idea' ? 'ID' : 'modified', 'order' => $stage === 'idea' ? 'ASC' : 'DESC',
    ]);
}
