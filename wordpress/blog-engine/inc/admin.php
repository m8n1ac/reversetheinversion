<?php
/** The Blog engine screens: the list by stage, and one post's review page. Every button posts to rtib_handle(). */
defined('ABSPATH') || exit;

add_action('admin_menu', function () {
    $n = count(rtib_posts('review'));
    $badge = $n ? " <span class=\"awaiting-mod\">$n</span>" : '';
    add_menu_page('Blog engine', "Blog engine$badge", RTIB_CAP, 'rti-blog', 'rtib_page', 'dashicons-edit-page', 3);
});

add_action('admin_enqueue_scripts', function (string $hook) {
    if ($hook === 'toplevel_page_rti-blog') wp_enqueue_style('rtib-admin', plugins_url('assets/admin.css', __DIR__), [], filemtime(__DIR__ . '/../assets/admin.css'));
});

function rtib_url(array $args = []): string {
    return add_query_arg(['page' => 'rti-blog'] + $args, admin_url('admin.php'));
}

// ── Actions ──

const RTIB_ACTIONS = ['start', 'approve', 'revise', 'reject', 'retire', 'restore', 'keep', 'retry', 'check', 'unschedule', 'ideas', 'add', 'pace'];

add_action('admin_post_rtib', 'rtib_handle');

function rtib_handle(): void {
    if (!current_user_can(RTIB_CAP)) wp_die('You can’t do that.', 403);
    check_admin_referer('rtib');
    $do = sanitize_key($_POST['do'] ?? '');
    $id = absint($_POST['id'] ?? 0);
    $note = trim(sanitize_textarea_field(wp_unslash($_POST['note'] ?? '')));
    if (!in_array($do, RTIB_ACTIONS, true) || ($id && !rtib_stage($id))) wp_die('Unknown action.', 400);
    try {
        [$message, $back] = rtib_do($do, $id, $note);
        $args = ['done' => $message];
    } catch (RuntimeException $e) {
        $args = ['failed' => $e->getMessage()];
        $back = $id ? ['post' => $id] : [];
    }
    set_transient('rtib_notice_' . get_current_user_id(), $args, 60);
    wp_safe_redirect(rtib_url($back));
    exit;
}

