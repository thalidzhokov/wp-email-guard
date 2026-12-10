<?php

namespace Email_Guard;

defined('ABSPATH') || exit;

final class Client {
	private const ENDPOINT = 'https://postalon.org/blacklist';
	private const DOWN_KEY = 'email_guard_api_down';

	public static function is_blacklisted(string $email): bool {
		$email = strtolower(trim($email));
		if (!is_email($email)) {
			return false;
		}

		$cache_key = 'email_guard_' . md5($email);
		$cached = get_transient($cache_key);
		if ($cached === '1') {
			return true;
		}
		if ($cached === '0') {
			return false;
		}

		if (get_transient(self::DOWN_KEY)) {
			return false;
		}

		$response = wp_safe_remote_get(
			add_query_arg('q', $email, self::ENDPOINT),
			[
				'timeout' => 3,
				'headers' => [
					'Accept' => 'application/json',
				],
			]
		);

		if (is_wp_error($response)) {
			self::mark_down();
			return false;
		}

		$code = (int) wp_remote_retrieve_response_code($response);
		if ($code !== 200) {
			if ($code !== 400) {
				self::mark_down();
			}
			return false;
		}

		$body = json_decode(wp_remote_retrieve_body($response), true);
		if (!is_array($body) || !isset($body['blacklisted']) || !is_bool($body['blacklisted'])) {
			self::mark_down();
			return false;
		}

		set_transient($cache_key, $body['blacklisted'] ? '1' : '0', DAY_IN_SECONDS);

		return $body['blacklisted'];
	}

	private static function mark_down(): void {
		set_transient(self::DOWN_KEY, '1', MINUTE_IN_SECONDS);
	}
}
