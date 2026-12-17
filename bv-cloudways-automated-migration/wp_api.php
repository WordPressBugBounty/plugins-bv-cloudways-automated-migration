<?php

if (!defined('ABSPATH')) exit;
if (!class_exists('CWSWPAPI')) :
	class CWSWPAPI {
		public $settings;

		public function __construct($settings) {
			$this->settings = $settings;
		}

		public function pingbv($wing, $method, $body, $public = false) {
			if ($public) {
				return $this->do_request($wing, $method, $body, $public);
			} else {
				$api_public_key = $this->settings->getOption('bvApiPublic');
				if (!empty($api_public_key) && (strlen($api_public_key) >= 32)) {
					return $this->do_request($wing, $method, $body, $api_public_key);
				}
			}
		}

		public function do_request($wing, $method, $body, $pubkey) {
			$account = CWSAccount::find($this->settings, $pubkey);
			if (isset($account)) {
				// Encoded here because the signature covers the body exactly as sent.
				$body = http_build_query($body, '', '&');
				$url = $account->signedApiUrl($wing, $method, array(), $body);
				return $this->http_request($url, $body, array(
					'Content-Type' => 'application/x-www-form-urlencoded'
				));
			}
		}

		public function http_request($url, $body, $headers = array()) {
			$_body = array(
				'method' => 'POST',
				'timeout' => 15,
				'body' => $body
			);
			if (!empty($headers)) {
				$_body['headers'] = $headers;
			}
			return wp_remote_post($url, $_body);
		}
	}
endif;