<?php
/** ACF Handler: update ACF fields (SRP). */
if (!defined('ABSPATH')) {
	exit;
}

class LC_ACF_Handler {
	public function update_fields($post_id, $data) {
		if (!function_exists('update_field')) {
			return;
		}
		// Webhook sends Event Start/End Date as Y-m-d; time optional.
		$start = $this->datetime_from_webhook($data['Event Start Date'] ?? '', $data['Event Start Time'] ?? '');
		$end   = $this->datetime_from_webhook($data['Event End Date'] ?? '', $data['Event End Time'] ?? '');
		update_field('full_name', sanitize_text_field($data['full_name'] ?? ''), $post_id);
		update_field('email', sanitize_email($data['email'] ?? ''), $post_id);
		update_field('full_address', sanitize_text_field($data['full_address'] ?? ''), $post_id);
		update_field('event_start_date_time', $start, $post_id);
		update_field('event_end_date_time', $end, $post_id);
	}

	/**
	 * Build datetime string for storage. Webhook sends date as Y-m-d; time is optional.
	 *
	 * @param string $date Event Start/End Date (Y-m-d, e.g. 2025-02-24).
	 * @param string $time Event Start/End Time (optional).
	 * @return string Y-m-d H:i:s or empty string.
	 */
	private function datetime_from_webhook($date, $time) {
		$date = is_string($date) ? trim($date) : '';
		if ($date === '') {
			return '';
		}
		$ts = strtotime($date . ' ' . trim((string) $time));
		if ($ts === false) {
			return '';
		}
		return date('Y-m-d H:i:s', $ts);
	}
}
