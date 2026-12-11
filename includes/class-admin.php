<?php

namespace Email_Guard;

defined('ABSPATH') || exit;

final class Admin {
	private const MENU_SLUG = 'email-guard';
	private const NONCE_SETTINGS = 'email_guard_settings';

	public function init(): void {
		add_action('admin_menu', [$this, 'register_menu']);
		add_action('admin_init', [$this, 'handle_post_actions']);
		add_filter('removable_query_args', [$this, 'removable_query_args']);
		add_filter(
			'plugin_action_links_' . plugin_basename(EMAIL_GUARD_FILE),
			[$this, 'plugin_action_links']
		);
	}

	/**
	 * @param list<string> $args
	 * @return list<string>
	 */
	public function removable_query_args(array $args): array {
		$args[] = 'eg_saved';

		return $args;
	}

	/**
	 * @param array<string, string> $links
	 * @return array<string, string>
	 */
	public function plugin_action_links(array $links): array {
		if (!current_user_can('manage_options')) {
			return $links;
		}

		$url = admin_url('options-general.php?page=' . self::MENU_SLUG);
		$settings = sprintf(
			'<a href="%s">%s</a>',
			esc_url($url),
			esc_html__('Settings', 'email-guard')
		);

		return array_merge(['settings' => $settings], $links);
	}

	public function register_menu(): void {
		add_options_page(
			__('Email Guard', 'email-guard'),
			__('Email Guard', 'email-guard'),
			'manage_options',
			self::MENU_SLUG,
			[$this, 'render_page']
		);
	}

	public function handle_post_actions(): void {
		if (!current_user_can('manage_options')) {
			return;
		}

		if (!isset($_POST['email_guard_action'])) {
			return;
		}

		$action = sanitize_key((string) wp_unslash($_POST['email_guard_action']));
		if ($action !== 'save_settings') {
			return;
		}

		check_admin_referer(self::NONCE_SETTINGS);

		$raw = [];
		if (isset($_POST['settings']) && is_array($_POST['settings'])) {
			// Sanitized field-by-field in Settings::save().
			$raw = map_deep(wp_unslash($_POST['settings']), 'sanitize_text_field');
		}

		Settings::save(is_array($raw) ? $raw : []);

		wp_safe_redirect(add_query_arg([
			'page' => self::MENU_SLUG,
			'eg_saved' => '1',
		], admin_url('options-general.php')));
		exit;
	}

	public function render_page(): void {
		if (!current_user_can('manage_options')) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only notice flag from redirect.
		$updated = isset($_GET['eg_saved']);

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__('Email Guard', 'email-guard') . '</h1>';

		if ($updated) {
			echo '<div class="notice notice-success is-dismissible"><p>'
				. esc_html__('Settings saved.', 'email-guard')
				. '</p></div>';
		}

		$settings = Settings::all();
		$rows = [
			Settings::CHECK_SITE_FORM => [
				'label' => __('Site form', 'email-guard'),
				'help' => __('Registration form on the site.', 'email-guard'),
			],
			Settings::CHECK_WP_LOGIN => [
				'label' => __('wp-login.php', 'email-guard'),
				'help' => __('WordPress registration form at wp-login.php.', 'email-guard'),
			],
			Settings::CHECK_SOCIAL => [
				'label' => __('Social sign-up', 'email-guard'),
				'help' => __('Account created from a social sign-in.', 'email-guard'),
			],
			Settings::CHECK_ADMIN_NEW => [
				'label' => __('Add new user', 'email-guard'),
				'help' => __('Users → Add New in the admin.', 'email-guard'),
			],
			Settings::CHECK_COMMENTS => [
				'label' => __('Comments', 'email-guard'),
				'help' => __('Author email on a comment. For a logged-in user this is the account email.', 'email-guard'),
			],
			Settings::CHECK_PROFILE => [
				'label' => __('Email change', 'email-guard'),
				'help' => __('Profile and user edit in the admin, and any other change of the account email.', 'email-guard'),
			],
		];

		echo '<p>' . wp_kses(
			sprintf(
				/* translators: %s: Postalon blacklist URL. */
				__('Checks the address against the <a href="%s">Postalon blacklist</a>. A listed domain blocks every mailbox on it. If Postalon does not answer, the action is allowed. The answer is kept for one day.', 'email-guard'),
				esc_url('https://postalon.org/blacklist')
			),
			[
				'a' => [
					'href' => true,
				],
			]
		) . '</p>';

		echo '<form method="post">';
		wp_nonce_field(self::NONCE_SETTINGS);
		echo '<input type="hidden" name="email_guard_action" value="save_settings" />';
		echo '<table class="form-table" role="presentation">';

		foreach ($rows as $key => $row) {
			echo '<tr>';
			echo '<th scope="row">' . esc_html($row['label']) . '</th>';
			echo '<td><label>';
			printf(
				'<input type="checkbox" name="settings[%s]" value="1"%s /> ',
				esc_attr($key),
				checked(!empty($settings[$key]), true, false)
			);
			echo esc_html($row['help']);
			echo '</label></td>';
			echo '</tr>';
		}

		echo '</table>';
		submit_button(__('Save settings', 'email-guard'));
		echo '</form>';
		echo '</div>';
	}
}