/** Does one action. Returns [what happened, where to go next]. */
function rtib_do(string $do, int $id, string $note): array {
    $stage = $id ? rtib_stage($id) : '';
    $need = function (string ...$stages) use ($stage) {
        if (!in_array($stage, $stages, true)) throw new RuntimeException('That isn’t possible while the post is in ' . (RTIB_STAGES[$stage] ?? 'no stage') . '.');
    };
    $idle = function () use ($id) {
        if ((rtib_get($id, 'job')['state'] ?? '') === 'running') throw new RuntimeException('The engine is working on this post. Try again once it’s done.');
    };
    switch ($do) {
        case 'start':
            rtib_start($id, 'Research started');
            return ['Research has started. The draft moves to In review once its sources and claims pass.', ['stage' => 'draft']];
        case 'approve':
            $when = sanitize_text_field(wp_unslash($_POST['when'] ?? ''));
            $date = $when === '' ? null : (DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $when, wp_timezone()) ?: throw new RuntimeException('That date can’t be read.'));
            if (isset($_POST['schedule']) && !$date) throw new RuntimeException('Pick the date and time to publish.');
            if ($date && $date <= current_datetime()) throw new RuntimeException('That time has passed. Pick a later one, or publish now.');
            rtib_approve($id, sanitize_key($_POST['seen'] ?? ''), isset($_POST['schedule']) ? $date : null);
            return [rtib_stage($id) === 'published' ? 'Published. It’s live on the blog.' : 'Approved and scheduled.', ['post' => $id]];
        case 'revise':
            $need('draft', 'review', 'approved');
            $idle();
            if ($note === '') throw new RuntimeException('Say what should change.');
            rtib_move($id, 'draft', "Changes asked for: $note");
            rtib_unpublish($id);
            rtib_queue($id, 'revise', $note);
            return ['The engine is rewriting it to your note. It comes back to In review once it passes the checks.', ['post' => $id]];
        case 'keep':
            $need('draft', 'review', 'published');
            if ($note === '') throw new RuntimeException('Give a reason for keeping the sentence.');
            $claim = rtib_get($id, 'check')['claims'][absint($_POST['claim'] ?? 0)] ?? throw new RuntimeException('That sentence isn’t in the latest check.');
            rtib_set($id, 'kept', [md5($claim['sentence']) => $note] + rtib_get($id, 'kept'));
            rtib_log($id, "Kept “{$claim['sentence']}” because: $note");
            rtib_settle($id);
            return ['Kept, with your reason on record.', ['post' => $id]];
        case 'unschedule':
            $need('approved');
            rtib_move($id, 'review', 'Taken off the schedule');
            rtib_unpublish($id);
            return ['It’s off the schedule and back in review.', ['post' => $id]];
        case 'reject':
            $need('idea', 'draft', 'review');
            $idle();
            delete_post_meta($id, '_rtib_job');
            rtib_move($id, 'rejected', 'Rejected' . ($note === '' ? '' : ": $note"));
            return ['Rejected. The engine won’t suggest it again.', ['stage' => $stage]];
        case 'retire':
            $need('published');
            if ($note === '') throw new RuntimeException('Give a reason for retiring it.');
            rtib_move($id, 'retired', "Retired: $note");
            rtib_unpublish($id);
            return ['Retired. It’s off the site.', ['post' => $id]];
        case 'restore':
            $need('rejected', 'retired');
            $written = trim(get_post($id)->post_content) !== '';
            rtib_move($id, $written ? 'draft' : 'idea', 'Brought back');
            if ($written) rtib_queue($id, 'check');
            return [$written ? 'It’s back. The claims check runs again first.' : 'It’s back in Topic ideas.', ['post' => $id]];
        case 'retry':
            $job = rtib_get($id, 'job');
            if (($job['state'] ?? '') !== 'failed') throw new RuntimeException('There’s nothing to retry.');
            rtib_queue($id, $job['kind'], $job['note'] ?? '');
            return ['Queued again.', ['post' => $id]];
        case 'check':
            $need('draft', 'review', 'published');
            $idle();
            if ($stage === 'review') rtib_move($id, 'draft', 'Checking it again');
            rtib_queue($id, 'check');
            return ['The claims check is running again.', ['post' => $id]];
        case 'ideas':
            update_option('rtib_ideas_wanted', 1, false);
            return ['The engine is looking through the archive for new ideas.', ['stage' => 'idea']];
        case 'add':
            $new = rtib_add_idea(sanitize_text_field(wp_unslash($_POST['title'] ?? '')), absint($_POST['entry'] ?? 0), $note, 'Added by hand');
            return ['Idea added.', ['post' => $new]];
        case 'pace':
            $pace = absint($_POST['pace'] ?? 0);
            if (!isset(RTIB_PACES[$pace])) throw new RuntimeException('Pick a pace from the list.');
            update_option('rtib_pace', $pace, false);
            return ['Pace set: ' . RTIB_PACES[$pace] . '.', ['stage' => 'idea']];
    }
    throw new RuntimeException('Unknown action.');
}

/** A form for one action. $fields is ready-made HTML. */
function rtib_form(string $do, int $id, string $fields, string $class = ''): string {
    return sprintf('<form method="post" action="%s" class="rtib-form %s"><input type="hidden" name="action" value="rtib"><input type="hidden" name="do" value="%s">%s%s%s</form>',
        esc_url(admin_url('admin-post.php')), esc_attr($class), esc_attr($do), $id ? "<input type=\"hidden\" name=\"id\" value=\"$id\">" : '', wp_nonce_field('rtib', '_wpnonce', true, false), $fields);
}

