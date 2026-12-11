<?php

namespace Email_Guard;

defined('ABSPATH') || exit;

final class Guard {
	public function init(): void {
		add_filter('registration_errors', [$this, 'filter_registration_errors'], 9999, 3);
		add_filter('pre_comment_approved', [$this, 'filter_comment_approved'], 9999, 2);
		add_action('user_profile_update_errors', [$this, 'on_profile_errors'], 9999, 3);
		add_filter('wp_pre_insert_user_data', [$this, 'filter_pre_insert'], 9999, 4);
	}

	/**
	 * @param \WP_Error $errors
	 */
	public function filter_registration_errors($errors, string $sanitized_user_login, string $user_email): \WP_Error {
		unset($sanitized_user_login);

		if (!$errors instanceof \WP_Error) {
			$errors = new \WP_Error();
		}

		if (!Settings::enabled(Settings::CHECK_WP_LOGIN) || $errors->has_errors()) {
			return $errors;
		}

		if (Client::is_blacklisted($user_email)) {
			$errors->add('email_guard_blocked', $this->error_message());
		}

		return $errors;
	}

	/**
	 * @param int|string|\WP_Error $approved
	 * @param array<string, mixed> $commentdata
	 * @return int|string|\WP_Error
	 */
	public function filter_comment_approved($approved, array $commentdata) {
		if (is_wp_error($approved) || !Settings::enabled(Settings::CHECK_COMMENTS)) {
			return $approved;
		}

		$type = isset($commentdata['comment_type']) ? (string) $commentdata['comment_type'] : '';
		if ($type !== '' && $type !== 'comment') {
			return $approved;
		}

		$email = isset($commentdata['comment_author_email'])
			? wp_unslash((string) $commentdata['comment_author_email'])
			: '';

		if (!Client::is_blacklisted($email)) {
			return $approved;
		}

		return new \WP_Error('email_guard_blocked', $this->error_message());
	}

	/**
	 * @param \WP_Error $errors
	 * @param bool      $update
	 * @param object    $user
	 */
	public function on_profile_errors($errors, bool $update, $user): void {
		if (!$errors instanceof \WP_Error || $errors->has_errors() || !is_object($user)) {
			return;
		}

		$email = isset($user->user_email) ? (string) $user->user_email : '';
		if ($update) {
			if (!$this->email_change_should_block(true, $email, isset($user->ID) ? (int) $user->ID : 0)) {
				return;
			}
		} elseif (!Settings::enabled(Settings::CHECK_ADMIN_NEW) || !Client::is_blacklisted($email)) {
			return;
		}

		$errors->add(
			'email_guard_blocked',
			$this->error_message(),
			['form-field' => 'email']
		);
	}

	/**
	 * wp_insert_user() has no error channel. An empty array makes it return WP_Error
	 * and skip the write. The site registration form calls wp_insert_user() directly,
	 * so registration_errors never runs there.
	 *
	 * @param mixed    $data
	 * @param bool     $update
	 * @param int|null $user_id
	 * @param mixed    $userdata
	 * @return mixed
	 */
	public function filter_pre_insert($data, bool $update, $user_id, $userdata = null) {
		unset($userdata);

		if (!is_array($data) || $data === []) {
			return $data;
		}

		$email = isset($data['user_email']) ? (string) $data['user_email'] : '';
		$user_id = is_numeric($user_id) ? (int) $user_id : 0;
		if (!$this->email_change_should_block($update, $email, $user_id)) {
			return $data;
		}

		return [];
	}

	private function email_change_should_block(bool $update, string $email, int $user_id): bool {
		if ($update) {
			if (!Settings::enabled(Settings::CHECK_PROFILE)) {
				return false;
			}

			$old = $user_id > 0 ? get_userdata($user_id) : false;
			if ($old instanceof \WP_User && strcasecmp($old->user_email, $email) === 0) {
				return false;
			}
		} else {
			$key = $this->creation_setting_key();
			if ($key === null || !Settings::enabled($key)) {
				return false;
			}
		}

		return Client::is_blacklisted($email);
	}

	/**
	 * Which create-user switch applies to this request.
	 * Null means this insert is not one of the switched paths.
	 */
	private function creation_setting_key(): ?string {
		$action = '';
		if (isset($_REQUEST['action'])) {
			$action = sanitize_key((string) wp_unslash($_REQUEST['action']));
		}

		if ($action === 'set_async_register') {
			return Settings::CHECK_SITE_FORM;
		}
		if ($action === 'set_async_social_email') {
			return Settings::CHECK_SOCIAL;
		}

		$path = isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '';
		$path = trim((string) wp_parse_url($path, PHP_URL_PATH), '/');
		if (str_starts_with($path, 'auth/')) {
			return Settings::CHECK_SOCIAL;
		}

		$pagenow = isset($GLOBALS['pagenow']) ? (string) $GLOBALS['pagenow'] : '';
		if ($pagenow === 'wp-login.php') {
			return Settings::CHECK_WP_LOGIN;
		}
		if ($pagenow === 'user-new.php') {
			return Settings::CHECK_ADMIN_NEW;
		}

		return null;
	}

	private function error_message(): string {
		return __('<strong>Error:</strong> This email address cannot be used.', 'email-guard');
	}
}
