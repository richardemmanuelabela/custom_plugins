<?php
/** Image Handler: set featured image from URL (SRP). */
if (!defined('ABSPATH')) {
	exit;
}

class LC_Image_Handler {
	public function set_featured_image($post_id, $image_url) {
		if (empty($image_url)) {
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$temp = download_url(esc_url_raw($image_url));
		if (is_wp_error($temp)) {
			error_log('Image download failed: ' . $temp->get_error_message());
			return;
		}

		$type = wp_check_filetype(basename($image_url), null);
		$file = [
			'name'     => 'lead-image-' . time() . '.jpg',
			'type'     => $type['type'] ?: 'image/jpeg',
			'tmp_name' => $temp,
			'error'    => 0,
			'size'     => filesize($temp),
		];
		$attachment_id = media_handle_sideload($file, $post_id);

		if (is_wp_error($attachment_id)) {
			error_log('Media sideload failed: ' . $attachment_id->get_error_message());
			@unlink($temp);
		} else {
			set_post_thumbnail($post_id, $attachment_id);
			$this->prepend_image_to_content($post_id, $attachment_id);
		}
	}

	private function prepend_image_to_content($post_id, $attachment_id) {
		$image_url = wp_get_attachment_image_url($attachment_id, 'full');
		if (!$image_url) {
			return;
		}
		$post = get_post($post_id);
		if (!$post) {
			return;
		}
		$img = '<p><img src="' . esc_url($image_url) . '" alt="" class="alignnone size-full" /></p>';
		wp_update_post([
			'ID'           => $post_id,
			'post_content' => $img . $post->post_content,
		]);
	}
}