function rtib_button(string $label, bool $primary = false): string {
    return sprintf('<button class="button%s">%s</button>', $primary ? ' button-primary' : '', esc_html($label));
}

// ── Screens ──

function rtib_page(): void {
    $id = absint($_GET['post'] ?? 0);
    echo '<div class="wrap rtib">';
    $key = 'rtib_notice_' . get_current_user_id();
    if ($notice = get_transient($key)) {
        delete_transient($key);
        foreach ($notice as $kind => $text) printf('<div class="notice notice-%s"><p>%s</p></div>', $kind === 'done' ? 'success' : 'error', esc_html($text));
    }
    $id && rtib_stage($id) ? rtib_review_screen(get_post($id)) : rtib_list_screen();
    echo '</div>';
}

function rtib_list_screen(): void {
    $counts = array_map(fn($s) => count(rtib_posts($s)), array_combine(array_keys(RTIB_STAGES), array_keys(RTIB_STAGES)));
    $stage = sanitize_key($_GET['stage'] ?? '');
    if (!isset(RTIB_STAGES[$stage])) $stage = $counts['review'] ? 'review' : 'idea';
    echo '<h1>Blog engine</h1><p class="rtib-lede">Ideas come from the archive’s entries. Each draft is researched and checked against its sources, then waits here for you. Nothing is published until you approve it.</p><nav class="rtib-tabs" aria-label="Stages">';
    foreach (RTIB_STAGES as $s => $label) printf('<a href="%s"%s>%s <span>%d</span></a>', esc_url(rtib_url(['stage' => $s])), $s === $stage ? ' aria-current="page"' : '', esc_html($label), $counts[$s]);
    echo '</nav>';
    if ($stage === 'idea') rtib_idea_tools();
    $posts = rtib_posts($stage);
    if (!$posts) printf('<p class="rtib-empty">%s</p>', esc_html([
        'review' => 'Nothing waits for you right now.', 'idea' => 'No ideas yet. Ask for some, or add your own.', 'draft' => 'Nothing is being written. Pick a topic idea to start one.',
    ][$stage] ?? 'Nothing here.'));
    echo '<ul class="rtib-list">';
    foreach ($posts as $p) rtib_row($p, $stage);
    echo '</ul>';
}

function rtib_idea_tools(): void {
    $paces = '';
    foreach (RTIB_PACES as $n => $label) $paces .= sprintf('<option value="%d"%s>%s</option>', $n, selected($n, rtib_pace(), false), esc_html($label));
    $entries = '<option value="">Choose the entry</option>';
    foreach (rti_entries() as $e) $entries .= sprintf('<option value="%d">%s. %s</option>', $e->ID, rti_pad($e->menu_order), esc_html(get_the_title($e)));
    echo '<div class="rtib-tools">';
    echo rtib_form('pace', 0, "<label>Automatic drafts <select name=\"pace\">$paces</select></label>" . rtib_button('Set pace'), 'rtib-inline');
    echo get_option('rtib_ideas_wanted') ? '<p>New ideas are on their way.</p>' : rtib_form('ideas', 0, rtib_button('Find new ideas'), 'rtib-inline');
    if ($error = get_option('rtib_ideas_error')) printf('<p class="rtib-note">The last search for ideas stopped: %s</p>', esc_html($error));
    echo '</div><details class="rtib-add"><summary>Add your own idea</summary>' . rtib_form('add', 0,
        "<label>Title<input type=\"text\" name=\"title\" class=\"widefat\" required></label><label>From entry<select name=\"entry\" required>$entries</select></label><label>What it should look into<textarea name=\"note\" rows=\"3\" class=\"widefat\"></textarea></label>" . rtib_button('Add idea', true)) . '</details>';
    echo '<p class="description">Ideas are drafted from the top. The pace pauses while ' . RTIB_WAITING_CAP . ' posts wait in Drafts and In review.</p>';
}

