<?php
/**
 * Plugin Name: LeadConnector Event Submissions
 * Description: Receives LeadConnector webhook data and creates Event Submission posts with featured images.
 * Version: 1.0.0
 * Author: J&M Marketing Team
 */

if (!defined('ABSPATH')) {
	exit;
}

$lc_includes = [
	'class-post-type.php',
	'class-validator.php',
	'class-post-creator.php',
	'class-acf-handler.php',
	'class-taxonomy-handler.php',
	'class-image-handler.php',
	'class-event-processor.php',
	'class-webhook-handler.php',
	'class-publish-transfer.php',
];
foreach ($lc_includes as $file) {
	require_once plugin_dir_path(__FILE__) . 'includes/' . $file;
}

/** Bootstrap: init and register REST route. */
class LC_Event_Submissions {
	private $webhook_handler;

	public function __construct() {
		new LC_Post_Type_Registration();
		$processor = new LC_Event_Processor(
			new LC_Data_Validator(),
			new LC_Post_Creator(),
			new LC_ACF_Handler(),
			new LC_Taxonomy_Handler(),
			new LC_Image_Handler()
		);
		$this->webhook_handler = new LC_Webhook_Handler($processor);
		new LC_Publish_Transfer();
		add_action('rest_api_init', [$this, 'register_routes']);
	}

	public function register_routes() {
		register_rest_route('leadconnector/v1', '/register', [
			'methods'             => 'POST',
			'callback'            => [$this->webhook_handler, 'handle'],
			'permission_callback' => '__return_true',
		]);
	}
}

new LC_Event_Submissions();