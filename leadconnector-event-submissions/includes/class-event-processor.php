<?php
/** Event Processor: orchestrate submission → post + ACF + taxonomy + image (SRP). */
if (!defined('ABSPATH')) {
	exit;
}

class LC_Event_Processor {
	private $validator;
	private $post_creator;
	private $acf_handler;
	private $taxonomy_handler;
	private $image_handler;

	public function __construct(
		LC_Data_Validator $validator,
		LC_Post_Creator $post_creator,
		LC_ACF_Handler $acf_handler,
		LC_Taxonomy_Handler $taxonomy_handler,
		LC_Image_Handler $image_handler
	) {
		$this->validator = $validator;
		$this->post_creator = $post_creator;
		$this->acf_handler = $acf_handler;
		$this->taxonomy_handler = $taxonomy_handler;
		$this->image_handler = $image_handler;
	}

	public function process($data) {
		if (!$this->validator->validate($data)) {
			return false;
		}
		$post_id = $this->post_creator->create($data);
		if (!$post_id) {
			return false;
		}
		$this->acf_handler->update_fields($post_id, $data);
		$this->taxonomy_handler->assign_region($post_id, $data['Region'] ?? '');
		$this->image_handler->set_featured_image($post_id, $data['Upload Image'][0] ?? '');
		return $post_id;
	}
}
