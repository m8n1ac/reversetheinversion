<?php
/** The edit-screen box for an entry's details. Its sources and Standard text have panels in the sidebar: inc/meta.php. */
defined('ABSPATH') || exit;

const RTI_DETAIL_FIELDS = [
    'subtitle'   => ['Subtitle', 'Shown under the title'],
    'topic'      => ['Topic line', 'Small caps line on cards, such as: Pearl Harbor / McCollum Memo'],
    'year_start' => ['First year', 'Places the entry on the timeline'],
    'year_end'   => ['Last year', 'Same as the first year for a single event'],
];

add_action('add_meta_boxes_entry', function () {
    add_meta_box('rti-details', 'Entry details', 'rti_details_box', 'entry', 'normal', 'high');
});

function rti_details_box(WP_Post $post): void {
    wp_nonce_field('rti_entry', 'rti_nonce');
    $last = rti_entries(['numberposts' => 1, 'orderby' => 'menu_order', 'order' => 'DESC']);
    $number = $post->menu_order ?: ($last ? $last[0]->menu_order + 1 : 1);
    echo '<table class="form-table" role="presentation">';
    printf('<tr><th><label for="rti_number">Entry number</label></th><td><input type="number" min="1" id="rti_number" name="rti_number" value="%d" class="small-text"></td></tr>', $number);
    foreach (RTI_DETAIL_FIELDS as $key => [$label, $help]) {
        $is_year = str_starts_with($key, 'year');
        printf(
            '<tr><th><label for="rti_%1$s">%2$s</label></th><td><input type="%3$s" id="rti_%1$s" name="rti_%1$s" value="%4$s" class="%5$s"%7$s><p class="description">%6$s</p></td></tr>',
            $key, $label, $is_year ? 'number' : 'text', esc_attr(rti_meta($post->ID, $key)), $is_year ? 'small-text' : 'large-text', $help, $is_year ? '' : ' maxlength="' . RTI_LINE_MAX . '"'
        );
    }
    $options = '<option value="0">The first theme ticked</option>';
    foreach (get_terms(['taxonomy' => 'entry_theme', 'hide_empty' => false, 'orderby' => 'term_id']) as $t) {
        $options .= sprintf('<option value="%d"%s>%s</option>', $t->term_id, selected((int) rti_meta($post->ID, 'main_theme'), $t->term_id, false), esc_html($t->name));
    }
    printf('<tr><th><label for="rti_main_theme">Home page group</label></th><td><select id="rti_main_theme" name="rti_main_theme">%s</select><p class="description">Each entry shows once on the home page, under this theme. The line under a group\'s heading is the theme\'s Description, in Entries &rarr; Themes.</p></td></tr>', $options);
    echo '</table><p class="description">The summary on cards and in search engines is the Excerpt, in the Entry panel on the right. Set a featured image there to use as the share picture.</p>';
}

add_action('admin_enqueue_scripts', function () {
    if (get_current_screen()?->post_type !== 'entry') return;
    $dir = get_template_directory();
    wp_enqueue_script('rti-admin', get_template_directory_uri() . '/assets/admin.js', ['wp-dom-ready', 'wp-data', 'wp-preferences'], filemtime("$dir/assets/admin.js"), true);
    wp_enqueue_style('rti-admin', get_template_directory_uri() . '/assets/admin.css', [], filemtime("$dir/assets/admin.css"));
});

/** True when this request is a genuine save from the box above. */
function rti_is_box_save(int $post_id): bool {
    return isset($_POST['rti_nonce'])
        && wp_verify_nonce(sanitize_key($_POST['rti_nonce']), 'rti_entry')
        && !wp_is_post_autosave($post_id) && !wp_is_post_revision($post_id)
        && current_user_can('edit_post', $post_id);
}

// The entry number is the post's own menu_order column.
add_filter('wp_insert_post_data', function (array $data, array $postarr) {
    if ($data['post_type'] === 'entry' && !empty($postarr['ID']) && isset($_POST['rti_number']) && rti_is_box_save((int) $postarr['ID'])) {
        $data['menu_order'] = absint($_POST['rti_number']);
    }
    return $data;
}, 10, 2);

add_action('save_post_entry', function (int $post_id) {
    if (!rti_is_box_save($post_id)) return;
    foreach (array_keys(RTI_DETAIL_FIELDS) as $key) {
        $value = sanitize_text_field(wp_unslash($_POST["rti_$key"] ?? ''));
        update_post_meta($post_id, "_rti_$key", wp_slash($value));
    }
    $main = absint($_POST['rti_main_theme'] ?? 0);
    update_post_meta($post_id, '_rti_main_theme', $main);
    if ($main) wp_set_object_terms($post_id, $main, 'entry_theme', true); // the group is always one of its themes
});

// Entries list in the admin: number column, in number order.
add_filter('manage_entry_posts_columns', fn($c) => ['cb' => $c['cb'], 'rti_n' => 'No.'] + $c);
add_action('manage_entry_posts_custom_column', function ($col, $id) {
    if ($col === 'rti_n') echo esc_html(rti_pad(get_post($id)->menu_order));
}, 10, 2);
add_action('pre_get_posts', function (WP_Query $q) {
    if (is_admin() && $q->is_main_query() && $q->get('post_type') === 'entry' && !$q->get('orderby')) {
        $q->set('orderby', 'menu_order');
        $q->set('order', 'DESC');
    }
});
