<?php
/**
 * Publish Transfer: Convert event_submissions to events on publish.
 *
 * When an Event Submission is published, its post type is changed to events.
 * Shows an alert after publish and a sidebar note before publish.
 */

if (!defined('ABSPATH')) {
    exit;
}

class LC_Publish_Transfer {

    public function __construct() {
        add_action('rest_after_insert_event_submissions', [$this, 'convert_on_publish'], 10, 3);
        add_filter('rest_post_dispatch', [$this, 'add_transferred_flag_to_response'], 10, 3);
        add_action('admin_footer', [$this, 'output_post_publish_alert_script'], 1);
        add_action('enqueue_block_editor_assets', [$this, 'enqueue_sidebar_panel']);
    }

    private function is_event_submissions_screen() {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        return $screen && isset($screen->post_type) && $screen->post_type === 'event_submissions';
    }

    /** Convert post type to events when published. */
    public function convert_on_publish($post, $request, $creating) {
        if ($post->post_status !== 'publish') {
            return;
        }
        wp_update_post([
            'ID'        => $post->ID,
            'post_type' => 'events',
        ]);
    }

    /** Add _lc_transferred flag to REST response when post was converted. */
    public function add_transferred_flag_to_response($result, $server, $request) {
        if (is_wp_error($result) || !$result instanceof WP_REST_Response) {
            return $result;
        }
        $route = $request->get_route();
        if (!preg_match('#^/wp/v2/(?:event-submissions|event_submissions)(?:/\d+)?$#', $route)) {
            return $result;
        }
        $data = $result->get_data();
        if (is_array($data) && isset($data['type']) && $data['type'] === 'events') {
            $data['_lc_transferred'] = true;
            $result->set_data($data);
        }
        return $result;
    }

    /** Sidebar panel: "Publishing this Event" note below Publish button. */
    public function enqueue_sidebar_panel() {
        if (!$this->is_event_submissions_screen()) {
            return;
        }
        $events_url = admin_url('edit.php?post_type=events');
        $message = sprintf(
            '<p>%s</p>',
            wp_kses_post(sprintf(
                __('Once published, this event will be transferred to the Events page. To edit it after publication, visit the <a href="%s">Events page</a>.', 'leadconnector-event-submissions'),
                esc_url($events_url)
            ))
        );
        $script_url = plugins_url('assets/js/publish-note-sidebar.js', dirname(dirname(__FILE__)) . '/leadconnector-event-submissions.php');
        wp_enqueue_script('lc-publish-note-sidebar', $script_url, ['wp-plugins', 'wp-edit-post', 'wp-editor', 'wp-element', 'wp-i18n'], '1.0', true);
        wp_localize_script('lc-publish-note-sidebar', 'lcPublishNote', ['message' => $message]);
    }

    /** Alert shown after publish when event was transferred. */
    public function output_post_publish_alert_script() {
        if (!$this->is_event_submissions_screen()) {
            return;
        }
        $message = __('This event has been transferred to the Events page. To edit it, visit the Events page.', 'leadconnector-event-submissions');
        $alert_text = $message . ' ' . admin_url('edit.php?post_type=events');
        ?>
        <script>
        (function() {
            var alertText = <?php echo json_encode($alert_text); ?>;
            function isEventSubmissionRequest(url) {
                url = (url || '').toString();
                return url.indexOf('event-submissions') !== -1 || url.indexOf('event_submissions') !== -1;
            }
            function showAlertIfTransferred(data) {
                if (!data || typeof data !== 'object') return;
                if (data._lc_transferred === true || data.type === 'events') {
                    setTimeout(function() { alert(alertText); }, 100);
                }
            }
            if (window.fetch) {
                var origFetch = window.fetch;
                window.fetch = function(input, init) {
                    var url = (typeof input === 'string' ? input : (input && input.url)) || '';
                    return origFetch.apply(this, arguments).then(function(response) {
                        if (isEventSubmissionRequest(url)) {
                            response.clone().json().then(showAlertIfTransferred).catch(function(){});
                        }
                        return response;
                    });
                };
            }
            if (window.XMLHttpRequest) {
                var OrigXHR = window.XMLHttpRequest;
                window.XMLHttpRequest = function() {
                    var xhr = new OrigXHR();
                    var origOpen = xhr.open;
                    xhr.open = function(method, url) {
                        if (isEventSubmissionRequest(url)) {
                            xhr.addEventListener('load', function() {
                                try {
                                    showAlertIfTransferred(JSON.parse(xhr.responseText || '{}'));
                                } catch (e) {}
                            });
                        }
                        return origOpen.apply(this, arguments);
                    };
                    return xhr;
                };
            }
        })();
        </script>
        <?php
    }
}
