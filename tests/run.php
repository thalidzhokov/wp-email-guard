<?php
/**
 * CLI entry: php tests/run.php
 *
 * From Docker:
 *   docker compose exec -T php php /var/www/html/wp-content/plugins/email-guard/tests/run.php
 *
 * @package Email_Guard
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	if ( PHP_SAPI !== 'cli' ) {
		exit;
	}

	// phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- CLI before WP bootstrap.
	// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- bootstrap locals.
	$email_guard_plugin_root = dirname( __DIR__ );
	$email_guard_wp_load     = dirname( $email_guard_plugin_root, 3 ) . '/wp-load.php';

	if ( ! is_readable( $email_guard_wp_load ) ) {
		fwrite( STDERR, "Cannot find wp-load.php at {$email_guard_wp_load}\n" );
		exit( 1 );
	}

	require_once $email_guard_wp_load;
	// phpcs:enable
}

define( 'EMAIL_GUARD_RUNNING_TESTS', true );

require_once ABSPATH . 'wp-admin/includes/plugin.php';

if ( ! is_plugin_active( 'email-guard/email-guard.php' ) ) {
	$email_guard_activated = activate_plugin( 'email-guard/email-guard.php' );
	if ( is_wp_error( $email_guard_activated ) ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- CLI before the runner.
		fwrite( STDERR, $email_guard_activated->get_error_message() . "\n" );
		exit( 1 );
	}
}

// plugins_loaded has already fired when the plugin is activated from this script.
\Email_Guard\Plugin::instance()->init();

$email_guard_plugin_root = dirname( __DIR__ );

require_once $email_guard_plugin_root . '/tests/class-test-case.php';
require_once $email_guard_plugin_root . '/tests/class-test-runner.php';
require_once $email_guard_plugin_root . '/tests/Functional/class-settings-test.php';
require_once $email_guard_plugin_root . '/tests/Functional/class-client-test.php';
require_once $email_guard_plugin_root . '/tests/Functional/class-guard-flow-test.php';

use Email_Guard\Tests\Functional\Client_Test;
use Email_Guard\Tests\Functional\Guard_Flow_Test;
use Email_Guard\Tests\Functional\Settings_Test;
use Email_Guard\Tests\Test_Runner;

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- CLI entry local.
$email_guard_runner = new Test_Runner();
$email_guard_runner->add( new Settings_Test() );
$email_guard_runner->add( new Client_Test() );
$email_guard_runner->add( new Guard_Flow_Test() );

$email_guard_exit_code = (int) $email_guard_runner->run();
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- process exit status, not HTML output.
exit( $email_guard_exit_code );
