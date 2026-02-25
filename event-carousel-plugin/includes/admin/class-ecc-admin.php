<?php
if (!defined('ABSPATH')) exit;

/**
 * Admin UI: sort order, duplicate link, and script/style loading.
 */
class ECC_Admin {
    /**
     * Registers admin hooks for scripts, sort order, and duplicate.
     */
    public function init() {
        add_action('admin_enqueue_scripts', [$this, 'enqueue']);
        add_action('wp_ajax_ecc_save_order', [$this, 'save_order']);
        add_filter('row_actions', [$this, 'add_duplicate_link'], 10, 2);
        add_action('admin_action_ecc_duplicate_event', [$this, 'duplicate_event']);
    }

    /**
     * Loads sortable CSS/JS on the ecc_event list screen only.
     */
    public function enqueue($hook) {
        global $typenow;
        if ($hook !== 'edit.php' || $typenow !== 'ecc_event') return;

        $base = ECC_PLUGIN_URL;
        wp_enqueue_style('ecc-admin-sort', $base . 'assets/css/admin-sort.css', [], '7.0');
        wp_enqueue_script('jquery-ui-sortable');
        wp_enqueue_script('ecc-admin-sort', $base . 'assets/js/admin-sort.js', ['jquery', 'jquery-ui-sortable'], '7.0', true);
        wp_localize_script('ecc-admin-sort', 'ecc_ajax', ['ajax_url' => admin_url('admin-ajax.php')]);
    }

    /**
     * AJAX handler. Updates menu_order for ecc_event posts based on drag-drop order.
     */
    public function save_order() {
        if (!isset($_POST['order']) || !is_array($_POST['order'])) wp_die();

        foreach ($_POST['order'] as $i => $post_id) {
            if (get_post_type($post_id) !== 'ecc_event') continue;
            wp_update_post(['ID' => intval($post_id), 'menu_order' => $i]);
        }
        wp_die();
    }

    /**
     * Adds a Duplicate link to row actions on the event list.
     */
    public function add_duplicate_link($actions, $post) {
        if (!$post || $post->post_type !== 'ecc_event') return $actions;

        $url = wp_nonce_url(admin_url('admin.php?action=ecc_duplicate_event&post=' . $post->ID), 'ecc_duplicate_event_' . $post->ID);
        $actions['duplicate'] = '<a href="' . esc_url($url) . '">Duplicate</a>';
        return $actions;
    }

    /**
     * Creates a copy of the event including meta, thumbnail, and taxonomy terms.
     */
    public function duplicate_event() {
        if (!isset($_GET['post'])) wp_die('No post.');

        $post_id = intval($_GET['post']);
        if (!wp_verify_nonce($_GET['_wpnonce'] ?? '', 'ecc_duplicate_event_' . $post_id)) wp_die('Security failed');

        $post = get_post($post_id);
        if (!$post || $post->post_type !== 'ecc_event') wp_die('Invalid post.');

        $new_id = wp_insert_post([
            'post_title'  => $post->post_title . ' (Copy)',
            'post_status' => 'draft',
            'post_type'   => 'ecc_event',
            'menu_order'  => $post->menu_order,
        ]);

        set_post_thumbnail($new_id, get_post_thumbnail_id($post_id));

        foreach (ECC_Meta::get_meta_keys() as $meta) {
            update_post_meta($new_id, $meta, get_post_meta($post_id, $meta, true));
        }

        $terms = wp_get_object_terms($post_id, 'ecc_category', ['fields' => 'ids']);
        wp_set_object_terms($new_id, $terms, 'ecc_category');

        wp_redirect(admin_url('post.php?action=edit&post=' . $new_id));
        exit;
    }
}
