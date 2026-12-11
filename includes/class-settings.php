<?php

namespace Email_Guard;

defined('ABSPATH') || exit;

final class Settings {
	public const OPTION_KEY = 'email_guard_settings';

	public const CHECK_SITE_FORM = 'check_site_form';
	public const CHECK_WP_LOGIN = 'check_wp_login';
	public const CHECK_SOCIAL = 'check_social';
	public const CHECK_ADMIN_NEW = 'check_admin_new';
	public const CHECK_COMMENTS = 'check_comments';
	public const CHECK_PROFILE = 'check_profile';

	/**
	 * Older installs stored one switch for every way a user is created.
	 */
	private const LEGACY_REGISTRATION = 'check_registration';

	/**
	 * @return array<string, bool>
	 */
	public static function defaults(): array {
		return [
			self::CHECK_SITE_FORM => true,
			self::CHECK_WP_LOGIN => true,
			self::CHECK_SOCIAL => true,
			self::CHECK_ADMIN_NEW => true,
			self::CHECK_COMMENTS => true,
			self::CHECK_PROFILE => true,
		];
	}

	/**
	 * @return array<string, bool>
	 */
	public static function all(): array {
		$stored = get_option(self::OPTION_KEY, null);
		if (!is_array($stored)) {
			return self::defaults();
		}

		$settings = self::defaults();
		$create_keys = self::create_keys();
		$has_create_key = false;
		foreach ($create_keys as $key) {
			if (array_key_exists($key, $stored)) {
				$has_create_key = true;
				break;
			}
		}

		if (!$has_create_key && array_key_exists(self::LEGACY_REGISTRATION, $stored)) {
			$legacy = (bool) $stored[self::LEGACY_REGISTRATION];
			foreach ($create_keys as $key) {
				$settings[$key] = $legacy;
			}
		}

		foreach (array_keys($settings) as $key) {
			if (array_key_exists($key, $stored)) {
				$settings[$key] = (bool) $stored[$key];
			}
		}

		return $settings;
	}

	/**
	 * @return list<string>
	 */
	private static function create_keys(): array {
		return [
			self::CHECK_SITE_FORM,
			self::CHECK_WP_LOGIN,
			self::CHECK_SOCIAL,
			self::CHECK_ADMIN_NEW,
		];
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
	 * @return array<string, bool>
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
