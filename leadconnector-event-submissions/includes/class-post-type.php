<?php
/** Post type and taxonomy registration: event_submissions with Gutenberg, no sidebar. */
if (!defined('ABSPATH')) {
	exit;
}

class LC_Post_Type_Registration {

	/** Prevents date/time from being output twice when both block and the_content run. */
	private static $event_datetime_rendered = false;

	public function __construct() {
		add_action('init', [$this, 'register_post_type'], 15);
		add_action('init', [$this, 'register_taxonomy'], 15);
		add_filter('body_class', [$this, 'body_class_no_sidebar']);
		add_filter('render_block', [$this, 'append_event_datetime_below_title'], 10, 2);
		add_filter('the_content', [$this, 'prepend_event_datetime_to_content'], 5);
		add_shortcode('lc_event_datetime', [$this, 'shortcode_event_datetime']);
	}

	/**
	 * Register event_submissions post type with Gutenberg; default template = content only (no sidebar).
	 */
	public function register_post_type() {
		$args = [
			'labels'              => [
				'name'               => __('Event Submissions', 'leadconnector-event-submissions'),
				'singular_name'      => __('Event Submission', 'leadconnector-event-submissions'),
				'menu_name'          => __('Event Submissions', 'leadconnector-event-submissions'),
				'add_new'            => __('Add New', 'leadconnector-event-submissions'),
				'add_new_item'       => __('Add New Event Submission', 'leadconnector-event-submissions'),
				'edit_item'          => __('Edit Event Submission', 'leadconnector-event-submissions'),
				'new_item'           => __('New Event Submission', 'leadconnector-event-submissions'),
				'view_item'          => __('View Event Submission', 'leadconnector-event-submissions'),
				'search_items'       => __('Search Event Submissions', 'leadconnector-event-submissions'),
				'not_found'          => __('No event submissions found.', 'leadconnector-event-submissions'),
				'not_found_in_trash' => __('No event submissions found in Trash.', 'leadconnector-event-submissions'),
			],
			'public'              => true,
			'publicly_queryable'  => true,
			'show_ui'             => true,
			'show_in_rest'        => true,
			'rest_base'           => 'event-submissions',
			'has_archive'         => false,
			'hierarchical'        => false,
			'menu_icon'           => 'dashicons-feedback',
			'supports'            => ['title', 'editor', 'thumbnail'],
			'rewrite'             => ['slug' => 'event-submission'],
			// Default block template: title, then event date/time (shortcode), then content.
			'template'            => [
				['core/post-title', ['level' => 1, 'className' => 'entry-title']],
				['core/shortcode', ['content' => '[lc_event_datetime]']],
				['core/post-content', ['layout' => ['type' => 'constrained', 'contentSize' => '100%']]],
			],
			'template_lock'       => false,
		];

		if (post_type_exists('event_submissions')) {
			$existing = get_post_type_object('event_submissions');
			if ($existing && !$existing->show_in_rest) {
				$merge = [
					'show_in_rest' => true,
					'template'     => $args['template'],
				];
				register_post_type('event_submissions', array_merge((array) $existing->args ?? [], $merge));
			}
			return;
		}

		register_post_type('event_submissions', $args);
	}

	/**
	 * Register ev_location taxonomy and attach to event_submissions (and events if needed).
	 */
	public function register_taxonomy() {
		if (taxonomy_exists('ev_location')) {
			$tax = get_taxonomy('ev_location');
			if ($tax && !in_array('event_submissions', (array) $tax->object_type, true)) {
				register_taxonomy_for_object_type('ev_location', 'event_submissions');
			}
			return;
		}

		register_taxonomy('ev_location', ['event_submissions', 'events'], [
			'labels'            => [
				'name'          => __('Locations', 'leadconnector-event-submissions'),
				'singular_name' => __('Location', 'leadconnector-event-submissions'),
			],
			'public'            => true,
			'show_in_rest'      => true,
			'hierarchical'      => true,
			'rewrite'           => ['slug' => 'location'],
		]);
	}

	/** Post types that show event date/time below title (event_submissions and transferred events). */
	private static function is_single_event_or_submission() {
		return is_singular('event_submissions') || is_singular('events');
	}

	/**
	 * Add body class on single event_submissions/events so theme can hide sidebar (full width).
	 */
	public function body_class_no_sidebar($classes) {
		if (is_singular('event_submissions')) {
			$classes[] = 'lc-event-submission';
			$classes[] = 'lc-no-sidebar';
		}
		if (is_singular('events')) {
			$classes[] = 'lc-event';
			$classes[] = 'lc-no-sidebar';
		}
		return $classes;
	}

	/**
	 * Below the title block (when rendered as a block), output start/end date and time.
	 */
	public function append_event_datetime_below_title($block_content, $block) {
		if (!isset($block['blockName']) || $block['blockName'] !== 'core/post-title') {
			return $block_content;
		}
		if (!self::is_single_event_or_submission()) {
			return $block_content;
		}
		$post_id = get_the_ID();
		if (!$post_id) {
			return $block_content;
		}
		$datetime_html = $this->get_event_datetime_html($post_id);
		if ($datetime_html === '') {
			return $block_content;
		}
		self::$event_datetime_rendered = true;
		return $block_content . $datetime_html;
	}