function rtib_job_line(int $id): string {
    $job = rtib_get($id, 'job');
    if (!$job) return '';
    $doing = ['write' => 'Researching and writing', 'revise' => 'Rewriting to your note', 'check' => 'Checking its claims'][$job['kind']];
    return match ($job['state']) {
        'queued' => "$doing, up next",
        'running' => "$doing now",
        'failed' => "Stopped: {$job['error']}",
    };
}

function rtib_row(WP_Post $p, string $stage): void {
    $entry = get_post((int) get_post_meta($p->ID, '_rtib_entry', true));
    $facts = array_filter([
        $entry ? 'Entry ' . rti_pad($entry->menu_order) . ', ' . get_the_title($entry) : '',
        ($n = count(rti_sources($p->ID))) ? "$n sources" : '',
        $stage === 'approved' ? 'Publishes ' . get_the_date('M j, Y, g:i A', $p) : '', $stage === 'published' ? 'Published ' . get_the_date('M j, Y', $p) : '',
    ]);
    $text = $stage === 'idea' ? get_post_meta($p->ID, '_rtib_brief', true) : $p->post_excerpt;
    $note = $stage === 'draft' ? (rtib_job_line($p->ID) ?: 'Needs you: ' . implode(' ', rtib_blockers($p->ID))) : '';
    printf('<li><div><h2><a href="%s">%s</a></h2><p class="rtib-facts">%s</p><p>%s</p>%s</div><div class="rtib-row-actions">%s</div></li>',
        esc_url(rtib_url(['post' => $p->ID])), esc_html(get_the_title($p)), esc_html(implode(' · ', $facts)), esc_html($text), $note ? '<p class="rtib-note">' . esc_html($note) . '</p>' : '',
        $stage === 'idea' ? rtib_form('start', $p->ID, rtib_button('Research and write', true)) . rtib_form('reject', $p->ID, rtib_button('Reject'))
            : sprintf('<a class="button%s" href="%s">%s</a>', $stage === 'review' ? ' button-primary' : '', esc_url(rtib_url(['post' => $p->ID])), $stage === 'review' ? 'Review' : 'Open'));
}

function rtib_review_screen(WP_Post $p): void {
    $id = $p->ID;
    $stage = rtib_stage($id);
    $entry = get_post((int) get_post_meta($id, '_rtib_entry', true));
    $written = trim($p->post_content) !== '';
    printf('<p><a href="%s">&larr; %s</a></p><h1>%s</h1>', esc_url(rtib_url(['stage' => $stage])), esc_html(RTIB_STAGES[$stage]), esc_html(get_the_title($p)));
    rtib_stage_bar($stage);
    if ($entry) printf('<p class="rtib-facts">From <a href="%s" target="_blank">Entry %s, %s</a></p>', esc_url(get_permalink($entry)), rti_pad($entry->menu_order), esc_html(get_the_title($entry)));
    echo '<div class="rtib-review"><div class="rtib-text">';
    if ($brief = get_post_meta($id, '_rtib_brief', true)) printf('<details%s><summary>The idea</summary><p>%s</p></details>', $written ? '' : ' open', nl2br(esc_html($brief)));
    if ($written) {
        $view = $stage === 'published' ? get_permalink($p) : get_preview_post_link($p);
        printf('<iframe class="rtib-preview" src="%1$s" title="The post as readers will see it"></iframe><p><a href="%1$s" target="_blank">Open it in its own tab</a></p>', esc_url($view));
    }
    echo '</div><div class="rtib-side">';
    rtib_decision_box($p, $stage, $written);
    echo '</div><div class="rtib-record">';
    if ($written) rtib_check_tables($id);
    rtib_history($id);
    echo '</div></div>';
}

function rtib_stage_bar(string $stage): void {
    $path = ['idea' => 'Topic idea', 'draft' => 'Draft', 'review' => 'In review', 'approved' => 'Approved', 'published' => 'Published'];
    if (!isset($path[$stage])) { printf('<p class="rtib-off">%s</p>', esc_html(RTIB_STAGES[$stage])); return; }
    echo '<ol class="rtib-bar">';
    $at = array_search($stage, array_keys($path), true);
    foreach (array_keys($path) as $i => $s) printf('<li%s>%s</li>', $i < $at ? ' class="past"' : ($i === $at ? ' aria-current="step"' : ''), esc_html($path[$s]));
    echo '</ol>';
}

