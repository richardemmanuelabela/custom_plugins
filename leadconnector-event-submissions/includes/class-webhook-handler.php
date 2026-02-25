<?php
/** Webhook Handler: handle REST webhook and delegate to processor (SRP). */
if (!defined('ABSPATH')) {
	exit;
}

class LC_Webhook_Handler {
	private $processor;

	public function __construct(LC_Event_Processor $processor) {
		$this->processor = $processor;
	}

	public function handle($request) {
		$data = $request->get_json_params();
		error_log('LeadConnector payload: ' . print_r($data, true));
		$post_id = $this->processor->process($data);
		return ['status' => $post_id ? 'success' : 'error', 'post_id' => $post_id];
	}
}
