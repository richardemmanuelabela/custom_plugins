<?php
/** Post Creator: create event_submissions posts (SRP). */
if (!defined('ABSPATH')) {
	exit;
}

class LC_Post_Creator {
	public function create($data) {
		if (empty($data['Event Name'])) {
			return false;
		}
		$post_id = wp_insert_post([
			'post_title'   => sanitize_text_field($data['Event Name']),
			'post_content' => sanitize_textarea_field($data['Event Description'] ?? ''),
			'post_status'  => 'draft',
			'post_type'    => 'event_submissions',
		]);
		if (is_wp_error($post_id)) {
			error_log('Post creation failed: ' . $post_id->get_error_message());
			return false;
		}
		return $post_id;
	}
}
