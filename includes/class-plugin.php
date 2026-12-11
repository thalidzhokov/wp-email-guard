<?php

namespace Email_Guard;

defined('ABSPATH') || exit;

final class Plugin {
	private static ?self $instance = null;

	private Guard $guard;
	private Admin $admin;
	private bool $ready = false;

	public static function instance(): self {
		if (self::$instance === null) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	private function __construct() {
		$this->guard = new Guard();
		$this->admin = new Admin();
	}

	public function init(): void {
		if ($this->ready) {
			return;
		}
		$this->ready = true;

		// Bundled translations (e.g. ru_RU); on wordpress.org language packs load automatically.
		// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound
		load_plugin_textdomain(
			'email-guard',
			false,
			dirname(plugin_basename(EMAIL_GUARD_FILE)) . '/languages'
		);

		$this->guard->init();

		if (is_admin()) {
			$this->admin->init();
		}
	}
}