function rtib_decision_box(WP_Post $p, string $stage, bool $written): void {
    $id = $p->ID;
    $job = rtib_get($id, 'job');
    $note = fn(string $label, bool $required) => sprintf('<label>%s<textarea name="note" rows="3" class="widefat"%s></textarea></label>', esc_html($label), $required ? ' required' : '');
    $live = $stage === 'published';
    $seen = '<input type="hidden" name="seen" value="' . rtib_hash($id) . '">';
    $blockers = in_array($stage, ['draft', 'review', 'published'], true) ? rtib_blockers($id) : [];
    if ($job && $job['state'] !== 'failed') printf('<div class="rtib-box"><h2>%s</h2><p>%s Reload to see where it is.</p></div>', esc_html(rtib_job_line($id)), $live ? 'The post stays live meanwhile.' : 'It comes back to In review once every check passes.');
    elseif ($blockers) {
        echo '<div class="rtib-box rtib-hold"><h2>' . ($live ? 'Live, but the check found something' : 'Not ready to approve') . '</h2><ul>';
        foreach ($blockers as $b) printf('<li>%s</li>', esc_html($b));
        echo '</ul>';
        echo $job ? rtib_form('retry', $id, rtib_button('Try again', true)) : rtib_form('check', $id, rtib_button('Check it again'));
        foreach ($job ? [] : rtib_failed_claims($id) as $i => $c) {
            printf('<div class="rtib-failed"><p>“%s”</p><p class="description">%s</p>%s</div>', esc_html($c['sentence']), esc_html($c['note']),
                rtib_form('keep', $id, "<input type=\"hidden\" name=\"claim\" value=\"$i\">" . '<label>Keep it anyway, because<input type="text" name="note" class="widefat" required></label>' . rtib_button('Keep')));
        }
        echo '</div>';
    }
    if ($stage === 'idea') echo '<div class="rtib-box"><h2>Start this one</h2>' . rtib_form('start', $id, rtib_button('Research and write', true)) . '</div>';
    if ($stage === 'review' && !$blockers) {
        echo '<div class="rtib-box rtib-ready"><h2>Ready for your decision</h2><p>Every source opened, and every claim was found in the source it cites' . (($n = rtib_kept_count($id)) ? ', apart from ' . rti_plural($n, 'sentence', 'sentences') . ' you kept.' : '.') . '</p>';
        echo rtib_form('approve', $id, $seen . rtib_button('Approve and publish now', true));
        echo rtib_form('approve', $id, $seen . '<input type="hidden" name="schedule" value="1"><label>Or publish at (' . esc_html(wp_timezone_string()) . ' time)<input type="datetime-local" name="when" required></label>' . rtib_button('Approve and schedule')) . '</div>';
    }
    if ($stage === 'approved') echo '<div class="rtib-box"><h2>Publishes ' . esc_html(get_the_date('M j, Y, g:i A', $p)) . '</h2>' . rtib_form('unschedule', $id, rtib_button('Take off the schedule')) . '</div>';
    if ($written && in_array($stage, ['draft', 'review', 'approved'], true) && !($job && $job['state'] !== 'failed')) {
        echo '<div class="rtib-box"><h2>Change it</h2>' . rtib_form('revise', $id, $note('What should change?', true) . rtib_button('Ask for changes'));
        printf('<p><a href="%s">Edit the text yourself</a>. The check runs again when you save.</p></div>', esc_url(get_edit_post_link($id)));
    }
    if ($stage === 'published') {
        printf('<div class="rtib-box"><h2>Live</h2><p><a href="%s" target="_blank">See it on the blog</a> or <a href="%s">edit the text</a>.</p></div>', esc_url(get_permalink($p)), esc_url(get_edit_post_link($id)));
        echo '<div class="rtib-box"><h2>Take it down</h2>' . rtib_form('retire', $id, $note('Why?', true) . rtib_button('Retire')) . '</div>';
    }
    if (in_array($stage, ['rejected', 'retired'], true)) echo '<div class="rtib-box"><h2>' . esc_html(RTIB_STAGES[$stage]) . '</h2>' . rtib_form('restore', $id, rtib_button('Bring it back')) . '</div>';
    if (in_array($stage, ['idea', 'draft', 'review'], true) && ($job['state'] ?? '') !== 'running') echo '<div class="rtib-box"><h2>Not this one</h2>' . rtib_form('reject', $id, $note('Why? (optional)', false) . rtib_button('Reject')) . '</div>';
}

