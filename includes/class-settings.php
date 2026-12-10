<?php

namespace Email_Guard;

defined('ABSPATH') || exit;

final class Settings {
	public const OPTION_KEY = 'email_guard_settings';

	public const CHECK_REGISTRATION = 'check_registration';
	public const CHECK_COMMENTS = 'check_comments';
	public const CHECK_PROFILE = 'check_profile';

	/**
	 * @return array{check_registration: bool, check_comments: bool, check_profile: bool}
	 */
	public static function defaults(): array {
		return [
			self::CHECK_REGISTRATION => true,
			self::CHECK_COMMENTS => true,
			self::CHECK_PROFILE => true,
		];
	}

	/**
	 * @return array{check_registration: bool, check_comments: bool, check_profile: bool}
	 */
	public static function all(): array {
		$stored = get_option(self::OPTION_KEY, null);
		if (!is_array($stored)) {
			return self::defaults();
		}

		$settings = self::defaults();
		foreach (array_keys($settings) as $key) {
			if (array_key_exists($key, $stored)) {
				$settings[$key] = (bool) $stored[$key];
			}
		}

		return $settings;
	}

	public static function enabled(string $key): bool {
		$settings = self::all();

		return !empty($settings[$key]);
	}

	/**
	 * @param array<string, mixed> $input
	 */
	public static function save(array $input): void {
		update_option(self::OPTION_KEY, self::sanitize($input), false);
	}

	/**
	 * @param mixed $input
	 * @return array{check_registration: bool, check_comments: bool, check_profile: bool}
	 */
	public static function sanitize($input): array {
		if (!is_array($input)) {
			return self::defaults();
		}

		$settings = self::defaults();
		foreach (array_keys($settings) as $key) {
			$settings[$key] = !empty($input[$key]);
		}

		return $settings;
	}
}
