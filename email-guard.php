<?php
/**
 * Plugin Name: Email Guard
 * Plugin URI: https://github.com/thalidzhokov/wp-email-guard
 * Description: Blocks registration, comments, and email changes when the address is on the Postalon blacklist.
 * Version: 1.0.0
 * Author: Albert Thalidzhokov
 * Author URI: https://thalidzhokov.ru
 * Text Domain: email-guard
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

defined('ABSPATH') || exit;

define('EMAIL_GUARD_VERSION', '1.0.0');
define('EMAIL_GUARD_FILE', __FILE__);
define('EMAIL_GUARD_DIR', plugin_dir_path(__FILE__));

require_once EMAIL_GUARD_DIR . 'includes/class-settings.php';
require_once EMAIL_GUARD_DIR . 'includes/class-client.php';
require_once EMAIL_GUARD_DIR . 'includes/class-guard.php';
require_once EMAIL_GUARD_DIR . 'includes/class-admin.php';
require_once EMAIL_GUARD_DIR . 'includes/class-plugin.php';

add_action('plugins_loaded', static function (): void {
	Email_Guard\Plugin::instance()->init();
});

