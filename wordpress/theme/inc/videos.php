<?php
/**
 * The video blog, at /media/. A video is a post with one "Video file" block (rti/video) and a description under it.
 * Files go straight to the Media Library in small pieces, so a long video survives a dropped connection and no
 * server or proxy size limit applies. A featured image replaces the opening frame as the poster.
 */
defined('ABSPATH') || exit;

const RTI_VIDEO_TYPES = ['mp4|m4v' => 'video/mp4', 'mov|qt' => 'video/quicktime', 'webm' => 'video/webm'];
const RTI_DISK_RESERVE = 5 * GB_IN_BYTES; // never fill the server's disk with a video

add_action('init', function () {
    register_post_type('video', [
        'labels' => [
            'name' => 'Videos', 'singular_name' => 'Video', 'menu_name' => 'Videos', 'add_new' => 'Add new video', 'add_new_item' => 'Add new video',
            'edit_item' => 'Edit video', 'new_item' => 'New video', 'view_item' => 'View video',
            'all_items' => 'All videos', 'search_items' => 'Search videos', 'not_found' => 'No videos found',
        ],
        'public'        => true,
        'show_in_rest'  => true,
        'menu_icon'     => 'dashicons-video-alt3',
        'menu_position' => 4,
        'supports'      => ['title', 'editor', 'excerpt', 'thumbnail', 'revisions'],
        'has_archive'   => 'media',
        'rewrite'       => ['slug' => 'media', 'with_front' => false, 'feeds' => false],
        'template'      => [
            ['rti/video', ['lock' => ['move' => true, 'remove' => true]]],
            ['core/paragraph', ['placeholder' => 'What this video covers.']],
        ],
    ]);

    $file = '/assets/video-block.js';
    wp_register_script('rti-video-block', get_template_directory_uri() . $file,
        ['wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-data', 'wp-core-data', 'wp-api-fetch', 'wp-url'], filemtime(get_template_directory() . $file), true);
    register_block_type('rti/video', [
        'api_version'           => 3,
        'title'                 => 'Video file',
        'description'           => 'The video itself, uploaded to this site.',
        'category'              => 'media',
        'icon'                  => 'video-alt3',
        'supports'              => ['html' => false, 'customClassName' => false, 'multiple' => false],
        'attributes'            => ['file' => ['type' => 'integer', 'default' => 0]],
        'editor_script_handles' => ['rti-video-block'],
        'render_callback'       => '__return_empty_string', // the templates place the video
    ]);
});

/** The address of the video file in a post's content, or '' while there is none. */
function rti_video_file(string $content): string {
    $block = array_values(array_filter(parse_blocks($content), fn($b) => $b['blockName'] === 'rti/video'))[0] ?? null;
    return $block ? (string) wp_get_attachment_url($block['attrs']['file'] ?? 0) : '';
}

// A video goes public only once it has its file.
add_filter('wp_insert_post_data', function (array $post): array {
    if ($post['post_type'] === 'video' && in_array($post['post_status'], ['publish', 'future'], true) && !rti_video_file(wp_unslash($post['post_content']))) {
        wp_die('Choose the video before you publish.', '', wp_doing_ajax() ? 200 : 400); // Quick Edit shows only a 200
    }
    return $post;
});

// ── Showing a video ──

/** The video's play button over its poster. It plays in place when $inline, or else in the viewer. */
function rti_video_frame(WP_Post $video, bool $inline): string {
    $file = rti_video_file($video->post_content);
    if (!$file || post_password_required($video)) return '';
    $poster = get_the_post_thumbnail($video, 'large', ['alt' => '', 'sizes' => $inline ? '(min-width: 1100px) 60vw, 92vw' : '(min-width: 1024px) 30vw, (min-width: 640px) 45vw, 92vw'])
        ?: rti_first_frame($file);
    return sprintf('<a class="frame open film%s" href="%2$s" data-file="%2$s" aria-label="Play: %3$s">%4$s%5$s</a>',
        $inline ? ' in-place' : '', esc_url($file), esc_attr(wp_strip_all_tags(get_the_title($video))), $poster, RTI_ICON_PLAY);
}

function rti_video_date(WP_Post $video): string {
    return sprintf('<p class="tiny"><time datetime="%s">%s</time></p>', get_the_date('c', $video), get_the_date('', $video));
}

// ── Uploading in pieces ──

add_action('rest_api_init', function () {
    $args = [
        'key'  => ['required' => true, 'type' => 'string', 'pattern' => '^[a-f0-9]{64}$'],
        'name' => ['required' => true, 'type' => 'string', 'validate_callback' => 'rest_validate_request_arg', 'sanitize_callback' => 'sanitize_file_name'],
        'size' => ['required' => true, 'type' => 'integer', 'minimum' => 1],
    ];
    $may = fn() => current_user_can('upload_files');
    register_rest_route('rti/v1', '/video-upload', [
        ['methods' => 'GET', 'callback' => 'rti_upload_start', 'permission_callback' => $may, 'args' => $args],
        ['methods' => 'POST', 'callback' => 'rti_upload_piece', 'permission_callback' => $may, 'args' => $args + ['offset' => ['required' => true, 'type' => 'integer', 'minimum' => 0]]],
    ]);
});