	/**
	 * Prepend date/time at top of content so it always shows below the title (works with any theme).
	 */
	public function prepend_event_datetime_to_content($content) {
		if (!self::is_single_event_or_submission()) {
			return $content;
		}
		if (self::$event_datetime_rendered) {
			return $content;
		}
		$post_id = get_the_ID();
		if (!$post_id) {
			$post_id = get_queried_object_id();
		}
		if (!$post_id) {
			return $content;
		}
		// Don't prepend if content already has the date (e.g. from shortcode block).
		if (strpos($content, 'lc-event-datetime') !== false) {
			return $content;
		}
		$datetime_html = $this->get_event_datetime_html($post_id);
		if ($datetime_html === '') {
			return $content;
		}
		self::$event_datetime_rendered = true;
		return $datetime_html . $content;
	}

	/**
	 * Shortcode [lc_event_datetime] – use in a Shortcode block below the title to show date in editor and on front.
	 */
	public function shortcode_event_datetime() {
		$post_id = get_the_ID();
		if (!$post_id) {
			$post_id = get_queried_object_id();
		}
		$post_type = $post_id ? get_post_type($post_id) : '';
		if (!$post_id || !in_array($post_type, ['event_submissions', 'events'], true)) {
			return '';
		}
		return $this->get_event_datetime_html($post_id);
	}

	/**
	 * Format event_start_date_time and event_end_date_time as "24th February to 30th March, 10am-4pm".
	 *
	 * @param int $post_id
	 * @return string HTML or empty string.
	 */
	private function get_event_datetime_html($post_id) {
		$start = $this->get_datetime_value('event_start_date_time', $post_id);
		$end   = $this->get_datetime_value('event_end_date_time', $post_id);
		if (!$start && !$end) {
			return '';
		}
		$date_part = '';
		$time_part = '';
		if ($start) {
			$start_ts = strtotime($start);
			$start_date = $this->format_ordinal_date($start_ts);
			$start_time = $this->format_time($start);
			if ($end) {
				$end_ts = strtotime($end);
				$end_date = $this->format_ordinal_date($end_ts);
				$end_time = $this->format_time($end);
				$date_part = $start_date . ' to ' . $end_date;
				if ($start_time || $end_time) {
					$time_part = ($start_time ?: $end_time) . '-' . ($end_time ?: $start_time);
				}
			} else {
				$date_part = $start_date;
				$time_part = $start_time;
			}
		} else {
			$end_ts = strtotime($end);
			$date_part = $this->format_ordinal_date($end_ts);
			$time_part = $this->format_time($end);
		}
		$text = $date_part;
		if ($time_part !== '') {
			$text .= ', ' . $time_part;
		}
		return '<p class="lc-event-datetime">' . esc_html($text) . '</p>';
	}

	private function get_datetime_value($key, $post_id) {
		// Stored as Y-m-d H:i:s (webhook sends date as Y-m-d; ACF handler may add time).
		$v = get_post_meta($post_id, $key, true);
		if (is_string($v) && trim($v) !== '') {
			return $this->normalize_datetime_string(trim($v));
		}
		if (function_exists('get_field')) {
			$v = get_field($key, $post_id);
			if (is_array($v) && !empty($v)) {
				$v = ($v['date'] ?? '') . ' ' . ($v['time'] ?? '00:00:00');
			}
			if (is_string($v) && trim($v) !== '') {
				return $this->normalize_datetime_string(trim($v));
			}
		}
		return '';
	}

	/** Normalize to Y-m-d H:i:s; accepts Y-m-d or Y-m-d H:i:s from webhook/storage. */
	private function normalize_datetime_string($value) {
		$ts = strtotime($value);
		if ($ts !== false) {
			return date('Y-m-d H:i:s', $ts);
		}
		return $value;
	}

	/** e.g. 24 -> "24th", 1 -> "1st". */
	private function ordinal_suffix($day) {
		$d = (int) $day;
		if ($d >= 11 && $d <= 13) {
			return $d . 'th';
		}
		$r = $d % 10;
		if ($r === 1) return $d . 'st';
		if ($r === 2) return $d . 'nd';
		if ($r === 3) return $d . 'rd';
		return $d . 'th';
	}

	/** e.g. "24th February" (no year). */
	private function format_ordinal_date($timestamp) {
		if (!$timestamp) {
			return '';
		}
		$day   = (int) date('j', $timestamp);
		$month = date('F', $timestamp);
		return $this->ordinal_suffix($day) . ' ' . $month;
	}

	/** e.g. "10am", "4pm" from datetime string. Returns '' for midnight (date-only from webhook Y-m-d). */
	private function format_time($datetime) {
		if (!$datetime) {
			return '';
		}
		$ts = strtotime($datetime);
		if (!$ts) {
			return '';
		}
		$h = (int) date('G', $ts);
		$m = (int) date('i', $ts);
		// Treat midnight as date-only (webhook sends Y-m-d without time) – don't show "12am".
		if ($h === 0 && $m === 0) {
			return '';
		}
		if ($m === 0) {
			return $h === 12 ? '12pm' : ($h < 12 ? $h . 'am' : ($h - 12) . 'pm');
		}
		$ampm = $h < 12 ? 'am' : 'pm';
		$hour = $h === 0 ? 12 : ($h > 12 ? $h - 12 : $h);
		return $hour . ':' . str_pad((string) $m, 2, '0', STR_PAD_LEFT) . $ampm;
	}

}