/** Every checked sentence with the passage that supports it, and every source with the result of opening it. */
function rtib_check_tables(int $id): void {
    $check = rtib_get($id, 'check');
    $sources = rti_sources($id);
    if (!$check) return;
    $kept = rtib_get($id, 'kept');
    $stale = $check['hash'] !== rtib_hash($id) ? ' It was made before the latest edit.' : '';
    printf('<h2 class="rtib-h">Claims checked (%d)</h2><p class="description">Checked %s against the full text of each source.%s</p><div class="rtib-claims">', count($check['claims']), esc_html(wp_date('M j, Y, g:i A', $check['at'])), $stale);
    foreach ($check['claims'] as $c) {
        $reason = $kept[md5($c['sentence'])] ?? '';
        $ok = $c['verdict'] === 'supported';
        $proof = '';
        foreach ($c['passages'] as $q) {
            $src = $sources[$q['source'] - 1] ?? null;
            $proof .= '<blockquote>' . esc_html($q['quote']) . '</blockquote>' . ($src ? sprintf('<p><a href="%s" target="_blank" rel="noopener noreferrer">Source %d: %s</a></p>', esc_url($src['url']), $q['source'], esc_html($src['title'])) : '');
        }
        printf('<details%s><summary><span class="rtib-mark %s">%s</span> %s</summary>%s%s</details>', $ok || $reason ? '' : ' open', $ok ? 'ok' : ($reason ? 'kept' : 'bad'), $ok ? 'Supported' : ($reason ? 'Kept' : 'Failed'), esc_html($c['sentence']),
            $proof, $reason ? '<p>Your reason: ' . esc_html($reason) . '</p>' : ($c['note'] ? '<p>' . esc_html($c['note']) . '</p>' : ''));
    }
    echo '</div>';
    printf('<h2 class="rtib-h">Sources opened (%d)</h2><ol class="rtib-sources">', count($sources));
    foreach ($sources as $i => $s) {
        $r = $check['sources'][$i] ?? ['ok' => false, 'note' => 'Not checked'];
        printf('<li><span class="rtib-mark %s">%s</span> <a href="%s" target="_blank" rel="noopener noreferrer">%s</a> <span class="description">%s. %s</span></li>', $r['ok'] ? 'ok' : 'bad', $r['ok'] ? 'Opened' : 'Failed', esc_url($s['url']), esc_html($s['title']), esc_html(RTI_SOURCE_KINDS[$s['kind']]), esc_html($s['supports']));
    }
    echo '</ol>';
}

function rtib_history(int $id): void {
    echo '<h2 class="rtib-h">History</h2><ul class="rtib-log">';
    foreach (array_reverse(rtib_get($id, 'log')) as $l) printf('<li><time>%s</time> <strong>%s</strong> %s</li>', esc_html(wp_date('M j, g:i A', $l['at'])), esc_html($l['who']), esc_html($l['what']));
    echo '</ul>';
    if ($r = wp_get_post_revisions($id, ['numberposts' => 1])) printf('<p><a href="%s">Compare or restore earlier versions of the text</a></p>', esc_url(get_edit_post_link(current($r)->ID)));
}
