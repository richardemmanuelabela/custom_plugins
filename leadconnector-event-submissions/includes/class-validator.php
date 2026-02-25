<?php
/** Validator: validate webhook data (SRP). */
if (!defined('ABSPATH')) {
	exit;
}

class LC_Data_Validator {
	public function validate($data) {
		return !empty($data['Event Name']);
	}
}