/** Where an unfinished upload waits. The folder's name starts with a dot, which the web server never serves. */
function rti_upload_path(string $key): string {
    $folder = wp_upload_dir()['basedir'] . '/.unfinished';
    wp_mkdir_p($folder);
    return "$folder/" . get_current_user_id() . "-$key";
}

/** The finished video this file already became: ['id' => …, 'url' => …, 'hevc' => …], or null. */
function rti_upload_finished(string $path): ?array {
    $id = get_posts(['post_type' => 'attachment', 'post_status' => 'private', 'meta_key' => '_rti_upload', 'meta_value' => basename($path), 'fields' => 'ids', 'numberposts' => 1])[0] ?? 0;
    return $id ? ['id' => $id, 'url' => wp_get_attachment_url($id), 'hevc' => rti_is_hevc(get_attached_file($id))] : null;
}

/** Says how much of this file has already arrived, after checking that the rest is welcome. */
function rti_upload_start(WP_REST_Request $r): array|WP_Error {
    if (!wp_check_filetype($r['name'], RTI_VIDEO_TYPES)['type']) {
        return new WP_Error('rti_type', 'Choose an MP4, MOV or WebM video.', ['status' => 415]);
    }
    $path = rti_upload_path($r['key']);
    if ($done = rti_upload_finished($path)) return $done;
    foreach (glob(dirname($path) . '/*') as $old) if (filemtime($old) < time() - WEEK_IN_SECONDS) wp_delete_file($old);
    $received = file_exists($path) ? filesize($path) : 0;
    $room = disk_free_space(dirname($path)) - RTI_DISK_RESERVE;
    if ($r['size'] - $received > $room) {
        return new WP_Error('rti_disk', sprintf('This video is %s and the server has room for %s.', size_format($r['size'], 1), size_format(max(1, $room), 1)), ['status' => 507]);
    }
    return ['received' => $received];
}

/** Adds one piece. The answer is how much has arrived, or the finished video. One request at a time works on a file. */
function rti_upload_piece(WP_REST_Request $r): array|WP_Error {
    $path = rti_upload_path($r['key']);
    $lock = fopen("$path.lock", 'c');
    flock($lock, LOCK_EX);
    if ($done = rti_upload_finished($path)) return $done;
    clearstatcache();
    $received = file_exists($path) ? filesize($path) : 0;
    if ($received === $r['offset']) { // otherwise this piece is a repeat, and the answer tells the browser where to go on
        $body = $r->get_body();
        if (file_put_contents($path, $body, FILE_APPEND) !== strlen($body)) {
            ftruncate(fopen($path, 'r+'), $received);
            return new WP_Error('rti_write', 'The server could not store this piece.', ['status' => 507]);
        }
        $received += strlen($body);
        if ($r['offset'] === 0 && !rti_video_type($path, $r['name'])) return rti_not_a_video($path);
    }
    return $received < $r['size'] ? ['received' => $received] : rti_upload_finish($path, $r['name']);
}

/** The type its contents and its name agree on, or '' when it isn't a video. */
function rti_video_type(string $path, string $name): string {
    require_once ABSPATH . 'wp-admin/includes/file.php';
    return (string) wp_check_filetype_and_ext($path, $name, RTI_VIDEO_TYPES)['type'];
}

function rti_not_a_video(string $path): WP_Error {
    wp_delete_file($path);
    return new WP_Error('rti_type', 'This file is not a video the site can play. Export it as an MP4 and choose that.', ['status' => 415]);
}

function rti_upload_finish(string $path, string $name): array|WP_Error {
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $type = rti_video_type($path, $name);
    if (!$type) return rti_not_a_video($path);
    $folder = wp_upload_dir();
    $file = $folder['path'] . '/' . wp_unique_filename($folder['path'], $name);
    if (!rename($path, $file)) return new WP_Error('rti_write', 'The server could not store the video.', ['status' => 507]);
    chmod($file, fileperms($folder['path']) & 0666);
    $id = wp_insert_attachment([ // private: only a published video shows its file, never the site's public media lists
        'post_mime_type' => $type, 'post_title' => pathinfo($name, PATHINFO_FILENAME), 'post_status' => 'private', 'meta_input' => ['_rti_upload' => basename($path)],
    ], $file, 0, true);
    if (is_wp_error($id)) return $id;
    wp_update_attachment_metadata($id, wp_generate_attachment_metadata($id, $file));
    return rti_upload_finished($path);
}

/** iPhones record HEVC by default, which some browsers can't play. An MP4 or MOV names its format in its "moov" box. */
function rti_is_hevc(string $file): bool {
    $in = fopen($file, 'r');
    for ($at = 0, $end = filesize($file); $at + 16 <= $end; $at += $length) {
        $head = stream_get_contents($in, 16, $at);
        $length = unpack('N', $head)[1];
        if ($length === 1) $length = unpack('J', $head, 8)[1]; // long boxes keep their length in the next eight bytes
        if (substr($head, 4, 4) === 'moov') return (bool) preg_match('/hvc1|hev1/', stream_get_contents($in, min($length, 64 * MB_IN_BYTES), $at));
        if ($length < 8) return false;
    }
    return false;
}
